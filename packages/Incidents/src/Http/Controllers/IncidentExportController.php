<?php

namespace Packages\Incidents\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Packages\Incidents\Models\IncidentReport;

class IncidentExportController extends Controller
{
    public function __invoke(Request $request)
    {
        Gate::authorize('export', IncidentReport::class);

        $fileName = 'incident-register-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Reference', 'Reported at', 'Occurred at', 'Category', 'Severity', 'Source', 'State',
                'Title', 'Location', 'Property', 'Reported by', 'Reporter contact', 'Assigned to', 'Actions taken', 'Resolution',
            ]);

            IncidentReport::query()
                ->with(['reportedBy', 'assignee', 'property'])
                ->orderByDesc('reported_at')
                ->chunk(200, function ($incidents) use ($handle): void {
                    foreach ($incidents as $incident) {
                        fputcsv($handle, [
                            $incident->reference_number,
                            $incident->reported_at?->toDateTimeString(),
                            $incident->occurred_at?->toDateTimeString(),
                            $incident->categoryLabel(),
                            $incident->severityLabel(),
                            $incident->sourceLabel(),
                            $incident->state->label(),
                            $incident->title,
                            $incident->location,
                            $incident->property?->property_number,
                            $incident->reporterDisplayName(),
                            $incident->reporter_contact,
                            $incident->assignee?->name,
                            $incident->actions_taken,
                            $incident->resolution,
                        ]);
                    }
                });

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv']);
    }
}
