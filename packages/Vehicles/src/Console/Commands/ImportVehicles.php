<?php

namespace Packages\Vehicles\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupant;
use Packages\Properties\Models\Property;
use Packages\Vehicles\Models\VehicleTagApplication;

#[Signature('vehicles:import {file} {--dry-run} {--fresh}')]
#[Description('Import vehicle tag applications from a CSV file')]
class ImportVehicles extends Command
{
    public function handle(): int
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
        $rows = $this->rows($handle, $headers);

        fclose($handle);

        if ($this->option('fresh') && ! $this->option('dry-run')) {
            $failed = $this->preflight($rows);

            if ($failed !== []) {
                if (count($failed) >= count($rows)) {
                    $this->warn('Vehicle import preflight failed. No records were cleared.');
                    $this->report(0, $failed);

                    return Command::FAILURE;
                }

                $this->warn('Vehicle import preflight found rows that will be skipped.');
                $this->report(0, $failed);

                if (! $this->confirm('Clear existing vehicle tag applications, then import the rows that pass validation?')) {
                    return Command::SUCCESS;
                }
            }
        }

        if ($this->option('fresh')) {
            if ($this->option('dry-run')) {
                $this->warn('Dry run: would clear ALL vehicle tag applications.');
            } else {
                if ($failed === [] && ! $this->confirm('This will delete ALL vehicle tag applications. Continue?')) {
                    return Command::SUCCESS;
                }

                $this->warn('Clearing vehicle tag applications table...');
                DB::statement('SET FOREIGN_KEY_CHECKS=0');
                VehicleTagApplication::truncate();
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
                $this->info('Vehicle tag applications table cleared.');
            }
        }

        $successful = 0;
        $failed = [];

        foreach ($rows as $row) {
            try {
                DB::transaction(function () use ($row, &$successful): void {
                    $this->importVehicle($row['data']);
                    $successful++;
                });
            } catch (\Throwable $exception) {
                $failed[] = [
                    'row' => $row['number'],
                    'property_number' => $row['data']['property_number'] ?? '',
                    'street' => $row['data']['street'] ?? '',
                    'occupant_name' => $row['data']['occupant_name'] ?? '',
                    'plate_number' => $row['data']['plate_number'] ?? '',
                    'error' => $exception->getMessage(),
                ];

                $this->warn("Skipped row {$row['number']}: {$exception->getMessage()}");
            }
        }

        $this->report($successful, $failed);

