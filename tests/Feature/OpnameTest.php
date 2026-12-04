<?php

namespace Tests\Feature;

use App\Exports\OpnameDetailExport;
use App\Models\Barang;
use App\Models\Opname;
use App\Models\OpnameDetail;
use App\Models\Role;
use App\Models\StokBarangSebelumnya;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class OpnameTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_membuat_opname_dengan_kode_tanggal_dan_pembuat(): void
    {
        $admin = $this->createAdmin();
        $this->travelTo(now()->setDate(2026, 10, 25)->setTime(20, 0));

        $response = $this->actingAs($admin)->post(route('opname.store'));

        $response->assertRedirect(route('opname.index'))
            ->assertSessionHas('success');
        $opname = Opname::query()->firstOrFail();
        $this->assertSame('OPN-20261025-001', $opname->kode_opname);
        $this->assertSame('2026-10-25', $opname->tanggal_opname->format('Y-m-d'));
        $this->assertSame('berjalan', $opname->status);
        $this->assertSame($admin->getKey(), $opname->dibuat_oleh);
    }

    public function test_kode_opname_bertambah_untuk_tanggal_yang_sama(): void
    {
        $admin = $this->createAdmin();
        $this->travelTo(now()->setDate(2026, 10, 25)->setTime(20, 0));

        $this->actingAs($admin)->post(route('opname.store'));
        $this->post(route('opname.store'));

        $this->assertSame(
            ['OPN-20261025-001', 'OPN-20261025-002'],
            Opname::query()->orderBy('id')->pluck('kode_opname')->all(),
        );
    }

    public function test_admin_dapat_membuka_daftar_dan_halaman_scan_opname(): void
    {
        $this->withoutVite();
        $admin = $this->createAdmin();
        $opname = $this->createOpname($admin);

        $indexResponse = $this->actingAs($admin)->get(route('opname.index'));

        $indexResponse->assertOk()
            ->assertViewIs('admin.index_scan')
            ->assertSee('Buat Opname Baru')
            ->assertSee(route('opname.scan', $opname));

        $scanResponse = $this->get(route('opname.scan', $opname));

        $scanResponse->assertOk()
            ->assertViewIs('admin.scan')
            ->assertSee('data-opname-mode="session"', false)
            ->assertSee('data-opname-url="'.route('opname.details.store', $opname).'"', false)
            ->assertSee('data-lookup-url="'.route('barang.scan.lookup', ['barang' => '__kode_barang__']).'"', false)
            ->assertSee($opname->kode_opname);
    }

    public function test_admin_dapat_mengunduh_excel_berisi_rincian_hanya_dari_opname_yang_diminta(): void
    {
        $admin = $this->createAdmin();
        $opname = $this->createOpname($admin);
        $opnameLain = Opname::query()->create([
            'kode_opname' => 'OPN-20261025-002',
            'tanggal_opname' => '2026-10-25',
            'status' => 'selesai',
            'dibuat_oleh' => $admin->getKey(),
        ]);
        $barang = Barang::query()->create([
            'kode_barang' => 'BRG-OPNAME-EXPORT',
            'nama_barang' => 'Bearing Export',
            'stok' => 10,
        ]);
        $detail = OpnameDetail::query()->create([
            'opname_id' => $opname->id,
            'kode_barang' => $barang->kode_barang,
            'stok_sistem' => 10,
            'qty_aktual' => 12,
            'selisih' => 2,
            'sumber' => 'scan',
            'dihitung_pada' => '2026-10-25 20:30:45',
        ]);
        OpnameDetail::query()->create([
            'opname_id' => $opnameLain->id,
            'kode_barang' => $barang->kode_barang,
            'stok_sistem' => 10,
            'qty_aktual' => 8,
            'selisih' => -2,
            'sumber' => 'scan',
            'dihitung_pada' => '2026-10-25 21:30:45',
        ]);
        Excel::fake();

        $response = $this->actingAs($admin)->get(route('opname.export', $opname));

        $response->assertOk();
        Excel::assertDownloaded('opname-OPN-20261025-001.xlsx', function (OpnameDetailExport $export) use ($detail): bool {
            $details = $export->query()->get();

            return $export->headings() === [
                'Kode Barang',
                'Nama Barang',
                'Stok Sistem',
                'Qty Aktual',
                'Selisih',
                'Sumber',
                'Dihitung Pada',
            ]
                && $details->modelKeys() === [$detail->id]
                && $export->map($details->first()) === [
                    'BRG-OPNAME-EXPORT',
                    'Bearing Export',
                    10,
                    12,
                    2,
                    'Scan',
                    '2026-10-25 20:30:45',
                ];
        });
    }

    public function test_daftar_opname_hanya_menyediakan_aksi_hapus_untuk_opname_selesai(): void
    {
        $this->withoutVite();
        $admin = $this->createAdmin();
        $opnameSelesai = $this->createOpname($admin, 'selesai');
        $opnameBerjalan = Opname::query()->create([
            'kode_opname' => 'OPN-20261025-002',
            'tanggal_opname' => '2026-10-25',
            'status' => 'berjalan',
            'dibuat_oleh' => $admin->getKey(),
        ]);

        $response = $this->actingAs($admin)->get(route('opname.index'));

        $response->assertOk()
            ->assertSee(route('opname.destroy', $opnameSelesai))
            ->assertSee('data-hapus-opname', false)
            ->assertSee('Hapus opname selesai?', false)
            ->assertSee('formOpnameSudahDikonfirmasi', false);
        $this->assertSame(1, substr_count($response->getContent(), 'name="_method" value="DELETE"'));
    }

    public function test_admin_dapat_menghapus_opname_selesai_tanpa_mengubah_stok_barang(): void
    {
        $admin = $this->createAdmin();
        $opname = $this->createOpname($admin, 'selesai');
        $barang = Barang::query()->create([
            'kode_barang' => 'BRG-OPNAME-DELETE',
            'nama_barang' => 'Bearing',
            'stok' => 17,
        ]);
        OpnameDetail::query()->create([
            'opname_id' => $opname->id,
            'kode_barang' => $barang->kode_barang,
            'stok_sistem' => 10,
            'qty_aktual' => 17,
            'selisih' => 7,
            'sumber' => 'scan',
        ]);
        StokBarangSebelumnya::query()->create([
            'opname_id' => $opname->id,
            'kode_barang' => $barang->kode_barang,
            'stok' => 10,
        ]);

        $response = $this->actingAs($admin)->delete(route('opname.destroy', $opname));

        $response->assertRedirect(route('opname.index'))
            ->assertSessionHas('success', 'Sesi opname OPN-20261025-001 berhasil dihapus. Stok barang saat ini tidak berubah.');
        $this->assertDatabaseMissing('opname', ['id' => $opname->id]);
        $this->assertDatabaseMissing('opname_detail', ['opname_id' => $opname->id]);
        $this->assertDatabaseMissing('stok_barang_sebelumnya', ['opname_id' => $opname->id]);
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barang->id_barang,
            'stok' => 17,
        ]);
    }

    public function test_opname_berjalan_tidak_dapat_dihapus(): void
    {
        $admin = $this->createAdmin();
        $opname = $this->createOpname($admin);

        $response = $this->actingAs($admin)
            ->from(route('opname.index'))
            ->delete(route('opname.destroy', $opname));

        $response->assertRedirect(route('opname.index'))
            ->assertSessionHasErrors([
                'opname' => 'Hanya opname yang sudah selesai yang dapat dihapus.',
            ]);
        $this->assertDatabaseHas('opname', [
            'id' => $opname->id,
            'status' => 'berjalan',
        ]);
    }

    public function test_admin_dapat_memeriksa_barang_terdaftar_sebelum_mengisi_qty(): void
    {
        $admin = $this->createAdmin();
        $barang = Barang::query()->create([
            'kode_barang' => 'BRG-OPNAME-LOOKUP',
            'nama_barang' => 'Bearing',
            'stok' => 10,
        ]);

        $response = $this->actingAs($admin)->getJson(route('barang.scan.lookup', [
            'barang' => $barang->kode_barang,
        ]));

        $response->assertOk()
            ->assertJsonPath('barang.kode_barang', $barang->kode_barang)
            ->assertJsonPath('barang.nama_barang', 'Bearing');
    }

    public function test_tamu_diarahkan_ke_login_saat_memeriksa_barang_untuk_scan(): void
    {
        $barang = Barang::query()->create([
            'kode_barang' => 'BRG-OPNAME-GUEST',
            'nama_barang' => 'Bearing',
            'stok' => 10,
        ]);

        $response = $this->get(route('barang.scan.lookup', [
            'barang' => $barang->kode_barang,
        ]));

        $response->assertRedirect(route('login'));
    }

    public function test_barang_yang_tidak_terdaftar_ditolak_sebelum_qty_dapat_disimpan(): void
    {
        $admin = $this->createAdmin();
        $opname = $this->createOpname($admin);

        $lookupResponse = $this->actingAs($admin)->getJson(route('barang.scan.lookup', [
            'barang' => 'BRG-TIDAK-TERDAFTAR',
        ]));

        $lookupResponse->assertNotFound();

        $storeResponse = $this->postJson(route('opname.details.store', $opname), [
            'kode_barang' => 'BRG-TIDAK-TERDAFTAR',
            'qty_aktual' => 5,
        ]);

        $storeResponse->assertUnprocessable()
            ->assertJsonValidationErrors([
                'kode_barang' => 'Barang tidak ditemukan atau sudah nonaktif.',
            ]);
        $this->assertDatabaseMissing('opname_detail', [
            'opname_id' => $opname->id,
            'kode_barang' => 'BRG-TIDAK-TERDAFTAR',
        ]);
    }

    public function test_scan_menyimpan_snapshot_menghitung_selisih_dan_memperbarui_stok(): void
    {
        $admin = $this->createAdmin();
        $opname = $this->createOpname($admin);
        $barang = Barang::query()->create([
            'kode_barang' => 'BRG-OPNAME-001',
            'nama_barang' => 'Bearing',
            'stok' => 10,
        ]);

        $response = $this->actingAs($admin)->postJson(route('opname.details.store', $opname), [
            'kode_barang' => $barang->kode_barang,
            'qty_aktual' => 13,
        ]);

        $response->assertOk()
            ->assertJsonPath('barang.stok_sistem', 10)
            ->assertJsonPath('barang.qty_aktual', 13)
            ->assertJsonPath('barang.selisih', 3);
        $this->assertDatabaseHas('opname_detail', [
            'opname_id' => $opname->id,
            'kode_barang' => $barang->kode_barang,
            'stok_sistem' => 10,
            'qty_aktual' => 13,
            'selisih' => 3,
            'sumber' => 'scan',
            'dihitung_oleh' => $admin->getKey(),
        ]);
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barang->id_barang,
            'stok' => 13,
        ]);

        $rescanResponse = $this->actingAs($admin)->postJson(route('opname.details.store', $opname), [
            'kode_barang' => $barang->kode_barang,
            'qty_aktual' => 8,
        ]);

        $rescanResponse->assertOk()
            ->assertJsonPath('barang.stok_sistem', 10)
            ->assertJsonPath('barang.selisih', -2);
        $this->assertSame(1, OpnameDetail::query()->where('opname_id', $opname->id)->count());
        $this->assertDatabaseHas('opname_detail', [
            'opname_id' => $opname->id,
            'kode_barang' => $barang->kode_barang,
            'stok_sistem' => 10,
            'qty_aktual' => 8,
            'selisih' => -2,
        ]);
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barang->id_barang,
            'stok' => 8,
        ]);
    }

    public function test_menyelesaikan_opname_mencatat_barang_aktif_yang_tidak_discanned_dan_menolkan_stoknya(): void
    {
        $admin = $this->createAdmin();
        $opname = $this->createOpname($admin);
        $barangDiscanned = Barang::query()->create([
            'kode_barang' => 'BRG-OPNAME-002',
            'nama_barang' => 'Gear',
            'stok' => 10,
        ]);
        $barangTidakDiscanned = Barang::query()->create([
            'kode_barang' => 'BRG-OPNAME-003',
            'nama_barang' => 'Mur',
            'stok' => 6,
        ]);
        $barangNonaktif = Barang::query()->create([
            'kode_barang' => 'BRG-OPNAME-004',
            'nama_barang' => 'Barang Nonaktif',
            'stok' => 4,
            'aktif' => false,
        ]);

        $this->actingAs($admin)->postJson(route('opname.details.store', $opname), [
            'kode_barang' => $barangDiscanned->kode_barang,
            'qty_aktual' => 12,
        ])->assertOk();
        StokBarangSebelumnya::query()->create([
            'opname_id' => $opname->id,
            'kode_barang' => $barangDiscanned->kode_barang,
            'stok' => 3,
        ]);

        $response = $this->actingAs($admin)->post(route('opname.finish', $opname));

        $response->assertRedirect(route('opname.show', $opname))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('opname', [
            'id' => $opname->id,
            'status' => 'selesai',
        ]);
        $this->assertDatabaseHas('opname_detail', [
            'opname_id' => $opname->id,
            'kode_barang' => $barangDiscanned->kode_barang,
            'qty_aktual' => 12,
            'sumber' => 'scan',
        ]);
        $this->assertDatabaseHas('opname_detail', [
            'opname_id' => $opname->id,
            'kode_barang' => $barangTidakDiscanned->kode_barang,
            'stok_sistem' => 6,
            'qty_aktual' => 0,
            'selisih' => -6,
            'sumber' => 'otomatis_nol',
        ]);
        $this->assertDatabaseMissing('opname_detail', [
            'opname_id' => $opname->id,
            'kode_barang' => $barangNonaktif->kode_barang,
        ]);
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barangDiscanned->id_barang,
            'stok' => 12,
        ]);
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barangTidakDiscanned->id_barang,
            'stok' => 0,
        ]);
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barangNonaktif->id_barang,
            'stok' => 4,
        ]);
        $this->assertDatabaseHas('stok_barang_sebelumnya', [
            'opname_id' => $opname->id,
            'kode_barang' => $barangDiscanned->kode_barang,
            'stok' => 12,
        ]);
        $this->assertDatabaseHas('stok_barang_sebelumnya', [
            'opname_id' => $opname->id,
            'kode_barang' => $barangTidakDiscanned->kode_barang,
            'stok' => 6,
        ]);
        $this->assertDatabaseHas('stok_barang_sebelumnya', [
            'opname_id' => $opname->id,
            'kode_barang' => $barangNonaktif->kode_barang,
            'stok' => 4,
        ]);
        $this->assertSame(3, $opname->stokSebelumnya()->count());
    }

    public function test_tamu_dan_non_admin_tidak_dapat_mengakses_opname(): void
    {
        $response = $this->get(route('opname.index'));

        $response->assertRedirect(route('login'));

        $role = Role::query()->create(['nama_role' => 'Karyawan']);
        $karyawan = User::query()->create([
            'username' => 'karyawan-opname-flow',
            'name' => 'Karyawan Opname',
            'password' => 'password-awal',
            'id_role' => $role->id_role,
        ]);

        $response = $this->actingAs($karyawan)->get(route('opname.index'));

        $response->assertForbidden();
    }

    public function test_opname_yang_sudah_selesai_tidak_menerima_scan_lagi(): void
    {
        $admin = $this->createAdmin();
        $opname = $this->createOpname($admin, 'selesai');
        $barang = Barang::query()->create([
            'kode_barang' => 'BRG-OPNAME-005',
            'nama_barang' => 'Bearing',
            'stok' => 10,
        ]);

        $response = $this->actingAs($admin)->postJson(route('opname.details.store', $opname), [
            'kode_barang' => $barang->kode_barang,
            'qty_aktual' => 5,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('opname');
        $this->assertDatabaseMissing('opname_detail', [
            'opname_id' => $opname->id,
            'kode_barang' => $barang->kode_barang,
        ]);
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barang->id_barang,
            'stok' => 10,
        ]);
    }

    private function createAdmin(): User
    {
        $role = Role::query()->create(['nama_role' => 'Admin']);

        return User::query()->create([
            'username' => 'admin-opname-test',
            'name' => 'Admin Opname',
            'password' => 'password-awal',
            'id_role' => $role->id_role,
        ]);
    }

    private function createOpname(User $user, string $status = 'berjalan'): Opname
    {
        return Opname::query()->create([
            'kode_opname' => 'OPN-20261025-001',
            'tanggal_opname' => '2026-10-25',
            'status' => $status,
            'dibuat_oleh' => $user->getKey(),
        ]);
    }
}
