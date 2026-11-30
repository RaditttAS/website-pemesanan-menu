<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    public $timestamps = false;

    public function sesiMeja(): BelongsTo
    {
        return $this->belongsTo(SesiMeja::class, 'id_sesi', 'id_sesi');
    }

    public function penggunaPencatat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna_pencatat', 'id_pengguna');
    }
}