        return $failed === [] ? Command::SUCCESS : Command::FAILURE;
    }

    private function importVehicle(array $data): void
    {
        $property = $this->property($data);
        $occupant = $this->occupant($property, $data);
        $household = $this->household($occupant, $property);
        $resident = $occupant->user;

        if ($this->option('dry-run')) {
            $owner = $resident?->email ?: $occupant->email ?: $occupant->name;
            $this->line("Would import vehicle {$data['plate_number']} for {$owner}");

            return;
        }

        VehicleTagApplication::query()->updateOrCreate(
            $this->vehicleMatch($occupant, $resident, $data),
            [
                'household_id' => $household->id,
                'occupant_id' => $occupant->id,
                'resident_id' => $resident?->id,
                'make' => $this->value($data, 'make', 'Unknown'),
                'model' => $this->value($data, 'model', 'Unknown'),
                'color' => $this->value($data, 'color', 'Unknown'),
                'application_reason' => $this->value($data, 'application_reason', 'new'),
                'other_reason' => $this->nullable($data, 'other_reason'),
                'replaced_plate_number' => $this->nullable($data, 'replaced_plate_number'),
                'state' => $this->value($data, 'state', 'pending'),
                'rejection_reason' => $this->nullable($data, 'rejection_reason'),
                'tag_number' => $this->nullable($data, 'tag_number'),
                'tag_fee_amount' => $this->nullable($data, 'tag_fee_amount'),
                'fee_received_at' => $this->nullable($data, 'fee_received_at'),
                'approved_at' => $this->nullable($data, 'approved_at'),
                'rejected_at' => $this->nullable($data, 'rejected_at'),
                'collected_at' => $this->nullable($data, 'collected_at'),
            ]
        );

        $owner = $resident?->email ?: $occupant->email ?: $occupant->name;
        $this->line("Imported vehicle {$data['plate_number']} for {$owner}");
    }

    private function vehicleMatch(Occupant $occupant, ?\App\Models\User $resident, array $data): array
    {
        $plateNumber = Str::upper($this->required($data, 'plate_number'));

        if ($resident) {
            return [
                'resident_id' => $resident->id,
                'plate_number' => $plateNumber,
            ];
        }

        return [
            'occupant_id' => $occupant->id,
            'plate_number' => $plateNumber,
        ];
    }

    private function report(int $successful, array $failed): void
    {
        $this->newLine();
        $this->info('Vehicle import report');
        $this->line('Successful: '.$successful);
        $this->line('Failed: '.count($failed));

        if ($failed !== []) {
            $this->newLine();
            $this->warn('Failed rows:');
            $this->table(
                ['Row', 'Property', 'Street', 'Occupant', 'Plate', 'Error'],
                array_map(fn (array $failure): array => [
                    $failure['row'],
                    $failure['property_number'],
                    $failure['street'],
                    $failure['occupant_name'],
                    $failure['plate_number'],
                    $failure['error'],
                ], $failed)
            );
        }
    }

    private function property(array $data): Property
    {
        $street = $this->required($data, 'street');
        $streetMatches = $this->streetMatches($street);

        $property = Property::query()
            ->whereRaw('LOWER(property_number) = ?', [Str::lower($this->required($data, 'property_number'))])
            ->whereIn('street', $streetMatches)
            ->first();

        if (! $property) {
            throw new \InvalidArgumentException("Property not found for property_number {$data['property_number']} and street {$street} (tried: ".implode(', ', $streetMatches).')');
        }

        return $property;
    }

    private function household(Occupant $occupant, Property $property): Household
    {
        $household = $occupant->household;

        if (! $household) {
            throw new \InvalidArgumentException("Occupant {$occupant->name} has no linked household");
        }

        if ($household->property_id !== $property->id) {
            throw new \InvalidArgumentException("Occupant {$occupant->name} is linked to household {$household->household_name}, not {$property->property_number} {$property->street}");
        }

        return $household;
    }

    private function occupant(Property $property, array $data): Occupant
    {
        $email = $this->nullable($data, 'occupant_email') ?: $this->nullable($data, 'resident_email');

        if ($email !== null) {
            $occupant = Occupant::query()
                ->where(function ($query) use ($property): void {
                    $query->whereHas('occupancies', fn ($occupancyQuery) => $occupancyQuery->where('property_id', $property->id))
                        ->orWhereHas('household', fn ($householdQuery) => $householdQuery->where('property_id', $property->id));
                })
                ->where(function ($query) use ($email): void {
                    $query->whereRaw('LOWER(email) = ?', [Str::lower($email)])
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->whereRaw('LOWER(email) = ?', [Str::lower($email)]));
                })
                ->first();

            if (! $occupant) {
                $occupantName = $this->nullable($data, 'occupant_name');

                if ($occupantName !== null) {
                    return $this->occupantByName($property, $occupantName);
                }

                throw new \InvalidArgumentException("Occupant not found for email {$email} at {$property->property_number} {$property->street}");
            }

            return $occupant;
        }

        return $this->occupantByName($property, $this->required($data, 'occupant_name'));
    }

    private function occupantByName(Property $property, string $occupantName): Occupant
    {
        $occupant = Occupant::query()
            ->where(function ($query) use ($property): void {
                $query->whereHas('occupancies', fn ($occupancyQuery) => $occupancyQuery->where('property_id', $property->id))
                    ->orWhereHas('household', fn ($householdQuery) => $householdQuery->where('property_id', $property->id));
            })
            ->whereRaw('LOWER(name) = ?', [Str::lower($occupantName)])
            ->first();

        if (! $occupant) {
            throw new \InvalidArgumentException("Occupant not found for name {$occupantName} at {$property->property_number} {$property->street}");
        }

        return $occupant;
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

    private function canonicalStreet(string $street): string
    {
        return [
            'Avocet' => 'Avoset Road',
            'Crake' => 'Crake Place',
            'Georgina' => 'Georgina Street',
            'Groenkloof' => 'Groenkloof Street',
            'Katberg' => 'Katberg Street',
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

    private function rows($handle, array $headers): array
    {
        $rows = [];
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;

            if ($this->blankRow($row)) {
                continue;
            }

            $rows[] = [
                'number' => $rowNumber,
                'data' => $this->row($headers, $row),
            ];
        }

        return $rows;
    }

    private function preflight(array $rows): array
    {
        $failed = [];

        foreach ($rows as $row) {
            try {
                $property = $this->property($row['data']);
                $occupant = $this->occupant($property, $row['data']);
                $this->household($occupant, $property);
                $this->required($row['data'], 'plate_number');
            } catch (\Throwable $exception) {
                $failed[] = [
                    'row' => $row['number'],
                    'property_number' => $row['data']['property_number'] ?? '',
                    'street' => $row['data']['street'] ?? '',
                    'occupant_name' => $row['data']['occupant_name'] ?? '',
                    'plate_number' => $row['data']['plate_number'] ?? '',
                    'error' => $exception->getMessage(),
                ];
            }
        }

        return $failed;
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
