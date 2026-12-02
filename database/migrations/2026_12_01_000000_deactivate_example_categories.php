<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('kategori')
            ->whereIn('nama_kategori', ['Kategori Contoh 04', 'Kategori Contoh 05'])
            ->update(['status_aktif' => 0]);
    }

    public function down(): void
    {
        DB::table('kategori')
            ->whereIn('nama_kategori', ['Kategori Contoh 04', 'Kategori Contoh 05'])
            ->update(['status_aktif' => 1]);
    }
};
