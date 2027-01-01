<?php

namespace App\Http\Controllers;

use App\Services\MetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class HealthController extends Controller
{
    public function __construct(
        private readonly MetricsService $metrics,
    ) {}

    public function __invoke(): JsonResponse
    {
        $dbUp = $this->metrics->checkDatabase();
        $redisUp = $this->metrics->checkRedis();
        $healthy = $dbUp && $redisUp;

        if (! $healthy) {
            Log::error('health.check_failed', [
                'database' => $dbUp ? 'ok' : 'down',
                'redis' => $redisUp ? 'ok' : 'down',
            ]);
        }

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'app' => config('app.name'),
            'version' => config('lelangsisa.version'),
            'environment' => config('app.env'),
            'checks' => [
                'database' => $dbUp ? 'ok' : 'error',
                'redis' => $redisUp ? 'ok' : 'error',
            ],
            'timestamp' => now()->toIso8601String(),
        ], $healthy ? 200 : 503);
    }
}
