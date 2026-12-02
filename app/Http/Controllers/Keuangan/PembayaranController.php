<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\SesiMeja;
use App\Services\PembayaranService;
use App\Services\TagihanService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    public function store(
        int $id_sesi,
        Request $request,
        PembayaranService $pembayaranService
    ): RedirectResponse {
        $data = $request->validate([
            'metode_pembayaran' => ['required', 'in:QRIS,Tunai'],
            'jumlah_diterima' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999.99'],
        ], [
            'metode_pembayaran.required' => 'Pilih metode pembayaran.',
            'metode_pembayaran.in' => 'Metode pembayaran tidak valid.',
            'jumlah_diterima.required' => 'Jumlah diterima wajib diisi.',
            'jumlah_diterima.numeric' => 'Jumlah diterima harus berupa angka.',
            'jumlah_diterima.gt' => 'Jumlah diterima harus lebih dari Rp 0.',
            'jumlah_diterima.decimal' => 'Jumlah diterima maksimal memiliki dua angka desimal.',
        ]);

        $pembayaranService->catat(
            $id_sesi,
            $request->user(),
            $data['metode_pembayaran'],
            $data['jumlah_diterima']
        );

        return redirect()->route('keuangan.pembayaran.konfirmasi', ['id_sesi' => $id_sesi])
            ->with('status', 'Pembayaran berhasil dicatat.');
    }

    public function konfirmasi(int $id_sesi, TagihanService $tagihanService): View
    {
        $sesi = SesiMeja::query()
            ->with(['meja', 'pembayaran'])
            ->findOrFail($id_sesi);
        $pembayaran = $sesi->pembayaran;

        abort_if($pembayaran === null, 404);

        $ringkasan = $tagihanService->ringkasan($sesi);
        $diterimaSen = Format::desimalKeSen($pembayaran->jumlah_diterima);

        return view('keuangan.konfirmasi-pembayaran', [
            'sesi' => $sesi,
            'pembayaran' => $pembayaran,
            'ringkasan' => $ringkasan,
            'kembalianSen' => max(0, $diterimaSen - $ringkasan['total_sen']),
            'semuaSelesai' => $ringkasan['semua_selesai'],
            'pembayaranLunas' => (int) $pembayaran->status_lunas === 1
                && $diterimaSen >= $ringkasan['total_sen'],
        ]);
    }
}
