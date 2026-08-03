<?php

namespace Packages\Compliance\States\Transitions;

use Packages\Compliance\Models\ComplianceCase;
use Packages\Compliance\States\Open;
use Spatie\ModelStates\Transition;

class ReopenComplianceCase extends Transition
{
    public function __construct(private readonly ComplianceCase $case) {}

    public function handle(): ComplianceCase
    {
        $this->case->state = new Open($this->case);
        $this->case->resolved_at = null;
        $this->case->save();

        return $this->case;
    }
}
