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

#[Signature('occupancy:import {file} {--dry-run}')]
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
        $count = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if ($this->blankRow($row)) {
                continue;
            }

            $data = $this->row($headers, $row);

            try {
                DB::transaction(function () use ($data, &$count): void {
                    $property = $this->property($data);

                    if ($this->option('dry-run')) {
                        $this->line("Would import occupancy for {$data['occupant_name']} at {$property->property_number} {$property->street}");
                        $count++;

                        return;
                    }

                    $household = $this->household($property, $data);
                    $user = $this->user($data);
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
                    $count++;
                });
            } catch (\Throwable $exception) {
                $this->error('Row '.($count + 2).": {$exception->getMessage()}");

                return Command::FAILURE;
            }
        }

        fclose($handle);
        $this->info(($this->option('dry-run') ? 'Validated' : 'Imported')." {$count} occupancy records.");

        return Command::SUCCESS;
    }

    private function property(array $data): Property
    {
        return Property::query()
            ->where('property_number', $this->required($data, 'property_number'))
            ->where('street', $this->required($data, 'street'))
            ->firstOrFail();
    }

    private function household(Property $property, array $data): Household
    {
        return Household::query()->firstOrCreate(
            [
                'property_id' => $property->id,
                'household_name' => $this->value($data, 'household_name', "{$property->property_number} {$property->street} Household"),
            ],
            ['payment_status' => 'current']
        );
    }

    private function user(array $data): ?User
    {
        $email = $this->nullable($data, 'user_email') ?: $this->nullable($data, 'occupant_email');

        if ($email === null) {
            return null;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->name = $this->required($data, 'occupant_name');
        $user->access_status = $user->access_status ?: 'approved';

        if (! $user->exists) {
            $user->password = Str::password(32);
        }

        $user->save();

        return $user;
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
        return array_map(fn (string $header): string => Str::snake(trim($header)), fgetcsv($handle) ?: []);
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
