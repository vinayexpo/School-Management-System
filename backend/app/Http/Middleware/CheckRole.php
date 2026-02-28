<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!$request->user()) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $userRole = $request->user()->userRole?->role;

        if (empty($roles) || in_array($userRole, $roles)) {
            return $next($request);
        }

        return response()->json(['error' => 'Forbidden'], 403);
    }
}
