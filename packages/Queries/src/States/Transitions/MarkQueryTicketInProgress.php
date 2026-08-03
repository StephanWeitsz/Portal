<?php

namespace Packages\Queries\States\Transitions;

use Packages\Queries\Models\QueryTicket;
use Packages\Queries\States\InProgress;
use Spatie\ModelStates\Transition;

class MarkQueryTicketInProgress extends Transition
{
    public function __construct(private readonly QueryTicket $ticket) {}

    public function handle(): QueryTicket
    {
        $this->ticket->state = new InProgress($this->ticket);
        $this->ticket->closed_at = null;
        $this->ticket->save();

        return $this->ticket;
    }
}
