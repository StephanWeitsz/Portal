<?php

namespace Packages\Properties\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Packages\Properties\Models\Property;

class PropertyController extends Controller
{
    public function index(): View
    {
        return view('properties::admin.properties.index', ['properties' => Property::query()->latest()->paginate(20)]);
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
