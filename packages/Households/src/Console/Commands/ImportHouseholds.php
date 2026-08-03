<?php

namespace Packages\Households\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Packages\Households\Models\Household;

#[Signature('households:import {file} {--fresh}')]
#[Description('Import households from a CSV file')]
class ImportHouseholds extends Command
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
            if (! $this->confirm('This will delete ALL households. Continue?')) {
                return Command::SUCCESS;
            }
            $this->warn('Clearing households table...');
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            Household::truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            $this->info('Households table cleared.');
        }

        fgetcsv($handle);

        $count = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $this->line("Importing {$row[0]} {$row[1]}");
            Household::updateOrCreate(
                [
                    'property_id' => trim($row[0]),
                    'household_name' => trim($row[1]),
                ],
                [
                    'payment_status' => trim($row[2] ?? ''),
                ]
            );
            $count++;
        }
        fclose($handle);
        $this->info("Imported {$count} households.");

        return Command::SUCCESS;
    }
}
