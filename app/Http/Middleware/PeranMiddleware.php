<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PeranMiddleware
{
    private const ACCOUNT_UNAVAILABLE_MESSAGE = 'Akun Anda tidak dapat digunakan saat ini. Silakan hubungi administrator untuk mendapatkan bantuan.';

    private const ACCESS_DENIED_MESSAGE = 'Anda tidak memiliki izin untuk mengakses halaman ini. Silakan hubungi administrator jika membutuhkan bantuan.';

    public function handle(Request $request, Closure $next, string $peran): Response
    {
        if (! in_array($peran, ['admin_dapur', 'admin_keuangan'], true)) {
            abort(403, self::ACCESS_DENIED_MESSAGE);
        }

        $pengguna = $request->user();

        if ($pengguna === null) {
            return redirect()->route('login')->withErrors([
                'login' => 'Silakan login untuk mengakses halaman staf.',
            ]);
        }

        if ((int) $pengguna->status_aktif !== 1) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => self::ACCOUNT_UNAVAILABLE_MESSAGE,
                ], 401);
            }

            return redirect()->route('login')->withErrors([
                'login' => self::ACCOUNT_UNAVAILABLE_MESSAGE,
            ]);
        }

        if ($pengguna->peran !== $peran) {
            abort(403, self::ACCESS_DENIED_MESSAGE);
        }

        return $next($request);
    }
}
