<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminCache
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if ($request->is('admin', 'admin/*')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
