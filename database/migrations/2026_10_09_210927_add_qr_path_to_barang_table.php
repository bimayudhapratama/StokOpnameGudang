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
        if (! Schema::hasColumn('barang', 'qr_path')) {
            Schema::table('barang', function (Blueprint $table) {
                $table->string('qr_path')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('barang', 'qr_path')) {
            Schema::table('barang', function (Blueprint $table) {
                $table->dropColumn('qr_path');
            });
        }
    }
};
