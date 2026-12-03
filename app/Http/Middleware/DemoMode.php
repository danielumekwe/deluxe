<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Support\Demo;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** On a demo site, blocks account, settings and integration changes for demo visitors. */
class DemoMode
{
    public function handle(Request $request, Closure $next): Response
    {
        // A reset renumbers users, so a session from before it could point at someone else's
        // account (even the owner's). Sign out every session that predates the last reset.
        if (Demo::enabled() && $request->hasSession() && Auth::check()
            && $request->session()->get('demo_epoch') !== static::epoch()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'The demo was reset. Please sign in again.');
        }

        if (! Demo::enabled() || $request->isMethodSafe() || ! $request->routeIs(...Demo::LOCKED_ROUTES) || ! Demo::restricts($request->user())) {
            return $next($request);
        }

        $message = 'This is disabled in the demo. Parcels, merchants, payouts and live chat can be tried freely; the data resets every night.';

        return $request->expectsJson()
            ? response()->json(['message' => $message], 403)
            : back()->with('error', $message);
    }

    /** Changes at every demo reset. Stamped into the session at login. */
    public static function epoch(): string
    {
        return (string) Setting::get('demo_reset_at', 'initial');
    }
}
