<?php

namespace Packages\Vehicles\Jobs;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Packages\Vehicles\Models\VehicleTagApplication;
use Packages\Vehicles\Notifications\VehicleTagApplicationApproved;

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
        $qrPath = 'vehicle-tags/qrcodes/'.$application->id.'.svg';
        Storage::disk('local')->put($qrPath, $this->qrSvg((string) $application->qr_code_payload));

        Storage::disk('local')->put($path, $this->minimalPdf($application));

        $application->forceFill([
            'confirmation_disk' => 'local',
            'confirmation_path' => $path,
            'qr_code_path' => $qrPath,
        ])->save();

        if ($application->resident && $application->approval_notification_sent_at === null) {
            $application->resident->notify(new VehicleTagApplicationApproved($application->refresh()));

            $application->forceFill([
                'approval_notification_sent_at' => now(),
            ])->save();
        }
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
            'Reason: '.$application->reasonLabel(),
            'Status: '.$application->state->label(),
            'Approved: '.($application->approved_at?->format('Y-m-d H:i') ?? 'Pending'),
        ];

        $content = 'BT /F1 14 Tf 72 760 Td';

        foreach ($lines as $index => $line) {
            $escaped = $this->escapePdfText($line);
            $content .= ($index === 0 ? '' : ' 0 -24 Td')." ({$escaped}) Tj";
        }

        $content .= ' ET';
        $content .= $this->qrPdfCommands((string) $application->qr_code_payload, 360, 560, 150);
        $content .= ' BT /F1 10 Tf 360 540 Td (Scan to verify vehicle tag) Tj ET';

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

    private function qrPdfCommands(string $payload, float $x, float $y, float $size): string
    {
        $matrix = Encoder::encode($payload, ErrorCorrectionLevel::M(), 'UTF-8', prefixEci: false)->getMatrix();
        $quietZone = 4;
        $moduleSize = $size / ($matrix->getWidth() + ($quietZone * 2));
        $commands = sprintf(
            ' q 1 1 1 rg %.3F %.3F %.3F %.3F re f 0 0 0 rg',
            $x,
            $y,
            $size,
            $size,
        );

        for ($row = 0; $row < $matrix->getHeight(); $row++) {
            for ($column = 0; $column < $matrix->getWidth(); $column++) {
                if ($matrix->get($column, $row) !== 1) {
                    continue;
                }

                $moduleX = $x + (($column + $quietZone) * $moduleSize);
                $moduleY = $y + $size - (($row + $quietZone + 1) * $moduleSize);

                $commands .= sprintf(' %.3F %.3F %.3F %.3F re f', $moduleX, $moduleY, $moduleSize, $moduleSize);
            }
        }

        return $commands.' Q';
    }

    private function escapePdfText(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\(', '\)'], $text);
    }

    private function qrSvg(string $payload): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(256, 4),
            new SvgImageBackEnd,
        );

        return (new Writer($renderer))->writeString($payload, 'UTF-8', ErrorCorrectionLevel::M());
    }
}
