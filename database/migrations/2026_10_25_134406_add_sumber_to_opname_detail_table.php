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
        Schema::table('opname_detail', function (Blueprint $table) {
            $table->enum('sumber', ['scan', 'otomatis_nol'])
                ->default('scan')
                ->after('selisih');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('opname_detail', function (Blueprint $table) {
            $table->dropColumn('sumber');
        });
    }
};
