<?php

namespace Packages\Queries\States;

class Closed extends QueryTicketState
{
    public static string $name = 'closed';

    public function label(): string
    {
        return 'Closed';
    }
}
