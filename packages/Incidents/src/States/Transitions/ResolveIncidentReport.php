<?php

namespace Packages\Incidents\States\Transitions;

use Packages\Incidents\Models\IncidentReport;
use Packages\Incidents\States\Resolved;
use Spatie\ModelStates\Transition;

class ResolveIncidentReport extends Transition
{
    public function __construct(private readonly IncidentReport $incident) {}

    public function handle(): IncidentReport
    {
        $this->incident->state = new Resolved($this->incident);
        $this->incident->resolved_at = $this->incident->resolved_at ?? now();
        $this->incident->closed_at = null;
        $this->incident->save();

        return $this->incident;
    }
}
