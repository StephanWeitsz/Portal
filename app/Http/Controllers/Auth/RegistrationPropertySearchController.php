<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Packages\Properties\Models\Property;

class RegistrationPropertySearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));

        if (mb_strlen($search) < 3) {
            return response()->json(['data' => []]);
        }

        $terms = collect(preg_split('/\s+/', $search) ?: [])
            ->map(fn (string $term): string => trim($term))
            ->filter()
            ->values();

        $properties = Property::query()
            ->where(function ($query) use ($search, $terms): void {
                $query->where('property_number', 'like', "%{$search}%")
                    ->orWhere('street', 'like', "%{$search}%")
                    ->orWhere('section', 'like', "%{$search}%")
                    ->orWhere(function ($combined) use ($terms): void {
                        foreach ($terms as $term) {
                            $combined->where(function ($termQuery) use ($term): void {
                                $termQuery->where('property_number', 'like', "%{$term}%")
                                    ->orWhere('street', 'like', "%{$term}%")
                                    ->orWhere('section', 'like', "%{$term}%");
                            });
                        }
                    });
            })
            ->orderBy('property_number')
            ->orderBy('street')
            ->limit(8)
            ->get(['id', 'property_number', 'street', 'section']);

        return response()->json([
            'data' => $properties->map(fn (Property $property): array => [
                'id' => $property->id,
                'label' => trim($property->property_number.' '.$property->street.($property->section ? ' - '.$property->section : '')),
            ])->values(),
        ]);
    }
}
