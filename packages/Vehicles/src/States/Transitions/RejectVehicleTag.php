<?php

namespace Packages\Vehicles\States\Transitions;

use Packages\Vehicles\Models\VehicleTagApplication;
use Packages\Vehicles\States\Rejected;
use Spatie\ModelStates\Transition;

class RejectVehicleTag extends Transition
{
    public function __construct(private readonly VehicleTagApplication $application) {}

    public function handle(): VehicleTagApplication
    {
        $this->application->state = new Rejected($this->application);
        $this->application->rejected_by_id = auth()->id();
        $this->application->rejected_at = now();
        $this->application->approved_by_id = null;
        $this->application->approved_at = null;
        $this->application->save();

        return $this->application;
    }
}
