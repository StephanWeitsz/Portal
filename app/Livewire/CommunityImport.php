<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class CommunityImport extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $type;

    public $file;

    public bool $dryRun = false;

    public string $output = '';

    public ?bool $successful = null;

    private const IMPORTS = [
        'rules' => [
            'label' => 'HOA rules',
            'command' => 'hoa-rules:import',
            'headers' => ['category', 'title', 'description'],
            'help' => 'Optional columns: effective_date (YYYY-MM-DD) and status (draft, approved or discard). Status defaults to draft. Existing rules match by category and title. Each import records a version. The whole file is checked before changes are saved.',
        ],
        'properties' => [
            'label' => 'properties',
            'command' => 'properties:import',
            'headers' => ['property_number', 'street', 'section', 'status'],
            'help' => 'Columns must appear in the order shown. Use active for the status of an active property.',
        ],
        'households' => [
            'label' => 'households',
            'command' => 'households:import',
            'headers' => ['property_id', 'household_name', 'payment_status'],
            'help' => 'Use existing property IDs. Columns must appear in the order shown.',
        ],
        'residents' => [
            'label' => 'residents',
            'command' => 'occupancy:import',
            'headers' => ['property_number', 'street', 'occupant_name'],
            'help' => 'Properties and households must already exist. Optional columns include household_name, occupant_email, phone, status, start_date and end_date.',
        ],
        'vehicles' => [
            'label' => 'vehicles',
            'command' => 'vehicles:import',
            'headers' => ['property_number', 'street', 'plate_number'],
            'help' => 'Add occupant_name or occupant_email to identify an existing resident with a linked household. Optional columns include make, model, color, state and tag_number.',
        ],
    ];

    public function mount(string $type): void
    {
        $this->authorizeImport();
        abort_unless(isset(self::IMPORTS[$type]), 404);
        $this->type = $type;
        $this->authorizeImport();
    }

    public function runImport(): void
    {
        $this->authorizeImport();
        $this->output = '';
        $this->successful = null;
        $this->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);

        $definition = self::IMPORTS[$this->type];
        $path = $this->file->getRealPath();
        $handle = fopen($path, 'r');
        $headers = $handle ? fgetcsv($handle) : false;
        if ($handle) {
            fclose($handle);
        }
        $headers = array_map(fn ($header) => Str::snake(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $header))), $headers ?: []);

        if (array_diff($definition['headers'], $headers) !== [] ||
            (in_array($this->type, ['properties', 'households'], true) && array_slice($headers, 0, count($definition['headers'])) !== $definition['headers'])) {
            $this->addError('file', 'The CSV must include these columns'.(in_array($this->type, ['properties', 'households'], true) ? ' in this order' : '').': '.implode(', ', $definition['headers']).'.');

            return;
        }

        $arguments = ['file' => $path, '--no-interaction' => true];
        if (in_array($this->type, ['residents', 'vehicles', 'rules'], true)) {
            $arguments['--dry-run'] = $this->dryRun;
        }

        try {
            $exitCode = Artisan::call($definition['command'], $arguments);
            $this->output = trim(Artisan::output());
            $this->successful = $exitCode === 0;
            if ($this->successful && $this->type === 'rules' && ! $this->dryRun) {
                $this->dispatch('hoa-rules-imported');
            }
            $this->reset('file');
        } catch (\Throwable $exception) {
            report($exception);
            $this->successful = false;
            $this->output = $this->type === 'rules'
                ? 'Import stopped unexpectedly. No rule changes were saved. Check the CSV and try again, or contact an administrator.'
                : 'Import stopped unexpectedly. Some rows may already have been imported. Check the CSV and try again, or contact an administrator.';
        }
    }

    private function authorizeImport(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['super-admin', 'hoa-admin', 'managing-agent']), 403);
        if (isset($this->type) && $this->type === 'rules') {
            abort_unless(auth()->user()->can('rules.create') && auth()->user()->can('rules.update') && auth()->user()->can('rules.approve'), 403);
        }
    }

    public function render()
    {
        $this->authorizeImport();

        return view('livewire.community-import', ['definition' => self::IMPORTS[$this->type]]);
    }
}
