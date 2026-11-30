<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Services\KeranjangService;
use App\Services\SesiMejaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class KeranjangController extends Controller
{
    private const JUMLAH_TIDAK_VALID = 'Jumlah harus berupa bilangan bulat minimal 1.';

    public function index(
        string $kode_qr,
        Request $request,
        SesiMejaService $sesiMejaService,
        KeranjangService $keranjangService
    ): View {
        $hasil = $sesiMejaService->konteksAktif($kode_qr, $request->session());

        return view('pelanggan.keranjang', [
            'kodeQr' => $kode_qr,
            'meja' => $hasil['meja'],
            'rincian' => $keranjangService->rincian($request->session(), $kode_qr),
        ]);
    }

    public function store(
        string $kode_qr,
        Request $request,
        SesiMejaService $sesiMejaService,
        KeranjangService $keranjangService
    ): RedirectResponse {
        $sesiMejaService->konteksAktif($kode_qr, $request->session());

        try {
            $validated = $request->validate([
                'id_menu' => ['required', 'integer', 'min:1'],
            ], [
                'id_menu.required' => 'Menu yang dipilih tidak valid.',
                'id_menu.integer' => 'Menu yang dipilih tidak valid.',
                'id_menu.min' => 'Menu yang dipilih tidak valid.',
            ]);

            $menu = $keranjangService->tambah(
                $request->session(),
                $kode_qr,
                (int) $validated['id_menu']
            );
        } catch (ValidationException $exception) {
            return redirect()->route('meja.menu.lihat', ['kode_qr' => $kode_qr])
                ->withErrors($exception->errors())
                ->withInput($request->except('_token'));
        }

        return redirect()->route('meja.menu.lihat', ['kode_qr' => $kode_qr])
            ->with('status', sprintf('"%s" ditambahkan ke keranjang.', $menu->nama_menu));
    }

    public function update(
        string $kode_qr,
        int $id_menu,
        Request $request,
        SesiMejaService $sesiMejaService,
        KeranjangService $keranjangService
    ): RedirectResponse {
        $sesiMejaService->konteksAktif($kode_qr, $request->session());
        try {
            $validated = $request->validate([
                'jumlah' => ['required', 'integer', 'min:1', 'max:99'],
            ], [
                'jumlah.required' => self::JUMLAH_TIDAK_VALID,
                'jumlah.integer' => self::JUMLAH_TIDAK_VALID,
                'jumlah.min' => self::JUMLAH_TIDAK_VALID,
                'jumlah.max' => self::JUMLAH_TIDAK_VALID,
            ]);

            $keranjangService->ubahJumlah(
                $request->session(),
                $kode_qr,
                $id_menu,
                (int) $validated['jumlah']
            );
        } catch (ValidationException $exception) {
            return redirect()->route('meja.keranjang.index', ['kode_qr' => $kode_qr])
                ->withErrors($exception->errors());
        }

        return redirect()->route('meja.keranjang.index', ['kode_qr' => $kode_qr]);
    }

    public function destroy(
        string $kode_qr,
        int $id_menu,
        Request $request,
        SesiMejaService $sesiMejaService,
        KeranjangService $keranjangService
    ): RedirectResponse {
        $sesiMejaService->konteksAktif($kode_qr, $request->session());
        try {
            $keranjangService->hapus($request->session(), $kode_qr, $id_menu);
        } catch (ValidationException $exception) {
            return redirect()->route('meja.keranjang.index', ['kode_qr' => $kode_qr])
                ->withErrors($exception->errors());
        }

        return redirect()->route('meja.keranjang.index', ['kode_qr' => $kode_qr]);
    }
}
