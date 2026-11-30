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
        Schema::create('pesanan', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id_pesanan');
            $table->unsignedInteger('id_sesi');
            $table->unsignedInteger('id_pengguna_pengubah')->nullable();
            $table->dateTime('waktu_pesan')->useCurrent();
            $table->enum('status_pesanan', ['menunggu', 'diproses', 'selesai', 'ditolak', 'dibatalkan'])
                ->default('menunggu');
            $table->string('alasan_pembatalan', 255)->nullable();
            $table->decimal('total_pesanan', 12, 2)->default(0);

            $table->foreign('id_sesi', 'pesanan_id_sesi_foreign')
                ->references('id_sesi')
                ->on('sesi_meja')
                ->onDelete('restrict')
                ->onUpdate('cascade');
            $table->foreign('id_pengguna_pengubah', 'pesanan_id_pengguna_pengubah_foreign')
                ->references('id_pengguna')
                ->on('pengguna')
                ->onDelete('set null')
                ->onUpdate('cascade');
        });

        DB::statement('ALTER TABLE pesanan ADD CONSTRAINT chk_pesanan_total_nonnegatif CHECK (total_pesanan >= 0)');
        DB::statement("ALTER TABLE pesanan ADD CONSTRAINT chk_pesanan_alasan_status CHECK (status_pesanan NOT IN ('ditolak', 'dibatalkan') OR (alasan_pembatalan IS NOT NULL AND CHAR_LENGTH(TRIM(alasan_pembatalan)) > 0))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
