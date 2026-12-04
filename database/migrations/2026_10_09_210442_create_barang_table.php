
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang', function (Blueprint $table) {
            $table->id('id_barang');

            // Identitas barang
            $table->string('kode_barang', 50)->unique();
            $table->string('nama_barang', 150);
            $table->string('kategori', 100)->nullable();

            // Informasi penggunaan dan lokasi
            $table->string('jenis_mesin', 100)->nullable();
            $table->string('lokasi_rak', 100)->nullable();

            // Persediaan barang
            $table->decimal('stok', 12, 3)->default(0);
            $table->decimal('stok_minimum', 12, 3)->default(0);
            $table->string('satuan', 20)->default('pcs');

            // Informasi tambahan
            $table->text('deskripsi')->nullable();
            $table->boolean('aktif')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang');
    }
};
