<?php

namespace Packages\Queries\Policies;

use App\Models\User;
use Packages\Queries\Models\QueryTicket;
use Packages\Queries\States\Closed;

class QueryTicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('queries.view');
    }

    public function view(User $user, QueryTicket $ticket): bool
    {
        return $user->can('queries.update') || $user->id === $ticket->resident_id;
    }

    public function create(User $user): bool
    {
        return $user->can('queries.create');
    }

    public function update(User $user, QueryTicket $ticket): bool
    {
        if ($ticket->state instanceof Closed) {
            return $user->can('queries.close');
        }

        return $user->can('queries.update') || $user->id === $ticket->resident_id;
    }

    public function assign(User $user, QueryTicket $ticket): bool
    {
        return $user->can('queries.assign');
    }

    public function close(User $user, QueryTicket $ticket): bool
    {
        return $user->can('queries.close');
    }

    public function delete(User $user, QueryTicket $ticket): bool
    {
        return $user->can('queries.delete');
    }
}
