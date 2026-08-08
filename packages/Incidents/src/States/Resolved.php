<?php

namespace Packages\Incidents\States;

class Resolved extends IncidentReportState
{
    public static string $name = 'resolved';

    public function label(): string
    {
        return 'Resolved';
    }
}
