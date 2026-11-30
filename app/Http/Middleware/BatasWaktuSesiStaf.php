<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BatasWaktuSesiStaf
{
    private const INACTIVITY_LIMIT_SECONDS = 1800;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return $next($request);
        }

        $isPollingRequest = $request->is('dapur/pesanan/data');
        $lastActivity = $request->session()->get('aktivitas_terakhir');
        $now = now()->timestamp;

        if (
            ! is_numeric($lastActivity)
            || $now - (int) $lastActivity >= self::INACTIVITY_LIMIT_SECONDS
        ) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($isPollingRequest) {
                return response()->json([
                    'message' => 'Sesi berakhir karena tidak ada aktivitas selama 30 menit. Silakan login kembali.',
                ], 401);
            }

            return redirect()->route('login')->withErrors([
                'login' => 'Sesi berakhir karena tidak ada aktivitas selama 30 menit. Silakan login kembali.',
            ]);
        }

        if (! $isPollingRequest) {
            $request->session()->put('aktivitas_terakhir', $now);
        }

        return $next($request);
    }
}
