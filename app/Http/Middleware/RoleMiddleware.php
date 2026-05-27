<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($role === 'Super Admin') {
            if ($user->isSuperAdmin()) {
                return $next($request);
            }

            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($user->isSuperAdmin() || $user->hasRole($role)) {
            return $next($request);
        }

        return response()->json(['message' => 'Forbidden.'], 403);
    }
}
