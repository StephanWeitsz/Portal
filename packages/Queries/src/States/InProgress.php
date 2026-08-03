<?php

namespace Packages\Queries\States;

class InProgress extends QueryTicketState
{
    public static string $name = 'in_progress';

    public function label(): string
    {
        return 'In Progress';
    }
}
