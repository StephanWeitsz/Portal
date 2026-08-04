<?php

namespace Packages\Properties\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Packages\Properties\Models\Property;

class PropertyController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $properties = Property::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('property_number', 'like', "%{$search}%")
                        ->orWhere('street', 'like', "%{$search}%")
                        ->orWhere('section', 'like', "%{$search}%")
                        ->orWhere('status', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('properties::admin.properties.index', [
            'properties' => $properties,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('properties::admin.properties.form', ['property' => new Property()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Property::create($this->validated($request));

        return redirect()->route('admin.properties.index')->with('status', 'Property created.');
    }

    public function edit(Property $property): View
    {
        return view('properties::admin.properties.form', compact('property'));
    }

    public function update(Request $request, Property $property): RedirectResponse
    {
        $property->update($this->validated($request, $property));

        return redirect()->route('admin.properties.index')->with('status', 'Property updated.');
    }

    public function destroy(Property $property): RedirectResponse
    {
        $property->delete();

        return redirect()->route('admin.properties.index')->with('status', 'Property deleted.');
    }

    private function validated(Request $request, ?Property $property = null): array
    {
        return $request->validate([
            'property_number' => ['required', 'string', 'max:255', 'unique:properties,property_number,'.($property?->id ?? 'NULL')],
            'street' => ['required', 'string', 'max:255'],
            'section' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'string', 'max:255'],
        ]);
    }
}
