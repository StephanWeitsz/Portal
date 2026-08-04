<?php

namespace Packages\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Storage;
use Packages\Vehicles\Jobs\GenerateVehicleTagConfirmationPdf;
use Packages\Vehicles\Models\VehicleTagApplication;
use Packages\Vehicles\States\Approved;
use Packages\Vehicles\States\Collected;

class VehicleTagConfirmationController extends Controller
{
    use AuthorizesRequests;

    public function __invoke(VehicleTagApplication $application)
    {
        abort_unless(
            $application->state instanceof Approved || $application->state instanceof Collected,
            403,
            'Vehicle tag confirmations are only available after the application has been approved.',
        );

        $this->authorize('downloadConfirmation', $application);

        if (
            ! $application->hasConfirmation()
            || ! Storage::disk($application->confirmation_disk)->exists($application->confirmation_path)
            || blank($application->qr_code_path)
        ) {
            app(GenerateVehicleTagConfirmationPdf::class, ['applicationId' => $application->id])->handle();
            $application->refresh();
        }

        abort_unless($application->hasConfirmation(), 404);

        return Storage::disk($application->confirmation_disk)
            ->download($application->confirmation_path, 'vehicle-tag-'.$application->id.'.pdf');
    }
}
