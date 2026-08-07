<?php

namespace Packages\Households\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Packages\Households\Contracts\HouseholdsServiceContract;
use Packages\Households\DTOs\HouseholdsData;
use Packages\Households\Models\Household;
use Packages\Households\Requests\HouseholdsRequest;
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
        return $this->form(new Household);
    }

    public function store(HouseholdsRequest $request, HouseholdsServiceContract $households): RedirectResponse
    {
        $result = $households->create(HouseholdsData::fromArray($request->validated()));

        return redirect()->route('admin.households.index')->with('status', $result->message);
    }

    public function edit(Household $household): View
    {
        $household->load('occupants.user', 'users');

        return $this->form($household);
    }

    public function update(HouseholdsRequest $request, Household $household, HouseholdsServiceContract $households): RedirectResponse
    {
        $result = $households->update($household, HouseholdsData::fromArray($request->validated()));

        return redirect()->route('admin.households.index')->with('status', $result->message);
    }

    public function destroy(Household $household): RedirectResponse
    {
        $household->delete();

        return redirect()->route('admin.households.index')->with('status', 'Household deactivated.');
    }

    private function form(Household $household): View
    {
        return view('households::admin.households.form', [
            'household' => $household,
            'properties' => Property::orderBy('property_number')->get(),
            'users' => User::orderBy('name')->get(),
        ]);
    }
}
