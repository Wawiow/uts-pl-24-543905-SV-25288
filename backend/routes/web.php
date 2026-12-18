<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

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
})->withoutMiddleware([
    StartSession::class,
    ShareErrorsFromSession::class,
]);