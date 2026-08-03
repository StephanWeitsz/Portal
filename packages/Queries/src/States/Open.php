<?php

namespace Packages\Queries\States;

class Open extends QueryTicketState
{
    public static string $name = 'open';

    public function label(): string
    {
        return 'Open';
    }
}
