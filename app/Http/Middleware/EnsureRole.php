<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Generic role-checking middleware.
 *
 * Usage in routes:
 *   ->middleware('role:worker,manager')
 *
 * The user must have at least ONE of the listed roles.
 * Unauthenticated requests are rejected with 401.
 * Authenticated users without the required role receive 403.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'data'    => null,
                'message' => __('auth.unauthenticated'),
                'errors'  => null,
            ], 401);
        }

        if (! $user->hasAnyRole($roles)) {
            return response()->json([
                'data'    => null,
                'message' => __('messages.unauthorized'),
                'errors'  => null,
            ], 403);
        }

        return $next($request);
    }
}
