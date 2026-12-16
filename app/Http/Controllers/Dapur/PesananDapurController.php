<?php

namespace App\Http\Controllers\Dapur;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PesananDapurController extends Controller
{
    private const STATUS = [
        'menunggu' => 'Menunggu',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];

    public function index(Request $request): View
    {
        $status = $request->query('status', 'semua');
        $this->validasiFilter($status);

        $pesanan = $this->kueriPesanan($status)->get();
        $jumlah = [];

        foreach (array_keys(self::STATUS) as $namaStatus) {
            $jumlah[$namaStatus] = Pesanan::query()->where('status_pesanan', $namaStatus)->count();
        }

        return view('dapur.pesanan', [
            'pesanan' => $pesanan,
            'jumlah' => $jumlah,
            'statusAktif' => $status,
            'statusLabel' => self::STATUS,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $status = $request->query('status', 'semua');
        $this->validasiFilter($status);

        $pesanan = $this->kueriPesanan($status)->get();

        return response()->json([
            'orders' => $pesanan->map(fn (Pesanan $item): array => [
                'id' => (int) $item->id_pesanan,
                'meja' => $item->sesiMeja?->meja?->nomor_meja ?? '—',
                'waktu' => Format::tanggalWaktu($item->waktu_pesan),
                'status' => $item->status_pesanan,
                'status_label' => self::STATUS[$item->status_pesanan] ?? $item->status_pesanan,
                'items' => $item->detailPesanan->map(fn ($detail): array => [
                    'jumlah' => (int) $detail->jumlah,
                    'nama' => $detail->menu?->nama_menu ?? 'Menu tidak tersedia',
                ])->values(),
            ])->values(),
            'counts' => collect(self::STATUS)->mapWithKeys(fn ($label, $namaStatus): array => [
                $namaStatus => Pesanan::query()->where('status_pesanan', $namaStatus)->count(),
            ]),
        ]);
    }

    public function show(int $id_pesanan): View
    {
        $pesanan = Pesanan::query()
            ->with(['sesiMeja.meja', 'detailPesanan.menu'])
            ->findOrFail($id_pesanan);

        return view('dapur.detail-pesanan', [
            'pesanan' => $pesanan,
            'statusLabel' => self::STATUS,
        ]);
    }

    public function formAlasan(int $id_pesanan, Request $request): View
    {
        $pesanan = Pesanan::query()
            ->with(['sesiMeja.meja', 'detailPesanan.menu'])
            ->findOrFail($id_pesanan);
        $aksi = $request->query('aksi');
        $statusYangSesuai = ($aksi === 'ditolak' && $pesanan->status_pesanan === 'menunggu')
            || ($aksi === 'dibatalkan' && $pesanan->status_pesanan === 'diproses');

        abort_unless($statusYangSesuai, 404);

        return view('dapur.alasan', [
            'pesanan' => $pesanan,
            'aksi' => $aksi,
            'judul' => $aksi === 'ditolak' ? 'Tolak Pesanan' : 'Batalkan Pesanan',
        ]);
    }

    public function ubahStatus(int $id_pesanan, Request $request): RedirectResponse
    {
        $data = $request->validate([
            'status_pesanan' => ['required', 'in:diproses,selesai'],
        ]);

        DB::transaction(function () use ($id_pesanan, $data, $request): void {
            $pesanan = Pesanan::query()->whereKey($id_pesanan)->lockForUpdate()->firstOrFail();
            $tujuan = $data['status_pesanan'];
            $transisiValid = ($pesanan->status_pesanan === 'menunggu' && $tujuan === 'diproses')
                || ($pesanan->status_pesanan === 'diproses' && $tujuan === 'selesai');

            if (! $transisiValid) {
                throw ValidationException::withMessages([
                    'status_pesanan' => 'Status pesanan ini sudah berubah atau tidak dapat diproses lagi.',
                ]);
            }

            $pesanan->status_pesanan = $tujuan;
            if ($tujuan === 'diproses') {
                $pesanan->waktu_diproses = now();
            } else {
                $pesanan->waktu_selesai = now();
            }
            $pesanan->id_pengguna_pengubah = $request->user()->id_pengguna;
            $pesanan->save();
        });

        return redirect()->route('dapur.pesanan.show', ['id_pesanan' => $id_pesanan])
            ->with('status', 'Status pesanan berhasil diperbarui.');
    }

    public function beriAlasan(int $id_pesanan, Request $request): RedirectResponse
    {
        $request->merge([
            'alasan' => is_string($request->input('alasan')) ? trim($request->input('alasan')) : $request->input('alasan'),
        ]);
        $data = $request->validate([
            'aksi' => ['required', 'in:ditolak,dibatalkan'],
            'alasan' => ['required', 'string', 'max:255'],
        ], [
            'alasan.required' => 'Alasan wajib diisi.',
            'alasan.max' => 'Alasan maksimal 255 karakter.',
        ]);

        DB::transaction(function () use ($id_pesanan, $data, $request): void {
            $pesanan = Pesanan::query()->whereKey($id_pesanan)->lockForUpdate()->firstOrFail();
            $statusDiizinkan = ($data['aksi'] === 'ditolak' && $pesanan->status_pesanan === 'menunggu')
                || ($data['aksi'] === 'dibatalkan' && $pesanan->status_pesanan === 'diproses');

            if (! $statusDiizinkan) {
                throw ValidationException::withMessages([
                    'aksi' => 'Pesanan ini sudah selesai atau statusnya tidak sesuai untuk tindakan tersebut.',
                ]);
            }

            $pesanan->status_pesanan = $data['aksi'];
            $pesanan->alasan_pembatalan = $data['alasan'];
            $pesanan->id_pengguna_pengubah = $request->user()->id_pengguna;
            $pesanan->save();
        });

        return redirect()->route('dapur.pesanan.show', ['id_pesanan' => $id_pesanan])
            ->with('status', 'Status pesanan dan alasan berhasil disimpan.');
    }

    private function kueriPesanan(string $status)
    {
        return Pesanan::query()
            ->with(['sesiMeja.meja', 'detailPesanan.menu'])
            ->when($status !== 'semua', fn ($query) => $query->where('status_pesanan', $status))
            ->orderByRaw("CASE status_pesanan WHEN 'menunggu' THEN 1 WHEN 'diproses' THEN 2 WHEN 'selesai' THEN 3 WHEN 'ditolak' THEN 4 WHEN 'dibatalkan' THEN 5 ELSE 6 END")
            ->orderByDesc('waktu_pesan')
            ->orderByDesc('id_pesanan');
    }

    private function validasiFilter(mixed $status): void
    {
        if (! is_string($status) || ($status !== 'semua' && ! array_key_exists($status, self::STATUS))) {
            throw ValidationException::withMessages([
                'status' => 'Filter status pesanan tidak valid.',
            ]);
        }
    }
}
