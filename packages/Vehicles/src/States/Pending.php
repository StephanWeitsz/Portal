<?php

namespace Packages\Vehicles\States;

class Pending extends VehicleTagState
{
    public static string $name = 'pending';

    public function label(): string
    {
        return 'Pending';
    }
}
