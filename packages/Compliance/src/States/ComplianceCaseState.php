<?php

namespace Packages\Compliance\States;

use Packages\Compliance\States\Transitions\EscalateComplianceCase;
use Packages\Compliance\States\Transitions\ResolveComplianceCase;
use Packages\Compliance\States\Transitions\ReviewComplianceCase;
use Packages\Compliance\States\Transitions\ReopenComplianceCase;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

abstract class ComplianceCaseState extends State
{
    abstract public function label(): string;

    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Open::class)
            ->allowTransition(Open::class, UnderReview::class, ReviewComplianceCase::class)
            ->allowTransition(Open::class, Escalated::class, EscalateComplianceCase::class)
            ->allowTransition(Open::class, Resolved::class, ResolveComplianceCase::class)
            ->allowTransition(UnderReview::class, Resolved::class, ResolveComplianceCase::class)
            ->allowTransition(UnderReview::class, Escalated::class, EscalateComplianceCase::class)
            ->allowTransition(Escalated::class, UnderReview::class, ReviewComplianceCase::class)
            ->allowTransition(Escalated::class, Resolved::class, ResolveComplianceCase::class)
            ->allowTransition(Resolved::class, Open::class, ReopenComplianceCase::class);
    }
}
