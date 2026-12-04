<?php

namespace App\Exports;

use App\Models\OpnameDetail;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use RuntimeException;

class OpnameDetailExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStrictNullComparison
{
    public function __construct(private readonly int $opnameId) {}

    /**
     * @return Builder<OpnameDetail>
     */
    public function query(): Builder
    {
        return OpnameDetail::query()
            ->select([
                'id',
                'opname_id',
                'kode_barang',
                'stok_sistem',
                'qty_aktual',
                'selisih',
                'sumber',
                'dihitung_pada',
            ])
            ->with('barang:kode_barang,nama_barang')
            ->where('opname_id', $this->opnameId)
            ->orderBy('kode_barang');
    }

    public function headings(): array
    {
        return [
            'Kode Barang',
            'Nama Barang',
            'Stok Sistem',
            'Qty Aktual',
            'Selisih',
            'Sumber',
            'Dihitung Pada',
        ];
    }

    public function map(mixed $detail): array
    {
        if (! $detail instanceof OpnameDetail) {
            throw new RuntimeException('Export detail opname hanya menerima model OpnameDetail.');
        }

        return [
            $this->escapeSpreadsheetFormula($detail->kode_barang),
            $this->escapeSpreadsheetFormula($detail->barang?->nama_barang ?? '-'),
            $detail->stok_sistem,
            $detail->qty_aktual,
            $detail->selisih,
            $detail->sumber === 'otomatis_nol' ? 'Otomatis nol' : 'Scan',
            $detail->dihitung_pada->format('Y-m-d H:i:s'),
        ];
    }

    private function escapeSpreadsheetFormula(string $value): string
    {
        if (! is_numeric($value) && preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
