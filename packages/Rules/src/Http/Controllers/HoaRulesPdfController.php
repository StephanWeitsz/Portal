<?php

namespace Packages\Rules\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Response;
use Packages\Rules\Models\HoaRule;
use Packages\Rules\Services\HoaRulesPdfGenerator;

class HoaRulesPdfController extends Controller
{
    use AuthorizesRequests;

    public function __invoke(HoaRulesPdfGenerator $pdfGenerator): Response
    {
        $this->authorize('print', HoaRule::class);

        $rules = HoaRule::query()
            ->where('status', HoaRule::STATUS_ACTIVE)
            ->orderBy('category')
            ->orderBy('title')
            ->get();

        activity('rules')
            ->causedBy(auth()->user())
            ->withProperties(['rules_count' => $rules->count()])
            ->log('hoa rules pdf generated');

        return response($pdfGenerator->generate($rules), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="hoa-rules.pdf"',
        ]);
    }
}
