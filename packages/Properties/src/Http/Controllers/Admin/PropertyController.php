<?php

namespace Packages\Properties\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Packages\Properties\Contracts\PropertiesServiceContract;
use Packages\Properties\DTOs\PropertiesData;
use Packages\Properties\Models\Property;
use Packages\Properties\Requests\PropertiesRequest;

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
        return view('properties::admin.properties.form', ['property' => new Property]);
    }

    public function store(PropertiesRequest $request, PropertiesServiceContract $properties): RedirectResponse
    {
        $result = $properties->create(PropertiesData::fromArray($request->validated()));

        return redirect()->route('admin.properties.index')->with('status', $result->message);
    }

    public function edit(Property $property): View
    {
        return view('properties::admin.properties.form', compact('property'));
    }

    public function update(PropertiesRequest $request, Property $property, PropertiesServiceContract $properties): RedirectResponse
    {
        $result = $properties->update($property, PropertiesData::fromArray($request->validated()));

        return redirect()->route('admin.properties.index')->with('status', $result->message);
    }

    public function destroy(Property $property): RedirectResponse
    {
        $property->delete();

        return redirect()->route('admin.properties.index')->with('status', 'Property deactivated.');
    }
}
