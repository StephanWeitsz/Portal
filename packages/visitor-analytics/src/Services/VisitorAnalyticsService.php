<?php

namespace Universal\VisitorAnalytics\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Universal\VisitorAnalytics\Models\PageVisit;
use Universal\VisitorAnalytics\Models\VisitorSession;

class VisitorAnalyticsService
{
    public function dashboardStats(): array
    {
        return Cache::remember('visitor-analytics.dashboard.stats', $this->cacheTtl(), fn () => [
            'visitors_today' => VisitorSession::query()->whereDate('first_seen_at', today())->count(),
            'active_visitors' => VisitorSession::query()->active()->count(),
            'registered_today' => User::query()->whereDate('created_at', today())->count(),
            'total_page_views' => PageVisit::query()->count(),
            'anonymous_visitors' => VisitorSession::query()->whereNull('user_id')->count(),
        ]);
    }

    public function dailyVisitors(int $days = 14): array
    {
        return $this->dailySeries(VisitorSession::query(), 'first_seen_at', $days);
    }

    public function pageViewsOverTime(int $days = 14): array
    {
        return $this->dailySeries(PageVisit::query(), 'visited_at', $days);
    }

    public function mostVisitedPages(int $limit = 10): Collection
    {
        return PageVisit::query()
            ->select('url', DB::raw('count(*) as visits'), DB::raw('count(distinct visitor_session_id) as unique_visitors'), DB::raw('round(avg(response_time)) as average_response_time'))
            ->groupBy('url')
            ->orderByDesc('visits')
            ->limit($limit)
            ->get();
    }

    public function recentVisitors(int $limit = 20): Collection
    {
        return VisitorSession::query()
            ->with('user:id,name,email')
            ->with(['pageVisits' => fn ($query) => $query->latest('visited_at')->limit(1)])
            ->latest('last_seen_at')
            ->limit($limit)
            ->get();
    }

    public function visitorJourney(VisitorSession $visitorSession): Collection
    {
        return PageVisit::query()
            ->where('visitor_session_id', $visitorSession->id)
            ->orderBy('visited_at')
            ->get(['id', 'url', 'route_name', 'page_title', 'visited_at', 'response_time']);
    }

    public function liveActivityFeed(int $limit = 15): Collection
    {
        return PageVisit::query()
            ->with(['visitorSession.user:id,name,email'])
            ->latest('visited_at')
            ->limit($limit)
            ->get();
    }

    public function popularReferrers(int $limit = 10): Collection
    {
        return VisitorSession::query()
            ->select('referrer', DB::raw('count(*) as visitors'))
            ->whereNotNull('referrer')
            ->where('referrer', '!=', '')
            ->groupBy('referrer')
            ->orderByDesc('visitors')
            ->limit($limit)
            ->get();
    }

    public function breakdown(string $column): array
    {
        return VisitorSession::query()
            ->select($column, DB::raw('count(*) as total'))
            ->whereNotNull($column)
            ->groupBy($column)
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->mapWithKeys(function ($item) use ($column) {
                return [
                    ucfirst($item->$column) => $item->total,
                ];
            })
            ->toArray();
    }

    public function chartPayload(): array
    {
        $dailyVisitors = $this->dailyVisitors();
        $pageViews = $this->pageViewsOverTime();
        $devices = $this->breakdown('device_type');
        $browsers = $this->breakdown('browser');

        return [
            'dailyVisitors' => ['labels' => array_keys($dailyVisitors), 'data' => array_values($dailyVisitors)],
            'pageViews' => ['labels' => array_keys($pageViews), 'data' => array_values($pageViews)],
            'devices' => ['labels' => array_keys($devices), 'data' => array_values($devices)],
            'browsers' => ['labels' => array_keys($browsers), 'data' => array_values($browsers)],
        ];
    }

    private function dailySeries($query, string $column, int $days): array
    {
        $start = now()->subDays($days - 1)->startOfDay();

        $rows = $query
            ->selectRaw('date('.$column.') as day, count(*) as total')
            ->where($column, '>=', $start)
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day');

        return collect(range(0, $days - 1))
            ->mapWithKeys(function (int $offset) use ($rows, $start): array {
                $day = Carbon::parse($start)->addDays($offset)->toDateString();

                return [$day => (int) ($rows[$day] ?? 0)];
            })
            ->toArray();
    }

    private function cacheTtl(): int
    {
        return (int) config('visitor-analytics.cache_ttl_seconds', 60);
    }
}
