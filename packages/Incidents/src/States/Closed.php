<?php

namespace Packages\Incidents\States;

class Closed extends IncidentReportState
{
    public static string $name = 'closed';

    public function label(): string
    {
        return 'Closed';
    }
}
