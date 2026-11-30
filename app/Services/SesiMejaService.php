<?php

namespace App\Services;

use App\Exceptions\KesalahanPelanggan;
use App\Models\Meja;
use App\Models\SesiMeja;
use Illuminate\Session\Store;
use Illuminate\Validation\ValidationException;

class SesiMejaService
{
    private const QR_TIDAK_DIKENALI = 'QR Code tidak dikenali. Silakan pindai ulang QR Code pada meja Anda.';

    private const MEJA_TIDAK_AKTIF = 'QR Code meja ini sedang tidak aktif. Silakan hubungi petugas restoran.';

    private const SESI_DITUTUP = 'Sesi meja ini telah ditutup. Silakan pindai ulang QR Code pada meja untuk memulai pesanan baru.';

    public function pindai(string $kodeQr, Store $session): array
    {
        $meja = $this->mejaAktifDariQr($kodeQr);
        $sesiAktif = $this->sesiAktifUntukMeja((int) $meja->id_meja);
        $konteks = [
            'id_meja' => (int) $meja->id_meja,
            'nomor_meja' => $meja->nomor_meja,
            'sesi_ref' => $sesiAktif === null ? null : (int) $sesiAktif->id_sesi,
        ];

        $session->put('konteks.'.$kodeQr, $konteks);

        return [
            'meja' => $meja,
            'konteks' => $konteks,
        ];
    }

    public function konteksAktif(string $kodeQr, Store $session): array
    {
        $meja = $this->mejaAktifDariQr($kodeQr);
        $konteks = $session->get('konteks.'.$kodeQr);

        if (
            ! is_array($konteks)
            || ! isset($konteks['id_meja'], $konteks['nomor_meja'])
            || (int) $konteks['id_meja'] !== (int) $meja->id_meja
            || ! array_key_exists('sesi_ref', $konteks)
        ) {
            throw new KesalahanPelanggan(
                'Konteks meja tidak ditemukan. Silakan buka kembali tautan QR Code pada meja.',
                409
            );
        }

        if ($konteks['sesi_ref'] !== null && ! is_numeric($konteks['sesi_ref'])) {
            throw new KesalahanPelanggan(
                'Konteks meja tidak ditemukan. Silakan buka kembali tautan QR Code pada meja.',
                409
            );
        }

        return [
            'meja' => $meja,
            'konteks' => $konteks,
        ];
    }

    public function sesiUntukStatus(Meja $meja, array $konteks): ?SesiMeja
    {
        if ($konteks['sesi_ref'] !== null) {
            return SesiMeja::query()
                ->where('id_sesi', (int) $konteks['sesi_ref'])
                ->where('id_meja', $meja->id_meja)
                ->first();
        }

        return $this->sesiAktifUntukMeja((int) $meja->id_meja);
    }

    public function buatAtauGunakanSesiAktif(Meja $meja, ?int $sesiRef): SesiMeja
    {
        $mejaTerkunci = Meja::query()
            ->whereKey($meja->id_meja)
            ->lockForUpdate()
            ->first();

        if ($mejaTerkunci === null) {
            throw new KesalahanPelanggan(self::QR_TIDAK_DIKENALI, 404);
        }

        if ((int) $mejaTerkunci->status_aktif !== 1) {
            throw new KesalahanPelanggan(self::MEJA_TIDAK_AKTIF, 403);
        }

        if ($sesiRef !== null) {
            $sesi = SesiMeja::query()
                ->whereKey($sesiRef)
                ->where('id_meja', $mejaTerkunci->id_meja)
                ->lockForUpdate()
                ->first();

            if ($sesi === null || $sesi->status_sesi !== 'aktif') {
                throw ValidationException::withMessages([
                    'pesanan' => self::SESI_DITUTUP,
                ]);
            }

            return $sesi;
        }

        $sesiAktif = SesiMeja::query()
            ->where('id_meja', $mejaTerkunci->id_meja)
            ->where('status_sesi', 'aktif')
            ->orderByDesc('id_sesi')
            ->lockForUpdate()
            ->first();

        if ($sesiAktif !== null) {
            return $sesiAktif;
        }

        $sesi = new SesiMeja();
        $sesi->id_meja = $mejaTerkunci->id_meja;
        $sesi->status_sesi = 'aktif';
        $sesi->waktu_buka = now();
        $sesi->save();

        return $sesi;
    }

    public function perbaruiSesiRef(Store $session, string $kodeQr, int $sesiRef): void
    {
        $kunci = 'konteks.'.$kodeQr;
        $konteks = $session->get($kunci);

        if (! is_array($konteks)) {
            throw new KesalahanPelanggan(
                'Konteks meja tidak ditemukan. Silakan buka kembali tautan QR Code pada meja.',
                409
            );
        }

        $konteks['sesi_ref'] = $sesiRef;
        $session->put($kunci, $konteks);
    }

    private function mejaAktifDariQr(string $kodeQr): Meja
    {
        if (strlen($kodeQr) > 64 || ! preg_match('/\A[A-Za-z0-9]+\z/', $kodeQr)) {
            throw new KesalahanPelanggan(self::QR_TIDAK_DIKENALI, 404);
        }

        $meja = Meja::query()->where('kode_qr', $kodeQr)->first();

        if ($meja === null) {
            throw new KesalahanPelanggan(self::QR_TIDAK_DIKENALI, 404);
        }

        if ((int) $meja->status_aktif !== 1) {
            throw new KesalahanPelanggan(self::MEJA_TIDAK_AKTIF, 403);
        }

        return $meja;
    }

    private function sesiAktifUntukMeja(int $idMeja): ?SesiMeja
    {
        return SesiMeja::query()
            ->where('id_meja', $idMeja)
            ->where('status_sesi', 'aktif')
            ->orderByDesc('id_sesi')
            ->first();
    }
}
