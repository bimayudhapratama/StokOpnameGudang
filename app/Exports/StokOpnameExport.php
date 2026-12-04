<?php

namespace App\Exports;

use App\Models\OpnameDetail;
use App\Models\StokBarangSebelumnya;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use RuntimeException;

class StokOpnameExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStrictNullComparison
{
    public function __construct(private readonly ?int $opnameId) {}

    /**
     * @return Builder<StokBarangSebelumnya>
     */
    public function query(): Builder
    {
        return StokBarangSebelumnya::query()
            ->leftJoin('barang', 'barang.kode_barang', '=', 'stok_barang_sebelumnya.kode_barang')
            ->select([
                'stok_barang_sebelumnya.kode_barang',
                'barang.nama_barang',
                'barang.jenis_mesin',
                'stok_barang_sebelumnya.stok',
            ])
            ->addSelect([
                'stok_aktual' => OpnameDetail::query()
                    ->select('qty_aktual')
                    ->whereColumn('opname_detail.kode_barang', 'stok_barang_sebelumnya.kode_barang')
                    ->where('opname_id', $this->opnameId)
                    ->limit(1),
            ])
            ->where('stok_barang_sebelumnya.opname_id', $this->opnameId)
            ->orderBy('stok_barang_sebelumnya.kode_barang');
    }

    public function headings(): array
    {
        return [
            'Kode Barang',
            'Nama Barang',
            'Jenis Mesin',
            'Stok',
            'Stok Aktual',
        ];
    }

    public function map(mixed $barang): array
    {
        if (! $barang instanceof StokBarangSebelumnya) {
            throw new RuntimeException('Export stok opname hanya menerima snapshot stok barang.');
        }

        return [
            $this->escapeSpreadsheetFormula($barang->kode_barang),
            $this->escapeSpreadsheetFormula($barang->nama_barang),
            $this->escapeSpreadsheetFormula($barang->jenis_mesin),
            $barang->stok,
            $barang->stok_aktual,
        ];
    }

    private function escapeSpreadsheetFormula(?string $value): ?string
    {
        if (
            $value !== null
            && ! is_numeric($value)
            && preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1
        ) {
            return "'".$value;
        }

        return $value;
    }
}
