<?php

namespace App\Services;

use App\Models\Kategori;
use App\Models\Menu;
use App\Support\Format;
use Illuminate\Session\Store;
use Illuminate\Validation\ValidationException;

class KeranjangService
{
    private const JUMLAH_TIDAK_VALID = 'Jumlah harus berupa bilangan bulat minimal 1.';

    private const MENU_TIDAK_TERSEDIA = 'Menu "%s" sedang tidak dapat dipesan. Silakan hapus dari keranjang atau pilih menu lain.';

    public function isi(Store $session, string $kodeQr): array
    {
        $keranjang = $session->get('keranjang.'.$kodeQr, []);

        if (! is_array($keranjang)) {
            throw ValidationException::withMessages([
                'keranjang' => self::JUMLAH_TIDAK_VALID,
            ]);
        }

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

    public function tambah(Store $session, string $kodeQr, int $idMenu): Menu
    {
        $menu = $this->menuYangDapatDipesan($idMenu);
        $keranjang = $this->isi($session, $kodeQr);
        $jumlah = $keranjang[$idMenu] ?? 0;

        if ($jumlah >= 99) {
            throw ValidationException::withMessages([
                'keranjang' => self::JUMLAH_TIDAK_VALID,
            ]);
        }

        $keranjang[$idMenu] = $jumlah + 1;
        $session->put('keranjang.'.$kodeQr, $keranjang);

        return $menu;
    }

    public function ubahJumlah(Store $session, string $kodeQr, int $idMenu, int $jumlah): void
    {
        if ($jumlah < 1 || $jumlah > 99) {
            throw ValidationException::withMessages([
                'jumlah' => self::JUMLAH_TIDAK_VALID,
            ]);
        }

        $keranjang = $this->isi($session, $kodeQr);

        if (! array_key_exists($idMenu, $keranjang)) {
            throw ValidationException::withMessages([
                'keranjang' => self::JUMLAH_TIDAK_VALID,
            ]);
        }

        $keranjang[$idMenu] = $jumlah;
        $session->put('keranjang.'.$kodeQr, $keranjang);
    }

    public function hapus(Store $session, string $kodeQr, int $idMenu): void
    {
        $keranjang = $this->isi($session, $kodeQr);
        unset($keranjang[$idMenu]);

        if ($keranjang === []) {
            $session->forget('keranjang.'.$kodeQr);

            return;
        }

        $session->put('keranjang.'.$kodeQr, $keranjang);
    }

    public function rincian(Store $session, string $kodeQr): array
    {
        $keranjang = $this->isi($session, $kodeQr);
        $menus = $keranjang === []
            ? collect()
            : Menu::query()
                ->with('kategori')
                ->whereIn('id_menu', array_keys($keranjang))
                ->get()
                ->keyBy('id_menu');

        $items = [];
        $totalSen = 0;

        foreach ($keranjang as $idMenu => $jumlah) {
            $menu = $menus->get($idMenu);
            $hargaSen = $menu === null ? 0 : Format::desimalKeSen($menu->harga);
            $subtotalSen = $hargaSen * $jumlah;
            $totalSen += $subtotalSen;
            $kategori = $menu?->kategori;

            $items[] = [
                'id_menu' => (int) $idMenu,
                'id_kategori' => $kategori?->id_kategori,
                'nama_kategori' => $kategori?->nama_kategori ?? 'Kategori tidak tersedia',
                'menu' => $menu,
                'nama_menu' => $menu?->nama_menu ?? 'Menu tidak tersedia',
                'jumlah' => $jumlah,
                'harga_sen' => $hargaSen,
                'subtotal_sen' => $subtotalSen,
                'tersedia' => $menu !== null
                    && (int) $menu->status_aktif === 1
                    && (int) $menu->status_tersedia === 1
                    && $kategori !== null
                    && (int) $kategori->status_aktif === 1,
            ];
        }

        return [
            'items' => $items,
            'jumlah_item' => array_sum($keranjang),
            'total_sen' => $totalSen,
        ];
    }

    public function kosong(Store $session, string $kodeQr): bool
    {
        return $this->isi($session, $kodeQr) === [];
    }

    public function bersihkan(Store $session, string $kodeQr): void
    {
        $session->forget('keranjang.'.$kodeQr);
    }

    public function menuYangDapatDipesan(int $idMenu): Menu
    {
        $menu = Menu::query()
            ->with('kategori')
            ->whereKey($idMenu)
            ->first();

        if (
            $menu === null
            || (int) $menu->status_aktif !== 1
            || (int) $menu->status_tersedia !== 1
            || $menu->kategori === null
            || (int) $menu->kategori->status_aktif !== 1
        ) {
            throw ValidationException::withMessages([
                'menu' => sprintf(self::MENU_TIDAK_TERSEDIA, $menu?->nama_menu ?? 'yang dipilih'),
            ]);
        }

        return $menu;
    }
}
