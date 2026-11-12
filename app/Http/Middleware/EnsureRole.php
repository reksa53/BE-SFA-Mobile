<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */

    public function handle(Request $request, Closure $next, string ...$roles)
{
    if (! $request->user() || ! in_array($request->user()->role, $roles)) {
        return response()->json(['success' => false, 'message' => 'Tidak punya akses'], 403);
    }
    return $next($request);
}
}
