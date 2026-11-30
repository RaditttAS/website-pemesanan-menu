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
        Schema::create('detail_pesanan', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id_detail');
            $table->unsignedInteger('id_pesanan');
            $table->unsignedInteger('id_menu');
            $table->unsignedSmallInteger('jumlah');
            $table->decimal('harga_satuan', 10, 2);

            $table->unique(['id_pesanan', 'id_menu'], 'detail_pesanan_pesanan_menu_unique');
            $table->foreign('id_pesanan', 'detail_pesanan_id_pesanan_foreign')
                ->references('id_pesanan')
                ->on('pesanan')
                ->onDelete('restrict')
                ->onUpdate('cascade');
            $table->foreign('id_menu', 'detail_pesanan_id_menu_foreign')
                ->references('id_menu')
                ->on('menu')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });

        DB::statement('ALTER TABLE detail_pesanan ADD CONSTRAINT chk_detail_pesanan_jumlah CHECK (jumlah > 0)');
        DB::statement('ALTER TABLE detail_pesanan ADD CONSTRAINT chk_detail_pesanan_harga CHECK (harga_satuan > 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_pesanan');
    }
};
