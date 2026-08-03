<?php

namespace Packages\Compliance\States;

class Open extends ComplianceCaseState
{
    public static string $name = 'open';

    public function label(): string
    {
        return 'Open';
    }
}
