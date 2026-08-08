<?php

namespace Packages\Incidents\States\Transitions;

use Packages\Incidents\Models\IncidentReport;
use Packages\Incidents\States\Reported;
use Spatie\ModelStates\Transition;

class ReopenIncidentReport extends Transition
{
    public function __construct(private readonly IncidentReport $incident) {}

    public function handle(): IncidentReport
    {
        $this->incident->state = new Reported($this->incident);
        $this->incident->closed_at = null;
        $this->incident->save();

        return $this->incident;
    }
}
