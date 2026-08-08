<?php

namespace Packages\Incidents\States\Transitions;

use Packages\Incidents\Models\IncidentReport;
use Packages\Incidents\States\Investigating;
use Spatie\ModelStates\Transition;

class InvestigateIncidentReport extends Transition
{
    public function __construct(private readonly IncidentReport $incident) {}

    public function handle(): IncidentReport
    {
        $this->incident->state = new Investigating($this->incident);
        $this->incident->investigating_at = $this->incident->investigating_at ?? now();
        $this->incident->closed_at = null;
        $this->incident->save();

        return $this->incident;
    }
}
