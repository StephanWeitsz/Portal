<?php

namespace Packages\Finance\Services\Billing;

use Packages\Finance\Models\BillingStatement;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StatementPdfService
{
    public function render(BillingStatement $statement): string
    {
        $statement->loadMissing('account');
        $directory = 'billing/statements/'.$statement->period_end->format('Y/m');
        $baseName = Str::slug($statement->statement_number);
        $html = view('billing.statements.pdf', ['statement' => $statement])->render();

        if (app()->bound('dompdf.wrapper')) {
            $path = $directory.'/'.$baseName.'.pdf';
            $pdf = app('dompdf.wrapper');
            $pdf->loadHTML($html)->setPaper('a4');
            Storage::disk('public')->put($path, $pdf->output());

            return $path;
        }

        $path = $directory.'/'.$baseName.'.html';
        Storage::disk('public')->put($path, $html);

        return $path;
    }
}
