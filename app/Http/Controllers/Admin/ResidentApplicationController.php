<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ResidentApplicationReviewed;
use App\Models\ResidentApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupancy;
use Packages\Occupancy\Models\Occupant;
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
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($residentApplication, $data): void {
            $application = $residentApplication->load(['property', 'user']);
            $user = $application->user;
            $property = $application->property;

            $household = Household::query()->firstOrCreate(
                ['property_id' => $property->id],
                [
                    'household_name' => trim("{$property->property_number} {$property->street} Household"),
                    'payment_status' => 'current',
                    'primary_contact_id' => $user->id,
                ],
            );

            $household->forceFill(['primary_contact_id' => $user->id])->save();
            $household->users()->syncWithoutDetaching([
                $user->id => ['relationship' => $application->relationship, 'is_primary' => true],
            ]);

            $occupant = Occupant::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'household_id' => $household->id,
                    'name' => $application->applicant_name,
                    'email' => $application->applicant_email,
                    'phone' => $application->phone,
                    'id_number' => $application->id_number,
                    'relationship' => $application->relationship,
                    'notes' => $application->application_notes,
                ],
            );

            Occupancy::query()->updateOrCreate(
                [
                    'resident_id' => $user->id,
                    'property_id' => $property->id,
                    'end_date' => null,
                ],
                [
                    'occupant_id' => $occupant->id,
                    'start_date' => now()->toDateString(),
                    'status' => $application->occupancy_type,
                ],
            );

            $user->forceFill([
                'access_status' => 'approved',
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            if (Role::query()->where('name', 'resident')->exists()) {
                $user->assignRole('resident');
            }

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

        $residentApplication->load('user')->forceFill([
            'status' => 'rejected',
            'review_notes' => $data['review_notes'],
            'reviewed_by_id' => auth()->id(),
            'reviewed_at' => now(),
        ])->save();

        $residentApplication->user?->forceFill(['access_status' => 'rejected'])->save();

        Mail::to($residentApplication->applicant_email)->send(new ResidentApplicationReviewed($residentApplication->fresh(['property']), false));

        return redirect()->route('admin.resident-applications.show', $residentApplication)
            ->with('status', 'Registration marked as unable to verify.');
    }
}
