<?php

namespace Packages\Vehicles\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Packages\Households\Models\Household;
use Packages\Occupancy\Models\Occupant;
use Packages\Properties\Models\Property;
use Packages\Vehicles\Models\VehicleTagApplication;

#[Signature('vehicles:import {file} {--dry-run}')]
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
        $count = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if ($this->blankRow($row)) {
                continue;
            }

            $data = $this->row($headers, $row);

            try {
                DB::transaction(function () use ($data, &$count): void {
                    $property = Property::query()
                        ->where('property_number', $this->required($data, 'property_number'))
                        ->where('street', $this->required($data, 'street'))
                        ->firstOrFail();
                    $household = Household::query()->where('property_id', $property->id)->firstOrFail();
                    $occupant = $this->occupant($household, $data);

                    if ($this->option('dry-run')) {
                        $email = $occupant->user?->email ?: $occupant->email;
                        $this->line("Would import vehicle {$data['plate_number']} for {$email}");
                        $count++;

                        return;
                    }

                    $resident = $occupant->user ?: $this->createResident($occupant);

                    VehicleTagApplication::query()->updateOrCreate(
                        [
                            'resident_id' => $resident->id,
                            'plate_number' => Str::upper($this->required($data, 'plate_number')),
                        ],
                        [
                            'household_id' => $household->id,
                            'occupant_id' => $occupant->id,
                            'make' => $this->required($data, 'make'),
                            'model' => $this->required($data, 'model'),
                            'color' => $this->required($data, 'color'),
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

                    $this->line("Imported vehicle {$data['plate_number']} for {$resident->email}");
                    $count++;
                });
            } catch (\Throwable $exception) {
                $this->error('Row '.($count + 2).": {$exception->getMessage()}");

                return Command::FAILURE;
            }
        }

        fclose($handle);
        $this->info(($this->option('dry-run') ? 'Validated' : 'Imported')." {$count} vehicles.");

        return Command::SUCCESS;
    }

    private function occupant(Household $household, array $data): Occupant
    {
        $email = $this->nullable($data, 'occupant_email') ?: $this->nullable($data, 'resident_email');

        if ($email !== null) {
            return Occupant::query()
                ->where('household_id', $household->id)
                ->where('email', $email)
                ->firstOrFail();
        }

        return Occupant::query()
            ->where('household_id', $household->id)
            ->where('name', $this->required($data, 'occupant_name'))
            ->firstOrFail();
    }

    private function createResident(Occupant $occupant): User
    {
        if (blank($occupant->email)) {
            throw new \InvalidArgumentException('Vehicle imports need an occupant with an email address to create the resident user.');
        }

        $user = User::query()->firstOrNew(['email' => $occupant->email]);
        $user->name = $occupant->name;
        $user->access_status = $user->access_status ?: 'approved';

        if (! $user->exists) {
            $user->password = Str::password(32);
        }

        $user->save();

        $occupant->update(['user_id' => $user->id]);

        return $user;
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
