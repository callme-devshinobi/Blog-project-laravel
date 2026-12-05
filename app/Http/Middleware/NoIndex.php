<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class NoIndex
{
    /** Adds a header telling search engines not to list the page. */
    public function handle(Request $request, Closure $next, string ...$directives)
    {
        $response = $next($request);

        $response->headers->set('X-Robots-Tag', $directives ? implode(', ', $directives) : 'noindex, nofollow');

        return $response;
    }
}