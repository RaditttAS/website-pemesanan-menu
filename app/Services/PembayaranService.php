<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\SesiMeja;
use App\Support\Format;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PembayaranService
{
    public function __construct(private readonly TagihanService $tagihanService) {}

    public function catat(
        int $idSesi,
        Pengguna $pengguna,
        string $metode,
        int|float|string $jumlahDiterima
    ): Pembayaran {
        return DB::transaction(function () use ($idSesi, $pengguna, $metode, $jumlahDiterima): Pembayaran {
            $sesi = SesiMeja::query()->whereKey($idSesi)->lockForUpdate()->firstOrFail();

            if ($sesi->status_sesi !== 'aktif') {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Sesi telah ditutup. Riwayat tagihan hanya dapat dilihat.',
                ]);
            }

            $ringkasan = $this->tagihanService->ringkasan($sesi);

            if ($ringkasan['jumlah_pesanan_berlaku'] === 0 || $ringkasan['total_sen'] < 1) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Belum ada pesanan berlaku yang dapat ditagihkan.',
                ]);
            }

            $diterimaSen = Format::desimalKeSen($jumlahDiterima);

            if ($metode === 'QRIS' && $diterimaSen !== $ringkasan['total_sen']) {
                throw ValidationException::withMessages([
                    'jumlah_diterima' => 'Pembayaran QRIS harus sama dengan total tagihan.',
                ]);
            }

            if ($metode === 'Tunai' && $diterimaSen < $ringkasan['total_sen']) {
                throw ValidationException::withMessages([
                    'jumlah_diterima' => 'Jumlah diterima tidak boleh kurang dari total tagihan.',
                ]);
            }

            $pembayaran = Pembayaran::query()
                ->where('id_sesi', $sesi->id_sesi)
                ->lockForUpdate()
                ->first() ?? new Pembayaran();

            $pembayaran->id_sesi = $sesi->id_sesi;
            $pembayaran->id_pengguna_pencatat = $pengguna->id_pengguna;
            $pembayaran->metode_pembayaran = $metode;
            $pembayaran->jumlah_diterima = Format::senKeDesimal($diterimaSen);
            $pembayaran->status_lunas = 1;
            $pembayaran->waktu_bayar = now();
            $pembayaran->save();

            return $pembayaran;
        });
    }
}
