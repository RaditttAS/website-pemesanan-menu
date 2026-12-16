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
            $table->dateTime('waktu_diproses')->nullable();
            $table->dateTime('waktu_selesai')->nullable();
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

        Schema::create('pembayaran', function (Blueprint $table): void {
            $table->increments('id_pembayaran');
            $table->unsignedInteger('id_sesi')->unique();
            $table->unsignedInteger('id_pengguna_pencatat');
            $table->string('metode_pembayaran', 30);
            $table->decimal('jumlah_diterima', 12, 2);
            $table->unsignedTinyInteger('status_lunas')->default(0);
            $table->dateTime('waktu_bayar');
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

    public function test_menu_shows_active_categories_and_marks_unavailable_or_inactive_menus(): void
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

        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]))
            ->assertDontSee('Nomor meja Anda')
            ->assertSee('Selamat Datang ...')
            ->assertSee('aria-label="Selamat Datang ..."', false)
            ->assertSee('Pilih menu favoritmu dan pesan langsung dari meja kamu.')
            ->assertSee('aria-label="Galeri hidangan"', false)
            ->assertSee('aria-roledescription="carousel"', false)
            ->assertDontSee('images/hero-sayap-ayam.png')
            ->assertSee('images/hero-spageti.png')
            ->assertSee('images/hero-sayur-panggang.png')
            ->assertSee('images/hero-milkshake-cokelat.png')
            ->assertSee('images/hero-minuman-beri.png')
            ->assertSee('images/hero-matcha-boba.png')
            ->assertSee('images/hero-nasi-telur.png')
            ->assertSee('images/hero-pasta-krim.png')
            ->assertDontSee('Lapar? Yuk, makan!')
            ->assertSee('Bagaimana cara memesan?')
            ->assertSee('<footer class="customer-order-guide-footer">', false)
            ->assertSee('Tidak perlu membuat akun. Langsung pilih menu dan pesan!')
            ->assertSee('<dialog class="customer-order-dialog" id="customer-order-guide-dialog"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('customer-order-dialog-info', false)
            ->assertDontSee('customer-order-dialog-close', false)
            ->assertSee('customer-order-step-number" aria-hidden="true">1</span>', false)
            ->assertSee('customer-order-step-number" aria-hidden="true">2</span>', false)
            ->assertSee('customer-order-step-number" aria-hidden="true">3</span>', false)
            ->assertSee('Cara Memesan')
            ->assertSee('Ikuti 3 langkah mudah berikut.')
            ->assertSee('Pilih Menu')
            ->assertSee('Temukan makanan dan minuman favoritmu.')
            ->assertSee('Tambah Keranjang')
            ->assertSee('Pilih jumlah menu yang ingin dipesan.')
            ->assertSee('Kirim Pesanan')
            ->assertSee('Periksa pesananmu, lalu kirim ke dapur.')
            ->assertSee('Mengerti')
            ->assertSee('images/hero-makanan.png')
            ->assertSee('Nasi dengan daging panggang dan sayuran, disajikan bersama acar dan sambal.')
            ->assertDontSee('Foto hidangan akan ditampilkan di sini')
            ->assertSee('Pesan Sekarang')
            ->assertSee('href="'.route('meja.menu.lihat', ['kode_qr' => $meja->kode_qr], false).'"', false);
        $response = $this->get(route('meja.menu.lihat', ['kode_qr' => $meja->kode_qr]));

        $response->assertOk()
            ->assertDontSee('<h1>myResto</h1>', false)
            ->assertDontSee('Nomor meja Anda')
            ->assertSee('Meja '.$meja->nomor_meja)
            ->assertSee('aria-label="Buka keranjang, 0 item"', false)
            ->assertSee('<section class="customer-restaurant-brand-panel" aria-label="Informasi restoran">', false)
            ->assertSee('class="customer-logo" aria-hidden="true">🍽</div>', false)
            ->assertSee('myResto')
            ->assertSee('Pilih menu, pesan dari meja.')
            ->assertSee('class="customer-menu-top-panel"', false)
            ->assertSee('class="customer-category-navigation-panel"', false)
            ->assertSee('data-menu-search', false)
            ->assertSee('placeholder="Cari menu atau kategori..."', false)
            ->assertSee('js/menu-search.js')
            ->assertSee('data-menu-search-empty', false)
            ->assertSee('class="customer-category customer-category-panel"', false)
            ->assertDontSee('customer-cart-summary', false)
            ->assertDontSee('Lihat Keranjang')
            ->assertSee('class="customer-button customer-menu-add-button"', false)
            ->assertSee('data-menu-add-form', false)
            ->assertSee('aria-label="Tambah Menu Tersedia ke keranjang"', false)
            ->assertSee('M12 5v14M5 12h14', false)
            ->assertSee('class="customer-button customer-menu-add-button is-unavailable"', false)
            ->assertSee('data-unavailable-message="Menu Habis sedang habis."', false)
            ->assertSee('data-unavailable-message="Menu Nonaktif sedang dinonaktifkan."', false)
            ->assertSee('data-unavailable-message="Menu Kategori Kosong sedang dinonaktifkan."', false)
            ->assertSee('Kategori Menu')
            ->assertSee('aria-label="Kategori menu"', false)
            ->assertSee('class="category-chip is-active"', false)
            ->assertSee('class="category-chip-icon" aria-hidden="true"', false)
            ->assertSee('Menu Tersedia')
            ->assertSee('Rp 1.234,56')
            ->assertSee('Menu Habis')
            ->assertSee('Menu Nonaktif')
            ->assertSee('Kategori tanpa menu aktif')
            ->assertSee('Menu Kategori Kosong')
            ->assertDontSee('availability-label', false)
            ->assertDontSee('Kategori nonaktif')
            ->assertDontSee('Menu Kategori Nonaktif');
    }

    public function test_welcome_call_to_action_uses_a_relative_menu_url(): void
    {
        $meja = $this->buatMeja();

        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]))
            ->assertOk()
            ->assertSee('href="/meja/'.$meja->kode_qr.'/menu"', false);

        $this->get(route('meja.menu.lihat', ['kode_qr' => $meja->kode_qr]))
            ->assertOk();
    }

    public function test_welcome_hero_images_use_identical_square_dimensions(): void
    {
        $heroImages = [
            'hero-makanan.png',
            'hero-spageti.png',
            'hero-sayur-panggang.png',
            'hero-milkshake-cokelat.png',
            'hero-minuman-beri.png',
            'hero-matcha-boba.png',
            'hero-nasi-telur.png',
            'hero-pasta-krim.png',
        ];

        foreach ($heroImages as $heroImage) {
            $dimensions = getimagesize(public_path('images/'.$heroImage));

            $this->assertNotFalse($dimensions, $heroImage.' should exist.');
            $this->assertSame([736, 736], array_slice($dimensions, 0, 2), $heroImage.' should use the shared square canvas.');
        }
    }

    public function test_empty_menu_uses_the_required_empty_category_message(): void
    {
        $meja = $this->buatMeja();

        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        $this->get(route('meja.menu.lihat', ['kode_qr' => $meja->kode_qr]))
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
        ])->assertRedirect(route('meja.menu.lihat', ['kode_qr' => $meja->kode_qr]).'#menu-'.$menu->id_menu)
            ->assertSessionHas('menu_added', 'Menu berhasil ditambahkan.');
        $this->get(route('meja.menu.lihat', ['kode_qr' => $meja->kode_qr]))
            ->assertSee('aria-label="Buka keranjang, 1 item"', false)
            ->assertSee('data-cart-count aria-hidden="true">1</span>', false)
            ->assertSee('id="menu-'.$menu->id_menu.'"', false)
            ->assertSee('class="customer-toast customer-toast--success is-visible"', false)
            ->assertSee('data-toast', false)
            ->assertSee('role="status"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('Menu berhasil ditambahkan.')
            ->assertDontSee('customer-message--success', false);

        $this->post(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
            'id_menu' => $menu->id_menu,
        ]);
        $this->assertSame([$menu->id_menu => 2], session('keranjang.'.$meja->kode_qr));
        $this->get(route('meja.menu.lihat', ['kode_qr' => $meja->kode_qr]))
            ->assertSee('aria-label="Buka keranjang, 2 item"', false)
            ->assertSee('data-cart-count aria-hidden="true">2</span>', false);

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

    public function test_ajax_menu_add_returns_the_updated_cart_count_without_redirecting(): void
    {
        $meja = $this->buatMeja();
        $kategori = $this->buatKategori();
        $menu = $this->buatMenu($kategori, 'Menu AJAX', '7000.00');
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        $this->postJson(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
            'id_menu' => $menu->id_menu,
        ])
            ->assertOk()
            ->assertJson([
                'message' => 'Menu berhasil ditambahkan.',
                'jumlah_item' => 1,
            ]);

        $this->assertSame([$menu->id_menu => 1], session('keranjang.'.$meja->kode_qr));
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

        $this->postJson(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
            'id_menu' => $habis->id_menu,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('menu');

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

    public function test_empty_cart_shows_cart_illustration_and_menu_call_to_action(): void
    {
        $meja = $this->buatMeja();
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        $this->get(route('meja.keranjang.index', ['kode_qr' => $meja->kode_qr]))
            ->assertOk()
            ->assertSee('class="customer-cart-empty-content"', false)
            ->assertSee('class="customer-cart-empty-icon"', false)
            ->assertSee('Keranjang Anda masih kosong')
            ->assertSee('href="'.route('meja.menu.lihat', ['kode_qr' => $meja->kode_qr]).'"', false)
            ->assertSee('Pesan Sekarang')
            ->assertDontSee('Kirim Pesanan')
            ->assertDontSee('Lanjut Memilih Menu');
    }

    public function test_cart_total_is_inside_sticky_actions_above_submit_button(): void
    {
        $meja = $this->buatMeja();
        $kategori = $this->buatKategori();
        $menu = $this->buatMenu($kategori, 'Menu Total Uji', '15000.00');
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));
        $this->post(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
            'id_menu' => $menu->id_menu,
        ]);

        $response = $this->get(route('meja.keranjang.index', ['kode_qr' => $meja->kode_qr]))
            ->assertOk()
            ->assertSee('class="menu-image-placeholder customer-cart-image-placeholder"', false)
            ->assertSee('class="customer-unit-price">Rp 15.000', false)
            ->assertSee('class="customer-subtotal">Rp 15.000', false);
        $html = $response->getContent();

        $footerPosition = strpos($html, '<footer class="customer-sticky-actions customer-actions');
        $totalPosition = strpos($html, 'aria-label="Total pesanan"');
        $submitPosition = strpos($html, 'Kirim Pesanan');

        $this->assertNotFalse($footerPosition);
        $this->assertNotFalse($totalPosition);
        $this->assertNotFalse($submitPosition);
        $this->assertLessThan($totalPosition, $footerPosition);
        $this->assertLessThan($submitPosition, $totalPosition);
    }

    public function test_cart_items_are_grouped_in_separate_category_panels(): void
    {
        $meja = $this->buatMeja();
        $kategoriMakanan = $this->buatKategori('Makanan');
        $kategoriMinuman = $this->buatKategori('Minuman');
        $menuMakanan = $this->buatMenu($kategoriMakanan, 'Nasi Uji', '12000.00');
        $menuMinuman = $this->buatMenu($kategoriMinuman, 'Teh Uji', '5000.00');
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        foreach ([$menuMakanan, $menuMinuman] as $menu) {
            $this->post(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
                'id_menu' => $menu->id_menu,
            ]);
        }

        $this->get(route('meja.keranjang.index', ['kode_qr' => $meja->kode_qr]))
            ->assertOk()
            ->assertSee('class="customer-category customer-cart-category-panel" id="keranjang-kategori-'.$kategoriMakanan->id_kategori.'"', false)
            ->assertSee('class="customer-category customer-cart-category-panel" id="keranjang-kategori-'.$kategoriMinuman->id_kategori.'"', false)
            ->assertSee('js/menu-reveal.js')
            ->assertSee('Makanan')
            ->assertSee('Nasi Uji')
            ->assertSee('Minuman')
            ->assertSee('Teh Uji');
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
        ])->assertRedirect(route('meja.pesanan.konfirmasi', [
            'kode_qr' => $meja->kode_qr,
            'id_pesanan' => 1,
        ]))->assertSessionHas('order_sent', 'Pesanan berhasil dikirim');

        $pesananPertama = Pesanan::query()->firstOrFail();
        $this->get(route('meja.pesanan.konfirmasi', [
            'kode_qr' => $meja->kode_qr,
            'id_pesanan' => $pesananPertama->id_pesanan,
        ]))->assertOk()
            ->assertSee('Rincian Pesanan:')
            ->assertSee('class="customer-menu-overview-panel customer-cart-overview-panel customer-confirmation-overview-panel"', false)
            ->assertSee('class="customer-menu-top-panel customer-cart-top-panel"', false)
            ->assertDontSee('customer-header-icon-button', false)
            ->assertSee('class="customer-toast customer-toast--success is-visible"', false)
            ->assertSee('data-duration="4500"', false)
            ->assertSee('role="status"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('Pesanan berhasil dikirim')
            ->assertSee('Total Harga:')
            ->assertSee('customer-confirmation-total-divider', false)
            ->assertSee('class="customer-confirmation-total"', false)
            ->assertSee('class="customer-confirmation-actions customer-actions"', false)
            ->assertDontSee('Meja '.$meja->nomor_meja)
            ->assertDontSee('Pesanan #1 diteruskan ke dapur')
            ->assertSee('class="customer-button customer-confirmation-action"', false)
            ->assertSee('Lihat Status Pesanan')
            ->assertDontSee('customer-sticky-actions', false);
        $this->get(route('meja.pesanan.konfirmasi', [
            'kode_qr' => $meja->kode_qr,
            'id_pesanan' => 999,
        ]))->assertNotFound();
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
            ->assertSee('Sesi meja telah ditutup.');
        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseCount('detail_pesanan', 0);
        $this->assertNull(session('keranjang.'.$meja->kode_qr));

        $this->get(route('meja.menu.lihat', ['kode_qr' => $meja->kode_qr]))
            ->assertOk()
            ->assertSee('Sesi meja telah ditutup.');
        $this->post(route('meja.pesanan.store', ['kode_qr' => $meja->kode_qr]))
            ->assertSessionHasErrors([
                'pesanan' => 'Sesi meja ini telah ditutup. Silakan pindai ulang QR Code pada meja untuk memulai pesanan baru.',
            ]);

        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));
        $this->post(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
            'id_menu' => $menu->id_menu,
        ]);
        $this->post(route('meja.pesanan.store', ['kode_qr' => $meja->kode_qr]))
            ->assertRedirect(route('meja.pesanan.konfirmasi', [
                'kode_qr' => $meja->kode_qr,
                'id_pesanan' => 1,
            ]));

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
            ->assertSee('<div class="customer-order-info">', false)
            ->assertSee('<div class="order-progress-card">', false)
            ->assertSee('data-order-menu-button', false)
            ->assertSee('Lihat Menu')
            ->assertSee('<header class="customer-order-dialog-header">', false)
            ->assertDontSee('customer-order-menu-heading-card', false)
            ->assertSee('<template data-order-menu-template>', false)
            ->assertSee('<div class="customer-order-details">', false)
            ->assertSee('id="customer-order-menu-dialog"', false)
            ->assertSee('<footer class="customer-order-menu-footer">', false)
            ->assertSee('data-order-menu-total', false)
            ->assertSee('data-order-menu-close', false)
            ->assertDontSee('Rincian menu dikelompokkan berdasarkan kategori.')
            ->assertDontSee('aria-describedby="customer-order-menu-dialog-description"', false)
            ->assertSee('customer-status-order-groups', false)
            ->assertSee('<section class="customer-category customer-cart-category-panel">', false)
            ->assertSee('<article class="customer-cart-card customer-confirmation-item">', false)
            ->assertSee('class="customer-confirmation-quantity"', false)
            ->assertSee('class="customer-order-session-note"', false)
            ->assertSee('customer-order-session-icon', false)
            ->assertSee('Tersedia selama sesi meja masih aktif')
            ->assertSeeInOrder([
                '<div class="customer-order-info">',
                '<div class="customer-order-heading">',
                '<p class="customer-order-time">',
                'data-order-menu-button',
                '<template data-order-menu-template>',
                '<div class="customer-order-details">',
                '<div class="customer-menu-groups customer-cart-groups customer-status-order-groups">',
                '<section class="customer-category customer-cart-category-panel">',
                '<div class="customer-cart-list">',
                '<article class="customer-cart-card customer-confirmation-item">',
                '<div class="menu-image-placeholder customer-cart-image-placeholder"',
                '<h3>',
                '<strong class="customer-subtotal">',
                '<span class="customer-confirmation-quantity"',
                '<div class="customer-order-total">',
            ], false)
            ->assertSee('Ditolak')
            ->assertSee('class="order-status order-status--ditolak"', false)
            ->assertSee('Pesanan #'.$orders[3]->id_pesanan.' ditolak. Alasan: Menu habis.')
            ->assertSee('Dibatalkan')
            ->assertSee('class="order-status order-status--dibatalkan"', false)
            ->assertDontSee('class="order-status order-status--selesai"', false)
            ->assertSee('Rp 6.000');

        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $polling = $this->getJson(route('meja.status.data', ['kode_qr' => $meja->kode_qr]));
        $polling->assertOk()
            ->assertJsonPath('total_valid_sen', 600000)
            ->assertJsonPath('orders.0.items.0.id_kategori', $kategori->id_kategori)
            ->assertJsonPath('orders.0.items.0.nama_kategori', $kategori->nama_kategori)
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

    public function test_completed_orders_show_checked_progress_without_a_duplicate_status_badge(): void
    {
        $meja = $this->buatMeja();
        $sesi = $this->buatSesi($meja);
        $this->buatPesanan($sesi, 'selesai', '1000.00');
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        $response = $this->get(route('meja.status', ['kode_qr' => $meja->kode_qr]));

        $response->assertOk()
            ->assertSee('class="order-progress order-progress--single"', false)
            ->assertSee('class="order-progress-description"', false)
            ->assertSee('<strong>Selesai</strong>', false)
            ->assertDontSee('<strong>Menunggu</strong>', false)
            ->assertDontSee('<strong>Diproses</strong>', false)
            ->assertDontSee('Waktu belum tercatat')
            ->assertDontSee('class="order-status order-status--selesai"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'class="is-done'));
        $this->assertSame(0, substr_count($response->getContent(), 'is-icon-only'));
        $this->assertSame(0, substr_count($response->getContent(), 'class="order-progress-time"'));
        $this->assertSame(
            1,
            substr_count($response->getContent(), '<span class="order-progress-icon" aria-hidden="true">')
        );
    }

    public function test_status_progress_and_polling_include_recorded_transition_times_only(): void
    {
        $meja = $this->buatMeja();
        $sesi = $this->buatSesi($meja);
        $pesananSelesai = $this->buatPesanan($sesi, 'selesai', '1000.00');
        $waktuDiproses = now()->subMinutes(5)->startOfSecond();
        $waktuSelesai = now()->startOfSecond();
        $pesananSelesai->waktu_diproses = $waktuDiproses;
        $pesananSelesai->waktu_selesai = $waktuSelesai;
        $pesananSelesai->save();
        $pesananDiproses = $this->buatPesanan($sesi, 'diproses', '1000.00');
        $pesananDiproses->waktu_diproses = $waktuDiproses;
        $pesananDiproses->save();
        $pesananMenunggu = $this->buatPesanan($sesi, 'menunggu', '1000.00');
        $waktuMenunggu = \Illuminate\Support\Carbon::parse($pesananMenunggu->waktu_pesan);
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        $page = $this->get(route('meja.status', ['kode_qr' => $meja->kode_qr]));
        $page->assertOk()->assertDontSee('Waktu belum tercatat');
        $html = $page->getContent();

        $this->assertSame(1, substr_count($html, '<strong>Menunggu</strong>'));
        $this->assertSame(1, substr_count($html, '<strong>Diproses</strong>'));
        $this->assertSame(1, substr_count($html, '<strong>Selesai</strong>'));
        $this->assertSame(3, substr_count($html, 'class="order-progress-description"'));
        $this->assertSame(3, substr_count($html, 'class="order-progress-time"'));
        $this->assertStringContainsString(
            '<p class="customer-order-time">'.Format::tanggalWaktu($pesananSelesai->waktu_pesan).'</p>',
            $html
        );
        $this->assertStringContainsString(
            '>'.$waktuSelesai->format('H:i').'</time>',
            $html
        );
        $this->assertStringContainsString(
            '>'.$waktuDiproses->format('H:i').'</time>',
            $html
        );
        $this->assertStringContainsString(
            '>'.$waktuMenunggu->format('H:i').'</time>',
            $html
        );

        $dataPesanan = $this->getJson(route('meja.status.data', ['kode_qr' => $meja->kode_qr]))
            ->assertOk()
            ->json('orders');
        $dataSelesai = collect($dataPesanan)->firstWhere('id_pesanan', $pesananSelesai->id_pesanan);
        $dataDiproses = collect($dataPesanan)->firstWhere('id_pesanan', $pesananDiproses->id_pesanan);
        $dataMenunggu = collect($dataPesanan)->firstWhere('id_pesanan', $pesananMenunggu->id_pesanan);

        $this->assertSame($waktuDiproses->format('H:i'), $dataSelesai['waktu_diproses']);
        $this->assertSame($waktuSelesai->format('H:i'), $dataSelesai['waktu_selesai']);
        $this->assertSame($waktuDiproses->format('H:i'), $dataDiproses['waktu_diproses']);
        $this->assertSame($waktuMenunggu->format('H:i'), $dataMenunggu['waktu_pesan_jam']);
        $this->assertNull($dataMenunggu['waktu_diproses']);
        $this->assertNull($dataMenunggu['waktu_selesai']);
    }

    public function test_all_active_orders_show_only_the_current_progress_step_without_connectors(): void
    {
        $meja = $this->buatMeja();
        $sesi = $this->buatSesi($meja);
        $pesananPerStatus = [
            [
                'pesanan' => $this->buatPesanan($sesi, 'menunggu', '1000.00'),
                'label' => 'Menunggu',
                'label_lain' => ['Diproses', 'Selesai'],
            ],
            [
                'pesanan' => $this->buatPesanan($sesi, 'diproses', '1000.00'),
                'label' => 'Diproses',
                'label_lain' => ['Menunggu', 'Selesai'],
            ],
            [
                'pesanan' => $this->buatPesanan($sesi, 'selesai', '1000.00'),
                'label' => 'Selesai',
                'label_lain' => ['Menunggu', 'Diproses'],
            ],
        ];
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        $html = $this->get(route('meja.status', ['kode_qr' => $meja->kode_qr]))
            ->assertOk()
            ->getContent();

        foreach ($pesananPerStatus as $item) {
            $jumlahKartuCocok = preg_match(
                '/<article class="customer-order-card" data-order-id="'.$item['pesanan']->id_pesanan.'">(.*?)<div class="customer-order-details">/s',
                $html,
                $kartu
            );
            $this->assertSame(1, $jumlahKartuCocok);
            $this->assertStringContainsString('order-progress order-progress--single', $kartu[1]);
            $this->assertSame(1, substr_count($kartu[1], '<li'));
            $this->assertSame(1, substr_count($kartu[1], 'class="order-progress-description"'));
            $this->assertSame(1, substr_count($kartu[1], '<span class="order-progress-icon" aria-hidden="true">'));
            $this->assertSame(1, substr_count($kartu[1], 'class="order-progress-card"'));
            $this->assertStringContainsString('<strong>'.$item['label'].'</strong>', $kartu[1]);

            foreach ($item['label_lain'] as $labelLain) {
                $this->assertStringNotContainsString('<strong>'.$labelLain.'</strong>', $kartu[1]);
            }
        }
    }

    public function test_active_order_status_is_an_icon_button_in_the_menu_header(): void
    {
        $meja = $this->buatMeja();
        $sesi = $this->buatSesi($meja);
        $this->buatPesanan($sesi, 'menunggu', '1000.00');
        $this->buatPesanan($sesi, 'ditolak', '1000.00', 'Menu habis');
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        $this->get(route('meja.menu.lihat', ['kode_qr' => $meja->kode_qr]))
            ->assertOk()
            ->assertSee('class="customer-menu-header-actions"', false)
            ->assertSee('class="customer-header-icon-button customer-status-button"', false)
            ->assertSee('aria-label="Lihat status pesanan, 2 pesanan"', false)
            ->assertSee('class="customer-header-count" data-order-count aria-hidden="true">2</span>', false)
            ->assertSee(route('meja.status', ['kode_qr' => $meja->kode_qr]), false)
            ->assertSee('class="customer-header-icon-button customer-cart-link"', false)
            ->assertSee('class="customer-header-count" data-cart-count aria-hidden="true">0</span>', false);
    }

    public function test_status_without_a_session_shows_empty_message_and_order_now_action(): void
    {
        $meja = $this->buatMeja();

        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        $this->get(route('meja.menu.lihat', ['kode_qr' => $meja->kode_qr]))
            ->assertOk()
            ->assertSee('class="customer-header-icon-button customer-status-button"', false)
            ->assertSee('href="'.route('meja.status', ['kode_qr' => $meja->kode_qr]).'"', false)
            ->assertSee('aria-label="Lihat status pesanan, 0 pesanan"', false)
            ->assertSee('class="customer-header-count" data-order-count aria-hidden="true">0</span>', false);

        $this->get(route('meja.status', ['kode_qr' => $meja->kode_qr]))
            ->assertOk()
            ->assertSee('class="customer-cart-empty-state"', false)
            ->assertSee('<rect x="8" y="2" width="8" height="4" rx="1"></rect>', false)
            ->assertSee('Belum Ada Pesanan')
            ->assertSee('aria-label="Kembali ke menu"', false)
            ->assertSee('Pesan Sekarang')
            ->assertSee('data-empty-actions', false)
            ->assertSee('data-status-content', false)
            ->assertSee('data-order-actions', false)
            ->assertDontSee('Meja '.$meja->nomor_meja)
            ->assertSee('Belum ada pesanan. Silakan pilih menu dan kirim pesanan Anda.');
    }

    public function test_money_formatting_keeps_decimal_calculations_exact(): void
    {
        $this->assertSame(123456, Format::desimalKeSen('1234.56'));
        $this->assertSame('Rp 1.234,56', Format::rupiah('1234.56'));
        $this->assertSame('3703.68', Format::senKeDesimal(370368));
    }

    public function test_confirmation_groups_order_items_by_category_without_quantity_controls(): void
    {
        $meja = $this->buatMeja();
        $kategoriMakanan = $this->buatKategori('Makanan');
        $kategoriMinuman = $this->buatKategori('Minuman');
        $menuMakanan = $this->buatMenu($kategoriMakanan, 'Nasi Uji', '12000.00');
        $menuMinuman = $this->buatMenu($kategoriMinuman, 'Teh Uji', '5000.00');
        $this->get(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        foreach ([$menuMakanan, $menuMinuman] as $menu) {
            $this->post(route('meja.keranjang.store', ['kode_qr' => $meja->kode_qr]), [
                'id_menu' => $menu->id_menu,
            ]);
        }

        $this->patch(route('meja.keranjang.update', [
            'kode_qr' => $meja->kode_qr,
            'id_menu' => $menuMakanan->id_menu,
        ]), ['jumlah' => 2]);

        $this->post(route('meja.pesanan.store', ['kode_qr' => $meja->kode_qr]));

        $this->get(route('meja.pesanan.konfirmasi', [
            'kode_qr' => $meja->kode_qr,
            'id_pesanan' => 1,
        ]))
            ->assertOk()
            ->assertSee('Pesanan per Kategori')
            ->assertSee('href="#pesanan-kategori-'.$kategoriMakanan->id_kategori.'"', false)
            ->assertSee('href="#pesanan-kategori-'.$kategoriMinuman->id_kategori.'"', false)
            ->assertSee('class="category-chip-icon customer-cart-category-count" aria-hidden="true">2</span>', false)
            ->assertSee('class="category-chip-icon customer-cart-category-count" aria-hidden="true">1</span>', false)
            ->assertSee('class="menu-image-placeholder customer-cart-image-placeholder"', false)
            ->assertSee('class="customer-confirmation-quantity" aria-label="Jumlah item dipesan: 2">x2</span>', false)
            ->assertSee('class="customer-confirmation-quantity" aria-label="Jumlah item dipesan: 1">x1</span>', false)
            ->assertSeeInOrder([
                $kategoriMakanan->nama_kategori,
                'Nasi Uji',
                'Rp 24.000',
                $kategoriMinuman->nama_kategori,
                'Teh Uji',
                'Rp 5.000',
            ])
            ->assertSee('Rp 29.000')
            ->assertDontSee('Pesanan Anda sudah tercatat. Pantau statusnya melalui halaman status pesanan.')
            ->assertDontSee('quantity-button', false);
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
