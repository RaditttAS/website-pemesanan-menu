<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Meja;
use App\Services\QrCodeService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class MejaController extends Controller
{
    private const QR_ATTEMPTS = 3;

    public function index(Request $request, QrCodeService $qrCodeService): View
    {
        $meja = Meja::query()
            ->withCount([
                'sesiMeja as sesi_aktif_count' => fn ($query) => $query->where('status_sesi', 'aktif'),
            ])
            ->orderBy('nomor_meja')
            ->get();
        $qrSvg = null;
        $qrUrl = null;
        $mejaQr = null;

        if ($request->filled('id_meja')) {
            $mejaQr = Meja::query()->findOrFail($request->integer('id_meja'));
            $qrUrl = route('meja.menu', ['kode_qr' => $mejaQr->kode_qr]);
            $qrSvg = $qrCodeService->svg($qrUrl);
        }

        return view('keuangan.meja', compact('meja', 'mejaQr', 'qrSvg', 'qrUrl'));
    }

    public function store(Request $request, QrCodeService $qrCodeService): RedirectResponse
    {
        $data = $request->validate([
            'nomor_meja' => ['required', 'string', 'max:10', 'unique:meja,nomor_meja'],
        ], [
            'nomor_meja.required' => 'Nomor meja wajib diisi.',
            'nomor_meja.max' => 'Nomor meja maksimal 10 karakter.',
            'nomor_meja.unique' => 'Nomor meja sudah digunakan.',
        ]);

        for ($attempt = 1; $attempt <= self::QR_ATTEMPTS; $attempt++) {
            $meja = new Meja();
            $meja->nomor_meja = trim($data['nomor_meja']);
            $meja->kode_qr = $qrCodeService->token();
            $meja->status_aktif = 1;

            try {
                $meja->save();

                return redirect()->route('keuangan.meja', ['id_meja' => $meja->id_meja])
                    ->with('status', 'Meja dan QR Code berhasil dibuat.');
            } catch (QueryException $exception) {
                if (Meja::query()->where('nomor_meja', $meja->nomor_meja)->exists()) {
                    throw ValidationException::withMessages([
                        'nomor_meja' => 'Nomor meja sudah digunakan.',
                    ]);
                }

                if (! str_contains($exception->getMessage(), 'kode_qr')) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('QR Code unik belum dapat dibuat. Silakan coba kembali.');
    }

    public function update(int $id_meja, Request $request): RedirectResponse
    {
        $meja = Meja::query()->findOrFail($id_meja);
        $data = $request->validate([
            'nomor_meja' => ['required', 'string', 'max:10', Rule::unique('meja', 'nomor_meja')->ignore($meja->id_meja, 'id_meja')],
            'status_aktif' => ['required', 'in:0,1'],
        ], [
            'nomor_meja.required' => 'Nomor meja wajib diisi.',
            'nomor_meja.max' => 'Nomor meja maksimal 10 karakter.',
            'nomor_meja.unique' => 'Nomor meja sudah digunakan.',
        ]);

        DB::transaction(function () use ($id_meja, $data): void {
            $meja = Meja::query()->whereKey($id_meja)->lockForUpdate()->firstOrFail();
            $sesiAktif = $meja->sesiMeja()->where('status_sesi', 'aktif')->exists();

            if ($data['status_aktif'] === '0' && $sesiAktif) {
                throw ValidationException::withMessages([
                    'status_aktif' => 'Meja tidak dapat dinonaktifkan karena masih memiliki sesi aktif.',
                ]);
            }

            $meja->nomor_meja = trim($data['nomor_meja']);
            $meja->status_aktif = (int) $data['status_aktif'];
            $meja->save();
        });

        return redirect()->route('keuangan.meja')->with('status', 'Data meja berhasil diperbarui.');
    }
}
