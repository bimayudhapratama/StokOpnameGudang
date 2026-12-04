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
        Schema::create('opname', function (Blueprint $table) {
            $table->increments('id');
            $table->string('kode_opname', 30)->nullable()->unique();
            $table->date('tanggal_opname');
            $table->enum('status', ['berjalan', 'selesai', 'batal'])->default('berjalan');
            $table->integer('dibuat_oleh')->nullable();
            $table->dateTime('dibuat_pada')->useCurrent();
            $table->dateTime('selesai_pada')->nullable();
        });

        Schema::create('opname_detail', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('opname_id');
            $table->string('kode_barang', 50);
            $table->integer('stok_sistem');
            $table->integer('qty_aktual');
            $table->integer('selisih');
            $table->dateTime('dihitung_pada')->useCurrent();
            $table->integer('dihitung_oleh')->nullable();

            $table->unique(['opname_id', 'kode_barang']);
            $table->foreign('opname_id')->references('id')->on('opname');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opname_detail');
        Schema::dropIfExists('opname');
    }
};
