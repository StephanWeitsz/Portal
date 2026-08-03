<?php

namespace Packages\Vehicles\States\Transitions;

use Packages\Vehicles\Models\VehicleTagApplication;
use Packages\Vehicles\States\Approved;
use Spatie\ModelStates\Transition;

class ApproveVehicleTag extends Transition
{
    public function __construct(private readonly VehicleTagApplication $application) {}

    public function handle(): VehicleTagApplication
    {
        $this->application->state = new Approved($this->application);
        $this->application->approved_by_id = auth()->id();
        $this->application->approved_at = now();
        $this->application->rejected_by_id = null;
        $this->application->rejected_at = null;
        $this->application->rejection_reason = null;
        $this->application->save();

        return $this->application;
    }
}
