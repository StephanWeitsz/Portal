<?php

namespace Packages\Finance\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Packages\Finance\DTOs\LedgerEntryData;
use Packages\Finance\Models\LedgerTransaction;
use Packages\Finance\Services\FinanceService;
use Packages\Households\Models\Household;
use Packages\Properties\Models\Property;

#[Signature('finance:ledger-import {file} {--dry-run}')]
#[Description('Import finance ledger entries from a CSV file')]
class ImportFinanceLedger extends Command
{
    public function handle(FinanceService $finance): int
    {
        $file = $this->argument('file');

        if (! file_exists($file)) {
            $this->error("File not found: {$file}");

            return Command::FAILURE;
        }

        $handle = fopen($file, 'r');

        if (! $handle) {
            $this->error('Unable to open file.');

            return Command::FAILURE;
        }

        $headers = $this->headers($handle);
        $count = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if ($this->blankRow($row)) {
                continue;
            }

            $data = $this->row($headers, $row);

            try {
                $street = $this->required($data, 'street');
                $propertyNumber = $this->required($data, 'property_number');

                $property = Property::query()
                    ->whereIn(DB::raw('LOWER(property_number)'), $this->propertyNumberMatches($propertyNumber))
                    ->whereIn('street', $this->streetMatches($street))
                    ->firstOrFail();

                $externalReference = $this->nullable($data, 'external_reference');

                if ($externalReference !== null && LedgerTransaction::query()->where('external_reference', $externalReference)->exists()) {
                    $this->line("Skipping existing finance transaction {$externalReference}");

                    continue;
                }

                if ($this->option('dry-run')) {
                    $this->line("Would import {$data['entry_type']} {$data['amount']} for {$property->property_number} {$property->street}");
                    $count++;

                    continue;
                }

                $finance->postLedgerEntry(new LedgerEntryData(
                    propertyId: $property->id,
                    amount: $this->required($data, 'amount'),
                    entryType: $this->required($data, 'entry_type'),
                    direction: $this->value($data, 'direction', $this->defaultDirection($this->required($data, 'entry_type'))),
                    effectiveDate: $this->value($data, 'effective_date', today()->toDateString()),
                    householdId: $this->householdId($property, $data),
                    description: $this->nullable($data, 'description'),
                    externalReference: $externalReference,
                    metadata: array_filter([
                        'source' => $this->nullable($data, 'source'),
                        'notes' => $this->nullable($data, 'notes'),
                    ]),
                ));

                $this->line("Imported {$data['entry_type']} {$data['amount']} for {$property->property_number} {$property->street}");
                $count++;
            } catch (\Throwable $exception) {
                $this->error('Row '.($count + 2).": {$exception->getMessage()}");

                return Command::FAILURE;
            }
        }

        fclose($handle);
        $this->info(($this->option('dry-run') ? 'Validated' : 'Imported')." {$count} finance ledger entries.");

        return Command::SUCCESS;
    }

    private function householdId(Property $property, array $data): ?int
    {
        $householdName = $this->nullable($data, 'household_name');

        if ($householdName === null) {
            return Household::query()->where('property_id', $property->id)->value('id');
        }

        return Household::query()
            ->where('property_id', $property->id)
            ->where('household_name', $householdName)
            ->value('id');
    }

    private function defaultDirection(string $entryType): string
    {
        return in_array($entryType, ['payment', 'credit'], true) ? 'credit' : 'debit';
    }

    private function headers($handle): array
    {
        return array_map(fn (string $header): string => Str::snake(trim($this->stripBom($header))), fgetcsv($handle) ?: []);
    }

    private function stripBom(string $value): string
    {
        return preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
    }

    private function streetMatches(string $street): array
    {
        return array_values(array_unique([$street, $this->canonicalStreet($street)]));
    }

    private function propertyNumberMatches(string $propertyNumber): array
    {
        $compact = preg_replace('/\s+/', '', $propertyNumber) ?? $propertyNumber;
        $withoutSeparators = preg_replace('/[\s-]+/', '', $propertyNumber) ?? $propertyNumber;
        $hyphenated = preg_replace('/\s*-\s*/', '-', $propertyNumber) ?? $propertyNumber;
        $unitSuffix = preg_match('/^(\d{2})(\d)$/', $withoutSeparators, $matches) === 1
            ? $matches[1].'-'.$matches[2]
            : $propertyNumber;

        return collect([$propertyNumber, $compact, $withoutSeparators, $hyphenated, $unitSuffix])
            ->map(fn (string $value): string => Str::lower(trim($value)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function canonicalStreet(string $street): string
    {
        return [
            'Avocet' => 'Avoset Road',
            'Crake' => 'Crake Place',
            'Georgina' => 'Georgina Street',
            'Groenkloof' => 'Groenkloof Street',
            'Katberg' => 'Katberg Street',
            'Langberg' => 'Langeberg Avenue',
            'Langeberg' => 'Langeberg Avenue',
            'Majuba' => 'Majuba Street',
            'Platberg' => 'Platberg Street',
            'Rooiberg' => 'Rooiberg Oord',
            'Soutpansberg' => 'Soutpansberg Drive',
            'Tafelkop' => 'Tafelberg Street',
            'Vumba' => 'Vunba Street',
        ][$street] ?? $street;
    }

    private function row(array $headers, array $row): array
    {
        return array_combine($headers, array_pad($row, count($headers), null));
    }

    private function required(array $data, string $key): string
    {
        $value = $this->nullable($data, $key);

        if ($value === null) {
            throw new \InvalidArgumentException("Missing required column value: {$key}");
        }

        return $value;
    }

    private function value(array $data, string $key, string $default): string
    {
        return $this->nullable($data, $key) ?? $default;
    }

    private function nullable(array $data, string $key): ?string
    {
        $value = trim((string) ($data[$key] ?? ''));

        return $value === '' ? null : $value;
    }

    private function blankRow(array $row): bool
    {
        return implode('', array_map('trim', $row)) === '';
    }
}
