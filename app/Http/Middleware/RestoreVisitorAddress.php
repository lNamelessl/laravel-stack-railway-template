<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Starter stack addition (marked, like the admin seed and the demo task).
 *
 * Railway's edge reports the visitor's address in X-Real-IP (it replaces whatever the client
 * sent) and appends the address of its own public node to X-Forwarded-For:
 *
 *     X-Forwarded-For: <visitor>, <edge node>
 *
 * Laravel takes the client address from the nearest hop that is not a trusted proxy, and the
 * edge nodes have no fixed address range. Without this middleware every visitor would be
 * reported as one of a few Railway edge addresses (rate limits per IP, logs, $request->ip()).
 *
 * Only requests that arrive through a trusted proxy (bootstrap/app.php) and carry a valid
 * X-Real-IP are rewritten; anything else is left exactly as it arrived.
 */
class RestoreVisitorAddress
{
    public function handle(Request $request, Closure $next): Response
    {
        $visitor = $request->header('X-Real-IP');

        if ($request->isFromTrustedProxy() && is_string($visitor) && filter_var($visitor, FILTER_VALIDATE_IP) !== false) {
            $request->headers->set('X-Forwarded-For', $visitor);
        }

        return $next($request);
    }
}
