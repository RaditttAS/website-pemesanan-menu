<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Services\KeranjangService;
use App\Services\SesiMejaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(
        string $kode_qr,
        Request $request,
        SesiMejaService $sesiMejaService,
        KeranjangService $keranjangService
    ): View {
        $hasilPindai = $sesiMejaService->pindai($kode_qr, $request->session());

        return $this->tampilkanMenu($kode_qr, $hasilPindai, $keranjangService, $request);
    }

    public function lihat(
        string $kode_qr,
        Request $request,
        SesiMejaService $sesiMejaService,
        KeranjangService $keranjangService
    ): View {
        $hasilKonteks = $sesiMejaService->konteksAktif($kode_qr, $request->session());

        return $this->tampilkanMenu($kode_qr, $hasilKonteks, $keranjangService, $request);
    }

    private function tampilkanMenu(
        string $kode_qr,
        array $hasil,
        KeranjangService $keranjangService,
        Request $request
    ): View {
        $categories = Kategori::query()
            ->where('status_aktif', 1)
            ->whereHas('menus', fn ($query) => $query->where('status_aktif', 1))
            ->with(['menus' => function ($query): void {
                $query->where('status_aktif', 1)
                    ->orderBy('nama_menu');
            }])
            ->orderBy('nama_kategori')
            ->get();

        return view('pelanggan.menu', [
            'kodeQr' => $kode_qr,
            'meja' => $hasil['meja'],
            'konteks' => $hasil['konteks'],
            'categories' => $categories,
            'jumlahItem' => $keranjangService->rincian($request->session(), $kode_qr)['jumlah_item'],
        ]);
    }
}
