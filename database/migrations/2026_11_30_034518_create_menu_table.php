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
        Schema::create('menu', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id_menu');
            $table->unsignedInteger('id_kategori');
            $table->string('nama_menu', 100);
            $table->decimal('harga', 10, 2);
            $table->tinyInteger('status_aktif')->default(1);
            $table->tinyInteger('status_tersedia')->default(1);

            $table->unique(['id_kategori', 'nama_menu'], 'menu_kategori_nama_unique');
            $table->foreign('id_kategori', 'menu_id_kategori_foreign')
                ->references('id_kategori')
                ->on('kategori')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });

        DB::statement('ALTER TABLE menu ADD CONSTRAINT chk_menu_harga_positif CHECK (harga > 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menu');
    }
};
