<?php

namespace Packages\Compliance\States\Transitions;

use Packages\Compliance\Models\ComplianceCase;
use Packages\Compliance\States\Escalated;
use Spatie\ModelStates\Transition;

class EscalateComplianceCase extends Transition
{
    public function __construct(private readonly ComplianceCase $case) {}

    public function handle(): ComplianceCase
    {
        $this->case->state = new Escalated($this->case);
        $this->case->escalated_at = now();
        $this->case->save();

        return $this->case;
    }
}
