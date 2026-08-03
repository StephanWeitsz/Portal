<?php

namespace Packages\Vehicles\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Packages\Vehicles\Models\VehicleTagApplication;

class GenerateVehicleTagConfirmationPdf implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $applicationId) {}

    public function handle(): void
    {
        $application = VehicleTagApplication::query()
            ->with(['resident', 'approver'])
            ->findOrFail($this->applicationId);

        $application->forceFill([
            'qr_code_payload' => $application->qr_code_payload ?: $this->qrPayload($application),
        ])->save();

        $path = 'vehicle-tags/confirmations/'.$application->id.'.pdf';

        Storage::disk('local')->put($path, $this->minimalPdf($application));

        $application->forceFill([
            'confirmation_disk' => 'local',
            'confirmation_path' => $path,
        ])->save();
    }

    private function qrPayload(VehicleTagApplication $application): string
    {
        return route('vehicles.index', ['tag' => $application->id]);
    }

    private function minimalPdf(VehicleTagApplication $application): string
    {
        $lines = [
            'Vehicle Tag Confirmation',
            'Application: #'.$application->id,
            'Resident: '.($application->resident?->name ?? 'Unknown'),
            'Vehicle: '.$application->vehicleDescription(),
            'Plate: '.$application->plate_number,
            'Status: '.$application->state->label(),
            'Approved: '.($application->approved_at?->format('Y-m-d H:i') ?? 'Pending'),
            'QR Payload: '.$application->qr_code_payload,
        ];

        $content = 'BT /F1 14 Tf 72 760 Td';

        foreach ($lines as $index => $line) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\(', '\)'], $line);
            $content .= ($index === 0 ? '' : ' 0 -24 Td')." ({$escaped}) Tj";
        }

        $content .= ' ET';

        $objects = [
            '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj',
            '2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj',
            '3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >> endobj',
            '4 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj',
            '5 0 obj << /Length '.strlen($content).' >> stream'.'
'.$content.'
'.'endstream endobj',
        ];

        $pdf = '%PDF-1.4
';
        $offsets = [0];

        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object.'
';
        }

        $xref = strlen($pdf);
        $pdf .= 'xref
0 '.(count($objects) + 1).'
0000000000 65535 f 
';

        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf('%010d 00000 n ', $offset).'
';
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>
startxref
{$xref}
%%EOF
";
    }
}
