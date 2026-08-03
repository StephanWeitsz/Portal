<?php

namespace Packages\Compliance\States\Transitions;

use Packages\Compliance\Models\ComplianceCase;
use Packages\Compliance\States\Resolved;
use Spatie\ModelStates\Transition;

class ResolveComplianceCase extends Transition
{
    public function __construct(private readonly ComplianceCase $case) {}

    public function handle(): ComplianceCase
    {
        $this->case->state = new Resolved($this->case);
        $this->case->resolved_at = now();
        $this->case->save();

        return $this->case;
    }
}
