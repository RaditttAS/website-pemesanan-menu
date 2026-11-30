<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Meja;
use App\Models\Menu;
use Illuminate\Database\QueryException;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DataContohSeeder extends Seeder
{
    private const QR_TOKEN_GENERATION_ATTEMPTS = 3;

    public function run(): void
    {
        DB::transaction(function (): void {
            $categoryNames = [
                'Makanan',
                'Minuman',
                'Snack',
                'Kategori Contoh 04',
                'Kategori Contoh 05',
            ];

            $categories = [];

            foreach ($categoryNames as $categoryName) {
                $categories[$categoryName] = $this->findOrCreateCategory($categoryName);
            }

            $menusByCategory = [
                'Makanan' => [
                    ['Menu Contoh Makanan 01', 10000],
                    ['Menu Contoh Makanan 02', 12000],
                    ['Menu Contoh Makanan 03', 14000],
                    ['Menu Contoh Makanan 04', 16000],
                ],
                'Minuman' => [
                    ['Menu Contoh Minuman 01', 5000],
                    ['Menu Contoh Minuman 02', 6000],
                    ['Menu Contoh Minuman 03', 7000],
                    ['Menu Contoh Minuman 04', 8000],
                ],
                'Snack' => [
                    ['Menu Contoh Snack 01', 4000],
                    ['Menu Contoh Snack 02', 5000],
                    ['Menu Contoh Snack 03', 6000],
                    ['Menu Contoh Snack 04', 7000],
                ],
                'Kategori Contoh 04' => [
                    ['Menu Contoh Kategori 04 - 01', 9000],
                    ['Menu Contoh Kategori 04 - 02', 11000],
                    ['Menu Contoh Kategori 04 - 03', 13000],
                    ['Menu Contoh Kategori 04 - 04', 15000],
                ],
                'Kategori Contoh 05' => [
                    ['Menu Contoh Kategori 05 - 01', 3000],
                    ['Menu Contoh Kategori 05 - 02', 5000],
                    ['Menu Contoh Kategori 05 - 03', 7000],
                    ['Menu Contoh Kategori 05 - 04', 9000],
                ],
            ];

            foreach ($menusByCategory as $categoryName => $menuData) {
                foreach ($menuData as [$menuName, $price]) {
                    $this->findOrCreateMenu($categories[$categoryName], $menuName, $price);
                }
            }

            for ($tableNumber = 1; $tableNumber <= 10; $tableNumber++) {
                $this->createTableIfMissing(str_pad((string) $tableNumber, 2, '0', STR_PAD_LEFT));
            }
        });
    }

    private function findOrCreateCategory(string $name): Kategori
    {
        $category = Kategori::query()
            ->where('nama_kategori', $name)
            ->first();

        if ($category !== null) {
            return $category;
        }

        $category = new Kategori();
        $category->nama_kategori = $name;
        $category->status_aktif = 1;
        $category->save();

        return $category;
    }

    private function findOrCreateMenu(Kategori $category, string $name, int $price): void
    {
        $menu = Menu::query()
            ->where('id_kategori', $category->id_kategori)
            ->where('nama_menu', $name)
            ->first();

        if ($menu !== null) {
            return;
        }

        $menu = new Menu();
        $menu->id_kategori = $category->id_kategori;
        $menu->nama_menu = $name;
        $menu->harga = $price;
        $menu->status_aktif = 1;
        $menu->status_tersedia = 1;
        $menu->save();
    }

    private function createTableIfMissing(string $tableNumber): void
    {
        $existingTable = Meja::query()
            ->where('nomor_meja', $tableNumber)
            ->first();

        if ($existingTable !== null) {
            return;
        }

        for ($attempt = 1; $attempt <= self::QR_TOKEN_GENERATION_ATTEMPTS; $attempt++) {
            $qrToken = bin2hex(random_bytes(16));

            if (Meja::query()->where('kode_qr', $qrToken)->exists()) {
                continue;
            }

            $table = new Meja();
            $table->nomor_meja = $tableNumber;
            $table->kode_qr = $qrToken;
            $table->status_aktif = 1;

            try {
                $table->save();

                return;
            } catch (QueryException $exception) {
                if (Meja::query()->where('nomor_meja', $tableNumber)->exists()) {
                    return;
                }

                if (! $this->isQrTokenCollision($exception)) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException(
            "Tidak dapat membuat kode QR unik untuk meja {$tableNumber} setelah "
            .self::QR_TOKEN_GENERATION_ATTEMPTS.' percobaan.'
        );
    }

    private function isQrTokenCollision(QueryException $exception): bool
    {
        $message = $exception->getMessage();

        return str_contains($message, 'meja_kode_qr_unique')
            || str_contains($message, 'meja.kode_qr');
    }
}
