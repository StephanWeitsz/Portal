<?php

namespace Universal\VisitorAnalytics\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;
use Universal\VisitorAnalytics\Services\VisitorAnalyticsService;

class AnalyticsDashboardController extends Controller
{
    public function __invoke(VisitorAnalyticsService $analytics)
    {
        return view('visitor-analytics::dashboard', [
            'stats' => $analytics->dashboardStats(),
            'charts' => $analytics->chartPayload(),
            'recentVisitors' => $analytics->recentVisitors(),
            'mostVisitedPages' => $analytics->mostVisitedPages(),
            'activityFeed' => $analytics->liveActivityFeed(),
            'referrers' => $analytics->popularReferrers(),
        ]);
    }

    public function reset()
    {
        try {
            $visitorSessions = DB::table('visitor_sessions')
                ->orderBy('id')
                ->get();

            $pageVisits = DB::table('page_visits')
                ->orderBy('id')
                ->get();

            $backup = [
                'created_at' => now()->toDateTimeString(),
                'created_by' => auth()->user()?->id,
                'visitor_sessions_count' => $visitorSessions->count(),
                'page_visits_count' => $pageVisits->count(),

                'visitor_sessions' => $visitorSessions,
                'page_visits' => $pageVisits,
            ];

            $filename = 'visitor-analytics/backups/analytics_'
                .now()->format('Y-m-d_His')
                .'.json';

            $saved = Storage::disk('local')->put(
                $filename,
                json_encode(
                    $backup,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
                )
            );

            if (! $saved) {
                return redirect()
                    ->route('visitor-analytics.dashboard')
                    ->with('error', 'Analytics reset failed. The backup could not be created.');
            }

            DB::transaction(function () {
                DB::table('page_visits')->delete();
                DB::table('visitor_sessions')->delete();
            });

            Cache::forget('visitor-analytics.dashboard.stats');

            return redirect()
                ->route('visitor-analytics.dashboard')
                ->with(
                    'success',
                    'Analytics data cleared successfully. Backup created: '
                    .basename($filename)
                );
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('visitor-analytics.dashboard')
                ->with(
                    'error',
                    'Analytics data could not be reset. No data was intentionally removed.'
                );
        }
    }
}
