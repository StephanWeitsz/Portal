<?php

namespace Packages\Vehicles\States;

class Collected extends VehicleTagState
{
    public static string $name = 'collected';

    public function label(): string
    {
        return 'Collected';
    }
}
