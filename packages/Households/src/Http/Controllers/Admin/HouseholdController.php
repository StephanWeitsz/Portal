<?php

namespace Packages\Households\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupant;
use Packages\Properties\Models\Property;

class HouseholdController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $households = Household::with(['property', 'primaryContact', 'occupants.user'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('household_name', 'like', "%{$search}%")
                        ->orWhere('payment_status', 'like', "%{$search}%")
                        ->orWhereHas('property', function ($propertyQuery) use ($search): void {
                            $propertyQuery->where('property_number', 'like', "%{$search}%")
                                ->orWhere('street', 'like', "%{$search}%")
                                ->orWhere('section', 'like', "%{$search}%");
                        })
                        ->orWhereHas('primaryContact', function ($userQuery) use ($search): void {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        })
                        ->orWhereHas('occupants', function ($occupantQuery) use ($search): void {
                            $occupantQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%")
                                ->orWhereHas('user', function ($userQuery) use ($search): void {
                                    $userQuery->where('name', 'like', "%{$search}%")
                                        ->orWhere('email', 'like', "%{$search}%");
                                });
                        })
                        ->orWhereHas('users', function ($userQuery) use ($search): void {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('households::admin.households.index', [
            'households' => $households,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return $this->form(new Household());
    }

    public function store(Request $request): RedirectResponse
    {
        $household = Household::create($this->validated($request));
        $this->syncOccupants($household, $request);

        return redirect()->route('admin.households.index')->with('status', 'Household created.');
    }

    public function edit(Household $household): View
    {
        $household->load('occupants.user', 'users');

        return $this->form($household);
    }

    public function update(Request $request, Household $household): RedirectResponse
    {
        $household->update($this->validated($request));
        $this->syncOccupants($household, $request);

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
        $data = $request->validate([
            'property_id' => ['nullable', 'exists:properties,id'],
            'household_name' => ['required', 'string', 'max:255'],
            'payment_status' => ['required', 'string', 'max:255'],
            'primary_contact_id' => ['nullable', 'exists:users,id'],
            'occupants' => ['array'],
            'occupants.*.id' => ['nullable', 'integer', 'exists:occupants,id'],
            'occupants.*.user_id' => ['nullable', 'integer', 'exists:users,id'],
            'occupants.*.name' => ['nullable', 'string', 'max:255'],
            'occupants.*.email' => ['nullable', 'email', 'max:255'],
            'occupants.*.phone' => ['nullable', 'string', 'max:80'],
            'occupants.*.relationship' => ['nullable', 'string', 'max:120'],
            'occupants.*.id_number' => ['nullable', 'string', 'max:120'],
            'occupants.*.notes' => ['nullable', 'string', 'max:2000'],
        ]);

        return collect($data)->only(['property_id', 'household_name', 'payment_status', 'primary_contact_id'])->all();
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

    private function syncOccupants(Household $household, Request $request): void
    {
        $keptOccupantIds = [];
        $members = [];

        foreach ($request->input('occupants', []) as $occupantData) {
            if (blank($occupantData['name'] ?? null) && blank($occupantData['user_id'] ?? null)) {
                continue;
            }

            $occupant = null;

            if (! empty($occupantData['id'])) {
                $occupant = Occupant::query()->where('household_id', $household->id)->find((int) $occupantData['id']);
            }

            if (! $occupant && ! empty($occupantData['user_id'])) {
                $occupant = Occupant::query()->where('user_id', $occupantData['user_id'])->first();
            }

            if (! $occupant) {
                $occupant = new Occupant(['household_id' => $household->id]);
            }

            $occupant->fill([
                'household_id' => $household->id,
                'user_id' => $occupantData['user_id'] ?? null,
                'name' => $occupantData['name'] ?? null,
                'email' => $occupantData['email'] ?? null,
                'phone' => $occupantData['phone'] ?? null,
                'relationship' => $occupantData['relationship'] ?? null,
                'id_number' => $occupantData['id_number'] ?? null,
                'notes' => $occupantData['notes'] ?? null,
            ])->save();

            $keptOccupantIds[] = $occupant->id;

            if ($occupant->user_id) {
                $members[$occupant->user_id] = [
                    'relationship' => $occupant->relationship,
                    'is_primary' => $household->primary_contact_id === $occupant->user_id,
                ];
            }
        }

        $household->occupants()
            ->whereNotIn('id', $keptOccupantIds)
            ->whereDoesntHave('vehicleTagApplications')
            ->delete();

        if ($household->primary_contact_id && ! isset($members[$household->primary_contact_id])) {
            $members[$household->primary_contact_id] = ['relationship' => 'primary', 'is_primary' => true];
        }

        $household->users()->sync($members);
    }
}
