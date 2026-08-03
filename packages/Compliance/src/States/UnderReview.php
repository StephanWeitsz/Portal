<?php

namespace Packages\Compliance\States;

class UnderReview extends ComplianceCaseState
{
    public static string $name = 'under_review';

    public function label(): string
    {
        return 'Under Review';
    }
}
