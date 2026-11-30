<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\SesiMeja;
use App\Support\Format;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerOrderingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('kategori', function (Blueprint $table): void {
            $table->increments('id_kategori');
            $table->string('nama_kategori', 50)->unique();
            $table->unsignedTinyInteger('status_aktif')->default(1);
        });

        Schema::create('meja', function (Blueprint $table): void {
            $table->increments('id_meja');
            $table->string('nomor_meja', 10)->unique();
            $table->string('kode_qr', 64)->unique();
            $table->unsignedTinyInteger('status_aktif')->default(1);
        });

        Schema::create('menu', function (Blueprint $table): void {
            $table->increments('id_menu');
            $table->unsignedInteger('id_kategori');
            $table->string('nama_menu', 100);
            $table->decimal('harga', 10, 2);
            $table->unsignedTinyInteger('status_aktif')->default(1);
            $table->unsignedTinyInteger('status_tersedia')->default(1);
        });

        Schema::create('sesi_meja', function (Blueprint $table): void {
            $table->increments('id_sesi');
            $table->unsignedInteger('id_meja');
            $table->string('status_sesi', 20)->default('aktif');
            $table->dateTime('waktu_buka');
            $table->dateTime('waktu_tutup')->nullable();
        });

        Schema::create('pesanan', function (Blueprint $table): void {
            $table->increments('id_pesanan');
            $table->unsignedInteger('id_sesi');
            $table->unsignedInteger('id_pengguna_pengubah')->nullable();
            $table->dateTime('waktu_pesan');
            $table->string('status_pesanan', 20)->default('menunggu');
            $table->string('alasan_pembatalan', 255)->nullable();
            $table->decimal('total_pesanan', 12, 2)->default(0);
        });

        Schema::create('detail_pesanan', function (Blueprint $table): void {
            $table->increments('id_detail');
            $table->unsignedInteger('id_pesanan');
            $table->unsignedInteger('id_menu');
            $table->unsignedSmallInteger('jumlah');
            $table->decimal('harga_satuan', 10, 2);
        });
    }

    public function test_qr_scan_sets_context_without_creating_a_table_session(): void
    {
        $meja = $this->buatMeja();

        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]))
            ->assertOk()
            ->assertSee('Meja '.$meja->nomor_meja);

        $this->assertSame([
            'id_meja' => (int) $meja->id_meja,
            'nomor_meja' => $meja->nomor_meja,
            'sesi_ref' => null,
        ], session('konteks.'.$meja->kode_qr));
        $this->assertDatabaseCount('sesi_meja', 0);
    }

    public function test_unknown_and_inactive_qr_codes_show_their_required_messages(): void
    {
        $this->get('/meja/qrTidakDikenal')
            ->assertNotFound()
            ->assertSee('QR Code tidak dikenali. Silakan pindai ulang QR Code pada meja Anda.');

        $this->get('/meja/'.str_repeat('A', 65))
            ->assertNotFound()
            ->assertSee('QR Code tidak dikenali. Silakan pindai ulang QR Code pada meja Anda.');

        $this->get('/meja/qr-tidak-valid')
            ->assertNotFound()
            ->assertSee('QR Code tidak dikenali. Silakan pindai ulang QR Code pada meja Anda.');

        $meja = $this->buatMeja(statusAktif: 0);

        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]))
            ->assertForbidden()
            ->assertSee('QR Code meja ini sedang tidak aktif. Silakan hubungi petugas restoran.');
    }

    public function test_scanning_again_refreshes_the_session_reference(): void
    {
        $meja = $this->buatMeja();
        $sesiPertama = $this->buatSesi($meja);

        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]))
            ->assertOk();
        $this->assertSame($sesiPertama->id_sesi, session('konteks.'.$meja->kode_qr.'.sesi_ref'));

        $sesiPertama->status_sesi = 'ditutup';
        $sesiPertama->waktu_tutup = now();
        $sesiPertama->save();
        $sesiBerikutnya = $this->buatSesi($meja);

        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]))
            ->assertOk();

        $this->assertSame($sesiBerikutnya->id_sesi, session('konteks.'.$meja->kode_qr.'.sesi_ref'));
        $this->assertDatabaseCount('sesi_meja', 2);
    }

    public function test_menu_shows_only_active_categories_and_menus_and_marks_unavailable_items(): void
    {
        $meja = $this->buatMeja();
        $aktif = $this->buatKategori('Makanan');
        $nonaktif = $this->buatKategori('Kategori nonaktif', 0);
        $kosong = $this->buatKategori('Kategori tanpa menu aktif');
        $this->buatMenu($aktif, 'Menu Tersedia', '1234.56');
        $this->buatMenu($aktif, 'Menu Habis', '2000.00', statusTersedia: 0);
        $this->buatMenu($aktif, 'Menu Nonaktif', '3000.00', statusAktif: 0);
        $this->buatMenu($nonaktif, 'Menu Kategori Nonaktif', '4000.00');
        $this->buatMenu($kosong, 'Menu Kategori Kosong', '5000.00', statusAktif: 0);

        $response = $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        $response->assertOk()
            ->assertSee('[NAMA RESTORAN]')
            ->assertSee('Menu Tersedia')
            ->assertSee('Rp 1.234,56')
            ->assertSee('Menu Habis')
            ->assertSee('HABIS')
            ->assertDontSee('Menu Nonaktif')
            ->assertDontSee('Menu Kategori Nonaktif')
            ->assertDontSee('Menu Kategori Kosong');
    }

    public function test_empty_menu_uses_the_required_empty_category_message(): void
    {
        $meja = $this->buatMeja();

        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]))
            ->assertOk()
            ->assertSee('Belum tersedia menu pada kategori ini');
    }

    public function test_each_qr_code_keeps_its_own_cart_and_table_context(): void
    {
        $mejaPertama = $this->buatMeja();
        $mejaKedua = $this->buatMeja();
        $kategori = $this->buatKategori();
        $menu = $this->buatMenu($kategori, 'Menu Dua Meja', '7000.00');

        $this->get(route('meja.menu', ['kode_qr' => $mejaPertama->kode_qr]));
        $this->post(route('meja.keranjang.store', ['kode_qr' => $mejaPertama->kode_qr]), [
            'id_menu' => $menu->id_menu,
        ]);
        $this->get(route('meja.menu', ['kode_qr' => $mejaKedua->kode_qr]));
        $this->post(route('meja.keranjang.store', ['kode_qr' => $mejaKedua->kode_qr]), [
            'id_menu' => $menu->id_menu,
        ]);

        $this->assertSame([$menu->id_menu => 1], session('keranjang.'.$mejaPertama->kode_qr));
        $this->assertSame([$menu->id_menu => 1], session('keranjang.'.$mejaKedua->kode_qr));
        $this->assertSame((int) $mejaPertama->id_meja, session('konteks.'.$mejaPertama->kode_qr.'.id_meja'));
        $this->assertSame((int) $mejaKedua->id_meja, session('konteks.'.$mejaKedua->kode_qr.'.id_meja'));
    }

    public function test_cart_add_update_remove_and_maximum_quantity_are_enforced(): void
    {
        $meja = $this->buatMeja();
        $kategori = $this->buatKategori();
        $menu = $this->buatMenu($kategori, 'Nasi Uji', '15000.00');
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        $this->post(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
            'id_menu' => $menu->id_menu,
        ])->assertRedirect(route('meja.menu.lihat', ['kode_qr' => $meja->kode_qr]));

        $this->post(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
            'id_menu' => $menu->id_menu,
        ]);
        $this->assertSame([$menu->id_menu => 2], session('keranjang.'.$meja->kode_qr));

        $this->patch(route('meja.keranjang.update', [
            'kode_qr' => $meja->kode_qr,
            'id_menu' => $menu->id_menu,
        ]), ['jumlah' => 3]);
        $this->assertSame([$menu->id_menu => 3], session('keranjang.'.$meja->kode_qr));

        $this->patch(route('meja.keranjang.update', [
            'kode_qr' => $meja->kode_qr,
            'id_menu' => $menu->id_menu,
        ]), ['jumlah' => 100])
            ->assertSessionHasErrors([
                'jumlah' => 'Jumlah harus berupa bilangan bulat minimal 1.',
            ]);
        $this->assertSame([$menu->id_menu => 3], session('keranjang.'.$meja->kode_qr));

        $this->withSession([
            'keranjang.'.$meja->kode_qr => [$menu->id_menu => 99],
        ])->post(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
            'id_menu' => $menu->id_menu,
        ])->assertSessionHasErrors([
            'keranjang' => 'Jumlah harus berupa bilangan bulat minimal 1.',
        ]);
        $this->assertSame([$menu->id_menu => 99], session('keranjang.'.$meja->kode_qr));

        $this->delete(route('meja.keranjang.destroy', [
            'kode_qr' => $meja->kode_qr,
            'id_menu' => $menu->id_menu,
        ]));

        $this->assertNull(session('keranjang.'.$meja->kode_qr));
        $this->assertDatabaseCount('sesi_meja', 0);
        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseCount('detail_pesanan', 0);
    }

    public function test_unavailable_menu_and_inactive_category_cannot_be_added(): void
    {
        $meja = $this->buatMeja();
        $kategoriAktif = $this->buatKategori('Aktif');
        $kategoriNonaktif = $this->buatKategori('Nonaktif', 0);
        $habis = $this->buatMenu($kategoriAktif, 'Menu Habis', '1000.00', statusTersedia: 0);
        $menuKategoriNonaktif = $this->buatMenu($kategoriNonaktif, 'Menu Terlarang', '2000.00');
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        foreach ([$habis, $menuKategoriNonaktif] as $menu) {
            $this->post(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
                'id_menu' => $menu->id_menu,
            ])->assertSessionHasErrors([
                'menu' => sprintf(
                    'Menu "%s" sedang tidak dapat dipesan. Silakan hapus dari keranjang atau pilih menu lain.',
                    $menu->nama_menu
                ),
            ]);
        }

        $this->assertNull(session('keranjang.'.$meja->kode_qr));
    }

    public function test_empty_cart_does_not_create_a_session_or_order(): void
    {
        $meja = $this->buatMeja();
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        $this->post(route('meja.pesanan.store', ['kode_qr' => $meja->kode_qr]))
            ->assertRedirect(route('meja.keranjang.index', ['kode_qr' => $meja->kode_qr]))
            ->assertSessionHasErrors([
                'pesanan' => 'Keranjang masih kosong. Pilih minimal satu menu sebelum mengirim pesanan.',
            ]);

        $this->assertDatabaseCount('sesi_meja', 0);
        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseCount('detail_pesanan', 0);
    }

    public function test_order_rechecks_menu_availability_and_table_status(): void
    {
        $meja = $this->buatMeja();
        $kategori = $this->buatKategori();
        $menu = $this->buatMenu($kategori, 'Menu Berubah', '8000.00');
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));
        $this->post(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
            'id_menu' => $menu->id_menu,
        ]);

        $menu->status_tersedia = 0;
        $menu->save();
        $this->post(route('meja.pesanan.store', ['kode_qr' => $meja->kode_qr]))
            ->assertSessionHasErrors([
                'keranjang' => 'Menu "Menu Berubah" sedang tidak dapat dipesan. Silakan hapus dari keranjang atau pilih menu lain.',
            ]);
        $this->assertDatabaseCount('sesi_meja', 0);
        $this->assertDatabaseCount('pesanan', 0);
        $this->assertSame([$menu->id_menu => 1], session('keranjang.'.$meja->kode_qr));

        $menu->status_tersedia = 1;
        $menu->save();
        $meja->status_aktif = 0;
        $meja->save();

        $this->post(route('meja.pesanan.store', ['kode_qr' => $meja->kode_qr]))
            ->assertForbidden()
            ->assertSee('QR Code meja ini sedang tidak aktif. Silakan hubungi petugas restoran.');
        $this->assertDatabaseCount('sesi_meja', 0);
        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_order_uses_database_prices_and_reuses_the_active_table_session(): void
    {
        $meja = $this->buatMeja();
        $kategori = $this->buatKategori();
        $menu = $this->buatMenu($kategori, 'Menu Pecahan', '1234.56');
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));
        $this->post(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
            'id_menu' => $menu->id_menu,
        ]);
        $this->patch(route('meja.keranjang.update', [
            'kode_qr' => $meja->kode_qr,
            'id_menu' => $menu->id_menu,
        ]), ['jumlah' => 3]);

        $this->post(route('meja.pesanan.store', ['kode_qr' => $meja->kode_qr]), [
            'harga_satuan' => '0.01',
            'subtotal' => '0.02',
            'total_pesanan' => '0.03',
        ])->assertRedirect(route('meja.status', ['kode_qr' => $meja->kode_qr]))
            ->assertSessionHas('status', 'Pesanan berhasil dikirim. Nomor pesanan Anda: #1.');

        $pesananPertama = Pesanan::query()->firstOrFail();
        $sesiPertama = (int) $pesananPertama->id_sesi;
        $this->assertSame('menunggu', $pesananPertama->status_pesanan);
        $this->assertSame('3703.68', (string) $pesananPertama->total_pesanan);
        $this->assertDatabaseHas('detail_pesanan', [
            'id_pesanan' => $pesananPertama->id_pesanan,
            'id_menu' => $menu->id_menu,
            'jumlah' => 3,
            'harga_satuan' => '1234.56',
        ]);
        $this->assertNull(session('keranjang.'.$meja->kode_qr));

        $menu->harga = '2000.25';
        $menu->save();
        $this->post(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
            'id_menu' => $menu->id_menu,
        ]);
        $this->post(route('meja.pesanan.store', ['kode_qr' => $meja->kode_qr]));

        $pesananKedua = Pesanan::query()->orderByDesc('id_pesanan')->firstOrFail();
        $this->assertSame($sesiPertama, (int) $pesananKedua->id_sesi);
        $this->assertSame(
            '2000.25',
            (string) $pesananKedua->detailPesanan()->firstOrFail()->harga_satuan
        );
        $this->assertSame(
            '1234.56',
            (string) $pesananPertama->detailPesanan()->firstOrFail()->harga_satuan
        );
        $this->assertDatabaseCount('sesi_meja', 1);
        $this->assertDatabaseCount('pesanan', 2);
    }

    public function test_closed_session_rejects_order_until_the_qr_is_scanned_again(): void
    {
        $meja = $this->buatMeja();
        $kategori = $this->buatKategori();
        $menu = $this->buatMenu($kategori, 'Menu Baru', '5000.00');
        $sesiLama = $this->buatSesi($meja);
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));
        $this->post(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
            'id_menu' => $menu->id_menu,
        ]);

        $sesiLama->status_sesi = 'ditutup';
        $sesiLama->waktu_tutup = now();
        $sesiLama->save();

        $this->post(route('meja.pesanan.store', ['kode_qr' => $meja->kode_qr]))
            ->assertRedirect(route('meja.keranjang.index', ['kode_qr' => $meja->kode_qr]))
            ->assertSessionHasErrors([
                'pesanan' => 'Sesi meja ini telah ditutup. Silakan pindai ulang QR Code pada meja untuk memulai pesanan baru.',
            ]);
        $this->get(route('meja.keranjang.index', ['kode_qr' => $meja->kode_qr]))
            ->assertOk()
            ->assertSee('Sesi meja ini telah ditutup.');
        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseCount('detail_pesanan', 0);
        $this->assertSame([$menu->id_menu => 1], session('keranjang.'.$meja->kode_qr));

        $this->get(route('meja.menu.lihat', ['kode_qr' => $meja->kode_qr]))
            ->assertOk();
        $this->post(route('meja.pesanan.store', ['kode_qr' => $meja->kode_qr]))
            ->assertSessionHasErrors([
                'pesanan' => 'Sesi meja ini telah ditutup. Silakan pindai ulang QR Code pada meja untuk memulai pesanan baru.',
            ]);

        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));
        $this->post(route('meja.pesanan.store', ['kode_qr' => $meja->kode_qr]))
            ->assertRedirect(route('meja.status', ['kode_qr' => $meja->kode_qr]));

        $this->assertDatabaseCount('sesi_meja', 2);
        $this->assertDatabaseCount('pesanan', 1);
        $this->assertNotSame(
            (int) $sesiLama->id_sesi,
            (int) Pesanan::query()->firstOrFail()->id_sesi
        );
    }

    public function test_order_transaction_rolls_back_everything_and_preserves_the_cart(): void
    {
        $meja = $this->buatMeja();
        $kategori = $this->buatKategori();
        $menu = $this->buatMenu($kategori, 'Menu Gagal Simpan', '9000.00');
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));
        $this->post(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
            'id_menu' => $menu->id_menu,
        ]);
        DB::statement(
            "CREATE TRIGGER gagalkan_detail_pesanan BEFORE INSERT ON detail_pesanan "
            ."BEGIN SELECT RAISE(ABORT, 'gagal uji transaksi'); END"
        );

        $this->post(route('meja.pesanan.store', ['kode_qr' => $meja->kode_qr]))
            ->assertRedirect(route('meja.keranjang.index', ['kode_qr' => $meja->kode_qr]))
            ->assertSessionHasErrors([
                'pesanan' => 'Pesanan belum dapat disimpan. Silakan coba lagi atau hubungi petugas restoran.',
            ]);

        $this->assertDatabaseCount('sesi_meja', 0);
        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseCount('detail_pesanan', 0);
        $this->assertSame([$menu->id_menu => 1], session('keranjang.'.$meja->kode_qr));
    }

    public function test_status_page_and_polling_show_reasons_and_exclude_invalid_orders_from_total(): void
    {
        $meja = $this->buatMeja();
        $kategori = $this->buatKategori();
        $menu = $this->buatMenu($kategori, 'Menu Status', '1000.00');
        $sesi = $this->buatSesi($meja);
        $orders = [
            $this->buatPesanan($sesi, 'menunggu', '1000.00'),
            $this->buatPesanan($sesi, 'diproses', '2000.00'),
            $this->buatPesanan($sesi, 'selesai', '3000.00'),
            $this->buatPesanan($sesi, 'ditolak', '4000.00', 'Menu habis'),
            $this->buatPesanan($sesi, 'dibatalkan', '5000.00', 'Pelanggan membatalkan'),
        ];

        foreach ($orders as $pesanan) {
            $this->buatDetail($pesanan, $menu);
        }

        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));
        $response = $this->get(route('meja.status', ['kode_qr' => $meja->kode_qr]));

        $response->assertOk()
            ->assertSee('Pesanan #'.$orders[3]->id_pesanan)
            ->assertSee('Ditolak')
            ->assertSee('Pesanan #'.$orders[3]->id_pesanan.' ditolak. Alasan: Menu habis.')
            ->assertSee('Dibatalkan')
            ->assertSee('Rp 6.000');

        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $polling = $this->getJson(route('meja.status.data', ['kode_qr' => $meja->kode_qr]));
        $polling->assertOk()
            ->assertJsonPath('total_valid_sen', 600000)
            ->assertJsonPath('session_closed', false);

        $this->assertCount(5, $polling->json('orders'));
        $this->assertStringContainsString('Pelanggan membatalkan', $polling->json('orders')[0]['pesan_status'] ?? '');
        $this->assertNotEmpty($queries);

        foreach ($queries as $query) {
            $this->assertMatchesRegularExpression('/^\s*select\b/i', $query);
        }

        $sesi->status_sesi = 'ditutup';
        $sesi->waktu_tutup = now();
        $sesi->save();

        $this->get(route('meja.status', ['kode_qr' => $meja->kode_qr]))
            ->assertOk()
            ->assertSee('Sesi meja ini sudah ditutup. Terima kasih. Pindai ulang QR Code untuk memesan kembali.')
            ->assertSee('data-order-again', false)
            ->assertSee('disabled', false);
    }

    public function test_status_without_a_session_displays_the_empty_order_message(): void
    {
        $meja = $this->buatMeja();

        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        $this->get(route('meja.status', ['kode_qr' => $meja->kode_qr]))
            ->assertOk()
            ->assertSee('Belum ada pesanan. Silakan pilih menu dan kirim pesanan Anda.');
    }

    public function test_money_formatting_keeps_decimal_calculations_exact(): void
    {
        $this->assertSame(123456, Format::desimalKeSen('1234.56'));
        $this->assertSame('Rp 1.234,56', Format::rupiah('1234.56'));
        $this->assertSame('3703.68', Format::senKeDesimal(370368));
    }

    private function buatMeja(int $statusAktif = 1): Meja
    {
        $meja = new Meja();
        $meja->nomor_meja = 'M'.bin2hex(random_bytes(3));
        $meja->kode_qr = 'QR'.bin2hex(random_bytes(8));
        $meja->status_aktif = $statusAktif;
        $meja->save();

        return $meja;
    }

    private function buatKategori(string $nama = 'Kategori Uji', int $statusAktif = 1): Kategori
    {
        $kategori = new Kategori();
        $kategori->nama_kategori = $nama.'-'.bin2hex(random_bytes(3));
        $kategori->status_aktif = $statusAktif;
        $kategori->save();

        return $kategori;
    }

    private function buatMenu(
        Kategori $kategori,
        string $nama,
        string $harga,
        int $statusAktif = 1,
        int $statusTersedia = 1
    ): Menu {
        $menu = new Menu();
        $menu->id_kategori = $kategori->id_kategori;
        $menu->nama_menu = $nama;
        $menu->harga = $harga;
        $menu->status_aktif = $statusAktif;
        $menu->status_tersedia = $statusTersedia;
        $menu->save();

        return $menu;
    }

    private function buatSesi(Meja $meja): SesiMeja
    {
        $sesi = new SesiMeja();
        $sesi->id_meja = $meja->id_meja;
        $sesi->status_sesi = 'aktif';
        $sesi->waktu_buka = now();
        $sesi->save();

        return $sesi;
    }

    private function buatPesanan(
        SesiMeja $sesi,
        string $status,
        string $total,
        ?string $alasan = null
    ): Pesanan {
        $pesanan = new Pesanan();
        $pesanan->id_sesi = $sesi->id_sesi;
        $pesanan->waktu_pesan = now();
        $pesanan->status_pesanan = $status;
        $pesanan->total_pesanan = $total;
        $pesanan->alasan_pembatalan = $alasan;
        $pesanan->save();

        return $pesanan;
    }

    private function buatDetail(Pesanan $pesanan, Menu $menu): DetailPesanan
    {
        $detail = new DetailPesanan();
        $detail->id_pesanan = $pesanan->id_pesanan;
        $detail->id_menu = $menu->id_menu;
        $detail->jumlah = 1;
        $detail->harga_satuan = $menu->harga;
        $detail->save();

        return $detail;
    }
}
