<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokBarangSebelumnya extends Model
{
    protected $table = 'stok_barang_sebelumnya';

    public $timestamps = false;

    protected $fillable = [
        'opname_id',
        'kode_barang',
        'stok',
    ];

    public function opname(): BelongsTo
    {
        return $this->belongsTo(Opname::class, 'opname_id', 'id');
    }
}
