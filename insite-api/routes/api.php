<?php

use App\Http\Controllers\Admin\AiProviderController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DataSourceConfigController;
use App\Http\Controllers\Api\V1\AssetController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\ProfileController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\InsightController;
use App\Http\Controllers\Api\V1\SearchController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    $checks = [
        'app' => true,
        'database' => false,
        'redis' => false,
    ];

    try {
        DB::connection()->getPdo();
        $checks['database'] = true;
    } catch (\Throwable) {
        //
    }

    $redisConfig = config('database.redis.default', []);
    $host = $redisConfig['host'] ?? '127.0.0.1';
    $port = (int) ($redisConfig['port'] ?? 6379);
    $socket = @fsockopen($host, $port, $errno, $errstr, 0.25);
    if (is_resource($socket)) {
        fclose($socket);
        $checks['redis'] = true;
    }

    $ok = $checks['database'];

    return response()->json([
        'status' => $ok ? 'ok' : 'down',
        'checks' => $checks,
    ], $ok ? 200 : 503);
});

Route::prefix('v1')->middleware('throttle:120,1')->group(function () {
    Route::get('/assets/search', SearchController::class);
    Route::get('/assets/{symbol}/price', [AssetController::class, 'publicPrice'])
        ->where('symbol', '[A-Za-z0-9\._-]+');
});

Route::prefix('v1')->group(function () {
    Route::post('/auth/register', RegisterController::class);
    Route::post('/auth/login', LoginController::class);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', LogoutController::class);
        Route::get('/auth/me', [ProfileController::class, 'show']);
        Route::put('/auth/profile', [ProfileController::class, 'update']);
        Route::post('/auth/change-password', [ProfileController::class, 'changePassword']);

        Route::get('/assets', [AssetController::class, 'index']);
        Route::get('/assets/{symbol}', [AssetController::class, 'show'])
            ->where('symbol', '[A-Za-z0-9\._-]+');
        Route::get('/assets/{symbol}/prices', [AssetController::class, 'prices'])
            ->where('symbol', '[A-Za-z0-9\._-]+');
        Route::get('/assets/{symbol}/metrics', [AssetController::class, 'metrics'])
            ->where('symbol', '[A-Za-z0-9\._-]+');
        Route::get('/assets/{symbol}/insight', [InsightController::class, 'show'])
            ->where('symbol', '[A-Za-z0-9\._-]+');
        Route::post('/assets/{symbol}/insight/refresh', [InsightController::class, 'refresh'])
            ->middleware('throttle:15,1')
            ->where('symbol', '[A-Za-z0-9\._-]+');
    });
});

Route::prefix('admin')->middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('/dashboard/stats', [AdminDashboardController::class, 'stats']);
    Route::get('/ai-providers', [AiProviderController::class, 'index']);
    Route::patch('/ai-providers/{ai_provider}', [AiProviderController::class, 'update']);
    Route::get('/data-sources', [DataSourceConfigController::class, 'index']);
    Route::patch('/data-sources/{data_source_config}', [DataSourceConfigController::class, 'update']);
});
