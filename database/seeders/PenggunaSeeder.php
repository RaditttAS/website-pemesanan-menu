<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use Illuminate\Database\QueryException;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'nama_lengkap' => 'Admin Dapur',
                'username' => config('seeding.admin_dapur.username'),
                'password' => config('seeding.admin_dapur.password'),
                'peran' => 'admin_dapur',
            ],
            [
                'nama_lengkap' => 'Admin Keuangan',
                'username' => config('seeding.admin_keuangan.username'),
                'password' => config('seeding.admin_keuangan.password'),
                'peran' => 'admin_keuangan',
            ],
        ];

        foreach ($accounts as $account) {
            $this->validateCredentials($account);
        }

        if (mb_strtolower($accounts[0]['username']) === mb_strtolower($accounts[1]['username'])) {
            throw new RuntimeException('Username Admin Dapur dan Admin Keuangan harus berbeda.');
        }

        DB::transaction(function () use ($accounts): void {
            foreach ($accounts as $account) {
                $this->seedAccount($account);
            }
        });
    }

    private function validateCredentials(array $account): void
    {
        $roleLabel = $account['nama_lengkap'];
        $username = $account['username'];
        $password = $account['password'];

        if (! is_string($username) || trim($username) === '') {
            throw new RuntimeException("Username untuk {$roleLabel} belum diatur pada konfigurasi environment.");
        }

        if (mb_strlen($username) > 50) {
            throw new RuntimeException("Username untuk {$roleLabel} melebihi batas 50 karakter.");
        }

        if (! is_string($password) || mb_strlen($password) < 8) {
            throw new RuntimeException("Password untuk {$roleLabel} harus diatur dan memiliki minimal 8 karakter.");
        }
    }

    private function seedAccount(array $account): void
    {
        $pengguna = Pengguna::query()
            ->where('username', $account['username'])
            ->first();

        if ($pengguna !== null) {
            $this->ensureExistingAccountMatches($pengguna, $account);

            return;
        }

        $pengguna = new Pengguna();
        $pengguna->nama_lengkap = $account['nama_lengkap'];
        $pengguna->username = $account['username'];
        $pengguna->password_hash = Hash::make($account['password']);
        $pengguna->peran = $account['peran'];
        $pengguna->status_aktif = 1;

        try {
            $pengguna->save();
        } catch (QueryException $exception) {
            $existingPengguna = Pengguna::query()
                ->where('username', $account['username'])
                ->first();

            if ($existingPengguna === null) {
                throw $exception;
            }

            $this->ensureExistingAccountMatches($existingPengguna, $account);
        }
    }

    private function ensureExistingAccountMatches(Pengguna $pengguna, array $account): void
    {
        if (
            $pengguna->nama_lengkap !== $account['nama_lengkap']
            || $pengguna->peran !== $account['peran']
            || (int) $pengguna->status_aktif !== 1
        ) {
            throw new RuntimeException(
                'Username akun awal sudah digunakan oleh akun dengan data yang berbeda. '
                .'Atur username awal yang belum digunakan.'
            );
        }
    }
}
