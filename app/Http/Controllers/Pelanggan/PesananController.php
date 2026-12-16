<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\KirimPesananRequest;
use App\Models\Pesanan;
use App\Services\KeranjangService;
use App\Services\PesananService;
use App\Services\SesiMejaService;
use Illuminate\Database\LostConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PDOException;

class PesananController extends Controller
{
    private const KERANJANG_KOSONG = 'Keranjang masih kosong. Pilih minimal satu menu sebelum mengirim pesanan.';

    private const GAGAL_SIMPAN = 'Pesanan belum dapat disimpan. Silakan coba lagi atau hubungi petugas restoran.';

    public function store(
        string $kode_qr,
        KirimPesananRequest $request,
        SesiMejaService $sesiMejaService,
        KeranjangService $keranjangService,
        PesananService $pesananService
    ): RedirectResponse {
        $hasil = $sesiMejaService->konteksAktif($kode_qr, $request->session());

        $sesi = $sesiMejaService->sesiUntukStatus($hasil['meja'], $hasil['konteks']);
        if ($sesi !== null && $sesi->status_sesi === 'ditutup') {
            $keranjangService->bersihkan($request->session(), $kode_qr);

            return redirect()->route('meja.keranjang.index', ['kode_qr' => $kode_qr])
                ->withErrors(['pesanan' => 'Sesi meja ini telah ditutup. Silakan pindai ulang QR Code pada meja untuk memulai pesanan baru.']);
        }

        if ($keranjangService->kosong($request->session(), $kode_qr)) {
            return redirect()->route('meja.keranjang.index', ['kode_qr' => $kode_qr])
                ->withErrors(['pesanan' => self::KERANJANG_KOSONG]);
        }

        try {
            $pesanan = $pesananService->buatPesanan(
                $hasil['meja'],
                $hasil['konteks'],
                $keranjangService->isi($request->session(), $kode_qr)
            );
        } catch (ValidationException $exception) {
            if (
                isset($exception->errors()['pesanan'])
                && str_contains(implode(' ', $exception->errors()['pesanan']), 'Sesi meja')
            ) {
                $keranjangService->bersihkan($request->session(), $kode_qr);
            }

            return redirect()->route('meja.keranjang.index', ['kode_qr' => $kode_qr])
                ->withErrors($exception->errors());
        } catch (PDOException|LostConnectionException $exception) {
            report($exception);

            return redirect()->route('meja.keranjang.index', ['kode_qr' => $kode_qr])
                ->withErrors(['pesanan' => self::GAGAL_SIMPAN]);
        }

        $keranjangService->bersihkan($request->session(), $kode_qr);
        $sesiMejaService->perbaruiSesiRef(
            $request->session(),
            $kode_qr,
            (int) $pesanan->id_sesi
        );

        return redirect()->route('meja.pesanan.konfirmasi', [
            'kode_qr' => $kode_qr,
            'id_pesanan' => $pesanan->id_pesanan,
        ])->with('order_sent', 'Pesanan berhasil dikirim');
    }

    public function konfirmasi(
        string $kode_qr,
        int $id_pesanan,
        Request $request,
        SesiMejaService $sesiMejaService
    ): View {
        $hasil = $sesiMejaService->konteksAktif($kode_qr, $request->session());
        $sesiRef = $hasil['konteks']['sesi_ref'];

        abort_if($sesiRef === null, 404);

        $pesanan = Pesanan::query()
            ->with('detailPesanan.menu.kategori')
            ->where('id_sesi', (int) $sesiRef)
            ->findOrFail($id_pesanan);

        $kelompokKategori = $pesanan->detailPesanan
            ->groupBy(fn ($detail) => $detail->menu?->id_kategori ?? 'tanpa-kategori')
            ->map(fn ($details) => $details
                ->sortBy(fn ($detail) => mb_strtolower($detail->menu?->nama_menu ?? ''))
                ->values())
            ->sortBy(fn ($details) => mb_strtolower(
                $details->first()->menu?->kategori?->nama_kategori ?? 'Kategori lainnya'
            ));

        return view('pelanggan.konfirmasi', [
            'kodeQr' => $kode_qr,
            'pesanan' => $pesanan,
            'kelompokKategori' => $kelompokKategori,
        ]);
    }
}
