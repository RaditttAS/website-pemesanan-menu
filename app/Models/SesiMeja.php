<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SesiMeja extends Model
{
    protected $table = 'sesi_meja';

    protected $primaryKey = 'id_sesi';

    public $timestamps = false;

    public function meja(): BelongsTo
    {
        return $this->belongsTo(Meja::class, 'id_meja', 'id_meja');
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'id_sesi', 'id_sesi');
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'id_sesi', 'id_sesi');
    }
}
