<?php

namespace Packages\Vehicles\States\Transitions;

use Packages\Vehicles\Models\VehicleTagApplication;
use Packages\Vehicles\States\Pending;
use Spatie\ModelStates\Transition;

class ResetVehicleTagToPending extends Transition
{
    public function __construct(private readonly VehicleTagApplication $application) {}

    public function handle(): VehicleTagApplication
    {
        $this->application->state = new Pending($this->application);
        $this->application->rejected_by_id = null;
        $this->application->rejected_at = null;
        $this->application->rejection_reason = null;
        $this->application->save();

        return $this->application;
    }
}
