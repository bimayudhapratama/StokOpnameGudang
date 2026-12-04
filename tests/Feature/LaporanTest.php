<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_melihat_ringkasan_barang_keluar_stok_menipis_dan_penginput(): void
    {
        $admin = $this->createUserWithRole('admin-laporan', 'Admin');
        $barangSeringKeluar = Barang::query()->create([
            'kode_barang' => 'BRG-LAPORAN-001',
            'nama_barang' => 'Bearing',
            'stok' => 4,
            'stok_minimum' => 5,
        ]);
        $barangLain = Barang::query()->create([
            'kode_barang' => 'BRG-LAPORAN-002',
            'nama_barang' => 'Gear',
            'stok' => 10,
            'stok_minimum' => 2,
        ]);

        $this->createWithdrawal($barangSeringKeluar, $admin, 5);
        $this->createWithdrawal($barangSeringKeluar, $admin, 2);
        $this->createWithdrawal($barangLain, $admin, 4);
        $transaksiLama = $this->createWithdrawal($barangLain, $admin, 20);
        $transaksiLama->forceFill(['created_at' => now()->subMonth()->startOfDay()])->save();

        $response = $this->actingAs($admin)->get(route('admin.laporan'));

        $response->assertOk()
            ->assertViewIs('admin.laporan')
            ->assertSee('Laporan Stok Opname')
            ->assertSee('Transaksi barang keluar')
            ->assertSee('Total barang keluar')
            ->assertSee('Jenis barang keluar')
            ->assertSee('Barang paling sering keluar')
            ->assertSee('Stok menipis atau habis')
            ->assertSee('Riwayat barang keluar')
            ->assertSee('Bearing')
            ->assertSee('Gear')
            ->assertSee('admin-laporan')
            ->assertSee(route('admin.laporan'), false);
        $response->assertViewHas('ringkasan', function ($ringkasan): bool {
            return (int) $ringkasan->jumlah_transaksi === 3
                && (int) $ringkasan->total_barang_keluar === 11
                && (int) $ringkasan->jenis_barang_keluar === 2;
        });
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_laporan(): void
    {
        $response = $this->get(route('admin.laporan'));

        $response->assertRedirect(route('login'));
    }

    public function test_karyawan_dilarang_membuka_laporan(): void
    {
        $karyawan = $this->createUserWithRole('karyawan-laporan', 'Karyawan');

        $response = $this->actingAs($karyawan)->get(route('admin.laporan'));

        $response->assertForbidden();
    }

    public function test_laporan_menolak_periode_dengan_tanggal_mulai_setelah_tanggal_akhir(): void
    {
        $admin = $this->createUserWithRole('admin-laporan-periode', 'Admin');

        $response = $this->actingAs($admin)->get(route('admin.laporan', [
            'tanggal_mulai' => '2026-10-20',
            'tanggal_akhir' => '2026-10-01',
        ]));

        $response->assertRedirect()
            ->assertSessionHasErrors('tanggal_mulai');
    }

    private function createUserWithRole(string $username, string $namaRole): User
    {
        $role = Role::query()->create(['nama_role' => $namaRole]);

        return User::query()->create([
            'username' => $username,
            'name' => $username,
            'password' => 'password-awal',
            'id_role' => $role->id_role,
        ]);
    }

    private function createWithdrawal(Barang $barang, User $user, int $qty): BarangKeluar
    {
        return BarangKeluar::query()->create([
            'id_barang' => $barang->id_barang,
            'id_user' => $user->id,
            'qty' => $qty,
        ]);
    }
}
