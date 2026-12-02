<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LimitOutsourcingAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role === 'outsourcing') {
            abort_unless($request->isMethodSafe() && $request->routeIs(
                'dashboard',
                'attendance.index', 'attendance.recap', 'attendance.print', 'attendance.monev',
                'administration.index', 'photo.preview',
            ), 403);
        }

        return $next($request);
    }
}
