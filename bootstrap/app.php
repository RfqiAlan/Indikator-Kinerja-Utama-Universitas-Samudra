<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role'            => \App\Http\Middleware\RoleMiddleware::class,
            'drive.connected' => \App\Http\Middleware\EnsureGoogleDriveConnected::class,
        ]);
        $middleware->trustProxies(at: '*');

        // Global security headers for all web responses
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Dua orang menyimpan triwulan yang sama secara bersamaan
        $exceptions->render(function (\Illuminate\Database\UniqueConstraintViolationException $e, $request) {
            if ($request->is('user/iku*')) {
                return back()->withInput($request->except('lampiran'))->withErrors([
                    'triwulan' => 'Data untuk triwulan ini baru saja disimpan oleh pengguna lain. Muat ulang halaman lalu ubah data yang sudah ada.',
                ]);
            }
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
            if ($e->getStatusCode() === 419) {
                return redirect()->route('login')->with('error', 'Sesi Anda telah berakhir karena terlalu lama diam. Silakan login kembali.');
            }
        });
    })->create();
