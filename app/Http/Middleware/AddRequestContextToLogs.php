<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AddRequestContextToLogs
{
    /**
     * Sertakan IP klien (setelah TrustProxies) pada setiap baris log selama request berlangsung.
     */
    public function handle(Request $request, Closure $next): Response
    {
        Log::shareContext(['ip' => $request->ip()]);

        return $next($request);
    }
}
