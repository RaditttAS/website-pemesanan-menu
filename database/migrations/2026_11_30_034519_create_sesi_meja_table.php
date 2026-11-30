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
        Schema::create('sesi_meja', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id_sesi');
            $table->unsignedInteger('id_meja');
            $table->enum('status_sesi', ['aktif', 'ditutup'])->default('aktif');
            $table->dateTime('waktu_buka')->useCurrent();
            $table->dateTime('waktu_tutup')->nullable();

            $table->foreign('id_meja', 'sesi_meja_id_meja_foreign')
                ->references('id_meja')
                ->on('meja')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });

        DB::statement("ALTER TABLE sesi_meja ADD CONSTRAINT chk_sesi_meja_waktu_tutup CHECK ((status_sesi = 'aktif' AND waktu_tutup IS NULL) OR (status_sesi = 'ditutup' AND waktu_tutup IS NOT NULL))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sesi_meja');
    }
};
