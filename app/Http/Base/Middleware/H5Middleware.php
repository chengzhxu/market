<?php

namespace App\Http\Base\Middleware;

use Closure;
use Illuminate\Http\Request;

class H5Middleware
{
    public function handle(Request $request, Closure $next, $guard = NULL)
    {
        $request->isMobile = TRUE;

        return $next($request);
    }
}
