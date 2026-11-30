<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Pelanggan\KeranjangController;
use App\Http\Controllers\Pelanggan\MenuController;
use App\Http\Controllers\Pelanggan\PesananController;
use App\Http\Controllers\Pelanggan\StatusPesananController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('/meja/{kode_qr}')
    ->where(['kode_qr' => '[^/]+'])
    ->name('meja.')
    ->group(function (): void {
        Route::get('/', [MenuController::class, 'index'])->name('menu');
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
        Route::get('/status', [StatusPesananController::class, 'index'])->name('status');
        Route::get('/status/data', [StatusPesananController::class, 'data'])->name('status.data');
    });
