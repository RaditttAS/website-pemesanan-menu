<?php

use App\Exceptions\KesalahanPelanggan;
use App\Http\Middleware\BatasWaktuSesiStaf;
use App\Http\Middleware\PeranMiddleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'peran' => PeranMiddleware::class,
            'staff.timeout' => BatasWaktuSesiStaf::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (KesalahanPelanggan $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], $exception->statusHttp);
            }

            return response()->view('pelanggan.error', [
                'message' => $exception->getMessage(),
            ], $exception->statusHttp);
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if ($request->is('dapur/pesanan/data')) {
                return response()->json([
                    'message' => 'Silakan login untuk mengakses halaman staf.',
                ], 401);
            }

            return redirect()->guest(route('login'))->withErrors([
                'login' => 'Silakan login untuk mengakses halaman staf.',
            ]);
        });
    })->create();
