<?php

namespace Packages\Incidents\States;

class Reported extends IncidentReportState
{
    public static string $name = 'reported';

    public function label(): string
    {
        return 'Reported';
    }
}
