<?php

namespace App\Http\Middleware;

use App\Constants\Roles;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FullAccess
{
    /**
     * Only manager, inventory_manager, and accountant pass through.
     * All other roles receive a 403 response.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasAnyRole(Roles::FULL_ACCESS)) {
            return response()->json([
                'data'    => null,
                'message' => __('messages.unauthorized'),
                'errors'  => null,
            ], 403);
        }

        return $next($request);
    }
}
