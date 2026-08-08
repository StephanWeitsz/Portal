<?php

namespace Packages\Incidents\States\Transitions;

use Packages\Incidents\Models\IncidentReport;
use Packages\Incidents\States\Closed;
use Spatie\ModelStates\Transition;

class CloseIncidentReport extends Transition
{
    public function __construct(private readonly IncidentReport $incident) {}

    public function handle(): IncidentReport
    {
        $this->incident->state = new Closed($this->incident);
        $this->incident->closed_at = now();
        $this->incident->save();

        return $this->incident;
    }
}
