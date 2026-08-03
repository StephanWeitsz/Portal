<?php

namespace Packages\Compliance\States;

class Resolved extends ComplianceCaseState
{
    public static string $name = 'resolved';

    public function label(): string
    {
        return 'Resolved';
    }
}
