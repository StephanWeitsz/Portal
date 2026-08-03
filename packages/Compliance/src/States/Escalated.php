<?php

namespace Packages\Compliance\States;

class Escalated extends ComplianceCaseState
{
    public static string $name = 'escalated';

    public function label(): string
    {
        return 'Escalated';
    }
}
