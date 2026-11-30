<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $primaryKey = 'id_pesanan';

    public $timestamps = false;

    public function sesiMeja(): BelongsTo
    {
        return $this->belongsTo(SesiMeja::class, 'id_sesi', 'id_sesi');
    }

    public function penggunaPengubah(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna_pengubah', 'id_pengguna');
    }

    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'id_pesanan', 'id_pesanan');
    }
}
