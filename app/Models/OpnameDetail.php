<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpnameDetail extends Model
{
    protected $table = 'opname_detail';

    public $timestamps = false;

    protected $fillable = [
        'opname_id',
        'kode_barang',
        'stok_sistem',
        'qty_aktual',
        'selisih',
        'sumber',
        'dihitung_pada',
        'dihitung_oleh',
    ];

    protected function casts(): array
    {
        return [
            'dihitung_pada' => 'datetime',
        ];
    }

    public function opname(): BelongsTo
    {
        return $this->belongsTo(Opname::class, 'opname_id', 'id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode_barang');
    }
}
