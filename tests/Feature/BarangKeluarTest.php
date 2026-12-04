<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarangKeluarTest extends TestCase
{
    use RefreshDatabase;

    public function test_karyawan_dapat_membuka_halaman_scan_barang_keluar(): void
    {
        $this->withoutVite();
        $karyawan = $this->createUserWithRole('karyawan-scan', 'Karyawan');

        $response = $this->actingAs($karyawan)->get(route('barang.keluar.scan'));

        $response->assertOk()
            ->assertViewIs('scan_barang')
            ->assertSee('scan-barang.css')
            ->assertSee('data-withdrawal-url="'.route('barang.keluar.store').'"', false)
            ->assertSee(route('barang.keluar.scan'))
            ->assertDontSee(route('barang.scan'))
            ->assertDontSee('Kembali ke Admin')
            ->assertDontSee(route('admin.buatakun'))
            ->assertSee('id="barang-keluar-reader"', false)
            ->assertSee('id="barang-keluar-file-scan"', false);
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_scan_barang_keluar(): void
    {
        $response = $this->get(route('barang.keluar.scan'));

        $response->assertRedirect(route('login'));
    }

    public function test_admin_dapat_membuka_halaman_scan_barang_keluar(): void
    {
        $this->withoutVite();
        $admin = $this->createUserWithRole('admin-scan', 'Admin');

        $response = $this->actingAs($admin)->get(route('barang.keluar.scan'));

        $response->assertOk()
            ->assertViewIs('scan_barang')
            ->assertSee(route('barang.keluar.store'), false)
            ->assertSee(route('barang.keluar.scan'))
            ->assertSee('>Scan Barang Keluar</a>', false)
            ->assertSee('Scan Barang Keluar');
    }

    public function test_staff_gudang_tidak_dapat_mengakses_scan_barang_keluar(): void
    {
        $staff = $this->createUserWithRole('staff-scan', 'Staff Gudang');

        $response = $this->actingAs($staff)->get(route('barang.keluar.scan'));

        $response->assertForbidden();
    }

    public function test_karyawan_mengurangi_stok_dan_transaksi_mencatat_user_terautentikasi(): void
    {
        $karyawan = $this->createUserWithRole('karyawan-ambil', 'Karyawan');
        $admin = $this->createUserWithRole('admin-spoof', 'Admin');
        $barang = Barang::query()->create([
            'kode_barang' => 'BRG-KELUAR-001',
            'nama_barang' => 'Bearing',
            'stok' => 10,
        ]);

        $response = $this->actingAs($karyawan)->postJson(route('barang.keluar.store'), [
            'kode_barang' => 'BRG-KELUAR-001',
            'qty' => 3,
            'user_id' => $admin->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Barang berhasil diambil.')
            ->assertJsonPath('barang.kode_barang', 'BRG-KELUAR-001')
            ->assertJsonPath('barang.qty', 3)
            ->assertJsonPath('barang.stok', 7)
            ->assertJsonPath('username', 'karyawan-ambil')
            ->assertJsonPath('penginput.id', $karyawan->id)
            ->assertJsonPath('penginput.username', 'karyawan-ambil')
            ->assertJsonPath('penginput.name', 'karyawan-ambil');
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barang->id_barang,
            'stok' => 7,
        ]);
        $this->assertDatabaseHas('barang_keluar', [
            'id_barang' => $barang->id_barang,
            'id_user' => $karyawan->id,
            'qty' => 3,
        ]);
        $this->assertDatabaseMissing('barang_keluar', [
            'id_barang' => $barang->id_barang,
            'id_user' => $admin->id,
        ]);

        $transaksi = BarangKeluar::query()->with('user')->firstOrFail();
        $this->assertSame($karyawan->id, $transaksi->user->getKey());
        $this->assertSame('karyawan-ambil', $transaksi->user->username);
    }

    public function test_pengambilan_ditolak_jika_melebihi_stok_tanpa_mencatat_transaksi(): void
    {
        $karyawan = $this->createUserWithRole('karyawan-stok-kurang', 'Karyawan');
        $barang = Barang::query()->create([
            'kode_barang' => 'BRG-KELUAR-002',
            'nama_barang' => 'Gear',
            'stok' => 2,
        ]);

        $response = $this->actingAs($karyawan)->postJson(route('barang.keluar.store'), [
            'kode_barang' => 'BRG-KELUAR-002',
            'qty' => 3,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'qty' => 'Jumlah yang diambil melebihi stok tersedia (2 pcs).',
            ]);
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barang->id_barang,
            'stok' => 2,
        ]);
        $this->assertSame(0, BarangKeluar::query()->count());
    }

    public function test_pengambilan_barang_dengan_stok_kosong_mengembalikan_pesan_khusus(): void
    {
        $karyawan = $this->createUserWithRole('karyawan-stok-kosong', 'Karyawan');
        $barang = Barang::query()->create([
            'kode_barang' => 'BRG-KELUAR-KOSONG',
            'nama_barang' => 'Barang Kosong',
            'stok' => 0,
        ]);

        $response = $this->actingAs($karyawan)->postJson(route('barang.keluar.store'), [
            'kode_barang' => $barang->kode_barang,
            'qty' => 1,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'stok_kosong' => 'Barang tidak ada atau stok sudah kosong.',
            ]);
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barang->id_barang,
            'stok' => 0,
        ]);
        $this->assertSame(0, BarangKeluar::query()->count());
    }

    public function test_pengambilan_ditolak_jika_kode_barang_tidak_ditemukan(): void
    {
        $karyawan = $this->createUserWithRole('karyawan-kode-salah', 'Karyawan');

        $response = $this->actingAs($karyawan)->postJson(route('barang.keluar.store'), [
            'kode_barang' => 'BRG-TIDAK-ADA',
            'qty' => 1,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('kode_barang');
        $this->assertSame(0, BarangKeluar::query()->count());
    }

    public function test_admin_dapat_mengurangi_stok_dan_transaksi_mencatat_user_terautentikasi(): void
    {
        $admin = $this->createUserWithRole('admin-post-scan', 'Admin');
        $barang = Barang::query()->create([
            'kode_barang' => 'BRG-KELUAR-ADMIN',
            'nama_barang' => 'Bearing',
            'stok' => 6,
        ]);

        $response = $this->actingAs($admin)->postJson(route('barang.keluar.store'), [
            'kode_barang' => $barang->kode_barang,
            'qty' => 2,
        ]);

        $response->assertOk()
            ->assertJsonPath('barang.stok', 4)
            ->assertJsonPath('penginput.id', $admin->id);
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barang->id_barang,
            'stok' => 4,
        ]);
        $this->assertDatabaseHas('barang_keluar', [
            'id_barang' => $barang->id_barang,
            'id_user' => $admin->id,
            'qty' => 2,
        ]);
    }

    public function test_karyawan_dilarang_mengubah_stok_melalui_endpoint_opname_admin(): void
    {
        $karyawan = $this->createUserWithRole('karyawan-opname', 'Karyawan');

        $response = $this->actingAs($karyawan)->postJson(route('barang.scan.opname'), [
            'kode_barang' => 'BRG-KELUAR-004',
            'stok' => 100,
        ]);

        $response->assertForbidden();
    }

    public function test_login_karyawan_diarahkan_ke_halaman_scan_barang_keluar(): void
    {
        $karyawan = $this->createUserWithRole('karyawan-login-scan', 'Karyawan');
        $karyawan->update(['password' => 'password-rahasia']);

        $response = $this->post(route('login.store'), [
            'username' => 'karyawan-login-scan',
            'password' => 'password-rahasia',
        ]);

        $response->assertRedirect(route('barang.keluar.scan'));
        $this->assertAuthenticatedAs($karyawan);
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
}
