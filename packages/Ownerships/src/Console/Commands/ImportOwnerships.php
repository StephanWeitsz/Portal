<?php

namespace Packages\Ownerships\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Packages\Ownerships\Models\Ownership;
use Packages\Properties\Models\Property;

#[Signature('ownerships:import {file} {--dry-run}')]
#[Description('Import owners and property ownership records from a CSV file')]
class ImportOwnerships extends Command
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
                    $street = $this->required($data, 'street');

                    $property = Property::query()
                        ->whereRaw('LOWER(property_number) = ?', [Str::lower($this->required($data, 'property_number'))])
                        ->whereIn('street', $this->streetMatches($street))
                        ->firstOrFail();

                    if ($this->option('dry-run')) {
                        $this->line("Would import owner {$data['owner_name']} for {$property->property_number} {$property->street}");
                        $count++;

                        return;
                    }

                    $owner = User::query()->firstOrNew(['email' => $this->required($data, 'owner_email')]);
                    $owner->name = $this->required($data, 'owner_name');
                    $owner->access_status = $owner->access_status ?: 'approved';

                    if (! $owner->exists) {
                        $owner->password = Str::password(32);
                    }

                    $owner->save();

                    Ownership::query()->updateOrCreate(
                        [
                            'owner_id' => $owner->id,
                            'property_id' => $property->id,
                            'start_date' => $this->value($data, 'start_date', today()->toDateString()),
                        ],
                        [
                            'end_date' => $this->nullable($data, 'end_date'),
                            'ownership_percentage' => $this->value($data, 'ownership_percentage', '100'),
                        ]
                    );

                    $this->line("Imported owner {$owner->name} for {$property->property_number} {$property->street}");
                    $count++;
                });
            } catch (\Throwable $exception) {
                $this->error('Row '.($count + 2).": {$exception->getMessage()}");

                return Command::FAILURE;
            }
        }

        fclose($handle);
        $this->info(($this->option('dry-run') ? 'Validated' : 'Imported')." {$count} ownership records.");

        return Command::SUCCESS;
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
