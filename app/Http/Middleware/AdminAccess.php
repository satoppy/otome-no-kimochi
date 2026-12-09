<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAccess
{
    public function handle(Request $request, Closure $next, ?string $role = null): Response
    {
        $user = $request->user();
        abort_unless($user && in_array($user->role, [1, 2], true), 403);
        abort_if($role === 'admin' && ! $user->isAdmin(), 403);

        return $next($request);
    }
}
