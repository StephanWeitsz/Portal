<?php

namespace Packages\Queries\States\Transitions;

use Packages\Queries\Models\QueryTicket;
use Packages\Queries\States\Open;
use Spatie\ModelStates\Transition;

class ReopenQueryTicket extends Transition
{
    public function __construct(private readonly QueryTicket $ticket) {}

    public function handle(): QueryTicket
    {
        $this->ticket->state = new Open($this->ticket);
        $this->ticket->closed_at = null;
        $this->ticket->save();

        return $this->ticket;
    }
}
