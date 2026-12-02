<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Database\LostConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use PDOException;

class LoginController extends Controller
{
    private const LOGIN_FAILED_MESSAGE = 'Username atau kata sandi tidak sesuai. Silakan periksa kembali informasi login Anda.';

    private const ACCOUNT_UNAVAILABLE_MESSAGE = 'Akun Anda tidak dapat digunakan saat ini. Silakan hubungi administrator untuk mendapatkan bantuan.';

    private const ACCESS_DENIED_MESSAGE = 'Anda tidak memiliki izin untuk mengakses halaman ini. Silakan hubungi administrator jika membutuhkan bantuan.';

    private const MAX_FAILED_ATTEMPTS = 5;

    private const FAILED_ATTEMPT_WINDOW_SECONDS = 60;

    private const LOCKOUT_SECONDS = 300;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $username = $credentials['username'];
        [$attemptKey, $lockKey] = $this->limiterKeys($username, $request->ip() ?? 'unknown');

        $blockedUntil = Cache::get($lockKey);

        if (is_numeric($blockedUntil) && (int) $blockedUntil > now()->timestamp) {
            return $this->lockoutResponse((int) $blockedUntil - now()->timestamp, $username);
        }

        try {
            $authenticated = Auth::guard('web')->attempt([
                'username' => $username,
                'password' => $credentials['password'],
            ]);
        } catch (PDOException|LostConnectionException $exception) {
            report($exception);

            return redirect()->route('login')
                ->withInput(['username' => $username])
                ->withErrors([
                    'login' => 'Login sementara tidak dapat diproses karena gangguan sistem. Silakan coba kembali.',
                ]);
        }

        if ($authenticated) {
            RateLimiter::clear($attemptKey);
            Cache::forget($lockKey);
        }

        $pengguna = Auth::guard('web')->user();

        if (! $authenticated || $pengguna === null) {
            Auth::guard('web')->logout();
            $this->recordFailedAttempt($attemptKey, $lockKey);

            if (Cache::has($lockKey)) {
                $blockedUntil = (int) Cache::get($lockKey);

                return $this->lockoutResponse(max(1, $blockedUntil - now()->timestamp), $username);
            }

            return redirect()->route('login')
                ->withInput(['username' => $username])
                ->withErrors([
                    'login' => self::LOGIN_FAILED_MESSAGE,
                ]);
        }

        if ((int) $pengguna->status_aktif !== 1) {
            Auth::guard('web')->logout();
            $request->session()->regenerate();

            return redirect()->route('login')
                ->withInput(['username' => $username])
                ->withErrors(['login' => self::ACCOUNT_UNAVAILABLE_MESSAGE]);
        }

        if (! in_array($pengguna->peran, ['admin_dapur', 'admin_keuangan'], true)) {
            Auth::guard('web')->logout();
            $request->session()->regenerate();

            return redirect()->route('login')
                ->withInput(['username' => $username])
                ->withErrors(['login' => self::ACCESS_DENIED_MESSAGE]);
        }

        $request->session()->regenerate();
        $request->session()->put('aktivitas_terakhir', now()->timestamp);

        $destination = $pengguna->peran === 'admin_dapur'
            ? '/dapur/pesanan'
            : '/keuangan/dashboard';

        return redirect()->to($destination)->with(
            'status',
            sprintf('Login berhasil. Selamat datang, %s.', $pengguna->nama_lengkap)
        );
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda berhasil keluar dari sistem.');
    }

    private function recordFailedAttempt(string $attemptKey, string $lockKey): void
    {
        RateLimiter::hit($attemptKey, self::FAILED_ATTEMPT_WINDOW_SECONDS);

        if (RateLimiter::attempts($attemptKey) >= self::MAX_FAILED_ATTEMPTS) {
            $blockedUntil = now()->timestamp + self::LOCKOUT_SECONDS;
            Cache::put($lockKey, $blockedUntil, now()->addSeconds(self::LOCKOUT_SECONDS));
            RateLimiter::clear($attemptKey);
        }
    }

    private function lockoutResponse(int $secondsRemaining, string $username): RedirectResponse
    {
        $minutesRemaining = max(1, (int) ceil($secondsRemaining / 60));

        return redirect()->route('login')
            ->withInput(['username' => $username])
            ->withErrors([
                'login' => sprintf(
                    'Terlalu banyak percobaan login. Coba lagi dalam %d menit.',
                    $minutesRemaining
                ),
            ]);
    }

    /**
     * @return array{string, string}
     */
    private function limiterKeys(string $username, string $ipAddress): array
    {
        $identity = hash('sha256', mb_strtolower($username)."\0".$ipAddress);

        return [
            'auth:login:attempts:'.$identity,
            'auth:login:locked:'.$identity,
        ];
    }
}
