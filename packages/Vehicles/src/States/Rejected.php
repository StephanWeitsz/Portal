<?php

namespace Packages\Vehicles\States;

class Rejected extends VehicleTagState
{
    public static string $name = 'rejected';

    public function label(): string
    {
        return 'Rejected';
    }
}
