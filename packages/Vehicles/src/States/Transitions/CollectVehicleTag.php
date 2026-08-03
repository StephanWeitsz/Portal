<?php

namespace Packages\Vehicles\States\Transitions;

use Packages\Vehicles\Models\VehicleTagApplication;
use Packages\Vehicles\States\Collected;
use Spatie\ModelStates\Transition;

class CollectVehicleTag extends Transition
{
    public function __construct(private readonly VehicleTagApplication $application) {}

    public function handle(): VehicleTagApplication
    {
        $this->application->state = new Collected($this->application);
        $this->application->collected_by_id = auth()->id();
        $this->application->collected_at = now();
        $this->application->save();

        return $this->application;
    }
}
