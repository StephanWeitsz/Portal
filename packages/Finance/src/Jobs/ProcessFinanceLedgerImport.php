<?php

namespace Packages\Finance\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Packages\Finance\Models\PaymentImport;

class ProcessFinanceLedgerImport implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public PaymentImport $import)
    {
        $this->onQueue('imports');
    }

    public function handle(): void
    {
        $this->import->forceFill(['status' => 'processing', 'started_at' => now()])->save();

        try {
            $disk = Storage::disk($this->import->disk);

            if (! $disk->exists($this->import->path)) {
                $this->failImport('Unable to read ledger import file.');

                return;
            }

            $exitCode = Artisan::call('finance:ledger-import', [
                'file' => $disk->path($this->import->path),
            ]);

            $output = trim(Artisan::output());

            if ($exitCode !== 0) {
                $this->failImport($output ?: 'Ledger import command failed.');

                return;
            }

            $count = $this->importedRowCount($output);

            $this->import->forceFill([
                'status' => 'completed',
                'total_rows' => $count,
                'processed_rows' => $count,
                'matched_rows' => $count,
                'failed_rows' => 0,
                'errors' => $output === '' ? [] : [$output],
                'finished_at' => now(),
            ])->save();
        } catch (\Throwable $exception) {
            $this->failImport($exception->getMessage());
        }
    }

    private function failImport(string $message): void
    {
        $this->import->forceFill([
            'status' => 'failed',
            'errors' => [$message],
            'finished_at' => now(),
        ])->save();
    }

    private function importedRowCount(string $output): int
    {
        if (preg_match('/Imported\s+(\d+)\s+finance ledger entries\./', $output, $matches) === 1) {
            return (int) $matches[1];
        }

        return 0;
    }
}
