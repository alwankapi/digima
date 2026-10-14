<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$requiredRoles): Response
    {
        $allowedRoles = $requiredRoles ?: [$request->route('role')];
        abort_unless(in_array($request->user()->role?->value, $allowedRoles, true), 403);

        return $next($request);
    }
}
