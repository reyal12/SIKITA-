<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckSessionTimeout
{
    /**
     * Memeriksa durasi inaktivitas pengguna yang sedang login.
     * Jika melebihi batas waktu (timeout), pengguna otomatis di-logout dan diarahkan ke halaman login.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $timeoutSeconds = (int) config(
                'session.timeout_seconds',
                env('SESSION_TIMEOUT_SECONDS', ((int) env('SESSION_TIMEOUT_MINUTES', 30)) * 60)
            );

            $lastActivity = $request->session()->get('last_activity_time');

            if ($lastActivity !== null && (time() - (int) $lastActivity) > $timeoutSeconds) {
                $isDoctor = $request->is('dokter/*');
                $redirectRoute = $isDoctor ? 'login.dokter' : 'login';

                $durationText = $timeoutSeconds >= 60
                    ? round($timeoutSeconds / 60).' menit'
                    : "{$timeoutSeconds} detik";

                Auth::logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => "Sesi Anda telah berakhir karena tidak ada aktivitas selama {$durationText}.",
                    ], 401);
                }

                return redirect()->route($redirectRoute)->with(
                    'peringatan',
                    "Sesi Anda telah berakhir karena tidak ada aktivitas selama {$durationText}. Silakan masuk kembali."
                );
            }

            $request->session()->put('last_activity_time', time());
        }

        return $next($request);
    }
}
