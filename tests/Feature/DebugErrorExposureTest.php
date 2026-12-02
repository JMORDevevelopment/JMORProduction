<?php

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

test('debug mode is disabled in the current environment', function () {
    expect(config('app.debug'))->toBeFalse();
});

test('production environment forces debug off even when APP_DEBUG is true', function () {
    $restore = [
        'APP_ENV' => [getenv('APP_ENV'), $_ENV['APP_ENV'] ?? null, $_SERVER['APP_ENV'] ?? null],
        'APP_DEBUG' => [getenv('APP_DEBUG'), $_ENV['APP_DEBUG'] ?? null, $_SERVER['APP_DEBUG'] ?? null],
    ];

    putenv('APP_ENV=production');
    putenv('APP_DEBUG=true');
    $_ENV['APP_ENV'] = 'production';
    $_ENV['APP_DEBUG'] = 'true';
    $_SERVER['APP_ENV'] = 'production';
    $_SERVER['APP_DEBUG'] = 'true';

    $config = require base_path('config/app.php');

    foreach ($restore as $key => $values) {
        [$getenv, $env, $server] = $values;

        if ($getenv === false) {
            putenv($key);
        } else {
            putenv("{$key}={$getenv}");
        }

        if ($env === null) {
            unset($_ENV[$key]);
        } else {
            $_ENV[$key] = $env;
        }

        if ($server === null) {
            unset($_SERVER[$key]);
        } else {
            $_SERVER[$key] = $server;
        }
    }

    expect($config['debug'])->toBeFalse();
});

test('unhandled exceptions render a generic error page without leaking internals', function () {
    config(['app.debug' => false]);

    $response = app(ExceptionHandler::class)->render(
        Request::create('/', 'GET'),
        new RuntimeException('DB password=super-secret at /var/www/html/app/Models/User.php')
    );

    $content = $response->getContent();

    expect($response->getStatusCode())->toBe(500);
    expect($content)->toContain('Server Error');
    expect($content)->not->toContain('super-secret');
    expect($content)->not->toContain('RuntimeException');
    expect($content)->not->toContain('/var/www/html');
    expect($content)->not->toContain('User.php');
    expect($content)->not->toContain('stack trace');
    expect($content)->not->toContain('SQLSTATE');
});

test('query exceptions do not expose sql or schema details to visitors', function () {
    config(['app.debug' => false]);

    try {
        DB::select('SELECT consent_to_publish FROM missing_table_probe');
        $exception = new RuntimeException('should have thrown');
    } catch (Throwable $e) {
        $exception = $e;
    }

    $response = app(ExceptionHandler::class)->render(
        Request::create('/testimonials', 'GET'),
        $exception
    );

    $content = $response->getContent();

    expect($response->getStatusCode())->toBe(500);
    expect($content)->toContain('Server Error');
    expect($content)->not->toContain('SQLSTATE');
    expect($content)->not->toContain('missing_table_probe');
    expect($content)->not->toContain('consent_to_publish');
    expect($content)->not->toContain('QueryException');
});

test('exceptions are still recorded in the protected server log', function () {
    config(['app.debug' => false]);

    $logPath = storage_path('logs/laravel.log');
    $before = is_file($logPath) ? filesize($logPath) : 0;

    app(ExceptionHandler::class)->report(
        new RuntimeException('diagnostic-marker-062')
    );

    clearstatcache(true, $logPath);
    $after = is_file($logPath) ? filesize($logPath) : 0;

    expect($after)->toBeGreaterThan($before);
    expect(file_get_contents($logPath))->toContain('diagnostic-marker-062');
});

test('http error responses for visitors use the generic error view', function () {
    config(['app.debug' => false]);

    $response = $this->get('/this-page-does-not-exist-062');

    $response->assertStatus(404);
    $response->assertDontSee('SQLSTATE', false);
    $response->assertDontSee('Whoops', false);
    $response->assertDontSee('Ignition', false);
    $response->assertDontSee('stack trace', false);
});
