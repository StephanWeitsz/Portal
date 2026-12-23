<?php

namespace Packages\Rules\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Packages\Rules\Models\HoaRule;

#[Signature('hoa-rules:import {file} {--dry-run}')]
#[Description('Import HOA rules from a CSV file')]
class ImportHoaRules extends Command
{
    public function handle(): int
    {
        $file = $this->argument('file');
        if (! is_file($file) || ! is_readable($file)) {
            $this->error("File not found or unreadable: {$file}");

            return Command::FAILURE;
        }

        $handle = fopen($file, 'r');
        if (! $handle) {
            $this->error('Unable to open file.');

            return Command::FAILURE;
        }

        $rows = [];
        try {
            $headers = array_map(
                fn ($header): string => Str::snake(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $header))),
                fgetcsv($handle, escape: '') ?: [],
            );
            if (array_diff(['category', 'title', 'description'], $headers) !== [] || count(array_unique($headers)) !== count($headers)) {
                $this->error('CSV requires unique column headers including: category, title, description.');

                return Command::FAILURE;
            }

            $rowNumber = 1;
            while (($row = fgetcsv($handle, escape: '')) !== false) {
                $rowNumber++;
                if (implode('', array_map(fn ($value) => trim((string) $value), $row)) === '') {
                    continue;
                }
                if (count($row) > count($headers)) {
                    $this->error("Row {$rowNumber}: More values than column headers. Quote descriptions containing commas.");

                    return Command::FAILURE;
                }
                $data = array_map(fn ($value) => trim((string) $value), array_combine($headers, array_pad($row, count($headers), '')));
                $data['status'] = ($data['status'] ?? '') ?: HoaRule::STATUS_DRAFT;
                $data['effective_date'] = ($data['effective_date'] ?? '') ?: null;
                $validator = Validator::make($data, [
                    'category' => ['required', 'string', 'max:120'],
                    'title' => ['required', 'string', 'max:180'],
                    'description' => ['required', 'string', 'max:6000'],
                    'effective_date' => ['nullable', 'date_format:Y-m-d'],
                    'status' => ['required', Rule::in(array_keys(HoaRule::statuses()))],
                ]);
                if ($validator->fails()) {
                    $this->error("Row {$rowNumber}: ".implode(' ', $validator->errors()->all()));

                    return Command::FAILURE;
                }
                $rows[] = $validator->validated();
            }
        } finally {
            fclose($handle);
        }

        if ($this->option('dry-run')) {
            foreach ($rows as $data) {
                $this->line("Would import HOA rule {$data['category']} / {$data['title']}");
            }
            $this->info('Validated '.count($rows).' HOA rules. No changes saved.');

            return Command::SUCCESS;
        }

        DB::transaction(function () use ($rows): void {
            foreach ($rows as $data) {
                $rule = HoaRule::query()->firstOrNew([
                    'category' => $data['category'],
                    'title' => $data['title'],
                ]);
                $rule->fill($data);
                $rule->updated_by_id = auth()->id();
                if (! $rule->exists) {
                    $rule->created_by_id = auth()->id();
                }
                $rule->save();
                $rule->recordVersion(auth()->user());
            }
        });
        $this->info('Imported '.count($rows).' HOA rules.');

        return Command::SUCCESS;
    }
}
