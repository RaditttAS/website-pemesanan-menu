<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Dapur\KetersediaanMenuController;
use App\Http\Controllers\Dapur\PesananDapurController;
use App\Http\Controllers\Keuangan\DashboardController;
use App\Http\Controllers\Keuangan\KategoriController;
use App\Http\Controllers\Keuangan\LaporanController;
use App\Http\Controllers\Keuangan\MejaController;
use App\Http\Controllers\Keuangan\MenuController as KeuanganMenuController;
use App\Http\Controllers\Keuangan\PembayaranController;
use App\Http\Controllers\Keuangan\SesiMejaController;
use App\Http\Controllers\Pelanggan\KeranjangController;
use App\Http\Controllers\Pelanggan\MenuController;
use App\Http\Controllers\Pelanggan\PesananController;
use App\Http\Controllers\Pelanggan\StatusPesananController;
use App\Http\Controllers\Pelanggan\SambutanController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('/meja/{kode_qr}')
    ->where(['kode_qr' => '[^/]+'])
    ->name('meja.')
    ->group(function (): void {
        Route::get('/', [SambutanController::class, 'index'])->name('menu');
        Route::get('/menu', [MenuController::class, 'lihat'])->name('menu.lihat');
        Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
        Route::post('/keranjang', [KeranjangController::class, 'store'])->name('keranjang.store');
        Route::patch('/keranjang/{id_menu}', [KeranjangController::class, 'update'])
            ->whereNumber('id_menu')
            ->name('keranjang.update');
        Route::delete('/keranjang/{id_menu}', [KeranjangController::class, 'destroy'])
            ->whereNumber('id_menu')
            ->name('keranjang.destroy');
        Route::post('/pesanan', [PesananController::class, 'store'])->name('pesanan.store');
        Route::get('/pesanan/{id_pesanan}/konfirmasi', [PesananController::class, 'konfirmasi'])
            ->whereNumber('id_pesanan')
            ->name('pesanan.konfirmasi');
        Route::get('/status', [StatusPesananController::class, 'index'])->name('status');
        Route::get('/status/data', [StatusPesananController::class, 'data'])->name('status.data');
    });

Route::middleware(['auth', 'staff.timeout', 'peran:admin_dapur'])
    ->prefix('/dapur')
    ->name('dapur.')
    ->group(function (): void {
        Route::get('/pesanan', [PesananDapurController::class, 'index'])->name('pesanan');
        Route::get('/pesanan/data', [PesananDapurController::class, 'data'])->name('pesanan.data');
        Route::get('/pesanan/{id_pesanan}', [PesananDapurController::class, 'show'])
            ->whereNumber('id_pesanan')
            ->name('pesanan.show');
        Route::get('/pesanan/{id_pesanan}/alasan', [PesananDapurController::class, 'formAlasan'])
            ->whereNumber('id_pesanan')
            ->name('pesanan.alasan.form');
        Route::patch('/pesanan/{id_pesanan}/status', [PesananDapurController::class, 'ubahStatus'])
            ->whereNumber('id_pesanan')
            ->name('pesanan.status');
        Route::post('/pesanan/{id_pesanan}/alasan', [PesananDapurController::class, 'beriAlasan'])
            ->whereNumber('id_pesanan')
            ->name('pesanan.alasan');
        Route::get('/menu-habis', [KetersediaanMenuController::class, 'index'])->name('menu');
        Route::patch('/menu-habis/{id_menu}', [KetersediaanMenuController::class, 'ubah'])
            ->whereNumber('id_menu')
            ->name('menu.status');
    });

Route::middleware(['auth', 'staff.timeout', 'peran:admin_keuangan'])
    ->prefix('/keuangan')
    ->name('keuangan.')
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/tagihan', [SesiMejaController::class, 'index'])->name('tagihan');
        Route::get('/tagihan/{id_sesi}', [SesiMejaController::class, 'show'])
            ->whereNumber('id_sesi')
            ->name('tagihan.show');
        Route::post('/tagihan/{id_sesi}/pembayaran', [PembayaranController::class, 'store'])
            ->whereNumber('id_sesi')
            ->name('pembayaran.store');
        Route::get('/tagihan/{id_sesi}/konfirmasi', [PembayaranController::class, 'konfirmasi'])
            ->whereNumber('id_sesi')
            ->name('pembayaran.konfirmasi');
        Route::patch('/tagihan/{id_sesi}/tutup', [SesiMejaController::class, 'tutup'])
            ->whereNumber('id_sesi')
            ->name('tagihan.tutup');
        Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori');
        Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
        Route::patch('/kategori/{id_kategori}', [KategoriController::class, 'update'])
            ->whereNumber('id_kategori')
            ->name('kategori.update');
        Route::get('/menu', [KeuanganMenuController::class, 'index'])->name('menu');
        Route::post('/menu', [KeuanganMenuController::class, 'store'])->name('menu.store');
        Route::patch('/menu/{id_menu}', [KeuanganMenuController::class, 'update'])
            ->whereNumber('id_menu')
            ->name('menu.update');
        Route::get('/meja', [MejaController::class, 'index'])->name('meja');
        Route::post('/meja', [MejaController::class, 'store'])->name('meja.store');
        Route::patch('/meja/{id_meja}', [MejaController::class, 'update'])
            ->whereNumber('id_meja')
            ->name('meja.update');
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
    });
