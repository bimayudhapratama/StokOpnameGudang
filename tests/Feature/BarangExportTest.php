<?php

namespace Tests\Feature;

use App\Exports\BarangExport;
use App\Exports\StokOpnameExport;
use App\Models\Barang;
use App\Models\Opname;
use App\Models\OpnameDetail;
use App\Models\Role;
use App\Models\StokBarangSebelumnya;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;
use ZipArchive;

class BarangExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_export_page_with_available_options(): void
    {
        $admin = $this->createAdminUser();
        $opname = $this->createOpname($admin, 'OPN-EXPORT-001', '2026-10-31 10:00:00');
        $barang = $this->createBarang([
            'kode_barang' => 'EXP-001',
            'nama_barang' => 'Bearing',
            'kategori' => 'Sparepart',
            'qr_path' => 'qr/EXP-001.png',
        ]);

        $response = $this->actingAs($admin)->get(route('barang.export'));

        $response->assertOk()
            ->assertViewIs('admin.exportdata')
            ->assertSee(route('barang.export.download'), false)
            ->assertSee(route('barang.export.stok-opname-terbaru'), false)
            ->assertSee('Unduh Excel Stok Opname')
            ->assertSee('Pilih tanggal opname')
            ->assertSee($opname->kode_opname)
            ->assertSee('Excel (.xlsx)')
            ->assertSee('CSV (.csv)')
            ->assertSee('Tanpa QR Code')
            ->assertSee('Sertakan QR Code')
            ->assertSee('Hanya barang yang dipilih')
            ->assertSee('Stok Minimum')
            ->assertSee(route('barang.downloadQr', ['barang' => $barang->kode_barang]), false);
    }

    public function test_guest_is_redirected_from_export_page_to_login(): void
    {
        $response = $this->get(route('barang.export'));

        $response->assertRedirect(route('login'));
    }

    public function test_karyawan_is_forbidden_from_export_page(): void
    {
        $role = Role::query()->create(['nama_role' => 'Karyawan']);
        $karyawan = User::query()->create([
            'username' => 'karyawan-export-test',
            'name' => 'karyawan-export-test',
            'password' => 'password-awal',
            'id_role' => $role->id_role,
        ]);

        $response = $this->actingAs($karyawan)->get(route('barang.export'));

        $response->assertForbidden();
    }

    public function test_karyawan_is_forbidden_from_downloading_export(): void
    {
        $role = Role::query()->create(['nama_role' => 'Karyawan']);
        $karyawan = User::query()->create([
            'username' => 'karyawan-export-download-test',
            'name' => 'karyawan-export-download-test',
            'password' => 'password-awal',
            'id_role' => $role->id_role,
        ]);

        $response = $this->actingAs($karyawan)->post(route('barang.export.download'), []);

        $response->assertForbidden();
    }

    public function test_guest_is_redirected_from_latest_stock_opname_export_to_login(): void
    {
        $response = $this->get(route('barang.export.stok-opname-terbaru'));

        $response->assertRedirect(route('login'));
    }

    public function test_karyawan_is_forbidden_from_downloading_latest_stock_opname_export(): void
    {
        $role = Role::query()->create(['nama_role' => 'Karyawan']);
        $karyawan = User::query()->create([
            'username' => 'karyawan-latest-opname-export',
            'name' => 'karyawan-latest-opname-export',
            'password' => 'password-awal',
            'id_role' => $role->id_role,
        ]);

        $response = $this->actingAs($karyawan)->get(route('barang.export.stok-opname-terbaru'));

        $response->assertForbidden();
    }

    public function test_latest_stock_opname_export_contains_stock_before_zeroing_and_latest_actual_stock(): void
    {
        $this->travelTo('2026-11-01 20:00:00');
        $admin = $this->createAdminUser();
        $barang = $this->createBarang([
            'kode_barang' => 'EXP-OPNAME-001',
            'nama_barang' => 'Bearing',
            'jenis_mesin' => 'Mesin A',
            'lokasi_rak' => 'Rak A1',
            'stok' => 15,
        ]);
        $barangTanpaHitungAktual = $this->createBarang([
            'kode_barang' => 'EXP-OPNAME-002',
            'nama_barang' => 'Gear',
            'aktif' => false,
        ]);
        $opnameLama = $this->createOpname($admin, 'OPN-LAMA', '2026-10-30 10:00:00');
        $opnameTerbaru = $this->createOpname($admin, 'OPN-TERBARU', '2026-10-31 10:00:00');
        $opnameBerjalan = $this->createOpname($admin, 'OPN-BERJALAN', null, 'berjalan');

        $this->createOpnameDetail($opnameLama, $barang, 7);
        $this->createOpnameDetail($opnameTerbaru, $barang, 12);
        $this->createOpnameDetail($opnameTerbaru, $barangTanpaHitungAktual, 0);
        $this->createOpnameDetail($opnameBerjalan, $barang, 99);
        $this->createStockSnapshot($opnameLama, $barang, 20);
        $this->createStockSnapshot($opnameTerbaru, $barang, 18);
        $this->createStockSnapshot($opnameTerbaru, $barangTanpaHitungAktual, 4);
        $actualStocks = (new StokOpnameExport($opnameTerbaru->getKey()))
            ->query()
            ->pluck('stok_aktual', 'kode_barang');

        $this->assertSame(12, $actualStocks->get($barang->kode_barang));
        $this->assertSame(0, $actualStocks->get($barangTanpaHitungAktual->kode_barang));

        $response = $this->actingAs($admin)->get(route('barang.export.stok-opname-terbaru'));

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertDownload('stok-opname-20261031-'.$opnameTerbaru->id.'.xlsx');
        /** @var BinaryFileResponse $download */
        $download = $response->baseResponse;
        $spreadsheet = IOFactory::load($download->getFile()->getPathname());
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame('E', $sheet->getHighestColumn());
        $this->assertSame([
            [
                'Kode Barang',
                'Nama Barang',
                'Jenis Mesin',
                'Stok',
                'Stok Aktual',
            ],
            ['EXP-OPNAME-001', 'Bearing', 'Mesin A', 18, 12],
            ['EXP-OPNAME-002', 'Gear', 'Mesin A', 4, 0],
        ], $sheet->rangeToArray('A1:E3', null, true, false));
        $spreadsheet->disconnectWorksheets();
    }

    public function test_stock_opname_export_uses_the_selected_opname_date(): void
    {
        $this->travelTo('2026-11-01 20:00:00');
        $admin = $this->createAdminUser();
        $barang = $this->createBarang(['kode_barang' => 'EXP-OPNAME-003']);
        $opnameLama = $this->createOpname($admin, 'OPN-TERPILIH', '2026-10-30 10:00:00');
        $opnameTerbaru = $this->createOpname($admin, 'OPN-TERBARU', '2026-10-31 10:00:00');
        $this->createOpnameDetail($opnameLama, $barang, 5);
        $this->createOpnameDetail($opnameTerbaru, $barang, 8);
        $this->createStockSnapshot($opnameLama, $barang, 11);
        $this->createStockSnapshot($opnameTerbaru, $barang, 14);

        $response = $this->actingAs($admin)->get(route('barang.export.stok-opname-terbaru', [
            'opname_id' => $opnameLama->id,
        ]));

        $response->assertOk()
            ->assertDownload('stok-opname-20261030-'.$opnameLama->id.'.xlsx');
        /** @var BinaryFileResponse $download */
        $download = $response->baseResponse;
        $spreadsheet = IOFactory::load($download->getFile()->getPathname());
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame([
            ['Kode Barang', 'Nama Barang', 'Jenis Mesin', 'Stok', 'Stok Aktual'],
            ['EXP-OPNAME-003', 'Barang export', 'Mesin A', 11, 5],
        ], $sheet->rangeToArray('A1:E2', null, true, false));
        $spreadsheet->disconnectWorksheets();
    }

    public function test_stock_opname_export_has_no_data_without_a_completed_opname(): void
    {
        $admin = $this->createAdminUser();
        $barang = $this->createBarang(['kode_barang' => 'EXP-OPNAME-004']);
        $opnameBerjalan = $this->createOpname($admin, 'OPN-BELUM-SELESAI', null, 'berjalan');
        $this->createOpnameDetail($opnameBerjalan, $barang, 5);
        Excel::fake();

        $response = $this->actingAs($admin)->get(route('barang.export.stok-opname-terbaru'));

        $response->assertOk();
        Excel::assertDownloaded(
            'stok-opname-tanpa-data.xlsx',
            fn (StokOpnameExport $export): bool => $export->query()->count() === 0
                && $export->headings() === ['Kode Barang', 'Nama Barang', 'Jenis Mesin', 'Stok', 'Stok Aktual'],
        );
    }

    public function test_stock_opname_export_rejects_an_incomplete_opname_selection(): void
    {
        $admin = $this->createAdminUser();
        $opnameBerjalan = $this->createOpname($admin, 'OPN-MASIH-BERJALAN', null, 'berjalan');

        $response = $this->actingAs($admin)->get(route('barang.export.stok-opname-terbaru', [
            'opname_id' => $opnameBerjalan->id,
        ]));

        $response->assertSessionHasErrors('opname_id');
    }

    public function test_csv_export_applies_selected_columns_filters_and_order(): void
    {
        $this->travelTo('2025-08-09 10:11:12');
        $admin = $this->createAdminUser();
        $barangAsc = $this->createBarang([
            'kode_barang' => 'EXP-002',
            'nama_barang' => 'Gear beta',
            'kategori' => 'Sparepart',
            'stok' => 3,
            'aktif' => true,
        ]);
        $barangDesc = $this->createBarang([
            'kode_barang' => 'EXP-001',
            'nama_barang' => 'Gear alpha',
            'kategori' => 'Sparepart',
            'stok' => 5,
            'aktif' => true,
        ]);
        $this->createBarang([
            'kode_barang' => 'EXP-003',
            'nama_barang' => 'Gear nonaktif',
            'kategori' => 'Sparepart',
            'stok' => 1,
            'aktif' => false,
        ]);
        $this->createBarang([
            'kode_barang' => 'EXP-004',
            'nama_barang' => 'Gear kategori lain',
            'kategori' => 'Mesin',
            'stok' => 2,
            'aktif' => true,
        ]);
        Excel::fake();

        $response = $this->actingAs($admin)->post(route('barang.export.download'), [
            'format' => 'csv',
            'include_qr' => 'no',
            'data_scope' => 'selected',
            'selected_barang' => [
                $barangAsc->kode_barang,
                $barangDesc->kode_barang,
                'EXP-003',
                'EXP-004',
            ],
            'columns' => ['kode_barang', 'nama_barang', 'stok'],
            'search' => 'Gear',
            'category' => 'Sparepart',
            'status' => 'active',
            'sort_by' => 'stok',
            'sort_dir' => 'asc',
        ]);

        $response->assertOk();
        Excel::assertDownloaded('data-barang-20250809-101112.csv', function (BarangExport $export) use ($barangAsc, $barangDesc): bool {
            $rows = $export->query()->get();

            return $export->headings() === ['Kode Barang', 'Nama Barang', 'Stok']
                && $rows->pluck('kode_barang')->all() === [$barangAsc->kode_barang, $barangDesc->kode_barang]
                && $export->map($rows->first()) === ['EXP-002', 'Gear beta', 3];
        });
    }

    public function test_xlsx_export_returns_an_excel_download(): void
    {
        $admin = $this->createAdminUser();
        $this->createBarang(['kode_barang' => 'EXP-005']);

        $response = $this->actingAs($admin)->post(route('barang.export.download'), [
            'format' => 'xlsx',
            'include_qr' => 'no',
            'data_scope' => 'all',
            'columns' => ['kode_barang', 'aktif'],
            'status' => 'all',
            'sort_by' => 'kode_barang',
            'sort_dir' => 'asc',
        ]);

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        /** @var BinaryFileResponse $download */
        $download = $response->baseResponse;
        $archive = new ZipArchive;
        $this->assertSame(true, $archive->open($download->getFile()->getPathname()));
        $this->assertSame(false, $archive->locateName('xl/drawings/drawing1.xml'));
        $archive->close();
    }

    public function test_csv_export_includes_a_qr_link_when_requested(): void
    {
        $this->travelTo('2025-08-09 10:11:12');
        Storage::fake('public');
        $admin = $this->createAdminUser();
        $this->createBarang([
            'kode_barang' => 'EXP-CSV-001',
            'nama_barang' => 'Gear',
            'qr_path' => 'qr/EXP-CSV-001.png',
        ]);
        Storage::disk('public')->put('qr/EXP-CSV-001.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/WZcAAAAASUVORK5CYII=',
            true,
        ));

        $response = $this->actingAs($admin)->post(route('barang.export.download'), [
            'format' => 'csv',
            'include_qr' => 'yes',
            'data_scope' => 'all',
            'columns' => ['kode_barang', 'nama_barang'],
            'status' => 'all',
            'sort_by' => 'kode_barang',
            'sort_dir' => 'asc',
        ]);

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        /** @var BinaryFileResponse $download */
        $download = $response->baseResponse;
        $file = fopen($download->getFile()->getPathname(), 'rb');
        $headings = fgetcsv($file);
        $values = fgetcsv($file);
        fclose($file);

        $headings[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headings[0]);

        $this->assertSame(['Kode Barang', 'Nama Barang', 'QR Code'], $headings);
        $this->assertSame([
            'EXP-CSV-001',
            'Gear',
            url('/storage/qr/EXP-CSV-001.png'),
        ], $values);
    }

    public function test_xlsx_export_embeds_qr_image_when_requested(): void
    {
        Storage::fake('public');
        $admin = $this->createAdminUser();
        $this->createBarang([
            'kode_barang' => 'EXP-XLSX-QR-001',
            'qr_path' => 'qr/EXP-XLSX-QR-001.png',
        ]);
        Storage::disk('public')->put('qr/EXP-XLSX-QR-001.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/WZcAAAAASUVORK5CYII=',
            true,
        ));

        $response = $this->actingAs($admin)->post(route('barang.export.download'), [
            'format' => 'xlsx',
            'include_qr' => 'yes',
            'data_scope' => 'all',
            'columns' => ['kode_barang', 'nama_barang'],
            'status' => 'all',
            'sort_by' => 'kode_barang',
            'sort_dir' => 'asc',
        ]);

        $response->assertOk();
        /** @var BinaryFileResponse $download */
        $download = $response->baseResponse;
        $archive = new ZipArchive;
        $this->assertSame(true, $archive->open($download->getFile()->getPathname()));
        $drawingXml = $archive->getFromName('xl/drawings/drawing1.xml');
        $mediaFiles = [];

        for ($index = 0; $index < $archive->numFiles; $index++) {
            $name = $archive->getNameIndex($index);

            if (str_starts_with($name, 'xl/media/')) {
                $mediaFiles[] = $name;
            }
        }

        $this->assertCount(1, $mediaFiles);
        $this->assertStringEndsWith('.png', $mediaFiles[0]);
        $this->assertIsString($drawingXml);
        $this->assertStringContainsString('<xdr:col>2</xdr:col>', $drawingXml);
        $archive->close();
    }

    public function test_export_rejects_unknown_columns_and_sort_fields(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)->from(route('barang.export'))->post(route('barang.export.download'), [
            'format' => 'xlsx',
            'include_qr' => 'unknown',
            'data_scope' => 'all',
            'columns' => ['harga'],
            'status' => 'all',
            'sort_by' => 'id',
            'sort_dir' => 'asc',
        ]);

        $response->assertRedirect(route('barang.export'))
            ->assertSessionHasErrors(['columns.0', 'sort_by', 'include_qr']);
    }

    public function test_selected_data_scope_requires_at_least_one_barang(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)->from(route('barang.export'))->post(route('barang.export.download'), [
            'format' => 'csv',
            'include_qr' => 'no',
            'data_scope' => 'selected',
            'columns' => ['kode_barang'],
            'status' => 'all',
            'sort_by' => 'kode_barang',
            'sort_dir' => 'asc',
        ]);

        $response->assertRedirect(route('barang.export'))
            ->assertSessionHasErrors('selected_barang');
    }

    public function test_spreadsheet_formula_like_text_is_exported_as_plain_text(): void
    {
        $this->travelTo('2025-08-09 10:11:12');
        $admin = $this->createAdminUser();
        $barang = $this->createBarang([
            'kode_barang' => 'EXP-006',
            'nama_barang' => '=HYPERLINK("https://example.test","klik")',
            'aktif' => false,
        ]);
        Excel::fake();

        $this->actingAs($admin)->post(route('barang.export.download'), [
            'format' => 'xlsx',
            'include_qr' => 'no',
            'data_scope' => 'selected',
            'selected_barang' => [$barang->kode_barang],
            'columns' => ['nama_barang'],
            'status' => 'inactive',
            'sort_by' => 'kode_barang',
            'sort_dir' => 'asc',
        ])->assertOk();

        Excel::assertDownloaded('data-barang-20250809-101112.xlsx', function (BarangExport $export): bool {
            return $export->map($export->query()->first()) === ['\'=HYPERLINK("https://example.test","klik")'];
        });
    }

    private function createAdminUser(): User
    {
        $role = Role::query()->create(['nama_role' => 'Admin']);

        return User::query()->create([
            'username' => 'admin-export-test',
            'name' => 'admin-export-test',
            'password' => 'password-awal',
            'id_role' => $role->id_role,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createBarang(array $attributes = []): Barang
    {
        return Barang::query()->create(array_merge([
            'kode_barang' => 'EXP-DEFAULT',
            'nama_barang' => 'Barang export',
            'kategori' => 'Sparepart',
            'jenis_mesin' => 'Mesin A',
            'lokasi_rak' => 'Rak A1',
            'stok' => 10,
            'stok_minimum' => 2,
            'satuan' => 'pcs',
            'aktif' => true,
        ], $attributes));
    }

    private function createOpname(User $user, string $kodeOpname, ?string $selesaiPada, string $status = 'selesai'): Opname
    {
        return Opname::query()->create([
            'kode_opname' => $kodeOpname,
            'tanggal_opname' => $selesaiPada === null ? '2026-10-31' : substr($selesaiPada, 0, 10),
            'status' => $status,
            'dibuat_oleh' => $user->getKey(),
            'selesai_pada' => $selesaiPada,
        ]);
    }

    private function createOpnameDetail(Opname $opname, Barang $barang, int $qtyAktual): OpnameDetail
    {
        return OpnameDetail::query()->create([
            'opname_id' => $opname->getKey(),
            'kode_barang' => $barang->kode_barang,
            'stok_sistem' => $barang->stok,
            'qty_aktual' => $qtyAktual,
            'selisih' => $qtyAktual - $barang->stok,
        ]);
    }

    private function createStockSnapshot(Opname $opname, Barang $barang, int $stok): StokBarangSebelumnya
    {
        return StokBarangSebelumnya::query()->create([
            'opname_id' => $opname->getKey(),
            'kode_barang' => $barang->kode_barang,
            'stok' => $stok,
        ]);
    }
}
