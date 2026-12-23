<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Packages\Finance\Models\BillingPayment;
use Packages\Finance\Models\LedgerEntry;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupancy;
use Packages\Properties\Models\Property;
use Packages\Rules\Models\HoaRule;
use Packages\Vehicles\Models\VehicleTagApplication;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportTableExportController extends Controller
{
    public function __invoke(string $type): StreamedResponse
    {
        abort_unless(auth()->user()?->hasAnyRole(['super-admin', 'hoa-admin', 'managing-agent']), 403);
        abort_unless(in_array($type, ['properties', 'households', 'residents', 'vehicles', 'ledger', 'eft', 'rules'], true), 404);

        // Share the sample's header so the downloads always follow the import format.
        $sample = fopen(public_path("samples/imports/{$type}.csv"), 'r');
        $headers = fgetcsv($sample);
        fclose($sample);

        return response()->streamDownload(function () use ($type, $headers): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, $headers, ',', '"', '');
            foreach ($this->query($type)->lazyById(500) as $record) {
                fputcsv($stream, $this->row($type, $record), ',', '"', '');
            }
            fclose($stream);
        }, "{$type}-".now()->format('Y-m-d-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function query(string $type): Builder
    {
        return match ($type) {
            'rules' => HoaRule::query(),
            'properties' => Property::query(),
            'households' => Household::query(),
            'residents' => Occupancy::with(['property', 'occupant.household', 'resident']),
            'vehicles' => VehicleTagApplication::with(['household.property', 'occupant', 'resident']),
            'ledger' => LedgerEntry::with(['property', 'transaction'])->whereIn('entry_type', ['levy', 'payment', 'penalty', 'credit', 'adjustment']),
            'eft' => BillingPayment::with('account')->where('method', 'eft'),
        };
    }

    private function row(string $type, Model $record): array
    {
        return match ($type) {
            'rules' => [$record->category, $record->title, $record->description, $record->effective_date?->toDateString(), $record->status],
            'properties' => [$record->property_number, $record->street, $record->section, $record->status],
            'households' => [$record->property_id, $record->household_name, $record->payment_status],
            'residents' => [
                $record->property?->property_number, $record->property?->street,
                $record->occupant?->household?->household_name,
                $record->occupant?->name ?? $record->resident?->name,
                $record->occupant?->email ?? $record->resident?->email,
                $record->occupant?->phone, $record->status,
                $record->start_date?->toDateString(), $record->end_date?->toDateString(),
            ],
            'vehicles' => [
                $record->household?->property?->property_number, $record->household?->property?->street,
                $record->occupant?->name ?? $record->resident?->name,
                $record->occupant?->email ?? $record->resident?->email,
                $record->plate_number, $record->make, $record->model, $record->color, (string) $record->state,
            ],
            'ledger' => [
                $record->property?->property_number, $record->property?->street,
                $record->entry_type, $record->amount, $record->direction,
                $record->effective_date?->toDateString(), $record->description,
                $record->transaction?->external_reference,
            ],
            'eft' => [
                $record->account?->account_number, $record->amount, $record->reference,
                $record->payment_date?->toDateString(), $record->notes,
            ],
        };
    }
}
