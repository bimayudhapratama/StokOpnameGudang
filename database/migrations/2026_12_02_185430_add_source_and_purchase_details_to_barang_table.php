<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->string('jenis_asal', 20)->nullable();
            $table->string('asal_negara', 100)->nullable();
            $table->string('sumber_lokal', 150)->nullable();
            $table->date('tanggal_pesan')->nullable();
            $table->date('tanggal_dikirim')->nullable();
            $table->date('tanggal_keluar_indonesia')->nullable();
            $table->date('tanggal_sampai_indonesia')->nullable();
            $table->decimal('biaya_terima', 12, 2)->nullable();
            $table->decimal('harga_beli', 12, 2)->nullable();
            $table->decimal('harga_jual', 12, 2)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->dropColumn([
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
            ]);
        });
    }
};
