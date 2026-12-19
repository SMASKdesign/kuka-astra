<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\TokenMismatchException;

class RequireStatefulPublicInquiry extends PreventRequestForgery
{
    /**
     * Restrict the public inquiry endpoint to Sanctum's first-party session flow.
     */
    public function handle($request, Closure $next)
    {
        if ($request->attributes->get('sanctum') !== true) {
            return response()->json([
                'message' => 'このリクエストは受け付けられません。',
            ], 403);
        }

        // Laravel 13 can accept same-origin Sec-Fetch-Site as CSRF evidence. This
        // endpoint additionally requires the normal session token used by Axios.
        if (! $this->tokensMatch($request)) {
            throw new TokenMismatchException('CSRF token mismatch.');
        }

        return $next($request);
    }
}
