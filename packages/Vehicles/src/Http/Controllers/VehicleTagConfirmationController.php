<?php

namespace Packages\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Packages\Vehicles\Models\VehicleTagApplication;

class VehicleTagConfirmationController extends Controller
{
    public function __invoke(VehicleTagApplication $application)
    {
        $this->authorize('downloadConfirmation', $application);

        abort_unless($application->hasConfirmation(), 404);

        return Storage::disk($application->confirmation_disk)
            ->download($application->confirmation_path, 'vehicle-tag-'.$application->id.'.pdf');
    }
}
