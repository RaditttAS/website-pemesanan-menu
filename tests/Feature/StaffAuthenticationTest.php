<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StaffAuthenticationTest extends TestCase
{
    private const LOGIN_FAILED_MESSAGE = 'Username atau kata sandi tidak sesuai. Silakan periksa kembali informasi login Anda.';

    private const ACCOUNT_UNAVAILABLE_MESSAGE = 'Akun Anda tidak dapat digunakan saat ini. Silakan hubungi administrator untuk mendapatkan bantuan.';

    private const ACCESS_DENIED_MESSAGE = 'Anda tidak memiliki izin untuk mengakses halaman ini. Silakan hubungi administrator jika membutuhkan bantuan.';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('pengguna', function (Blueprint $table): void {
            $table->increments('id_pengguna');
            $table->string('nama_lengkap', 100);
            $table->string('username', 50)->unique();
            $table->string('password_hash', 255);
            $table->string('peran', 30);
            $table->unsignedTinyInteger('status_aktif')->default(1);
        });

        Route::middleware(['web', 'auth', 'staff.timeout', 'peran:admin_dapur'])
            ->get('/__test/dapur', fn () => response('dapur'));

        Route::middleware(['web', 'auth', 'staff.timeout', 'peran:admin_keuangan'])
            ->get('/__test/keuangan', fn () => response('keuangan'));

        Route::middleware(['web', 'auth', 'staff.timeout'])
            ->get('/dapur/pesanan/data', fn () => response()->json(['data' => []]));
    }

    public function test_login_trims_username_and_redirects_dapur_staff(): void
    {
        $account = $this->createPengguna('admin_dapur');
        $passwordWithWhitespace = ' '.$account['password'].' ';
        $account['pengguna']->password_hash = Hash::make($passwordWithWhitespace);
        $account['pengguna']->save();

        $response = $this->post('/login', [
            'username' => ' '.$account['username'].' ',
            'password' => $passwordWithWhitespace,
        ]);

        $response->assertRedirect('/dapur/pesanan')
            ->assertSessionHas('aktivitas_terakhir')
            ->assertSessionHas('status');

        $this->assertAuthenticatedAs($account['pengguna']);
    }

    public function test_finance_staff_is_redirected_to_their_own_area(): void
    {
        $account = $this->createPengguna('admin_keuangan');

        $this->post('/login', [
            'username' => $account['username'],
            'password' => $account['password'],
        ])->assertRedirect('/keuangan/dashboard');

        $this->assertAuthenticatedAs($account['pengguna']);
    }

    public function test_inactive_and_unsupported_users_cannot_log_in(): void
    {
        $inactive = $this->createPengguna('admin_dapur', 0);
        $unsupported = $this->createPengguna('staf_lain');

        $this->post('/login', [
            'username' => $inactive['username'],
            'password' => $inactive['password'],
        ])->assertSessionHasErrors([
            'login' => self::ACCOUNT_UNAVAILABLE_MESSAGE,
        ]);

        $this->post('/login', [
            'username' => $unsupported['username'],
            'password' => $unsupported['password'],
        ])->assertSessionHasErrors([
            'login' => self::ACCESS_DENIED_MESSAGE,
        ]);

        $this->assertGuest();
    }

    public function test_unknown_username_and_incorrect_password_use_the_same_message(): void
    {
        $account = $this->createPengguna('admin_dapur');
        $unknownUsername = 'unknown-'.bin2hex(random_bytes(6));

        $this->from('/login')->post('/login', [
            'username' => $unknownUsername,
            'password' => $account['password'],
        ])->assertSessionHasErrors([
            'login' => self::LOGIN_FAILED_MESSAGE,
        ]);

        $this->from('/login')->post('/login', [
            'username' => $account['username'],
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors([
            'login' => self::LOGIN_FAILED_MESSAGE,
        ]);

        $this->assertGuest();
    }

    public function test_authentication_failure_is_rendered_once_on_the_login_page(): void
    {
        $response = $this->from('/login')
            ->followingRedirects()
            ->post('/login', [
                'username' => 'unknown-'.bin2hex(random_bytes(6)),
                'password' => 'incorrect-password',
            ]);

        $response->assertOk()
            ->assertSee(self::LOGIN_FAILED_MESSAGE);

        $this->assertSame(
            1,
            substr_count($response->getContent(), self::LOGIN_FAILED_MESSAGE)
        );
    }

    public function test_login_reports_required_fields_individually(): void
    {
        $this->from('/login')->post('/login', [
            'username' => '',
            'password' => '',
        ])->assertSessionHasErrors([
            'username' => 'Username wajib diisi.',
            'password' => 'Kata sandi wajib diisi.',
        ]);

        $this->assertGuest();
    }

    public function test_five_failed_attempts_lock_login_for_five_minutes(): void
    {
        $account = $this->createPengguna('admin_dapur');
        $badPassword = bin2hex(random_bytes(18));

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $response = $this->post('/login', [
                'username' => $account['username'],
                'password' => $badPassword,
            ]);
        }

        $response->assertSessionHasErrors('login');

        $this->post('/login', [
            'username' => $account['username'],
            'password' => $account['password'],
        ])->assertSessionHasErrors('login');

        $this->assertGuest();

        $this->travel(5)->minutes();

        $this->post('/login', [
            'username' => $account['username'],
            'password' => $account['password'],
        ])->assertRedirect('/dapur/pesanan');

        $this->assertAuthenticatedAs($account['pengguna']);
    }

    public function test_role_middleware_allows_only_the_matching_role(): void
    {
        $dapur = $this->createPengguna('admin_dapur');
        $keuangan = $this->createPengguna('admin_keuangan');
        $activity = now()->timestamp;

        $this->actingAs($dapur['pengguna'])
            ->withSession(['aktivitas_terakhir' => $activity])
            ->get('/__test/dapur')
            ->assertOk();

        $this->actingAs($keuangan['pengguna'])
            ->withSession(['aktivitas_terakhir' => $activity])
            ->get('/__test/dapur')
            ->assertForbidden()
            ->assertSee(self::ACCESS_DENIED_MESSAGE);
    }

    public function test_inactive_account_with_a_staff_session_is_logged_out_before_access(): void
    {
        $account = $this->createPengguna('admin_dapur', 0);

        $this->actingAs($account['pengguna'])
            ->withSession(['aktivitas_terakhir' => now()->timestamp])
            ->get('/__test/dapur')
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'login' => self::ACCOUNT_UNAVAILABLE_MESSAGE,
            ]);

        $this->assertGuest();
    }

    public function test_expired_staff_session_is_invalidated_and_redirected(): void
    {
        $account = $this->createPengguna('admin_dapur');

        $this->actingAs($account['pengguna'])
            ->withSession(['aktivitas_terakhir' => now()->timestamp - 1800])
            ->get('/__test/dapur')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_polling_does_not_extend_activity_and_expired_polling_returns_401(): void
    {
        $account = $this->createPengguna('admin_dapur');
        $activity = now()->timestamp;

        $this->actingAs($account['pengguna'])
            ->withSession(['aktivitas_terakhir' => $activity])
            ->get('/dapur/pesanan/data')
            ->assertOk();

        $this->assertSame($activity, session('aktivitas_terakhir'));

        $this->actingAs($account['pengguna'])
            ->withSession(['aktivitas_terakhir' => now()->timestamp - 1800])
            ->get('/dapur/pesanan/data')
            ->assertUnauthorized()
            ->assertJson([
                'message' => 'Sesi berakhir karena tidak ada aktivitas selama 30 menit. Silakan login kembali.',
            ]);

        $this->assertGuest();
    }

    public function test_unauthenticated_polling_returns_401(): void
    {
        $this->get('/dapur/pesanan/data')
            ->assertUnauthorized()
            ->assertJson([
                'message' => 'Silakan login untuk mengakses halaman staf.',
            ]);
    }

    public function test_unauthenticated_staff_page_redirects_to_login_with_message(): void
    {
            $this->get('/__test/dapur')
                ->assertRedirect('/login')
                ->assertSessionHasErrors('login');
    }

    public function test_logout_invalidates_the_staff_session(): void
    {
        $account = $this->createPengguna('admin_dapur');

        $this->actingAs($account['pengguna'])
            ->withSession(['aktivitas_terakhir' => now()->timestamp])
            ->post('/logout')
            ->assertRedirect('/login')
            ->assertSessionHas('status', 'Anda berhasil keluar dari sistem.');

        $this->assertGuest();
        $this->assertGuest('web');
    }

    public function test_login_page_has_a_csrf_protected_form(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('action="'.route('login.store').'"', false);
    }

    /**
     * @return array{pengguna: Pengguna, username: string, password: string}
     */
    private function createPengguna(string $peran, int $statusAktif = 1): array
    {
        $username = 'staf-'.bin2hex(random_bytes(6));
        $password = bin2hex(random_bytes(18));
        $pengguna = new Pengguna();
        $pengguna->nama_lengkap = 'Staf Pengujian';
        $pengguna->username = $username;
        $pengguna->password_hash = Hash::make($password);
        $pengguna->peran = $peran;
        $pengguna->status_aktif = $statusAktif;
        $pengguna->save();

        return [
            'pengguna' => $pengguna,
            'username' => $username,
            'password' => $password,
        ];
    }
}
