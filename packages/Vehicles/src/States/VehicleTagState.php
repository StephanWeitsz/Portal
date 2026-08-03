<?php

namespace Packages\Vehicles\States;

use Packages\Vehicles\States\Transitions\ApproveVehicleTag;
use Packages\Vehicles\States\Transitions\CollectVehicleTag;
use Packages\Vehicles\States\Transitions\RejectVehicleTag;
use Packages\Vehicles\States\Transitions\ResetVehicleTagToPending;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

abstract class VehicleTagState extends State
{
    abstract public function label(): string;

    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Pending::class)
            ->allowTransition(Pending::class, Approved::class, ApproveVehicleTag::class)
            ->allowTransition(Pending::class, Rejected::class, RejectVehicleTag::class)
            ->allowTransition(Rejected::class, Pending::class, ResetVehicleTagToPending::class)
            ->allowTransition(Approved::class, Collected::class, CollectVehicleTag::class);
    }
}
