<?php

namespace Packages\Incidents\States;

use Packages\Incidents\States\Transitions\CloseIncidentReport;
use Packages\Incidents\States\Transitions\InvestigateIncidentReport;
use Packages\Incidents\States\Transitions\ReopenIncidentReport;
use Packages\Incidents\States\Transitions\ResolveIncidentReport;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

abstract class IncidentReportState extends State
{
    abstract public function label(): string;

    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Reported::class)
            ->allowTransition(Reported::class, Investigating::class, InvestigateIncidentReport::class)
            ->allowTransition(Reported::class, Resolved::class, ResolveIncidentReport::class)
            ->allowTransition(Reported::class, Closed::class, CloseIncidentReport::class)
            ->allowTransition(Investigating::class, Resolved::class, ResolveIncidentReport::class)
            ->allowTransition(Investigating::class, Closed::class, CloseIncidentReport::class)
            ->allowTransition(Resolved::class, Closed::class, CloseIncidentReport::class)
            ->allowTransition(Resolved::class, Investigating::class, InvestigateIncidentReport::class)
            ->allowTransition(Closed::class, Reported::class, ReopenIncidentReport::class);
    }
}
