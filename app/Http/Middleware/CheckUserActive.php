<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckUserActive
{
    /**
     * Handle an incoming request.
     * Block inactive users with a friendly message.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && !auth()->user()->is_active) {
            // User is logged in but not activated
            return inertia('Auth/PendingApproval')->toResponse($request);
        }

        return $next($request);
    }
}
