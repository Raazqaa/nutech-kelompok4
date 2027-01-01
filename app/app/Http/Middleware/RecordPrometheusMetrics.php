<?php

namespace App\Http\Middleware;

use App\Services\MetricsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordPrometheusMetrics
{
    public function __construct(
        private readonly MetricsService $metrics,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $path = ltrim($request->path(), '/');

        if ($path === 'metrics' || $path === 'health' || $path === 'up') {
            return $next($request);
        }

        $start = microtime(true);
        $response = $next($request);
        $duration = max(0.0, microtime(true) - $start);

        $route = $request->route()?->uri();
        $normalizedRoute = $route !== null ? '/'.ltrim($route, '/') : '/unmatched';

        $this->metrics->recordHttpRequest(
            $request->method(),
            $normalizedRoute,
            $response->getStatusCode(),
            $duration,
        );

        return $response;
    }
}
