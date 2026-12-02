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

        return $this->tampilkanMenu($kode_qr, $hasilPindai, $sesiMejaService, $keranjangService, $request);
    }

    public function lihat(
        string $kode_qr,
        Request $request,
        SesiMejaService $sesiMejaService,
        KeranjangService $keranjangService
    ): View {
        $hasilKonteks = $sesiMejaService->konteksAktif($kode_qr, $request->session());

        return $this->tampilkanMenu($kode_qr, $hasilKonteks, $sesiMejaService, $keranjangService, $request);
    }

    private function tampilkanMenu(
        string $kode_qr,
        array $hasil,
        SesiMejaService $sesiMejaService,
        KeranjangService $keranjangService,
        Request $request
    ): View {
        $sesi = $sesiMejaService->sesiUntukStatus($hasil['meja'], $hasil['konteks']);
        $sesiDitutup = $sesi !== null && $sesi->status_sesi === 'ditutup';
        $jumlahPesananSesi = $sesi !== null && $sesi->status_sesi === 'aktif'
            ? $sesi->pesanan()->count()
            : 0;

        if ($sesiDitutup) {
            $keranjangService->bersihkan($request->session(), $kode_qr);
        }

        $categories = Kategori::query()
            ->where('status_aktif', 1)
            ->whereHas('menus')
            ->with(['menus' => function ($query): void {
                $query->orderBy('nama_menu');
            }])
            ->orderBy('nama_kategori')
            ->get();

        return view('pelanggan.menu', [
            'kodeQr' => $kode_qr,
            'meja' => $hasil['meja'],
            'sesi' => $sesi,
            'jumlahPesananSesi' => $jumlahPesananSesi,
            'konteks' => $hasil['konteks'],
            'sesiDitutup' => $sesiDitutup,
            'categories' => $categories,
            'rincianKeranjang' => $keranjangService->rincian($request->session(), $kode_qr),
        ]);
    }
}
