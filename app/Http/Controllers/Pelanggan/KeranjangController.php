<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Services\KeranjangService;
use App\Services\SesiMejaService;
use Illuminate\Http\JsonResponse;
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
        $sesi = $sesiMejaService->sesiUntukStatus($hasil['meja'], $hasil['konteks']);
        $sesiDitutup = $sesi !== null && $sesi->status_sesi === 'ditutup';

        if ($sesiDitutup) {
            $keranjangService->bersihkan($request->session(), $kode_qr);
        }

        $rincian = $keranjangService->rincian($request->session(), $kode_qr);
        $kelompokKategori = collect($rincian['items'])
            ->groupBy(fn (array $item) => $item['id_kategori'] ?? 'tanpa-kategori')
            ->map(fn ($items) => $items->sortBy('nama_menu')->values())
            ->sortBy(fn ($items) => mb_strtolower($items->first()['nama_kategori']));

        return view('pelanggan.keranjang', [
            'kodeQr' => $kode_qr,
            'meja' => $hasil['meja'],
            'sesiDitutup' => $sesiDitutup,
            'rincian' => $rincian,
            'kelompokKategori' => $kelompokKategori,
        ]);
    }

    public function store(
        string $kode_qr,
        Request $request,
        SesiMejaService $sesiMejaService,
        KeranjangService $keranjangService
    ): RedirectResponse|JsonResponse {
        $hasil = $sesiMejaService->konteksAktif($kode_qr, $request->session());
        if ($this->sesiDitutup($hasil, $sesiMejaService, $keranjangService, $request, $kode_qr)) {
            $message = 'Sesi meja telah ditutup. Keranjang dikosongkan; pindai ulang QR Code untuk memesan kembali.';
            if ($request->expectsJson()) {
                return response()->json(['errors' => ['keranjang' => [$message]]], 409);
            }

            return redirect()->route('meja.keranjang.index', ['kode_qr' => $kode_qr])
                ->withErrors(['keranjang' => $message]);
        }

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
            if ($request->expectsJson()) {
                return response()->json(['errors' => $exception->errors()], 422);
            }

            return redirect()->route('meja.menu.lihat', ['kode_qr' => $kode_qr])
                ->withErrors($exception->errors())
                ->withInput($request->except('_token'));
        }

        $message = 'Menu berhasil ditambahkan.';
        if ($request->expectsJson()) {
            $rincianKeranjang = $keranjangService->rincian($request->session(), $kode_qr);

            return response()->json([
                'message' => $message,
                'jumlah_item' => $rincianKeranjang['jumlah_item'],
            ]);
        }

        return redirect()->to(
            route('meja.menu.lihat', ['kode_qr' => $kode_qr]).'#menu-'.$menu->id_menu
        )
            ->with('menu_added', $message);
    }

    public function update(
        string $kode_qr,
        int $id_menu,
        Request $request,
        SesiMejaService $sesiMejaService,
        KeranjangService $keranjangService
    ): RedirectResponse {
        $hasil = $sesiMejaService->konteksAktif($kode_qr, $request->session());
        if ($this->sesiDitutup($hasil, $sesiMejaService, $keranjangService, $request, $kode_qr)) {
            return redirect()->route('meja.keranjang.index', ['kode_qr' => $kode_qr])
                ->withErrors(['keranjang' => 'Sesi meja telah ditutup. Keranjang dikosongkan; pindai ulang QR Code untuk memesan kembali.']);
        }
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
        $hasil = $sesiMejaService->konteksAktif($kode_qr, $request->session());
        if ($this->sesiDitutup($hasil, $sesiMejaService, $keranjangService, $request, $kode_qr)) {
            return redirect()->route('meja.keranjang.index', ['kode_qr' => $kode_qr])
                ->withErrors(['keranjang' => 'Sesi meja telah ditutup. Keranjang dikosongkan; pindai ulang QR Code untuk memesan kembali.']);
        }
        try {
            $keranjangService->hapus($request->session(), $kode_qr, $id_menu);
        } catch (ValidationException $exception) {
            return redirect()->route('meja.keranjang.index', ['kode_qr' => $kode_qr])
                ->withErrors($exception->errors());
        }

        return redirect()->route('meja.keranjang.index', ['kode_qr' => $kode_qr]);
    }

    private function sesiDitutup(
        array $hasil,
        SesiMejaService $sesiMejaService,
        KeranjangService $keranjangService,
        Request $request,
        string $kode_qr
    ): bool {
        $sesi = $sesiMejaService->sesiUntukStatus($hasil['meja'], $hasil['konteks']);

        if ($sesi === null || $sesi->status_sesi !== 'ditutup') {
            return false;
        }

        $keranjangService->bersihkan($request->session(), $kode_qr);

        return true;
    }
}
