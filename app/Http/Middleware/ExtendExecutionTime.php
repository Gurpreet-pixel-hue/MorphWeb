<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ingestion and generation call Gemini synchronously (see DECISIONS.md: no queue
 * worker). A slow model response or a 503 retry cascade can exceed PHP's default
 * 30-second max_execution_time, so these routes get a longer budget.
 */
class ExtendExecutionTime
{
    public function handle(Request $request, Closure $next, string $seconds = '300'): Response
    {
        set_time_limit((int) $seconds);

        return $next($request);
    }
}
