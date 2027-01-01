<?php

namespace App\Services;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

class MetricsService
{
    private const CACHE_KEY = 'lelangsisa:prometheus:http_metrics';

    private const CACHE_TTL_SECONDS = 86400;

    /**
     * Histogram buckets in seconds for HTTP latency (p50/p95/p99).
     *
     * @var array<int, float>
     */
    private const DURATION_BUCKETS = [0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0];

    public function recordHttpRequest(string $method, string $route, int $statusCode, float $durationSeconds): void
    {
        $method = strtoupper($method);
        $route = $this->sanitizeLabel($route);
        $status = (string) $statusCode;

        try {
            if ($this->shouldUseRedis()) {
                $this->recordInRedis($method, $route, $status, $durationSeconds);

                return;
            }

            $this->recordInCache($method, $route, $status, $durationSeconds);
        } catch (Throwable) {
            // Metrics recording must never break user requests.
        }
    }

    public function renderPrometheus(): string
    {
        $lines = [];
        $httpMetrics = $this->readHttpMetrics();

        $lines[] = '# HELP lelangsisa_app_up Whether the LelangSisa application is responding.';
        $lines[] = '# TYPE lelangsisa_app_up gauge';
        $lines[] = 'lelangsisa_app_up 1';

        $dbUp = $this->checkDatabase();
        $redisUp = $this->checkRedis();

        $lines[] = '# HELP lelangsisa_dependency_up Dependency health status (1 = up, 0 = down).';
        $lines[] = '# TYPE lelangsisa_dependency_up gauge';
        $lines[] = sprintf('lelangsisa_dependency_up{dependency="database"} %d', $dbUp ? 1 : 0);
        $lines[] = sprintf('lelangsisa_dependency_up{dependency="redis"} %d', $redisUp ? 1 : 0);

        $lines[] = '# HELP lelangsisa_http_requests_total Total HTTP requests handled by Laravel.';
        $lines[] = '# TYPE lelangsisa_http_requests_total counter';
        foreach ($httpMetrics['requests'] as $labelKey => $count) {
            $lines[] = sprintf('lelangsisa_http_requests_total{%s} %d', $labelKey, $count);
        }

        $lines[] = '# HELP lelangsisa_http_request_duration_seconds HTTP request duration histogram.';
        $lines[] = '# TYPE lelangsisa_http_request_duration_seconds histogram';
        foreach (self::DURATION_BUCKETS as $bucket) {
            $bucketKey = $this->formatBucket($bucket);
            $count = $httpMetrics['buckets'][$bucketKey] ?? 0;
            $lines[] = sprintf('lelangsisa_http_request_duration_seconds_bucket{le="%s"} %d', $bucketKey, $count);
        }
        $lines[] = sprintf('lelangsisa_http_request_duration_seconds_bucket{le="+Inf"} %d', $httpMetrics['duration_count']);
        $lines[] = sprintf('lelangsisa_http_request_duration_seconds_sum %.6f', $httpMetrics['duration_sum']);
        $lines[] = sprintf('lelangsisa_http_request_duration_seconds_count %d', $httpMetrics['duration_count']);

        $this->appendBusinessMetrics($lines, $dbUp);

        return implode("\n", $lines)."\n";
    }

