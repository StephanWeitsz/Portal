<?php

namespace Packages\Events\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Response;
use Packages\Events\Models\CommunityEvent;

class CalendarIcsController extends Controller
{
    use AuthorizesRequests;

    public function __invoke(): Response
    {
        $this->authorize('viewAny', CommunityEvent::class);

        $events = CommunityEvent::query()
            ->published()
            ->orderBy('starts_at')
            ->get();

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//VRP HOA Portal//Events//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:VRP HOA Events',
        ];

        foreach ($events as $event) {
            $lines = array_merge($lines, $this->eventLines($event));
        }

        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="vrp-hoa-events.ics"',
        ]);
    }

    private function eventLines(CommunityEvent $event): array
    {
        $startsAt = $event->starts_at;
        $endsAt = $event->ends_at ?? $event->starts_at?->copy()->addHour();

        $lines = [
            'BEGIN:VEVENT',
            'UID:community-event-'.$event->id.'@'.parse_url(config('app.url'), PHP_URL_HOST),
            'DTSTAMP:'.$this->dateTime(now()),
            'SUMMARY:'.$this->escape($event->title),
            'DESCRIPTION:'.$this->escape((string) $event->description),
            'LOCATION:'.$this->escape((string) $event->location),
            'URL:'.route('events.index', ['event' => $event->id]),
        ];

        if ($event->all_day) {
            $lines[] = 'DTSTART;VALUE=DATE:'.$startsAt->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:'.$endsAt->copy()->addDay()->format('Ymd');
        } else {
            $lines[] = 'DTSTART:'.$this->dateTime($startsAt);
            $lines[] = 'DTEND:'.$this->dateTime($endsAt);
        }

        $lines[] = 'END:VEVENT';

        return $lines;
    }

    private function dateTime($date): string
    {
        return $date->copy()->utc()->format('Ymd\THis\Z');
    }

    private function escape(string $value): string
    {
        return str_replace(
            ["\\", "\r\n", "\n", ',', ';'],
            ["\\\\", "\\n", "\\n", "\\,", "\\;"],
            $value,
        );
    }
}
