<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\KirimPesananRequest;
use App\Services\KeranjangService;
use App\Services\PesananService;
use App\Services\SesiMejaService;
use Illuminate\Database\LostConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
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

        return redirect()->route('meja.status', ['kode_qr' => $kode_qr])
            ->with('status', sprintf(
                'Pesanan berhasil dikirim. Nomor pesanan Anda: #%d.',
                $pesanan->id_pesanan
            ));
    }
}
