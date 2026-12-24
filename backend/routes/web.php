<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/health', function () {
    $checks = [
        'database' => 'ok',
        'cache' => 'ok',
    ];

    // Periksa database
    try {
        DB::select('SELECT 1');
    } catch (\Throwable $e) {
        $checks['database'] = 'failed';

        Log::error('Health check database gagal', [
            'actor' => 'health_probe',
            'action' => 'check_database',
            'reason' => 'database_connection_failed',
            'exception' => class_basename($e),
        ]);
    }

    // Periksa cache
    $cacheKey = 'health_check_' . Str::uuid();

    try {
        Cache::put($cacheKey, 'ok', 30);

        if (Cache::get($cacheKey) !== 'ok') {
            throw new \RuntimeException('Cache verification failed');
        }

        Cache::forget($cacheKey);
    } catch (\Throwable $e) {
        $checks['cache'] = 'failed';

        Log::error('Health check cache gagal', [
            'actor' => 'health_probe',
            'action' => 'check_cache',
            'reason' => 'cache_operation_failed',
            'exception' => class_basename($e),
        ]);
    }

    $healthy = !in_array('failed', $checks, true);

    return response()->json([
        'status' => $healthy ? 'healthy' : 'unhealthy',
        'checks' => $checks,
    ], $healthy ? 200 : 503);
});


Route::get('/metrics', function () {
    $methods = [
        'GET',
        'POST',
        'PUT',
        'PATCH',
        'DELETE',
        'OPTIONS',
        'HEAD',
    ];

    $output = [
        '# HELP laravel_http_requests_total Total HTTP requests received by Laravel.',
        '# TYPE laravel_http_requests_total counter',
    ];

    foreach ($methods as $method) {
        $key = 'prometheus_http_requests_' . strtolower($method);
        $count = Cache::get($key, 0);

        $output[] = sprintf(
            'laravel_http_requests_total{method="%s"} %d',
            $method,
            $count
        );
    }

    return response(
        implode("\n", $output) . "\n",
        200,
        ['Content-Type' => 'text/plain; version=0.0.4; charset=utf-8']
    );
});
