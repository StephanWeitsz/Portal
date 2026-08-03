<?php

namespace Packages\Events\Policies;

use App\Models\User;
use Packages\Events\Models\CommunityEvent;

class CommunityEventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('events.view');
    }

    public function view(User $user, CommunityEvent $event): bool
    {
        return $user->can('events.update') || ($user->can('events.view') && $event->is_published);
    }

    public function create(User $user): bool
    {
        return $user->can('events.create');
    }

    public function update(User $user, CommunityEvent $event): bool
    {
        return $user->can('events.update');
    }

    public function delete(User $user, CommunityEvent $event): bool
    {
        return $user->can('events.delete');
    }

    public function rsvp(User $user, CommunityEvent $event): bool
    {
        return $user->can('events.view') && $event->rsvpIsOpen();
    }

    public function cancelRsvp(User $user, CommunityEvent $event): bool
    {
        return $user->can('events.view') && $event->starts_at->isFuture();
    }
}
