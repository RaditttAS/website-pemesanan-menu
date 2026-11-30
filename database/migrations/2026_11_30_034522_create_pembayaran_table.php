<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id_pembayaran');
            $table->unsignedInteger('id_sesi')->unique();
            $table->unsignedInteger('id_pengguna_pencatat');
            $table->string('metode_pembayaran', 30);
            $table->decimal('jumlah_diterima', 12, 2);
            $table->tinyInteger('status_lunas')->default(0);
            $table->dateTime('waktu_bayar')->useCurrent();

            $table->foreign('id_sesi', 'pembayaran_id_sesi_foreign')
                ->references('id_sesi')
                ->on('sesi_meja')
                ->onDelete('restrict')
                ->onUpdate('cascade');
            $table->foreign('id_pengguna_pencatat', 'pembayaran_id_pengguna_pencatat_foreign')
                ->references('id_pengguna')
                ->on('pengguna')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });

        DB::statement("ALTER TABLE pembayaran ADD CONSTRAINT chk_pembayaran_metode CHECK (metode_pembayaran IN ('QRIS', 'Tunai'))");
        DB::statement('ALTER TABLE pembayaran ADD CONSTRAINT chk_pembayaran_jumlah CHECK (jumlah_diterima > 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
