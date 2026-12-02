<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\SesiMeja;
use App\Services\TagihanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class SesiMejaController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'aktif');

        if (! in_array($status, ['aktif', 'ditutup'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Filter sesi meja tidak valid.',
            ]);
        }

        $jumlahSesi = SesiMeja::query()
            ->selectRaw('status_sesi, COUNT(*) as jumlah')
            ->groupBy('status_sesi')
            ->pluck('jumlah', 'status_sesi');

        $sesi = SesiMeja::query()
            ->with(['meja', 'pembayaran'])
            ->withCount('pesanan')
            ->where('status_sesi', $status)
            ->orderByDesc('waktu_buka')
            ->paginate(12)
            ->withQueryString();

        return view('keuangan.tagihan', [
            'sesi' => $sesi,
            'statusAktif' => $status,
            'jumlahSesi' => $jumlahSesi,
        ]);
    }

    public function show(int $id_sesi, TagihanService $tagihanService): View
    {
        $sesi = SesiMeja::query()
            ->with(['meja', 'pembayaran.penggunaPencatat'])
            ->findOrFail($id_sesi);
        $ringkasan = $tagihanService->ringkasan($sesi);

        return view('keuangan.tagihan-detail', [
            'sesi' => $sesi,
            'ringkasan' => $ringkasan,
            'sesiAktif' => $sesi->status_sesi === 'aktif',
            'pembayaran' => $sesi->pembayaran,
        ]);
    }

    public function tutup(int $id_sesi, TagihanService $tagihanService): RedirectResponse
    {
        $tagihanService->tutupSesi($id_sesi);

        return redirect()->route('keuangan.tagihan.show', ['id_sesi' => $id_sesi])
            ->with('status', 'Sesi meja berhasil ditutup. Riwayat tagihan kini hanya dapat dilihat.');
    }
}
