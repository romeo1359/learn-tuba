<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('production') && ! $request->isSecure()) {
            $parts = parse_url((string) config('app.url'));
            abort_unless(is_array($parts) && isset($parts['host']), 400);
            $port = isset($parts['port']) && $parts['port'] !== 443 ? ':'.$parts['port'] : '';

            return redirect()->to('https://'.$parts['host'].$port.$request->getRequestUri(), 308);
        }

        return $next($request);
    }
}