    public function checkDatabase(): bool
    {
        try {
            DB::select('SELECT 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function checkRedis(): bool
    {
        if (config('app.env') === 'testing' && config('cache.default') !== 'redis') {
            return true;
        }

        try {
            Redis::connection()->ping();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function shouldUseRedis(): bool
    {
        return config('cache.default') === 'redis';
    }

    private function recordInRedis(string $method, string $route, string $status, float $durationSeconds): void
    {
        $labelKey = sprintf('method="%s",route="%s",status="%s"', $method, $route, $status);
        $redis = Redis::connection();

        $redis->hincrby('lelangsisa:metrics:requests', $labelKey, 1);

        foreach (self::DURATION_BUCKETS as $bucket) {
            if ($durationSeconds <= $bucket) {
                $redis->hincrby('lelangsisa:metrics:buckets', $this->formatBucket($bucket), 1);
            }
        }

        $redis->incr('lelangsisa:metrics:duration_count');
        $redis->incrbyfloat('lelangsisa:metrics:duration_sum', $durationSeconds);
    }

    private function recordInCache(string $method, string $route, string $status, float $durationSeconds): void
    {
        $labelKey = sprintf('method="%s",route="%s",status="%s"', $method, $route, $status);
        $state = Cache::get(self::CACHE_KEY, [
            'requests' => [],
            'buckets' => [],
            'duration_sum' => 0.0,
            'duration_count' => 0,
        ]);

        $state['requests'][$labelKey] = ($state['requests'][$labelKey] ?? 0) + 1;

        foreach (self::DURATION_BUCKETS as $bucket) {
            if ($durationSeconds <= $bucket) {
                $bucketKey = $this->formatBucket($bucket);
                $state['buckets'][$bucketKey] = ($state['buckets'][$bucketKey] ?? 0) + 1;
            }
        }

        $state['duration_sum'] = (float) ($state['duration_sum'] ?? 0.0) + $durationSeconds;
        $state['duration_count'] = (int) ($state['duration_count'] ?? 0) + 1;

        Cache::put(self::CACHE_KEY, $state, self::CACHE_TTL_SECONDS);
    }

    /**
     * @return array{requests: array<string, int>, buckets: array<string, int>, duration_sum: float, duration_count: int}
     */
    private function readHttpMetrics(): array
    {
        try {
            if ($this->shouldUseRedis()) {
                $redis = Redis::connection();
                $requests = $redis->hgetall('lelangsisa:metrics:requests') ?: [];
                $buckets = $redis->hgetall('lelangsisa:metrics:buckets') ?: [];

                return [
                    'requests' => array_map('intval', $requests),
                    'buckets' => array_map('intval', $buckets),
                    'duration_sum' => (float) ($redis->get('lelangsisa:metrics:duration_sum') ?? 0.0),
                    'duration_count' => (int) ($redis->get('lelangsisa:metrics:duration_count') ?? 0),
                ];
            }

            return Cache::get(self::CACHE_KEY, [
                'requests' => [],
                'buckets' => [],
                'duration_sum' => 0.0,
                'duration_count' => 0,
            ]);
        } catch (Throwable) {
            return [
                'requests' => [],
                'buckets' => [],
                'duration_sum' => 0.0,
                'duration_count' => 0,
            ];
        }
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function appendBusinessMetrics(array &$lines, bool $dbUp): void
    {
        if (! $dbUp) {
            return;
        }

        $auctionCounts = [
            Auction::STATUS_OPEN => 0,
            Auction::STATUS_SOLD => 0,
            Auction::STATUS_CLOSED => 0,
        ];

        $grouped = Auction::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        foreach ($grouped as $status => $total) {
            $auctionCounts[$status] = (int) $total;
        }

        $lines[] = '# HELP lelangsisa_auctions_total Number of auctions grouped by status.';
        $lines[] = '# TYPE lelangsisa_auctions_total gauge';
        foreach ($auctionCounts as $status => $total) {
            $lines[] = sprintf('lelangsisa_auctions_total{status="%s"} %d', $this->sanitizeLabel($status), $total);
        }

        $lines[] = '# HELP lelangsisa_bids_total Total number of bids placed.';
        $lines[] = '# TYPE lelangsisa_bids_total gauge';
        $lines[] = sprintf('lelangsisa_bids_total %d', Bid::query()->count());

        $userCounts = User::query()
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $lines[] = '# HELP lelangsisa_users_total Total number of users grouped by role.';
        $lines[] = '# TYPE lelangsisa_users_total gauge';
        foreach ([User::ROLE_SELLER, User::ROLE_BUYER] as $role) {
            $lines[] = sprintf('lelangsisa_users_total{role="%s"} %d', $role, (int) ($userCounts[$role] ?? 0));
        }
    }

    private function formatBucket(float $bucket): string
    {
        return rtrim(rtrim(number_format($bucket, 2, '.', ''), '0'), '.');
    }

    private function sanitizeLabel(string $value): string
    {
        return str_replace(['\\', '"', "\n", "\r"], '', $value);
    }
}
