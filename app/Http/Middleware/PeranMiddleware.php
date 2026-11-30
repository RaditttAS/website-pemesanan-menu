<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PeranMiddleware
{
    public function handle(Request $request, Closure $next, string $peran): Response
    {
        if (! in_array($peran, ['admin_dapur', 'admin_keuangan'], true)) {
            abort(403);
        }

        $pengguna = $request->user();

        if ($pengguna === null) {
            return redirect()->route('login')->withErrors([
                'login' => 'Silakan login untuk mengakses halaman staf.',
            ]);
        }

        if ($pengguna->peran !== $peran) {
            abort(403);
        }

        return $next($request);
    }
}
