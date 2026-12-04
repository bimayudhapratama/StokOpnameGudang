<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stok_barang_sebelumnya', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('opname_id');
            $table->string('kode_barang', 50);
            $table->decimal('stok', 12, 3);

            $table->foreign('opname_id')
                ->references('id')
                ->on('opname')
                ->cascadeOnDelete();
            $table->unique(['opname_id', 'kode_barang']);
        });

        DB::table('stok_barang_sebelumnya')->insertUsing(
            ['opname_id', 'kode_barang', 'stok'],
            DB::table('opname_detail')
                ->join('opname', 'opname.id', '=', 'opname_detail.opname_id')
                ->where('opname.status', 'selesai')
                ->select('opname_detail.opname_id', 'opname_detail.kode_barang')
                ->selectRaw(
                    'CASE WHEN opname_detail.sumber = ? THEN opname_detail.qty_aktual ELSE opname_detail.stok_sistem END as stok',
                    ['scan'],
                ),
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stok_barang_sebelumnya');
    }
};
