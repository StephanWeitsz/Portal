<?php

namespace Packages\Queries\States;

class Waiting extends QueryTicketState
{
    public static string $name = 'waiting';

    public function label(): string
    {
        return 'Waiting';
    }
}
