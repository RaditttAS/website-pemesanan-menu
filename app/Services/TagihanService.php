<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\SesiMeja;
use App\Support\Format;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TagihanService
{
    private const STATUS_BERLAKU = ['menunggu', 'diproses', 'selesai'];

    public function ringkasan(SesiMeja $sesi): array
    {
        $pesanan = $sesi->pesanan()->with('detailPesanan.menu')->get();
        $berlaku = $pesanan->whereIn('status_pesanan', self::STATUS_BERLAKU);
        $totalSen = $berlaku->sum(fn (Pesanan $item): int => Format::desimalKeSen($item->total_pesanan));

        return [
            'pesanan' => $pesanan,
            'pesanan_berlaku' => $berlaku->values(),
            'pesanan_tidak_berlaku' => $pesanan
                ->whereIn('status_pesanan', ['ditolak', 'dibatalkan'])
                ->values(),
            'jumlah_pesanan_berlaku' => $berlaku->count(),
            'total_sen' => $totalSen,
            'semua_selesai' => $berlaku->isNotEmpty()
                && $berlaku->every(fn (Pesanan $item): bool => $item->status_pesanan === 'selesai'),
        ];
    }

    public function tutupSesi(int $idSesi): SesiMeja
    {
        return DB::transaction(function () use ($idSesi): SesiMeja {
            $sesi = SesiMeja::query()->whereKey($idSesi)->lockForUpdate()->firstOrFail();

            if ($sesi->status_sesi !== 'aktif') {
                throw ValidationException::withMessages([
                    'sesi' => 'Sesi ini sudah ditutup.',
                ]);
            }

            $ringkasan = $this->ringkasan($sesi);
            $pembayaran = Pembayaran::query()
                ->where('id_sesi', $sesi->id_sesi)
                ->lockForUpdate()
                ->first();

            if (! $ringkasan['semua_selesai']) {
                throw ValidationException::withMessages([
                    'sesi' => 'Sesi belum dapat ditutup. Selesaikan seluruh pesanan yang berlaku terlebih dahulu.',
                ]);
            }

            if ($pembayaran === null || (int) $pembayaran->status_lunas !== 1) {
                throw ValidationException::withMessages([
                    'sesi' => 'Sesi belum dapat ditutup sebelum pembayaran tercatat lunas.',
                ]);
            }

            if (Format::desimalKeSen($pembayaran->jumlah_diterima) < $ringkasan['total_sen']) {
                throw ValidationException::withMessages([
                    'sesi' => 'Ada pesanan baru setelah pembayaran dicatat. Perbarui pembayaran sebelum menutup sesi.',
                ]);
            }

            $sesi->status_sesi = 'ditutup';
            $sesi->waktu_tutup = now();
            $sesi->save();

            return $sesi;
        });
    }

}
