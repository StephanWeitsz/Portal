<?php

namespace Packages\Households\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Packages\Households\Models\Household;
use Packages\Properties\Models\Property;

class HouseholdController extends Controller
{
    public function index(): View
    {
        return view('households::admin.households.index', [
            'households' => Household::with(['property', 'primaryContact', 'users'])->latest()->paginate(20),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Household());
    }

    public function store(Request $request): RedirectResponse
    {
        $household = Household::create($this->validated($request));
        $this->syncMembers($household, $request);

        return redirect()->route('admin.households.index')->with('status', 'Household created.');
    }

    public function edit(Household $household): View
    {
        $household->load('users');

        return $this->form($household);
    }

    public function update(Request $request, Household $household): RedirectResponse
    {
        $household->update($this->validated($request));
        $this->syncMembers($household, $request);

        return redirect()->route('admin.households.index')->with('status', 'Household updated.');
    }

    public function destroy(Household $household): RedirectResponse
    {
        $household->delete();

        return redirect()->route('admin.households.index')->with('status', 'Household deleted.');
    }

    private function form(Household $household): View
    {
        return view('households::admin.households.form', [
            'household' => $household,
            'properties' => Property::orderBy('property_number')->get(),
            'users' => User::orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'property_id' => ['nullable', 'exists:properties,id'],
            'household_name' => ['required', 'string', 'max:255'],
            'payment_status' => ['required', 'string', 'max:255'],
            'primary_contact_id' => ['nullable', 'exists:users,id'],
        ]);
    }

    private function syncMembers(Household $household, Request $request): void
    {
        $members = collect($request->input('members', []))
            ->filter(fn ($member) => ! empty($member['user_id']))
            ->mapWithKeys(fn ($member) => [(int) $member['user_id'] => [
                'relationship' => $member['relationship'] ?? null,
                'is_primary' => (bool) ($member['is_primary'] ?? false),
            ]])
            ->all();

        if ($household->primary_contact_id && ! isset($members[$household->primary_contact_id])) {
            $members[$household->primary_contact_id] = ['relationship' => 'primary', 'is_primary' => true];
        }

        $household->users()->sync($members);
    }
}
