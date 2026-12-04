<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class BarangTest extends TestCase
{
    use RefreshDatabase;

    public function test_form_tambah_barang_dapat_dibuka(): void
    {
        $this->actingAs($this->createAdminUser());

        $response = $this->get(route('barang.create'));

        $response->assertOk()
            ->assertSee('Tambah Barang')
            ->assertSee('name="kode_barang"', false)
            ->assertSee('name="nama_barang"', false)
            ->assertSee('name="stok"', false)
            ->assertSee('name="jenis_asal"', false)
            ->assertSee('name="asal_negara"', false)
            ->assertSee('name="sumber_lokal"', false)
            ->assertSee('name="tanggal_pesan"', false)
            ->assertSee('name="tanggal_dikirim"', false)
            ->assertSee('name="tanggal_keluar_indonesia"', false)
            ->assertSee('name="tanggal_sampai_indonesia"', false)
            ->assertSee('name="biaya_terima"', false)
            ->assertSee('name="harga_beli"', false)
            ->assertSee('name="harga_jual"', false);
    }

    public function test_halaman_scan_menampilkan_kontrol_kamera(): void
    {
        $this->withoutVite();
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)->get(route('barang.scan'));

        $response->assertOk()
            ->assertViewIs('admin.scan')
            ->assertSee('>Atur Stok Manual</a>', false)
            ->assertSee(route('barang.scan'))
            ->assertSee('id="reader"', false)
            ->assertSee('data-opname-url="'.route('barang.scan.opname').'"', false)
            ->assertSee('Menyiapkan kamera...')
            ->assertSee('Coba Aktifkan Kamera Kembali')
            ->assertSee('id="file-input"', false)
            ->assertSee('id="file-scan-button"', false)
            ->assertDontSee('Mulai Pemindaian');
    }

    public function test_karyawan_dilarang_mengakses_halaman_stok_opname_admin(): void
    {
        $role = Role::query()->create(['nama_role' => 'Karyawan']);
        $karyawan = User::query()->create([
            'username' => 'karyawan-opname-test',
            'name' => 'karyawan-opname-test',
            'password' => 'password-awal',
            'id_role' => $role->id_role,
        ]);

        $response = $this->actingAs($karyawan)->get(route('barang.scan'));

        $response->assertForbidden();
    }

    public function test_stok_barang_diperbarui_setelah_stok_opname_berhasil(): void
    {
        $admin = $this->createAdminUser();
        $barang = Barang::create([
            'kode_barang' => 'BRG-OPNAME-001',
            'nama_barang' => 'Bearing',
            'stok' => '3',
        ]);

        $response = $this->actingAs($admin)->postJson(route('barang.scan.opname'), [
            'kode_barang' => 'BRG-OPNAME-001',
            'stok' => '5',
        ]);

        $response->assertOk()
            ->assertJsonPath('barang.kode_barang', 'BRG-OPNAME-001')
            ->assertJsonPath('barang.stok', 5)
            ->assertJsonPath('redirect_url', route('dashboard'));
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barang->id_barang,
            'stok' => 5,
        ]);
    }

    public function test_stok_opname_menolak_kode_barang_tidak_dikenal_dan_tidak_mengubah_stok(): void
    {
        $admin = $this->createAdminUser();
        $barang = Barang::create([
            'kode_barang' => 'BRG-OPNAME-002',
            'nama_barang' => 'Gear',
            'stok' => '3',
        ]);

        $response = $this->actingAs($admin)->postJson(route('barang.scan.opname'), [
            'kode_barang' => 'BRG-TIDAK-ADA',
            'stok' => '5',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('kode_barang');
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barang->id_barang,
            'stok' => 3,
        ]);
    }

    public function test_stok_opname_menolak_stok_pecahan(): void
    {
        $admin = $this->createAdminUser();
        $barang = Barang::create([
            'kode_barang' => 'BRG-OPNAME-003',
            'nama_barang' => 'Mur',
            'stok' => '3',
        ]);

        $response = $this->actingAs($admin)->postJson(route('barang.scan.opname'), [
            'kode_barang' => 'BRG-OPNAME-003',
            'stok' => '5.5',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('stok');
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barang->id_barang,
            'stok' => 3,
        ]);
    }

    public function test_form_edit_barang_ditampilkan_dengan_data_barang(): void
    {
        $this->actingAs($this->createAdminUser());
        $barang = Barang::create([
            'kode_barang' => 'BRG-EDIT-001',
            'nama_barang' => 'Bearing Lama',
            'kategori' => 'Sparepart',
            'jenis_asal' => 'impor',
            'asal_negara' => 'China',
            'tanggal_pesan' => '2026-01-15',
            'stok' => '3',
        ]);

        $response = $this->get(route('barang.edit', $barang->id_barang));

        $response->assertOk()
            ->assertSee('Edit Barang')
            ->assertSee(route('barang.update', $barang->id_barang))
            ->assertSee('Bearing Lama')
            ->assertSee('BRG-EDIT-001')
            ->assertSee('value="China"', false)
            ->assertSee('value="2026-01-15"', false);
    }

    private function createAdminUser(): User
    {
        $role = Role::query()->create(['nama_role' => 'Admin']);

        return User::query()->create([
            'username' => 'admin-scan-test',
            'name' => 'admin-scan-test',
            'password' => 'password-awal',
            'id_role' => $role->id_role,
        ]);
    }

    public function test_barang_dapat_diperbarui_dengan_kode_barang_yang_sama(): void
    {
        $this->actingAs($this->createAdminUser());
        $barang = Barang::create([
            'kode_barang' => 'BRG-EDIT-002',
            'nama_barang' => 'Bearing Lama',
            'stok' => '3',
            'stok_minimum' => '1.000',
        ]);

        $response = $this->put(route('barang.update', $barang->id_barang), [
            'kode_barang' => 'BRG-EDIT-002',
            'nama_barang' => 'Bearing Baru',
            'kategori' => 'Mesin',
            'jenis_asal' => 'lokal',
            'asal_negara' => 'Indonesia',
            'sumber_lokal' => 'Supplier lokal',
            'tanggal_pesan' => '2026-02-01',
            'tanggal_dikirim' => '2026-02-03',
            'tanggal_keluar_indonesia' => '2026-02-04',
            'tanggal_sampai_indonesia' => '2026-02-05',
            'biaya_terima' => '15000.50',
            'harga_beli' => '125000.00',
            'harga_jual' => '175000.00',
            'jenis_mesin' => 'Mesin A',
            'lokasi_rak' => 'Rak 2',
            'stok' => '5',
            'stok_minimum' => '2.000',
            'deskripsi' => 'Data diperbarui',
        ]);

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', 'Barang berhasil diperbarui.');
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barang->id_barang,
            'kode_barang' => 'BRG-EDIT-002',
            'nama_barang' => 'Bearing Baru',
            'kategori' => 'Mesin',
            'jenis_asal' => 'lokal',
            'asal_negara' => 'Indonesia',
            'sumber_lokal' => 'Supplier lokal',
            'lokasi_rak' => 'Rak 2',
            'stok' => 5,
            'stok_minimum' => '2.000',
            'deskripsi' => 'Data diperbarui',
        ]);
        $barang->refresh();
        $this->assertSame('2026-02-01', $barang->tanggal_pesan->format('Y-m-d'));
        $this->assertSame('2026-02-03', $barang->tanggal_dikirim->format('Y-m-d'));
        $this->assertSame('2026-02-04', $barang->tanggal_keluar_indonesia->format('Y-m-d'));
        $this->assertSame('2026-02-05', $barang->tanggal_sampai_indonesia->format('Y-m-d'));
        $this->assertSame('15000.50', $barang->biaya_terima);
        $this->assertSame('125000.00', $barang->harga_beli);
        $this->assertSame('175000.00', $barang->harga_jual);
    }

    public function test_barang_tidak_dapat_diperbarui_dengan_kode_barang_milik_barang_lain(): void
    {
        $this->actingAs($this->createAdminUser());
        $barangDiedit = Barang::create([
            'kode_barang' => 'BRG-EDIT-003',
            'nama_barang' => 'Bearing',
        ]);
        Barang::create([
            'kode_barang' => 'BRG-EDIT-004',
            'nama_barang' => 'Gear',
        ]);

        $response = $this->from(route('barang.edit', $barangDiedit->id_barang))
            ->put(route('barang.update', $barangDiedit->id_barang), [
                'kode_barang' => 'BRG-EDIT-004',
                'nama_barang' => 'Bearing Baru',
                'stok' => '1',
            ]);

        $response->assertRedirect(route('barang.edit', $barangDiedit->id_barang))
            ->assertSessionHasErrors('kode_barang');
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barangDiedit->id_barang,
            'kode_barang' => 'BRG-EDIT-003',
            'nama_barang' => 'Bearing',
        ]);
    }

    public function test_daftar_barang_ditampilkan_dalam_card(): void
    {
        $this->actingAs($this->createAdminUser());
        $barang = Barang::create([
            'kode_barang' => 'BRG-003',
            'nama_barang' => 'Gear',
            'stok' => '4',
            'satuan' => 'pcs',
            'qr_path' => 'qrcodes/barang/3.svg',
        ]);

        $response = $this->get(route('barang.index'));

        $response->assertOk()
            ->assertSee('Daftar Barang')
            ->assertSee('id="caribarang"', false)
            ->assertSee('href="'.route('barang.detail', $barang->kode_barang).'"', false)
            ->assertSee('function filterBarang()', false)
            ->assertSee(route('barang.downloadSelectedQr'))
            ->assertSee('title="Download QR Code untuk barang yang dipilih"', false)
            ->assertSee('name="_method"', false)
            ->assertSee('aria-label="Hapus barang yang dipilih"', false)
            ->assertSee('class="btn btn--danger btn--icon-label"', false)
            ->assertSee('class="action-toolbar"', false)
            ->assertSee('Download Terpilih')
            ->assertSee('data-withdrawal-url="'.route('barang.keluar.store').'"', false)
            ->assertSee('data-take-barang', false)
            ->assertSee('Ambil Barang')
            ->assertSee('max-width: 600px')
            ->assertSee('🗑️')
            ->assertSee(route('barang.edit', $barang->id_barang))
            ->assertSee('href="'.route('barang.edit', $barang->id_barang).'"', false)
            ->assertSee('function hapusBarangIndividu(event, button)', false)
            ->assertSee('function hapusBarangTerpilih(event)', false)
            ->assertSee('Swal.fire({', false)
            ->assertDontSee('confirm(', false)
            ->assertDontSee('alert(', false)
            ->assertSee('aria-label="Hapus barang ini"', false)
            ->assertDontSee('route(\'barang.destroy\', $item->id_barang)', false)
            ->assertSee('Gear')
            ->assertSee('BRG-003')
            ->assertSee('4 pcs')
            ->assertSee('storage/qrcodes/barang/3.svg', false);
    }

    public function test_admin_dapat_melihat_seluruh_detail_produk(): void
    {
        Storage::fake('public');
        $admin = $this->createAdminUser();
        $barang = Barang::create([
            'kode_barang' => 'BRG-DETAIL-001',
            'nama_barang' => 'Mesin Giling',
            'kategori' => 'Mesin',
            'jenis_asal' => 'impor',
            'asal_negara' => 'Jepang',
            'sumber_lokal' => 'Supplier Utama',
            'tanggal_pesan' => '2026-01-03',
            'tanggal_dikirim' => '2026-01-04',
            'tanggal_keluar_indonesia' => '2026-01-05',
            'tanggal_sampai_indonesia' => '2026-01-06',
            'biaya_terima' => '12500.00',
            'harga_beli' => '100000.50',
            'harga_jual' => '150000.75',
            'jenis_mesin' => 'Penggiling',
            'lokasi_rak' => 'Rak B2',
            'stok' => 8,
            'stok_minimum' => '2.000',
            'satuan' => 'unit',
            'deskripsi' => 'Produk detail lengkap',
            'aktif' => true,
            'qr_path' => 'qrcodes/barang/detail-001.svg',
        ]);
        Storage::disk('public')->put($barang->qr_path, '<svg></svg>');

        $response = $this->actingAs($admin)->get(route('barang.detail', $barang->kode_barang));

        $response->assertOk()
            ->assertViewIs('admin.detailbarang')
            ->assertSee('BRG-DETAIL-001')
            ->assertSee('Mesin Giling')
            ->assertSee('Mesin')
            ->assertSee('Jepang')
            ->assertSee('Supplier Utama')
            ->assertSee('03-01-2026')
            ->assertSee('04-01-2026')
            ->assertSee('05-01-2026')
            ->assertSee('06-01-2026')
            ->assertSee('Rp 12.500,00')
            ->assertSee('Rp 100.000,50')
            ->assertSee('Rp 150.000,75')
            ->assertSee('Penggiling')
            ->assertSee('Rak B2')
            ->assertSee('8 unit')
            ->assertSee('2.000 unit')
            ->assertSee('Produk detail lengkap')
            ->assertSee('Aktif')
            ->assertSee('src="'.Storage::disk('public')->url($barang->qr_path).'"', false)
            ->assertSee(route('barang.downloadQr', $barang->kode_barang));
    }

    public function test_karyawan_dilarang_melihat_detail_produk_admin(): void
    {
        $role = Role::query()->create(['nama_role' => 'Karyawan']);
        $karyawan = User::query()->create([
            'username' => 'karyawan-detail-produk',
            'name' => 'Karyawan Detail Produk',
            'password' => 'password-awal',
            'id_role' => $role->id_role,
        ]);
        $barang = Barang::create([
            'kode_barang' => 'BRG-DETAIL-002',
            'nama_barang' => 'Bearing',
        ]);

        $response = $this->actingAs($karyawan)->get(route('barang.detail', $barang->kode_barang));

        $response->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_detail_produk_admin(): void
    {
        $barang = Barang::create([
            'kode_barang' => 'BRG-DETAIL-003',
            'nama_barang' => 'Bearing',
        ]);

        $response = $this->get(route('barang.detail', $barang->kode_barang));

        $response->assertRedirect(route('login'));
    }

    public function test_karyawan_hanya_melihat_barang_dengan_aksi_ambil_barang(): void
    {
        $this->withoutVite();
        $role = Role::query()->create(['nama_role' => 'Karyawan']);
        $karyawan = User::query()->create([
            'username' => 'karyawan-daftar-barang',
            'name' => 'Karyawan Daftar Barang',
            'password' => 'password-awal',
            'id_role' => $role->id_role,
        ]);
        $barang = Barang::create([
            'kode_barang' => 'BRG-KARYAWAN-001',
            'nama_barang' => 'Bearing',
            'stok' => 4,
            'satuan' => 'pcs',
            'qr_path' => 'qrcodes/barang/4.svg',
        ]);

        $response = $this->actingAs($karyawan)->get(route('barang.index'));

        $response->assertOk()
            ->assertSee('Bearing')
            ->assertSee('BRG-KARYAWAN-001')
            ->assertSee('4 pcs')
            ->assertSee('Ambil Barang')
            ->assertSee('data-kode-barang="BRG-KARYAWAN-001"', false)
            ->assertSee('data-withdrawal-url="'.route('barang.keluar.store').'"', false)
            ->assertDontSee('type="checkbox"', false)
            ->assertDontSee('id="form-pindah-barang"', false)
            ->assertDontSee('class="action-toolbar"', false)
            ->assertDontSee('href="'.route('barang.detail', $barang->kode_barang).'"', false)
            ->assertDontSee('href="'.route('barang.edit', $barang->id_barang).'"', false)
            ->assertDontSee('href="'.route('barang.downloadQr', $barang->kode_barang).'"', false)
            ->assertSee('src="'.Storage::disk('public')->url($barang->qr_path).'"', false);
    }

    public function test_karyawan_tidak_dapat_menggunakan_aksi_pindah_barang_admin(): void
    {
        $role = Role::query()->create(['nama_role' => 'Karyawan']);
        $karyawan = User::query()->create([
            'username' => 'karyawan-pindah-barang',
            'name' => 'Karyawan Pindah Barang',
            'password' => 'password-awal',
            'id_role' => $role->id_role,
        ]);
        $barang = Barang::create([
            'kode_barang' => 'BRG-PINDAH-001',
            'nama_barang' => 'Bearing',
            'lokasi_rak' => 'Rak A1',
            'stok' => 4,
        ]);

        $response = $this->actingAs($karyawan)->post(route('barang.move'), [
            'selected_barang' => [$barang->kode_barang],
            'lokasi_rak' => 'Rak B1',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barang->id_barang,
            'lokasi_rak' => 'Rak A1',
        ]);
    }

    public function test_dashboard_mengarahkan_tamu_ke_halaman_login(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_form_barang_mengarahkan_tamu_ke_halaman_login(): void
    {
        $response = $this->get(route('barang.create'));

        $response->assertRedirect(route('login'));
    }

    public function test_tamu_tidak_dapat_menyimpan_barang(): void
    {
        $response = $this->post(route('barang.store'), [
            'kode_barang' => 'BRG-TAMU-001',
            'nama_barang' => 'Barang Tamu',
            'stok' => 1,
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseMissing('barang', [
            'kode_barang' => 'BRG-TAMU-001',
        ]);
    }

    public function test_barang_terpilih_dapat_dipindahkan_ke_lokasi_baru(): void
    {
        $this->actingAs($this->createAdminUser());
        $barangDipindahkan = Barang::create([
            'kode_barang' => 'BRG-005',
            'nama_barang' => 'Baut',
            'lokasi_rak' => 'Rak Lama',
        ]);
        $barangTetap = Barang::create([
            'kode_barang' => 'BRG-006',
            'nama_barang' => 'Mur',
            'lokasi_rak' => 'Rak Tetap',
        ]);

        $response = $this->post(route('barang.move'), [
            'selected_barang' => ['BRG-005'],
            'lokasi_rak' => 'Rak Baru',
        ]);

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', '1 barang berhasil dipindahkan.');
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barangDipindahkan->id_barang,
            'lokasi_rak' => 'Rak Baru',
        ]);
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barangTetap->id_barang,
            'lokasi_rak' => 'Rak Tetap',
        ]);
    }

    public function test_pemindahan_barang_memerlukan_barang_dan_lokasi_valid(): void
    {
        $this->actingAs($this->createAdminUser());
        $barang = Barang::create([
            'kode_barang' => 'BRG-007',
            'nama_barang' => 'Ring',
            'lokasi_rak' => 'Rak Lama',
        ]);

        $response = $this->from(route('dashboard'))->post(route('barang.move'), [
            'selected_barang' => ['BRG-TIDAK-ADA'],
            'lokasi_rak' => '',
        ]);

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors(['selected_barang.0', 'lokasi_rak']);
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barang->id_barang,
            'lokasi_rak' => 'Rak Lama',
        ]);
    }

    public function test_barang_terpilih_dapat_dihapus_beserta_qr_tanpa_menghapus_barang_lain(): void
    {
        $this->actingAs($this->createAdminUser());
        Storage::fake('public');
        Storage::disk('public')->put('qrcodes/barang/12.svg', '<svg>dipilih</svg>');
        Storage::disk('public')->put('qrcodes/barang/13.svg', '<svg>tetap</svg>');
        $barangDihapus = Barang::create([
            'kode_barang' => 'BRG-012',
            'nama_barang' => 'Plat',
            'qr_path' => 'qrcodes/barang/12.svg',
        ]);
        $barangDipertahankan = Barang::create([
            'kode_barang' => 'BRG-013',
            'nama_barang' => 'Pipa',
            'qr_path' => 'qrcodes/barang/13.svg',
        ]);

        $response = $this->delete(route('barang.destroy'), [
            'selected_barang' => ['BRG-012'],
        ]);

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', '1 barang berhasil dihapus.');
        $this->assertDatabaseMissing('barang', ['id_barang' => $barangDihapus->id_barang]);
        $this->assertDatabaseHas('barang', ['id_barang' => $barangDipertahankan->id_barang]);
        $this->assertFalse(Storage::disk('public')->exists('qrcodes/barang/12.svg'));
        $this->assertTrue(Storage::disk('public')->exists('qrcodes/barang/13.svg'));
    }

    public function test_penghapusan_barang_memerlukan_barang_terpilih(): void
    {
        $this->actingAs($this->createAdminUser());
        $barang = Barang::create([
            'kode_barang' => 'BRG-014',
            'nama_barang' => 'Kawat',
        ]);

        $response = $this->from(route('dashboard'))->delete(route('barang.destroy'), [
            'selected_barang' => [],
        ]);

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('selected_barang');
        $this->assertDatabaseHas('barang', ['id_barang' => $barang->id_barang]);
    }

    public function test_semua_qr_barang_dapat_diunduh_sebagai_arsip(): void
    {
        $this->actingAs($this->createAdminUser());
        Storage::fake('public');
        Storage::disk('public')->put('qrcodes/barang/8.svg', '<svg></svg>');
        Barang::create([
            'kode_barang' => 'BRG-008',
            'nama_barang' => 'Kabel',
            'qr_path' => 'qrcodes/barang/8.svg',
        ]);

        $response = $this->get(route('barang.downloadAllQr'));

        $response->assertOk()
            ->assertDownload('QR-semua-barang.zip');

        $this->assertInstanceOf(BinaryFileResponse::class, $response->baseResponse);

        /** @var BinaryFileResponse $downloadResponse */
        $downloadResponse = $response->baseResponse;
        $zipPath = $downloadResponse->getFile()->getPathname();
        $archive = new \ZipArchive;
        $this->assertSame(true, $archive->open($zipPath));
        $this->assertSame('QR-BRG-008.png', $archive->getNameIndex(0));
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($archive->getFromIndex(0), 0, 8));
        $archive->close();
        unlink($zipPath);
    }

    public function test_qr_barang_terpilih_dapat_diunduh_sebagai_arsip(): void
    {
        $this->actingAs($this->createAdminUser());
        Storage::fake('public');
        Storage::disk('public')->put('qrcodes/barang/9.svg', '<svg></svg>');
        Barang::create([
            'kode_barang' => 'BRG-009',
            'nama_barang' => 'Rantai',
            'qr_path' => 'qrcodes/barang/9.svg',
        ]);
        Barang::create([
            'kode_barang' => 'BRG-010',
            'nama_barang' => 'Roda',
            'qr_path' => null,
        ]);

        $response = $this->post(route('barang.downloadSelectedQr'), [
            'selected_barang' => ['BRG-009'],
        ]);

        $response->assertOk()
            ->assertDownload('QR-barang-terpilih.zip');

        $this->assertInstanceOf(BinaryFileResponse::class, $response->baseResponse);

        /** @var BinaryFileResponse $downloadResponse */
        $downloadResponse = $response->baseResponse;
        $zipPath = $downloadResponse->getFile()->getPathname();
        $archive = new \ZipArchive;
        $this->assertSame(true, $archive->open($zipPath));
        $this->assertSame('QR-BRG-009.png', $archive->getNameIndex(0));
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($archive->getFromIndex(0), 0, 8));
        $archive->close();
        unlink($zipPath);
    }

    public function test_download_qr_terpilih_memerlukan_barang_valid(): void
    {
        $this->actingAs($this->createAdminUser());
        $response = $this->from(route('dashboard'))->post(route('barang.downloadSelectedQr'), [
            'selected_barang' => [],
        ]);

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('selected_barang');
    }

    public function test_download_qr_terpilih_menampilkan_pesan_jika_qr_tidak_tersedia(): void
    {
        $this->actingAs($this->createAdminUser());
        Barang::create([
            'kode_barang' => 'BRG-011',
            'nama_barang' => 'Kunci',
            'qr_path' => null,
        ]);

        $response = $this->post(route('barang.downloadSelectedQr'), [
            'selected_barang' => ['BRG-011'],
        ]);

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', 'Tidak ada QR Code barang yang tersedia untuk diunduh.');
    }

    public function test_barang_dapat_disimpan_dari_form(): void
    {
        $this->actingAs($this->createAdminUser());
        Storage::fake('public');

        $response = $this->post(route('barang.store'), [
            'kode_barang' => 'BRG-001',
            'nama_barang' => 'Bearing',
            'kategori' => 'Sparepart',
            'jenis_asal' => 'impor',
            'asal_negara' => 'Taiwan',
            'sumber_lokal' => 'Marketplace',
            'tanggal_pesan' => '2026-03-01',
            'tanggal_dikirim' => '2026-03-03',
            'tanggal_keluar_indonesia' => '2026-03-04',
            'tanggal_sampai_indonesia' => '2026-03-08',
            'biaya_terima' => '25000.00',
            'harga_beli' => '100000.50',
            'harga_jual' => '150000.75',
            'jenis_mesin' => 'Mesin A',
            'lokasi_rak' => 'Rak 1',
            'stok' => '12',
            'satuan' => 'pcs',
            'deskripsi' => 'Barang uji',
        ]);

        $barang = Barang::where('kode_barang', 'BRG-001')->firstOrFail();

        $response->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('barang', [
            'id_barang' => $barang->id_barang,
            'jenis_asal' => 'impor',
            'asal_negara' => 'Taiwan',
            'sumber_lokal' => 'Marketplace',
        ]);
        $this->assertSame('2026-03-01', $barang->tanggal_pesan->format('Y-m-d'));
        $this->assertSame('2026-03-03', $barang->tanggal_dikirim->format('Y-m-d'));
        $this->assertSame('2026-03-04', $barang->tanggal_keluar_indonesia->format('Y-m-d'));
        $this->assertSame('2026-03-08', $barang->tanggal_sampai_indonesia->format('Y-m-d'));
        $this->assertSame('25000.00', $barang->biaya_terima);
        $this->assertSame('100000.50', $barang->harga_beli);
        $this->assertSame('150000.75', $barang->harga_jual);
        $this->assertSame(12, $barang->stok);
        $this->assertSame('0.000', $barang->stok_minimum);
        $this->assertSame('Bearing', $barang->nama_barang);
        $qrPath = 'qrcodes/barang/'.$barang->id_barang.'.png';
        $this->assertTrue(Storage::disk('public')->exists($qrPath));
        $this->assertSame("\x89PNG\r\n\x1a\n", substr(Storage::disk('public')->get($qrPath), 0, 8));

        $detailResponse = $this->get(route('barang.show', ['barang' => 'BRG-001']));

        $detailResponse->assertOk()
            ->assertSee('BRG-001')
            ->assertSee('Bearing');
    }

    public function test_barang_menolak_jenis_asal_dan_harga_yang_tidak_valid(): void
    {
        $this->actingAs($this->createAdminUser());

        $response = $this->from(route('barang.create'))->post(route('barang.store'), [
            'kode_barang' => 'BRG-INVALID-001',
            'nama_barang' => 'Barang Invalid',
            'jenis_asal' => 'planet',
            'harga_beli' => '100.123',
            'stok' => '1',
        ]);

        $response->assertRedirect(route('barang.create'))
            ->assertSessionHasErrors(['jenis_asal', 'harga_beli']);
        $this->assertDatabaseMissing('barang', ['kode_barang' => 'BRG-INVALID-001']);
    }

    public function test_barang_dapat_dicari_dengan_kode_barang_dan_unduh_qr(): void
    {
        $this->actingAs($this->createAdminUser());
        Storage::fake('public');
        Storage::disk('public')->put('qrcodes/barang/1.svg', '<svg></svg>');
        $barang = Barang::create([
            'kode_barang' => 'BRG-002',
            'nama_barang' => 'Pulley',
            'qr_path' => 'qrcodes/barang/1.svg',
        ]);

        $response = $this->get(route('barang.downloadQr', ['barang' => $barang->kode_barang]));

        $response->assertOk()
            ->assertDownload('QR-BRG-002.svg');
    }

    public function test_kode_barang_yang_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->createAdminUser());
        $response = $this->post(route('barang.store'), [
            'kode_barang' => '../BRG-003',
            'nama_barang' => 'Gear',
            'stok' => '1',
        ]);

        $response->assertSessionHasErrors('kode_barang');
        $this->assertDatabaseMissing('barang', ['kode_barang' => '../BRG-003']);
    }

    public function test_barang_tidak_dapat_dibuka_dengan_kode_yang_tidak_ada(): void
    {
        $this->actingAs($this->createAdminUser());
        $response = $this->get(route('barang.show', ['barang' => 'BRG-TIDAK-ADA']));

        $response->assertNotFound();
    }
}
