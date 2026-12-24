<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TrackHttpRequests
{
    private const METHODS = [
        'GET',
        'POST',
        'PUT',
        'PATCH',
        'DELETE',
        'OPTIONS',
        'HEAD',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Jangan menghitung request scraping Prometheus.
        if ($request->is('metrics')) {
            return $response;
        }

        $method = strtoupper($request->method());

        if (in_array($method, self::METHODS, true)) {
            try {
                $key = 'prometheus_http_requests_' . strtolower($method);

                Cache::add($key, 0, now()->addDays(30));
                Cache::increment($key);
            } catch (Throwable $e) {
                Log::warning('Gagal mencatat metrik HTTP', [
                    'actor' => 'metrics_middleware',
                    'action' => 'increment_http_requests',
                    'reason' => 'cache_operation_failed',
                    'exception' => class_basename($e),
                ]);
            }
        }

        return $response;
    }
}
