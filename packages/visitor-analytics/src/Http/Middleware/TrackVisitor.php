<?php

namespace Universal\VisitorAnalytics\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use Universal\VisitorAnalytics\Models\PageVisit;
use Universal\VisitorAnalytics\Models\VisitorSession;

class TrackVisitor
{
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);

        /** @var Response $response */
        $response = $next($request);

        if ($this->shouldTrack($request)) {
            try {
                $this->track($request, $startedAt);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $response;
    }

    private function shouldTrack(Request $request): bool
    {
        if (! config('visitor-analytics.enabled', true)) {
            return false;
        }

        if (! $request->isMethod('GET') || $request->ajax() || $request->expectsJson()) {
            return false;
        }

        foreach (config('visitor-analytics.ignored_paths', []) as $pattern) {
            if ($request->is($pattern)) {
                return false;
            }
        }

        $routeName = $request->route()?->getName();

        foreach (config('visitor-analytics.ignored_route_names', []) as $pattern) {
            if ($routeName && Str::is($pattern, $routeName)) {
                return false;
            }
        }

        return true;
    }

    private function track(Request $request, float $startedAt): void
    {
        $visitedAt = now();
        $userAgent = Str::limit((string) $request->userAgent(), 1000, '');
        $sessionId = $request->session()->getId();

        $session = VisitorSession::query()->firstOrNew(['session_id' => $sessionId]);

        $session->fill([
            'user_id' => $request->user()?->getKey(),
            'ip_address' => $request->ip(),
            'user_agent' => $userAgent,
            'referrer' => Str::limit((string) $request->headers->get('referer'), 1000, ''),
            'device_type' => $this->deviceType($userAgent),
            'browser' => $this->browser($userAgent),
            'platform' => $this->platform($userAgent),
            'first_seen_at' => $session->first_seen_at ?: $visitedAt,
            'last_seen_at' => $visitedAt,
        ])->save();

        PageVisit::query()->create([
            'visitor_session_id' => $session->id,
            'user_id' => $request->user()?->getKey(),
            'url' => Str::limit($request->fullUrlWithoutQuery(['token', 'signature', 'password', 'password_confirmation']), 2000, ''),
            'route_name' => $request->route()?->getName(),
            'page_title' => null,
            'method' => $request->method(),
            'visited_at' => $visitedAt,
            'response_time' => (int) round((microtime(true) - $startedAt) * 1000),
        ]);
    }

    private function deviceType(string $userAgent): string
    {
        return match (true) {
            Str::contains($userAgent, ['iPad', 'Tablet']) => 'tablet',
            Str::contains($userAgent, ['Mobile', 'Android', 'iPhone']) => 'mobile',
            default => 'desktop',
        };
    }

    private function browser(string $userAgent): ?string
    {
        return match (true) {
            Str::contains($userAgent, 'Edg/') => 'Edge',
            Str::contains($userAgent, ['OPR/', 'Opera']) => 'Opera',
            Str::contains($userAgent, 'Firefox/') => 'Firefox',
            Str::contains($userAgent, 'Chrome/') => 'Chrome',
            Str::contains($userAgent, 'Safari/') => 'Safari',
            default => null,
        };
    }

    private function platform(string $userAgent): ?string
    {
        return match (true) {
            Str::contains($userAgent, 'Windows') => 'Windows',
            Str::contains($userAgent, 'Android') => 'Android',
            Str::contains($userAgent, ['iPhone', 'iPad']) => 'iOS',
            Str::contains($userAgent, ['Mac OS X', 'Macintosh']) => 'macOS',
            Str::contains($userAgent, 'Linux') => 'Linux',
            default => null,
        };
    }
}
