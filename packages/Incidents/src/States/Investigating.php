<?php

namespace Packages\Incidents\States;

class Investigating extends IncidentReportState
{
    public static string $name = 'investigating';

    public function label(): string
    {
        return 'Investigating';
    }
}
