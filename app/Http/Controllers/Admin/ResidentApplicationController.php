<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ResidentApplicationReviewed;
use App\Models\ResidentApplication;
use App\Services\HouseholdAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class ResidentApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');

        $applications = ResidentApplication::query()
            ->with(['property', 'user', 'reviewer'])
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true), fn ($query) => $query->where('status', $status))
            ->latest('submitted_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.resident-applications.index', [
            'applications' => $applications,
            'status' => $status,
        ]);
    }

    public function show(ResidentApplication $residentApplication): View
    {
        return view('admin.resident-applications.show', [
            'application' => $residentApplication->load(['property', 'user', 'reviewer']),
        ]);
    }

    public function approve(Request $request, ResidentApplication $residentApplication): RedirectResponse
    {
        $data = $request->validate([
            'occupancy_type' => ['sometimes', Rule::in(['owner', 'tenant'])],
            'owner_residence' => ['nullable', Rule::in(array_keys(ResidentApplication::RESIDENCE))],
            'ownership_percentage' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'max:100'],
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($residentApplication, $data): void {
            $application = ResidentApplication::where('status', 'pending')->lockForUpdate()->findOrFail($residentApplication->id);
            HouseholdAccess::verify($application, $data);
            $user = $application->user;
            $user->forceFill([
                'access_status' => 'approved',
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            $user->assignRole(Role::findOrCreate('resident'));

            $application->forceFill([
                'status' => 'approved',
                'review_notes' => $data['review_notes'] ?? null,
                'reviewed_by_id' => auth()->id(),
                'reviewed_at' => now(),
            ])->save();
        });

        Mail::to($residentApplication->applicant_email)->send(new ResidentApplicationReviewed($residentApplication->fresh(['property']), true));

        return redirect()->route('admin.resident-applications.show', $residentApplication)
            ->with('status', 'Resident registration verified.');
    }

    public function reject(Request $request, ResidentApplication $residentApplication): RedirectResponse
    {
        $data = $request->validate([
            'review_notes' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($residentApplication, $data) {
            $residentApplication = ResidentApplication::where('status', 'pending')->lockForUpdate()->findOrFail($residentApplication->id);
            $residentApplication->load('user')->forceFill([
                'status' => 'rejected',
                'review_notes' => $data['review_notes'],
                'reviewed_by_id' => auth()->id(),
                'reviewed_at' => now(),
            ])->save();

            $residentApplication->user?->forceFill(['access_status' => 'rejected'])->save();

        });
        Mail::to($residentApplication->applicant_email)->send(new ResidentApplicationReviewed($residentApplication->fresh(['property']), false));

        return redirect()->route('admin.resident-applications.show', $residentApplication)
            ->with('status', 'Registration marked as unable to verify.');
    }
}
