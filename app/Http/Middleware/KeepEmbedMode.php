<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Pages opened with ?embed=1 (the clerking panel inside the consultation room) stay in embed mode
 * after a form is saved: redirects back to this site keep the embed=1 flag.
 */
class KeepEmbedMode
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if ($request->boolean('embed') && $response instanceof RedirectResponse) {
            $target = $response->getTargetUrl();
            $host = parse_url($target, PHP_URL_HOST);
            if (($host === null || $host === $request->getHost()) && ! str_contains($target, 'embed=1')) {
                [$base, $fragment] = array_pad(explode('#', $target, 2), 2, null);
                $response->setTargetUrl($base.(str_contains($base, '?') ? '&' : '?').'embed=1'.($fragment !== null ? '#'.$fragment : ''));
            }
        }

        return $response;
    }
}
