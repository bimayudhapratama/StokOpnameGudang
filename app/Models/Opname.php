<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Opname extends Model
{
    protected $table = 'opname';

    public $timestamps = false;

    protected $fillable = [
        'kode_opname',
        'tanggal_opname',
        'status',
        'dibuat_oleh',
        'dibuat_pada',
        'selesai_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_opname' => 'date',
            'dibuat_pada' => 'datetime',
            'selesai_pada' => 'datetime',
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(OpnameDetail::class, 'opname_id', 'id');
    }

    public function stokSebelumnya(): HasMany
    {
        return $this->hasMany(StokBarangSebelumnya::class, 'opname_id', 'id');
    }
}
