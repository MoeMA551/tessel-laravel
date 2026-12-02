<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through only for one role, e.g. ->middleware('role:MANAGER').
 * Logged in with the wrong role -> 403. (Not logged in is caught earlier by 'auth' -> 401.)
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if ($request->user()?->role !== $role) {
            abort(403, 'You do not have access to this page.');
        }

        return $next($request);
    }
}
