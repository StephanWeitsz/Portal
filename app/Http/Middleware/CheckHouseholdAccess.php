<?php

namespace App\Http\Middleware;

use App\Services\HouseholdAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckHouseholdAccess
{
    public function handle(Request $request, Closure $next)
    {
        if ($user = $request->user()) {
            HouseholdAccess::processDue();
            if ($user->refresh()->access_status === 'ended') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('status', 'Your household access has ended. Contact the managing agent for assistance.');
            }
        }

        return $next($request);
    }
}
