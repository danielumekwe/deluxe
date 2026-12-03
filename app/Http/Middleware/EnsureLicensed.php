<?php

namespace App\Http\Middleware;

use App\Licensing\Licensing;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Registered on the web group by AppServiceProvider (not bootstrap/app.php, which is not encoded
 * in release builds).
 *
 * - not activated / wrong domain / locked → the /install page
 * - expired, or no check-in for VALID_UNTIL + 7 days → read-only: pages open, changes refused
 * - grace → works, with a banner
 * Data is never deleted in any state.
 */
class EnsureLicensed
{
    /** Routes that must keep working whatever the license state. */
    private const ALWAYS = ['install', 'install.*'];

    /** Changes still allowed while read-only. */
    private const READ_ONLY_ALLOWED = ['login', 'logout', 'admin.license.*', 'chat.*', 'webhooks.*'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs(...self::ALWAYS)) {
            return $next($request);
        }

        $licensing = Licensing::current();
        $state = $licensing->state($request->getHost());
        View::share('licenseState', $state);

        if (! $state->usable() && ! $state->readOnly()) {
            return $request->expectsJson()
                ? response()->json(['message' => $state->message()], 503)
                : redirect()->route('install');
        }

        if ($state->readOnly() && ! $request->isMethodSafe() && ! $request->routeIs(...self::READ_ONLY_ALLOWED)) {
            return $request->expectsJson()
                ? response()->json(['message' => $state->message()], 423)
                : back()->with('error', $state->message());
        }

        // Sites without a cron job still check in: after the response is sent, at most every ~20h.
        if (! $state->exempt() && $licensing->checkDue()) {
            app()->terminating(fn () => rescue(fn () => $licensing->check(), report: false));
        }

        return $next($request);
    }
}
