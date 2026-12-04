<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barang extends Model
{
    protected $table = 'barang';

    protected $primaryKey = 'id_barang';

    protected $fillable = [
        'kode_barang',
        'nama_barang',
        'kategori',
        'jenis_asal',
        'asal_negara',
        'sumber_lokal',
        'tanggal_pesan',
        'tanggal_dikirim',
        'tanggal_keluar_indonesia',
        'tanggal_sampai_indonesia',
        'biaya_terima',
        'harga_beli',
        'harga_jual',
        'jenis_mesin',
        'lokasi_rak',
        'stok',
        'stok_minimum',
        'satuan',
        'qr_path',
        'deskripsi',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'stok' => 'integer',
            'stok_minimum' => 'decimal:3',
            'tanggal_pesan' => 'date',
            'tanggal_dikirim' => 'date',
            'tanggal_keluar_indonesia' => 'date',
            'tanggal_sampai_indonesia' => 'date',
            'biaya_terima' => 'decimal:2',
            'harga_beli' => 'decimal:2',
            'harga_jual' => 'decimal:2',
            'aktif' => 'boolean',
        ];
    }

    public function barangKeluar(): HasMany
    {
        return $this->hasMany(BarangKeluar::class, 'id_barang', 'id_barang');
    }
}
