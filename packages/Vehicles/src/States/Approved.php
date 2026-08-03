<?php

namespace Packages\Vehicles\States;

class Approved extends VehicleTagState
{
    public static string $name = 'approved';

    public function label(): string
    {
        return 'Approved';
    }
}
