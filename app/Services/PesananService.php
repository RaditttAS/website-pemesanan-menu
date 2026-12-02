<?php

namespace App\Services;

use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Support\Format;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananService
{
    private const KERANJANG_KOSONG = 'Keranjang masih kosong. Pilih minimal satu menu sebelum mengirim pesanan.';

    private const JUMLAH_TIDAK_VALID = 'Jumlah harus berupa bilangan bulat minimal 1.';

    private const BATAS_TOTAL_SEN = 999_999_999_999;

    public function __construct(private readonly SesiMejaService $sesiMejaService) {}

    public function buatPesanan(Meja $meja, array $konteks, array $keranjang): Pesanan
    {
        $keranjang = $this->validasiKeranjang($keranjang);

        if ($keranjang === []) {
            throw ValidationException::withMessages([
                'pesanan' => self::KERANJANG_KOSONG,
            ]);
        }

        return DB::transaction(function () use ($meja, $konteks, $keranjang): Pesanan {
            $sesi = $this->sesiMejaService->buatAtauGunakanSesiAktif(
                $meja,
                $konteks['sesi_ref'] === null ? null : (int) $konteks['sesi_ref']
            );

            $idMenu = array_keys($keranjang);
            sort($idMenu, SORT_NUMERIC);
            $menus = Menu::query()
                ->whereIn('id_menu', $idMenu)
                ->orderBy('id_menu')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_menu');
            $idKategori = $menus->pluck('id_kategori')
                ->unique()
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->all();
            $categories = Kategori::query()
                ->whereIn('id_kategori', $idKategori)
                ->orderBy('id_kategori')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_kategori');

            $details = [];
            $totalSen = 0;

            foreach ($keranjang as $menuId => $jumlah) {
                $menu = $menus->get($menuId);
                $kategori = $menu === null ? null : $categories->get($menu->id_kategori);

                if (
                    $menu === null
                    || (int) $menu->status_aktif !== 1
                    || (int) $menu->status_tersedia !== 1
                    || $kategori === null
                    || (int) $kategori->status_aktif !== 1
                ) {
                    throw ValidationException::withMessages([
                        'keranjang' => sprintf(
                            'Menu "%s" sedang tidak dapat dipesan. Silakan hapus dari keranjang atau pilih menu lain.',
                            $menu?->nama_menu ?? 'yang dipilih'
                        ),
                    ]);
                }

                $hargaSen = Format::desimalKeSen($menu->harga);
                $subtotalSen = $hargaSen * $jumlah;

                if ($totalSen > self::BATAS_TOTAL_SEN - $subtotalSen) {
                    throw ValidationException::withMessages([
                        'pesanan' => 'Pesanan belum dapat disimpan. Silakan coba lagi atau hubungi petugas restoran.',
                    ]);
                }

                $totalSen += $subtotalSen;
                $details[] = [
                    'id_menu' => (int) $menu->id_menu,
                    'jumlah' => $jumlah,
                    'harga_satuan' => Format::senKeDesimal($hargaSen),
                ];
            }

            $pesanan = new Pesanan();
            $pesanan->id_sesi = $sesi->id_sesi;
            $pesanan->waktu_pesan = now();
            $pesanan->status_pesanan = 'menunggu';
            $pesanan->total_pesanan = Format::senKeDesimal($totalSen);
            $pesanan->save();

            foreach ($details as $detail) {
                $detailPesanan = new DetailPesanan();
                $detailPesanan->id_pesanan = $pesanan->id_pesanan;
                $detailPesanan->id_menu = $detail['id_menu'];
                $detailPesanan->jumlah = $detail['jumlah'];
                $detailPesanan->harga_satuan = $detail['harga_satuan'];
                $detailPesanan->save();
            }

            $pembayaran = Pembayaran::query()
                ->where('id_sesi', $sesi->id_sesi)
                ->lockForUpdate()
                ->first();

            if ($pembayaran !== null) {
                $totalBerlakuSen = (int) Pesanan::query()
                    ->where('id_sesi', $sesi->id_sesi)
                    ->whereIn('status_pesanan', ['menunggu', 'diproses', 'selesai'])
                    ->lockForUpdate()
                    ->get(['total_pesanan'])
                    ->sum(fn (Pesanan $item): int => Format::desimalKeSen($item->total_pesanan));
                $pembayaran->status_lunas = Format::desimalKeSen($pembayaran->jumlah_diterima) >= $totalBerlakuSen ? 1 : 0;
                $pembayaran->save();
            }

            return $pesanan;
        });
    }

    private function validasiKeranjang(array $keranjang): array
    {
        foreach ($keranjang as $idMenu => $jumlah) {
            if (
                filter_var($idMenu, FILTER_VALIDATE_INT) === false
                || (int) $idMenu < 1
                || ! is_int($jumlah)
                || $jumlah < 1
                || $jumlah > 99
            ) {
                throw ValidationException::withMessages([
                    'keranjang' => self::JUMLAH_TIDAK_VALID,
                ]);
            }
        }

        return $keranjang;
    }
}
