<?php

namespace Packages\Events\Jobs;

use Packages\Core\Jobs\ModuleJob;
use Illuminate\Support\Facades\Notification;
use Packages\Events\Models\CommunityEventReminder;
use Packages\Events\Models\CommunityEventRsvp;
use Packages\Events\Notifications\CommunityEventReminderDue;

class SendEventReminders extends ModuleJob
{
    public function __construct()
    {
        $this->onQueue('events');
    }

    public function handle(): void
    {
        CommunityEventReminder::query()
            ->due()
            ->with(['event.rsvps.resident'])
            ->whereHas('event', fn ($query) => $query->where('is_published', true)->where('starts_at', '>', now()))
            ->each(function (CommunityEventReminder $reminder): void {
                $residents = $reminder->event->rsvps
                    ->where('status', CommunityEventRsvp::STATUS_CONFIRMED)
                    ->pluck('resident')
                    ->filter();

                Notification::send($residents, new CommunityEventReminderDue($reminder->event, $reminder->minutes_before));

                $reminder->forceFill(['sent_at' => now()])->save();
            });
    }
}
