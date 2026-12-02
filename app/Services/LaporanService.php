<?php

namespace App\Services;

use App\Models\Pesanan;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LaporanService
{
    private const STATUS_BERLAKU = ['menunggu', 'diproses', 'selesai'];

    public function ringkasan(string $periode): array
    {
        [$mulai, $selesai, $label] = $this->rentang($periode);

        $pesananBerlaku = Pesanan::query()
            ->whereIn('status_pesanan', self::STATUS_BERLAKU)
            ->whereBetween('waktu_pesan', [$mulai, $selesai]);
        $totalTransaksiSen = Format::desimalKeSen((clone $pesananBerlaku)->sum('total_pesanan') ?? 0);
        $jumlahPesanan = (clone $pesananBerlaku)->count();

        $rincianPembayaran = DB::table('pembayaran')
            ->join('sesi_meja', 'sesi_meja.id_sesi', '=', 'pembayaran.id_sesi')
            ->join('pesanan', 'pesanan.id_sesi', '=', 'sesi_meja.id_sesi')
            ->where('pembayaran.status_lunas', 1)
            ->whereBetween('pembayaran.waktu_bayar', [$mulai, $selesai])
            ->whereIn('pesanan.status_pesanan', self::STATUS_BERLAKU)
            ->select('pembayaran.metode_pembayaran')
            ->selectRaw('SUM(pesanan.total_pesanan) AS total')
            ->groupBy('pembayaran.metode_pembayaran')
            ->get();

        $perMetode = ['Tunai' => 0, 'QRIS' => 0];

        foreach ($rincianPembayaran as $item) {
            $perMetode[$item->metode_pembayaran] = Format::desimalKeSen($item->total);
        }

        $pendapatanSen = array_sum($perMetode);
        $jumlahPembayaran = DB::table('pembayaran')
            ->whereBetween('waktu_bayar', [$mulai, $selesai])
            ->count();

        return [
            'periode' => $periode,
            'periode_label' => $label,
            'mulai' => $mulai,
            'selesai' => $selesai,
            'jumlah_pesanan' => $jumlahPesanan,
            'total_transaksi_sen' => $totalTransaksiSen,
            'pendapatan_sen' => $pendapatanSen,
            'selisih_sen' => max(0, $totalTransaksiSen - $pendapatanSen),
            'jumlah_pembayaran' => $jumlahPembayaran,
            'per_metode' => $perMetode,
        ];
    }

    private function rentang(string $periode): array
    {
        $sekarang = CarbonImmutable::now();

        return match ($periode) {
            'harian' => [
                $sekarang->startOfDay(),
                $sekarang->endOfDay(),
                'Hari ini',
            ],
            'mingguan' => [
                $sekarang->startOfWeek(CarbonImmutable::MONDAY),
                $sekarang->endOfWeek(CarbonImmutable::SUNDAY),
                'Minggu ini',
            ],
            'bulanan' => [
                $sekarang->startOfMonth(),
                $sekarang->endOfMonth(),
                'Bulan ini',
            ],
            default => throw ValidationException::withMessages([
                'periode' => 'Periode laporan tidak valid.',
            ]),
        };
    }
}
