<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCommitteePortfolio
{
    public function handle(Request $request, Closure $next, string ...$portfolios): Response
    {
        $user = $request->user();

        abort_unless($user, Response::HTTP_FORBIDDEN);
        abort_unless(method_exists($user, 'hasRole') && $user->hasRole('committee-member'), Response::HTTP_FORBIDDEN);

        if ($portfolios === []) {
            return $next($request);
        }

        $profile = $user->committeeProfile;

        abort_unless($profile && in_array($profile->portfolio, $portfolios, true), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
