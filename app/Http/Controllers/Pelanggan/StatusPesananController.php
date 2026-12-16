<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\SesiMeja;
use App\Services\SesiMejaService;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class StatusPesananController extends Controller
{
    private const STATUS_LABEL = [
        'menunggu' => 'Menunggu',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];

    private const PESANAN_KOSONG = 'Belum ada pesanan. Silakan pilih menu dan kirim pesanan Anda.';

    private const SESI_DITUTUP = 'Sesi meja ini sudah ditutup. Terima kasih. Pindai ulang QR Code untuk memesan kembali.';

    public function index(
        string $kode_qr,
        Request $request,
        SesiMejaService $sesiMejaService
    ): View {
        $hasil = $sesiMejaService->konteksAktif($kode_qr, $request->session());
        $sesi = $sesiMejaService->sesiUntukStatus($hasil['meja'], $hasil['konteks']);

        if (
            $sesi !== null
            && $sesi->status_sesi === 'aktif'
            && $hasil['konteks']['sesi_ref'] === null
        ) {
            $sesiMejaService->perbaruiSesiRef(
                $request->session(),
                $kode_qr,
                (int) $sesi->id_sesi
            );
        }

        $pesanan = $this->pesananUntukSesi($sesi);

        return view('pelanggan.status', [
            'kodeQr' => $kode_qr,
            'meja' => $hasil['meja'],
            'sesi' => $sesi,
            'pesanan' => $pesanan,
            'totalValidSen' => $this->totalValidSen($sesi),
            'statusLabel' => self::STATUS_LABEL,
            'pesananKosong' => self::PESANAN_KOSONG,
            'sesiDitutup' => self::SESI_DITUTUP,
        ]);
    }

    public function data(
        string $kode_qr,
        Request $request,
        SesiMejaService $sesiMejaService
    ): JsonResponse {
        $hasil = $sesiMejaService->konteksAktif($kode_qr, $request->session());
        $sesi = $sesiMejaService->sesiUntukStatus($hasil['meja'], $hasil['konteks']);
        $pesanan = $this->pesananUntukSesi($sesi);
        $sesiAktif = $sesi !== null && $sesi->status_sesi === 'aktif';
        $sesiDitutup = $sesi !== null && $sesi->status_sesi === 'ditutup';
        $totalValidSen = $this->totalValidSen($sesi);

        return response()->json([
            'orders' => $pesanan->map(fn (Pesanan $item): array => $this->dataPesanan($item))->values(),
            'total_valid_sen' => $totalValidSen,
            'total_valid' => Format::rupiahDariSen($totalValidSen),
            'session_active' => $sesiAktif,
            'session_closed' => $sesiDitutup,
            'empty_message' => self::PESANAN_KOSONG,
            'closed_message' => self::SESI_DITUTUP,
        ]);
    }

    private function pesananUntukSesi(?SesiMeja $sesi): Collection
    {
        if ($sesi === null) {
            return collect();
        }

        return Pesanan::query()
            ->with(['detailPesanan.menu.kategori'])
            ->where('id_sesi', $sesi->id_sesi)
            ->orderByDesc('waktu_pesan')
            ->orderByDesc('id_pesanan')
            ->get();
    }

    private function totalValidSen(?SesiMeja $sesi): int
    {
        if ($sesi === null) {
            return 0;
        }

        $total = Pesanan::query()
            ->where('id_sesi', $sesi->id_sesi)
            ->whereIn('status_pesanan', ['menunggu', 'diproses', 'selesai'])
            ->sum('total_pesanan');

        return Format::desimalKeSen($total ?? 0);
    }

    private function dataPesanan(Pesanan $pesanan): array
    {
        $status = (string) $pesanan->status_pesanan;
        $alasan = in_array($status, ['ditolak', 'dibatalkan'], true)
            ? $pesanan->alasan_pembatalan
            : null;

        return [
            'id_pesanan' => (int) $pesanan->id_pesanan,
            'waktu_pesan' => Format::tanggalWaktu($pesanan->waktu_pesan),
            'waktu_pesan_jam' => Carbon::parse($pesanan->waktu_pesan)->format('H:i'),
            'waktu_diproses' => $pesanan->waktu_diproses === null
                ? null
                : Carbon::parse($pesanan->waktu_diproses)->format('H:i'),
            'waktu_selesai' => $pesanan->waktu_selesai === null
                ? null
                : Carbon::parse($pesanan->waktu_selesai)->format('H:i'),
            'status_pesanan' => $status,
            'status_label' => self::STATUS_LABEL[$status] ?? $status,
            'alasan' => $alasan,
            'pesan_status' => $alasan === null
                ? null
                : sprintf(
                    'Pesanan #%d %s. Alasan: %s.',
                    $pesanan->id_pesanan,
                    $status,
                    $alasan
                ),
            'total' => Format::rupiah($pesanan->total_pesanan),
            'items' => $pesanan->detailPesanan->map(fn ($detail): array => [
                'id_kategori' => $detail->menu?->id_kategori,
                'nama_kategori' => $detail->menu?->kategori?->nama_kategori ?? 'Kategori lainnya',
                'nama_menu' => $detail->menu?->nama_menu ?? 'Menu tidak tersedia',
                'jumlah' => (int) $detail->jumlah,
                'subtotal' => Format::rupiahDariSen(
                    Format::desimalKeSen($detail->harga_satuan) * (int) $detail->jumlah
                ),
            ])->values(),
        ];
    }
}
