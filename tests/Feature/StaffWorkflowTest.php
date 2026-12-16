<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Meja;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\SesiMeja;
use App\Services\PesananService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StaffWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('pengguna', function (Blueprint $table): void {
            $table->increments('id_pengguna');
            $table->string('nama_lengkap', 100);
            $table->string('username', 50)->unique();
            $table->string('password_hash', 255);
            $table->string('peran', 30);
            $table->unsignedTinyInteger('status_aktif')->default(1);
        });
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

    public function test_kitchen_transitions_are_sequential_and_terminal_orders_cannot_change(): void
    {
        $staff = $this->buatPengguna('admin_dapur');
        $sesi = $this->buatSesi();
        $pesanan = $this->buatPesanan($sesi, 'menunggu', '12000.00');
        $this->actingAs($staff)->withSession(['aktivitas_terakhir' => now()->timestamp]);

        $this->get(route('dapur.pesanan'))->assertOk()->assertSee('Pesanan Masuk');
        $this->patch(route('dapur.pesanan.status', ['id_pesanan' => $pesanan->id_pesanan]), [
            'status_pesanan' => 'selesai',
        ])->assertSessionHasErrors('status_pesanan');

        $this->patch(route('dapur.pesanan.status', ['id_pesanan' => $pesanan->id_pesanan]), [
            'status_pesanan' => 'diproses',
        ])->assertRedirect(route('dapur.pesanan.show', ['id_pesanan' => $pesanan->id_pesanan]));
        $pesanan->refresh();
        $this->assertNotNull($pesanan->waktu_diproses);
        $this->assertNull($pesanan->waktu_selesai);

        $this->patch(route('dapur.pesanan.status', ['id_pesanan' => $pesanan->id_pesanan]), [
            'status_pesanan' => 'selesai',
        ])->assertRedirect(route('dapur.pesanan.show', ['id_pesanan' => $pesanan->id_pesanan]));

        $pesanan->refresh();
        $this->assertSame('selesai', $pesanan->status_pesanan);
        $this->assertSame($staff->id_pengguna, $pesanan->id_pengguna_pengubah);
        $this->assertNotNull($pesanan->waktu_diproses);
        $this->assertNotNull($pesanan->waktu_selesai);
        $this->post(route('dapur.pesanan.alasan', ['id_pesanan' => $pesanan->id_pesanan]), [
            'aksi' => 'dibatalkan',
            'alasan' => 'Sudah selesai',
        ])->assertSessionHasErrors('aksi');
    }

    public function test_kitchen_rejection_requires_a_nonempty_reason_within_255_characters(): void
    {
        $this->actingAs($this->buatPengguna('admin_dapur'))
            ->withSession(['aktivitas_terakhir' => now()->timestamp]);
        $pesanan = $this->buatPesanan($this->buatSesi(), 'menunggu', '7000.00');

        $this->get(route('dapur.pesanan.alasan.form', [
            'id_pesanan' => $pesanan->id_pesanan,
            'aksi' => 'ditolak',
        ]))->assertOk()
            ->assertSee('maxlength="255"', false)
            ->assertSee('data-character-count-value', false);

        $this->post(route('dapur.pesanan.alasan', ['id_pesanan' => $pesanan->id_pesanan]), [
            'aksi' => 'ditolak',
            'alasan' => '   ',
        ])->assertSessionHasErrors('alasan');

        $this->post(route('dapur.pesanan.alasan', ['id_pesanan' => $pesanan->id_pesanan]), [
            'aksi' => 'ditolak',
            'alasan' => str_repeat('a', 256),
        ])->assertSessionHasErrors('alasan');

        $this->post(route('dapur.pesanan.alasan', ['id_pesanan' => $pesanan->id_pesanan]), [
            'aksi' => 'ditolak',
            'alasan' => 'Bahan habis',
        ])->assertRedirect(route('dapur.pesanan.show', ['id_pesanan' => $pesanan->id_pesanan]));

        $this->assertDatabaseHas('pesanan', [
            'id_pesanan' => $pesanan->id_pesanan,
            'status_pesanan' => 'ditolak',
            'alasan_pembatalan' => 'Bahan habis',
        ]);
    }

    public function test_cash_payment_must_cover_bill_and_session_closes_only_after_orders_are_done(): void
    {
        $staff = $this->buatPengguna('admin_keuangan');
        $sesi = $this->buatSesi();
        $selesai = $this->buatPesanan($sesi, 'selesai', '10000.00');
        $diproses = $this->buatPesanan($sesi, 'diproses', '5000.00');
        $this->actingAs($staff)->withSession(['aktivitas_terakhir' => now()->timestamp]);

        $this->get(route('keuangan.tagihan'))
            ->assertOk()
            ->assertSee('Sesi Aktif')
            ->assertSee('2 pesanan');

        $this->post(route('keuangan.pembayaran.store', ['id_sesi' => $sesi->id_sesi]), [
            'metode_pembayaran' => 'Tunai',
            'jumlah_diterima' => '14999',
        ])->assertSessionHasErrors('jumlah_diterima');

        $this->post(route('keuangan.pembayaran.store', ['id_sesi' => $sesi->id_sesi]), [
            'metode_pembayaran' => 'QRIS',
            'jumlah_diterima' => '16000',
        ])->assertSessionHasErrors('jumlah_diterima');

        $this->post(route('keuangan.pembayaran.store', ['id_sesi' => $sesi->id_sesi]), [
            'metode_pembayaran' => 'Tunai',
            'jumlah_diterima' => '20000',
        ])->assertRedirect(route('keuangan.pembayaran.konfirmasi', ['id_sesi' => $sesi->id_sesi]));

        $this->assertDatabaseHas('pembayaran', [
            'id_sesi' => $sesi->id_sesi,
            'metode_pembayaran' => 'Tunai',
            'jumlah_diterima' => '20000.00',
            'status_lunas' => 1,
        ]);

        $this->get(route('keuangan.pembayaran.konfirmasi', ['id_sesi' => $sesi->id_sesi]))
            ->assertOk()
            ->assertSee('Kembalian')
            ->assertSee('Rp 5.000');
        $this->patch(route('keuangan.tagihan.tutup', ['id_sesi' => $sesi->id_sesi]))
            ->assertSessionHasErrors('sesi');

        $diproses->status_pesanan = 'selesai';
        $diproses->save();
        $this->patch(route('keuangan.tagihan.tutup', ['id_sesi' => $sesi->id_sesi]))
            ->assertRedirect(route('keuangan.tagihan.show', ['id_sesi' => $sesi->id_sesi]));

        $this->assertDatabaseHas('sesi_meja', [
            'id_sesi' => $sesi->id_sesi,
            'status_sesi' => 'ditutup',
        ]);
        $this->get(route('keuangan.tagihan.show', ['id_sesi' => $sesi->id_sesi]))
            ->assertOk()
            ->assertSee('Riwayat hanya lihat')
            ->assertDontSee('Catat Pembayaran');
        $this->get(route('keuangan.tagihan', ['status' => 'ditutup']))
            ->assertOk()
            ->assertSee('Sesi Ditutup')
            ->assertSee('2 pesanan');
        $this->assertNotSame($selesai->id_pesanan, $diproses->id_pesanan);
    }

    public function test_new_valid_orders_make_an_existing_payment_unpaid_if_it_no_longer_covers_the_bill(): void
    {
        $meja = $this->buatMeja();
        $kategori = $this->buatKategori();
        $menu = $this->buatMenu($kategori, 'Pesanan tambahan', '5000.00');
        $sesi = $this->buatSesi($meja);
        $this->buatPesanan($sesi, 'selesai', '10000.00');
        $pembayaran = $this->buatPembayaran($sesi, '10000.00');

        app(PesananService::class)->buatPesanan($meja, [
            'sesi_ref' => (int) $sesi->id_sesi,
        ], [
            $menu->id_menu => 1,
        ]);

        $this->assertDatabaseHas('pembayaran', [
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'status_lunas' => 0,
        ]);
    }

    public function test_finance_management_creates_qr_codes_and_prevents_deactivating_a_busy_table(): void
    {
        $this->actingAs($this->buatPengguna('admin_keuangan'))
            ->withSession(['aktivitas_terakhir' => now()->timestamp]);

        $this->get(route('keuangan.menu'))->assertOk()->assertSee('Tambah menu');
        $this->post(route('keuangan.kategori.store'), ['nama_kategori' => 'Minuman'])
            ->assertRedirect(route('keuangan.kategori'));
        $kategori = Kategori::query()->firstOrFail();
        $this->post(route('keuangan.menu.store'), [
            'id_kategori' => $kategori->id_kategori,
            'nama_menu' => 'Es Teh',
            'harga' => '5000',
        ])->assertRedirect(route('keuangan.menu'));

        $this->post(route('keuangan.meja.store'), ['nomor_meja' => '05'])
            ->assertRedirect();
        $meja = Meja::query()->firstOrFail();
        $this->assertSame(32, strlen($meja->kode_qr));
        $this->get(route('keuangan.meja', ['id_meja' => $meja->id_meja]))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee(route('meja.menu', ['kode_qr' => $meja->kode_qr]));

        $sesi = $this->buatSesi($meja);
        $this->patch(route('keuangan.meja.update', ['id_meja' => $meja->id_meja]), [
            'nomor_meja' => '05',
            'status_aktif' => '0',
        ])->assertSessionHasErrors('status_aktif');

        $this->assertDatabaseHas('meja', [
            'id_meja' => $meja->id_meja,
            'status_aktif' => 1,
        ]);
        $this->assertSame('aktif', $sesi->fresh()->status_sesi);
    }

    public function test_sales_reports_use_paid_transactions_and_supported_periods(): void
    {
        $this->actingAs($this->buatPengguna('admin_keuangan'))
            ->withSession(['aktivitas_terakhir' => now()->timestamp]);
        $sesi = $this->buatSesi();
        $this->buatPesanan($sesi, 'selesai', '12000.00');
        $this->buatPembayaran($sesi, '15000.00', 'Tunai');

        $this->get(route('keuangan.dashboard', ['periode' => 'harian']))
            ->assertOk()
            ->assertSee('Rp 12.000')
            ->assertSee('Pembayaran per metode');
        $this->get(route('keuangan.laporan', ['periode' => 'mingguan']))
            ->assertOk()
            ->assertSee('Mingguan')
            ->assertSee('Rp 12.000');
        $this->get(route('keuangan.laporan', ['periode' => 'tidak-valid']))
            ->assertSessionHasErrors('periode');
    }

    private function buatPengguna(string $peran): Pengguna
    {
        $pengguna = new Pengguna();
        $pengguna->nama_lengkap = 'Staf '.$peran;
        $pengguna->username = 'staf-'.bin2hex(random_bytes(5));
        $pengguna->password_hash = Hash::make('kata-sandi-uji');
        $pengguna->peran = $peran;
        $pengguna->status_aktif = 1;
        $pengguna->save();

        return $pengguna;
    }

    private function buatKategori(string $nama = 'Makanan'): Kategori
    {
        $kategori = new Kategori();
        $kategori->nama_kategori = $nama;
        $kategori->status_aktif = 1;
        $kategori->save();

        return $kategori;
    }

    private function buatMenu(Kategori $kategori, string $nama, string $harga): Menu
    {
        $menu = new Menu();
        $menu->id_kategori = $kategori->id_kategori;
        $menu->nama_menu = $nama;
        $menu->harga = $harga;
        $menu->status_aktif = 1;
        $menu->status_tersedia = 1;
        $menu->save();

        return $menu;
    }

    private function buatMeja(): Meja
    {
        $meja = new Meja();
        $meja->nomor_meja = '05';
        $meja->kode_qr = bin2hex(random_bytes(16));
        $meja->status_aktif = 1;
        $meja->save();

        return $meja;
    }

    private function buatSesi(?Meja $meja = null): SesiMeja
    {
        $meja ??= $this->buatMeja();
        $sesi = new SesiMeja();
        $sesi->id_meja = $meja->id_meja;
        $sesi->status_sesi = 'aktif';
        $sesi->waktu_buka = now();
        $sesi->save();

        return $sesi;
    }

    private function buatPesanan(SesiMeja $sesi, string $status, string $total): Pesanan
    {
        $pesanan = new Pesanan();
        $pesanan->id_sesi = $sesi->id_sesi;
        $pesanan->waktu_pesan = now();
        $pesanan->status_pesanan = $status;
        $pesanan->total_pesanan = $total;
        $pesanan->save();

        return $pesanan;
    }

    private function buatPembayaran(
        SesiMeja $sesi,
        string $jumlah,
        string $metode = 'Tunai'
    ): Pembayaran {
        $pembayaran = new Pembayaran();
        $pembayaran->id_sesi = $sesi->id_sesi;
        $pembayaran->id_pengguna_pencatat = Pengguna::query()->value('id_pengguna')
            ?? $this->buatPengguna('admin_keuangan')->id_pengguna;
        $pembayaran->metode_pembayaran = $metode;
        $pembayaran->jumlah_diterima = $jumlah;
        $pembayaran->status_lunas = 1;
        $pembayaran->waktu_bayar = now();
        $pembayaran->save();

        return $pembayaran;
    }
}
