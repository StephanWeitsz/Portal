<?php

namespace Packages\Properties\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Packages\Properties\Models\Property;

#[Signature('properties:import {file} {--fresh}')]
#[Description('Import properties from a CSV file')]
class ImportProperties extends Command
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

        if ($this->option('fresh')) {
            if (! $this->confirm('This will delete ALL properties. Continue?')) {
                return Command::SUCCESS;
            }
            $this->warn('Clearing properties table...');
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            Property::truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            $this->info('Properties table cleared.');
        }

        fgetcsv($handle);

        $count = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $this->line("Importing {$row[0]} {$row[1]}");
            Property::updateOrCreate(
                [
                    'property_number' => trim($row[0]),
                    'street' => trim($row[1]),
                ],
                [
                    'section' => trim($row[2] ?? ''),
                    'status' => trim($row[3] ?? 'active'),
                ]
            );
            $count++;
        }
        fclose($handle);
        $this->info("Imported {$count} properties.");

        return Command::SUCCESS;
    }
}
