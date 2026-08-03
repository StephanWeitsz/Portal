<?php

namespace Packages\Compliance\States\Transitions;

use Packages\Compliance\Models\ComplianceCase;
use Packages\Compliance\States\UnderReview;
use Spatie\ModelStates\Transition;

class ReviewComplianceCase extends Transition
{
    public function __construct(private readonly ComplianceCase $case) {}

    public function handle(): ComplianceCase
    {
        $this->case->state = new UnderReview($this->case);
        $this->case->reviewed_at = now();
        $this->case->resolved_at = null;
        $this->case->save();

        return $this->case;
    }
}
