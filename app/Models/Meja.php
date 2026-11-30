<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meja extends Model
{
    protected $table = 'meja';

    protected $primaryKey = 'id_meja';

    public $timestamps = false;

    public function sesiMeja(): HasMany
    {
        return $this->hasMany(SesiMeja::class, 'id_meja', 'id_meja');
    }
}
