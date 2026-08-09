<?php

namespace Packages\Rules\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Packages\Rules\Models\HoaRule;

#[Signature('hoa-rules:import {file} {--dry-run}')]
#[Description('Import HOA rules from a CSV file')]
class ImportHoaRules extends Command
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
            $status = $this->value($data, 'status', HoaRule::STATUS_DRAFT);

            if (! array_key_exists($status, HoaRule::statuses())) {
                $this->error('Row '.($count + 2).": Invalid rule status '{$status}'.");

                return Command::FAILURE;
            }

            if ($this->option('dry-run')) {
                $this->line("Would import HOA rule {$data['category']} / {$data['title']}");
                $count++;

                continue;
            }

            $rule = HoaRule::query()->updateOrCreate(
                [
                    'category' => $this->required($data, 'category'),
                    'title' => $this->required($data, 'title'),
                ],
                [
                    'description' => $this->required($data, 'description'),
                    'effective_date' => $this->nullable($data, 'effective_date'),
                    'status' => $status,
                ]
            );

            $rule->recordVersion();
            $this->line("Imported HOA rule {$rule->category} / {$rule->title}");
            $count++;
        }

        fclose($handle);
        $this->info(($this->option('dry-run') ? 'Validated' : 'Imported')." {$count} HOA rules.");

        return Command::SUCCESS;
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
