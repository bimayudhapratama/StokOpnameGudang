<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Admin',
            'Staff Gudang',
            'Karyawan',
        ] as $namaRole) {
            DB::table('roles')->updateOrInsert(
                ['nama_role' => $namaRole],
                [
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}