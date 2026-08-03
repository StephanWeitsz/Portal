<?php

namespace Packages\Queries\States\Transitions;

use Packages\Queries\Models\QueryTicket;
use Packages\Queries\States\Closed;
use Spatie\ModelStates\Transition;

class CloseQueryTicket extends Transition
{
    public function __construct(private readonly QueryTicket $ticket) {}

    public function handle(): QueryTicket
    {
        $this->ticket->state = new Closed($this->ticket);
        $this->ticket->closed_at = now();
        $this->ticket->save();

        return $this->ticket;
    }
}
