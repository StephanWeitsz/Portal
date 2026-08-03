<?php

namespace Packages\Events\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Packages\Events\Models\CommunityEvent;

class CalendarFeedController extends Controller
{
    use AuthorizesRequests;
    public function __invoke(Request $request): JsonResponse
    {
        $this->authorize('viewAny', CommunityEvent::class);

        $query = CommunityEvent::query()
            ->published()
            ->withCount(['rsvps as confirmed_attendee_count' => fn ($query) => $query->confirmed()]);

        if ($request->filled('start')) {
            $query->where('starts_at', '>=', $request->date('start'));
        }

        if ($request->filled('end')) {
            $query->where('starts_at', '<=', $request->date('end'));
        }

        return response()->json($query->orderBy('starts_at')->get()->map->toCalendarEvent()->values());
    }
}
