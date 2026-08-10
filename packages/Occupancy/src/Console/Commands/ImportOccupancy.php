<?php

namespace Packages\Occupancy\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupancy;
use Packages\Occupancy\Models\Occupant;
use Packages\Properties\Models\Property;

#[Signature('occupancy:import {file} {--dry-run} {--fresh}')]
#[Description('Import occupants and occupancy records from a CSV file')]
class ImportOccupancy extends Command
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
                    $this->warn('Occupancy import preflight failed. No records were cleared.');
                    $this->report(0, $failed);

                    return Command::FAILURE;
                }

                $this->warn('Occupancy import preflight found rows that will be skipped.');
                $this->report(0, $failed);

                if (! $this->confirm('Clear existing occupancy and occupant records, then import the rows that pass validation?')) {
                    return Command::SUCCESS;
                }
            }
        }

        if ($this->option('fresh')) {
            if ($this->option('dry-run')) {
                $this->warn('Dry run: would clear ALL occupancy and occupant records.');
            } else {
                if ($failed === [] && ! $this->confirm('This will delete ALL occupancy and occupant records. Continue?')) {
                    return Command::SUCCESS;
                }

                $this->warn('Clearing occupancy and occupant tables...');
                DB::statement('SET FOREIGN_KEY_CHECKS=0');
                Occupancy::truncate();
                Occupant::truncate();
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
                $this->info('Occupancy and occupant tables cleared.');
            }
        }

        $successful = 0;
        $failed = [];

        foreach ($rows as $row) {
            try {
                DB::transaction(function () use ($row, &$successful): void {
                    $this->importOccupancy($row['data']);
                    $successful++;
                });
            } catch (\Throwable $exception) {
                $failed[] = [
                    'row' => $row['number'],
                    'property_number' => $row['data']['property_number'] ?? '',
                    'street' => $row['data']['street'] ?? '',
                    'occupant_name' => $row['data']['occupant_name'] ?? '',
                    'error' => $exception->getMessage(),
                ];

                $this->warn("Skipped row {$row['number']}: {$exception->getMessage()}");
            }
        }

        $this->report($successful, $failed);

        return $failed === [] ? Command::SUCCESS : Command::FAILURE;
    }

    private function importOccupancy(array $data): void
    {
        $property = $this->property($data);
        $household = $this->household($property, $data);
        $user = $this->user($data);

        if ($this->option('dry-run')) {
            $this->line("Would import occupancy for {$data['occupant_name']} at {$property->property_number} {$property->street}");

            return;
        }

        $occupant = $this->occupant($household, $user, $data);

        Occupancy::query()->updateOrCreate(
            [
                'occupant_id' => $occupant->id,
                'property_id' => $property->id,
                'start_date' => $this->value($data, 'start_date', today()->toDateString()),
            ],
            [
                'resident_id' => $user?->id,
                'end_date' => $this->nullable($data, 'end_date'),
                'status' => $this->value($data, 'status', 'resident'),
            ]
        );

        $this->line("Imported occupancy for {$occupant->name} at {$property->property_number} {$property->street}");
    }

    private function report(int $successful, array $failed): void
    {
        $this->newLine();
        $this->info('Occupancy import report');
        $this->line('Successful: '.$successful);
        $this->line('Failed: '.count($failed));

        if ($failed !== []) {
            $this->newLine();
            $this->warn('Failed rows:');
            $this->table(
                ['Row', 'Property', 'Street', 'Occupant', 'Error'],
                array_map(fn (array $failure): array => [
                    $failure['row'],
                    $failure['property_number'],
                    $failure['street'],
                    $failure['occupant_name'],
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

    private function household(Property $property, array $data): Household
    {
        $households = Household::query()->where('property_id', $property->id)->get();

        if ($households->isEmpty()) {
            throw new \InvalidArgumentException("Household not found for {$property->property_number} {$property->street}");
        }

        if ($households->count() > 1) {
            throw new \InvalidArgumentException("Multiple households found for {$property->property_number} {$property->street}; resolve before importing occupancy");
        }

        return $households->first();
    }

    private function user(array $data): ?User
    {
        $email = $this->nullable($data, 'user_email') ?: $this->nullable($data, 'occupant_email');

        if ($email === null) {
            return null;
        }

        return User::query()->whereRaw('LOWER(email) = ?', [Str::lower($email)])->first();
    }

    private function occupant(Household $household, ?User $user, array $data): Occupant
    {
        $match = $user
            ? ['user_id' => $user->id]
            : [
                'household_id' => $household->id,
                'name' => $this->required($data, 'occupant_name'),
                'email' => $this->nullable($data, 'occupant_email'),
            ];

        return Occupant::query()->updateOrCreate($match, [
            'household_id' => $household->id,
            'user_id' => $user?->id,
            'name' => $this->required($data, 'occupant_name'),
            'email' => $this->nullable($data, 'occupant_email'),
            'phone' => $this->nullable($data, 'phone'),
            'id_number' => $this->nullable($data, 'id_number'),
            'relationship' => $this->nullable($data, 'relationship'),
            'notes' => $this->nullable($data, 'notes'),
        ]);
    }

    private function headers($handle): array
    {
        return array_map(fn (string $header): string => Str::snake(trim($this->stripBom($header))), fgetcsv($handle) ?: []);
    }

    private function stripBom(string $value): string
    {
        return preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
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
                $this->household($property, $row['data']);
                $this->required($row['data'], 'occupant_name');
            } catch (\Throwable $exception) {
                $failed[] = [
                    'row' => $row['number'],
                    'property_number' => $row['data']['property_number'] ?? '',
                    'street' => $row['data']['street'] ?? '',
                    'occupant_name' => $row['data']['occupant_name'] ?? '',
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
