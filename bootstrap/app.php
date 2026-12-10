<?php

use App\Http\Middleware\CheckPeran;
use App\Http\Middleware\CheckSessionTimeout;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai reverse proxy (seperti Vercel Edge) agar HTTPS dan IP klien terbaca benar
        $middleware->trustProxies(at: '*');

        // Daftarkan alias middleware hak akses peran dan timeout sesi
        $middleware->alias([
            'peran' => CheckPeran::class,
            'session.timeout' => CheckSessionTimeout::class,
        ]);

        // Periksa inaktivitas sesi pengguna pada setiap permintaan web
        $middleware->web(append: [
            CheckSessionTimeout::class,
        ]);

        // Arahkan tamu yang belum login ke rute login
        $middleware->redirectGuestsTo(fn () => route('login'));

        // Arahkan pengguna yang sudah login ke dashboard sesuai peran jika membuka halaman login/registrasi
        $middleware->redirectUsersTo(function () {
            /** @var User|null $user */
            $user = auth()->user();

            return $user ? route($user->dashboardRoute()) : route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Tangani CSRF / token sesi kadaluarsa dengan pengalihan yang ramah pengguna
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            $isDoctor = $request->is('dokter/*');
            $redirectRoute = $isDoctor ? 'login.dokter' : 'login';

            return redirect()->route($redirectRoute)->with(
                'peringatan',
                'Sesi Anda telah berakhir. Silakan masuk kembali.'
            );
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
