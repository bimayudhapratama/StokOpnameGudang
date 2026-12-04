<?php

namespace App\Exports;

use App\Models\Barang;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\BaseDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

class BarangExport implements FromQuery, ShouldAutoSize, WithDrawings, WithHeadings, WithMapping, WithStyles
{
    public const COLUMNS = [
        'kode_barang' => 'Kode Barang',
        'nama_barang' => 'Nama Barang',
        'kategori' => 'Kategori',
        'jenis_mesin' => 'Jenis Mesin',
        'lokasi_rak' => 'Lokasi Rak',
        'stok' => 'Stok',
        'stok_minimum' => 'Stok Minimum',
        'satuan' => 'Satuan',
        'deskripsi' => 'Deskripsi',
        'aktif' => 'Status',
        'created_at' => 'Tanggal Dibuat',
        'updated_at' => 'Terakhir Diperbarui',
    ];

    public const SORT_COLUMNS = [
        'kode_barang' => 'Kode Barang',
        'nama_barang' => 'Nama Barang',
        'kategori' => 'Kategori',
        'jenis_mesin' => 'Jenis Mesin',
        'lokasi_rak' => 'Lokasi Rak',
        'stok' => 'Stok',
        'stok_minimum' => 'Stok Minimum',
        'satuan' => 'Satuan',
        'aktif' => 'Status',
        'created_at' => 'Tanggal Dibuat',
    ];

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, string>  $barangCodes
     */
    public function __construct(
        private readonly array $columns,
        private readonly bool $includeQr,
        private readonly string $format,
        private readonly string $sortBy,
        private readonly string $sortDirection,
        private readonly ?string $search,
        private readonly ?string $category,
        private readonly string $status,
        private readonly array $barangCodes,
    ) {}

    /**
     * @return Builder<Barang>
     */
    public function query(): Builder
    {
        $selectedColumns = ['id_barang', ...$this->columns];

        if ($this->includeQr) {
            $selectedColumns[] = 'qr_path';
        }

        $query = Barang::query()
            ->select(array_values(array_unique($selectedColumns)));

        if ($this->search !== null && $this->search !== '') {
            $query->where(function (Builder $query): void {
                $search = '%'.$this->search.'%';
                $query->where('nama_barang', 'like', $search)
                    ->orWhere('kode_barang', 'like', $search);
            });
        }

        if ($this->category !== null) {
            $query->where('kategori', $this->category);
        }

        if ($this->status !== 'all') {
            $query->where('aktif', $this->status === 'active');
        }

        if ($this->barangCodes !== []) {
            $query->whereIn('kode_barang', $this->barangCodes);
        }

        return $query
            ->orderBy($this->sortBy, $this->sortDirection)
            ->orderBy('id_barang');
    }

    public function headings(): array
    {
        $headings = array_map(
            fn (string $column): string => self::COLUMNS[$column],
            $this->columns,
        );

        if ($this->includeQr) {
            $headings[] = 'QR Code';
        }

        return $headings;
    }

    public function map(mixed $barang): array
    {
        if (! $barang instanceof Barang) {
            throw new RuntimeException('Export barang hanya menerima model Barang.');
        }

        $values = array_map(function (string $column) use ($barang): mixed {
            $value = $barang->{$column};

            if ($column === 'aktif') {
                $value = $value ? 'Aktif' : 'Nonaktif';
            } elseif (in_array($column, ['created_at', 'updated_at'], true) && $value instanceof DateTimeInterface) {
                $value = $value->format('Y-m-d H:i:s');
            }

            return $this->escapeSpreadsheetFormula($value);
        }, $this->columns);

        if ($this->includeQr) {
            /** @var FilesystemAdapter $disk */
            $disk = Storage::disk('public');
            $values[] = $this->format === 'csv' && $barang->qr_path !== null
                ? url($disk->url($barang->qr_path))
                : null;
        }

        return $values;
    }

    /**
     * @return BaseDrawing[]
     */
    public function drawings(): array
    {
        if (! $this->includeQr || $this->format !== 'xlsx') {
            return [];
        }

        $disk = Storage::disk('public');
        $column = Coordinate::stringFromColumnIndex(count($this->columns) + 1);
        $drawings = [];

        foreach ($this->query()->get(['id_barang', 'qr_path']) as $index => $barang) {
            if ($barang->qr_path === null || ! $disk->exists($barang->qr_path)) {
                continue;
            }

            $contents = $disk->get($barang->qr_path);
            $imageInfo = getimagesizefromstring($contents);

            if ($imageInfo === false || $imageInfo['mime'] !== 'image/png') {
                throw new RuntimeException('QR Code '.$barang->kode_barang.' bukan gambar PNG yang valid.');
            }

            $temporaryPath = tempnam(sys_get_temp_dir(), 'qr-export-');

            if ($temporaryPath === false) {
                throw new RuntimeException('File sementara QR Code untuk export gagal dibuat.');
            }

            $imagePath = $temporaryPath.'.png';

            if (! rename($temporaryPath, $imagePath)) {
                if (is_file($temporaryPath) && ! unlink($temporaryPath)) {
                    throw new RuntimeException('File sementara QR Code '.$barang->kode_barang.' gagal dihapus.');
                }

                throw new RuntimeException('File sementara QR Code '.$barang->kode_barang.' gagal disiapkan.');
            }

            $this->temporaryDrawingPaths[] = $imagePath;

            if (file_put_contents($imagePath, $contents) !== strlen($contents)) {
                throw new RuntimeException('File sementara QR Code '.$barang->kode_barang.' gagal ditulis.');
            }

            $drawing = new Drawing;
            $drawing->setPath($imagePath);
            $drawing->setCoordinates($column.($index + 2));
            $drawing->setHeight(72);
            $drawing->setOffsetX(4);
            $drawing->setOffsetY(4);
            $drawings[] = $drawing;
        }

        return $drawings;
    }

    public function cleanupTemporaryDrawings(): void
    {
        foreach ($this->temporaryDrawingPaths as $path) {
            if (is_file($path) && ! unlink($path)) {
                throw new RuntimeException('File sementara QR Code '.$path.' gagal dihapus.');
            }
        }

        $this->temporaryDrawingPaths = [];
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    private function escapeSpreadsheetFormula(mixed $value): mixed
    {
        if (
            is_string($value)
            && ! is_numeric($value)
            && preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1
        ) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * @var array<int, string>
     */
    private array $temporaryDrawingPaths = [];
}
