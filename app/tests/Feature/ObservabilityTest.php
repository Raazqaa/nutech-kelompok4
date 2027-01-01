<?php

use App\Models\Auction;
use App\Models\User;
use App\Services\MetricsService;
use Illuminate\Support\Facades\DB;

test('health endpoint returns 200 when dependencies are healthy', function () {
    $this->get('/health')
        ->assertOk()
        ->assertJson([
            'status' => 'ok',
            'checks' => [
                'database' => 'ok',
                'redis' => 'ok',
            ],
        ]);
});

test('health endpoint returns 503 when database check fails', function () {
    $mock = Mockery::mock(MetricsService::class)->makePartial();
    $mock->shouldReceive('checkDatabase')->once()->andReturn(false);
    $mock->shouldReceive('checkRedis')->once()->andReturn(true);
    app()->instance(MetricsService::class, $mock);

    $this->get('/health')
        ->assertStatus(503)
        ->assertJson([
            'status' => 'degraded',
            'checks' => [
                'database' => 'error',
                'redis' => 'ok',
            ],
        ]);
});

test('metrics endpoint exposes prometheus metrics including http histogram and business gauges', function () {
    Auction::factory()->create(['status' => Auction::STATUS_OPEN]);
    User::factory()->seller()->create();

    // Generate traffic recorded by RecordPrometheusMetrics middleware
    $this->get('/')->assertOk();

    $response = $this->get('/metrics');
    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('text/plain');

    $body = $response->getContent();
    expect($body)
        ->toContain('lelangsisa_app_up 1')
        ->toContain('lelangsisa_dependency_up{dependency="database"} 1')
        ->toContain('lelangsisa_http_requests_total{')
        ->toContain('lelangsisa_http_request_duration_seconds_bucket{le="0.05"}')
        ->toContain('lelangsisa_http_request_duration_seconds_bucket{le="+Inf"} 1')
        ->toContain('lelangsisa_auctions_total{status="open"} 1')
        ->toContain('lelangsisa_bids_total 0')
        ->toContain('lelangsisa_users_total{role="seller"}');
});

test('metrics service handles database outage gracefully', function () {
    DB::shouldReceive('select')->once()->andThrow(new RuntimeException('DB down'));

    $service = new MetricsService;
    expect($service->checkDatabase())->toBeFalse();
});
