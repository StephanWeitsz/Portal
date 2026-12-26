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

        $query = Property::query();

        foreach (preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $pattern = "%{$term}%";
            $query->where(function ($fields) use ($pattern): void {
                $fields->whereRaw('LOWER(property_number) LIKE LOWER(?)', [$pattern])
                    ->orWhereRaw('LOWER(street) LIKE LOWER(?)', [$pattern])
                    ->orWhereRaw('LOWER(section) LIKE LOWER(?)', [$pattern]);
            });
        }

        $properties = $query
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
