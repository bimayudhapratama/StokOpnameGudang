<?php

namespace App\Http\Controllers;

use App\Exports\BarangExport;
use App\Exports\StokOpnameExport;
use App\Models\Barang;
use App\Models\Opname;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class BarangController extends Controller
{
    public function index(): View
    {
        $barangs = Barang::query()
            ->select(['id_barang', 'kode_barang', 'nama_barang', 'lokasi_rak', 'qr_path', 'stok', 'satuan'])
            ->get();

        return view('admin.index_tampilbarang', compact('barangs'));
    }

    public function create(): View
    {
        return view('admin.tambahbarang');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_barang' => 'required|string|max:50|alpha_dash:ascii|unique:barang,kode_barang',
            'nama_barang' => 'required|string|max:150',
            'kategori' => 'nullable|string|max:100',
            'jenis_asal' => ['nullable', Rule::in(['impor', 'lokal', 'ekspor'])],
            'asal_negara' => 'nullable|string|max:100',
            'sumber_lokal' => 'nullable|string|max:150',
            'tanggal_pesan' => 'nullable|date_format:Y-m-d',
            'tanggal_dikirim' => 'nullable|date_format:Y-m-d',
            'tanggal_keluar_indonesia' => 'nullable|date_format:Y-m-d',
            'tanggal_sampai_indonesia' => 'nullable|date_format:Y-m-d',
            'biaya_terima' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999.99',
            'harga_beli' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999.99',
            'harga_jual' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999.99',
            'jenis_mesin' => 'nullable|string|max:100',
            'lokasi_rak' => 'nullable|string|max:100',
            'stok' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'stok_minimum' => 'nullable|numeric|min:0',
            'deskripsi' => 'nullable|string',
        ]);

        $validated['stok_minimum'] = $validated['stok_minimum'] ?? 0;
        $validated['satuan'] = 'pcs';
        $urlBarang = route('barang.show', ['barang' => $validated['kode_barang']]);
        $qrImage = $this->generateQrPng($urlBarang);

        $barang = Barang::create($validated);
        $path = 'qrcodes/barang/'.$barang->id_barang.'.png';

        if (! Storage::disk('public')->put($path, $qrImage)) {
            throw new \RuntimeException('QR Code barang gagal disimpan.');
        }

        $barang->update([
            'qr_path' => $path,
        ]);

        return redirect()
            ->route('dashboard')
            ->with('success', 'Barang dan QR Code berhasil dibuat.');
    }

    public function move(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'selected_barang' => ['required', 'array', 'min:1'],
            'selected_barang.*' => ['required', 'string', 'distinct', 'exists:barang,kode_barang'],
            'lokasi_rak' => ['required', 'string', 'max:100'],
        ]);

        $jumlahBarang = Barang::query()
            ->whereIn('kode_barang', $validated['selected_barang'])
            ->update(['lokasi_rak' => $validated['lokasi_rak']]);

        return redirect()
            ->route('dashboard')
            ->with('success', $jumlahBarang.' barang berhasil dipindahkan.');
    }

    public function downloadSelectedQr(Request $request): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'selected_barang' => ['required', 'array', 'min:1'],
            'selected_barang.*' => ['required', 'string', 'distinct', 'exists:barang,kode_barang'],
        ]);

        $barangs = Barang::query()
            ->whereIn('kode_barang', $validated['selected_barang'])
            ->get();

        if ($barangs->isEmpty()) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Tidak ada barang yang dipilih untuk diunduh.');
        }

        $zipPath = tempnam(sys_get_temp_dir(), 'qr-barang-');

        if ($zipPath === false) {
            throw new \RuntimeException('File sementara untuk arsip QR Code gagal dibuat.');
        }

        $archive = new ZipArchive;

        if ($archive->open($zipPath, ZipArchive::OVERWRITE) !== true) {
            $this->deleteTemporaryQrArchive($zipPath);

            throw new \RuntimeException('Arsip QR Code gagal dibuka.');
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');
        $jumlahQr = 0;

        foreach ($barangs as $barang) {
            if (! $barang->qr_path || ! $disk->exists($barang->qr_path)) {
                continue;
            }

            $namaFile = 'QR-'.$barang->kode_barang.'.png';
            $qrPng = $this->generateQrPng(route('barang.show', ['barang' => $barang->kode_barang]));

            if (! $archive->addFromString($namaFile, $qrPng)) {
                $archive->close();
                $this->deleteTemporaryQrArchive($zipPath);

                throw new \RuntimeException('QR Code '.$barang->kode_barang.' gagal ditambahkan ke arsip.');
            }

            $jumlahQr++;
        }

        if (! $archive->close()) {
            $this->deleteTemporaryQrArchive($zipPath);

            throw new \RuntimeException('Arsip QR Code gagal disimpan.');
        }

        if ($jumlahQr === 0) {
            $this->deleteTemporaryQrArchive($zipPath);

            return redirect()
                ->route('dashboard')
                ->with('error', 'Tidak ada QR Code barang yang tersedia untuk diunduh.');
        }

        return response()
            ->download($zipPath, 'QR-barang-terpilih.zip')
            ->deleteFileAfterSend(true);
    }

    public function edit(Barang $barang): View
    {
        return view('admin.edit', compact('barang'));
    }

    public function detail(Barang $barang): View
    {
        return view('admin.detailbarang', compact('barang'));
    }

    public function update(Request $request, Barang $barang): RedirectResponse
    {
        $validated = $request->validate([
            'kode_barang' => [
                'required',
                'string',
                'max:50',
                'alpha_dash:ascii',
                Rule::unique('barang', 'kode_barang')->ignore($barang->id_barang, 'id_barang'),
            ],
            'nama_barang' => 'required|string|max:150',
            'kategori' => 'nullable|string|max:100',
            'jenis_asal' => ['nullable', Rule::in(['impor', 'lokal', 'ekspor'])],
            'asal_negara' => 'nullable|string|max:100',
            'sumber_lokal' => 'nullable|string|max:150',
            'tanggal_pesan' => 'nullable|date_format:Y-m-d',
            'tanggal_dikirim' => 'nullable|date_format:Y-m-d',
            'tanggal_keluar_indonesia' => 'nullable|date_format:Y-m-d',
            'tanggal_sampai_indonesia' => 'nullable|date_format:Y-m-d',
            'biaya_terima' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999.99',
            'harga_beli' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999.99',
            'harga_jual' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999.99',
            'jenis_mesin' => 'nullable|string|max:100',
            'lokasi_rak' => 'nullable|string|max:100',
            'stok' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'stok_minimum' => 'nullable|numeric|min:0',
            'deskripsi' => 'nullable|string',
        ]);

        $validated['stok_minimum'] = $validated['stok_minimum'] ?? 0;
        $validated['satuan'] = 'pcs';

        $barang->update($validated);

        return redirect()
            ->route('dashboard')
            ->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'selected_barang' => ['required', 'array', 'min:1'],
            'selected_barang.*' => ['required', 'string', 'distinct', 'exists:barang,kode_barang'],
        ]);

        $barangs = Barang::query()
            ->whereIn('kode_barang', $validated['selected_barang'])
            ->get();

        foreach ($barangs as $barang) {
            if ($barang->qr_path && Storage::disk('public')->exists($barang->qr_path)) {
                Storage::disk('public')->delete($barang->qr_path);
            }
        }

        $jumlahBarang = Barang::query()
            ->whereIn('kode_barang', $validated['selected_barang'])
            ->delete();

        return redirect()
            ->route('dashboard')
            ->with('success', $jumlahBarang.' barang berhasil dihapus.');
    }

    public function show(Barang $barang): View
    {
        return view('barang.show', compact('barang'));
    }

    public function scan(): View
    {
        return view('admin.scan');
    }

    public function lookup(Barang $barang): JsonResponse
    {
        return response()->json([
            'barang' => [
                'kode_barang' => $barang->kode_barang,
                'nama_barang' => $barang->nama_barang,
            ],
        ]);
    }

    public function storeStockOpname(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_barang' => ['required', 'string', 'max:50', 'exists:barang,kode_barang'],
            'stok' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ]);

        $barang = Barang::query()
            ->where('kode_barang', $validated['kode_barang'])
            ->firstOrFail();

        $barang->update([
            'stok' => $validated['stok'],
        ]);

        return response()->json([
            'message' => 'Stok opname berhasil disimpan.',
            'barang' => [
                'kode_barang' => $barang->kode_barang,
                'nama_barang' => $barang->nama_barang,
                'stok' => $barang->stok,
                'satuan' => $barang->satuan,
            ],
            'redirect_url' => route('dashboard'),
        ]);
    }

    public function exportForm(): View
    {
        $barangs = Barang::query()
            ->orderBy('kode_barang')
            ->get([
                'kode_barang',
                'nama_barang',
                'kategori',
                'jenis_mesin',
                'lokasi_rak',
                'stok',
                'satuan',
                'qr_path',
                'aktif',
            ]);

        $opnames = Opname::query()
            ->where('status', 'selesai')
            ->whereNotNull('selesai_pada')
            ->orderByDesc('selesai_pada')
            ->orderByDesc('id')
            ->get(['id', 'kode_opname', 'tanggal_opname', 'selesai_pada']);

        $categories = Barang::query()
            ->whereNotNull('kategori')
            ->where('kategori', '<>', '')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        return view('admin.exportdata', [
            'barangs' => $barangs,
            'categories' => $categories,
            'opnames' => $opnames,
            'exportColumns' => BarangExport::COLUMNS,
            'sortColumns' => BarangExport::SORT_COLUMNS,
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $validated = $request->validate([
            'format' => ['required', Rule::in(['csv', 'xlsx'])],
            'include_qr' => ['required', Rule::in(['yes', 'no'])],
            'data_scope' => ['required', Rule::in(['all', 'selected'])],
            'columns' => ['required', 'array', 'min:1'],
            'columns.*' => ['required', 'string', 'distinct', Rule::in(array_keys(BarangExport::COLUMNS))],
            'selected_barang' => ['required_if:data_scope,selected', 'array', 'min:1'],
            'selected_barang.*' => ['required', 'string', 'distinct', 'exists:barang,kode_barang'],
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'exists:barang,kategori'],
            'status' => ['required', Rule::in(['all', 'active', 'inactive'])],
            'sort_by' => ['required', Rule::in(array_keys(BarangExport::SORT_COLUMNS))],
            'sort_dir' => ['required', Rule::in(['asc', 'desc'])],
        ]);

        $format = $validated['format'];
        $writerType = $format === 'csv' ? ExcelWriter::CSV : ExcelWriter::XLSX;
        $contentType = $format === 'csv'
            ? 'text/csv; charset=UTF-8'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        $export = new BarangExport(
            $validated['columns'],
            $validated['include_qr'] === 'yes',
            $format,
            $validated['sort_by'],
            $validated['sort_dir'],
            $validated['search'] ?? null,
            $validated['category'] ?? null,
            $validated['status'],
            $validated['selected_barang'] ?? [],
        );

        try {
            return Excel::download(
                $export,
                'data-barang-'.now()->format('Ymd-His').'.'.$format,
                $writerType,
                ['Content-Type' => $contentType],
            );
        } finally {
            $export->cleanupTemporaryDrawings();
        }
    }

    public function exportLatestStockOpname(Request $request): BinaryFileResponse
    {
        $validated = $request->validate([
            'opname_id' => [
                'nullable',
                'integer',
                Rule::exists('opname', 'id')
                    ->where('status', 'selesai')
                    ->whereNotNull('selesai_pada'),
            ],
        ]);
        $opname = isset($validated['opname_id'])
            ? Opname::query()->findOrFail((int) $validated['opname_id'])
            : Opname::query()
                ->where('status', 'selesai')
                ->whereNotNull('selesai_pada')
                ->orderByDesc('selesai_pada')
                ->orderByDesc('id')
                ->first();
        $opnameId = $opname?->getKey();
        $filename = $opname === null
            ? 'stok-opname-tanpa-data.xlsx'
            : 'stok-opname-'.$opname->tanggal_opname->format('Ymd').'-'.$opname->getKey().'.xlsx';

        return Excel::download(
            new StokOpnameExport($opnameId === null ? null : (int) $opnameId),
            $filename,
            ExcelWriter::XLSX,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function downloadAllQr(): BinaryFileResponse
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');
        $barangs = Barang::query()
            ->whereNotNull('qr_path')
            ->get(['kode_barang', 'qr_path']);
        $zipPath = tempnam(sys_get_temp_dir(), 'qr-barang-');

        if ($zipPath === false) {
            throw new \RuntimeException('File sementara untuk arsip QR Code gagal dibuat.');
        }

        $archive = new ZipArchive;

        if ($archive->open($zipPath, ZipArchive::OVERWRITE) !== true) {
            $this->deleteTemporaryQrArchive($zipPath);

            throw new \RuntimeException('Arsip QR Code gagal dibuka.');
        }

        $jumlahQr = 0;

        foreach ($barangs as $barang) {
            if (! $disk->exists($barang->qr_path)) {
                continue;
            }

            $namaFile = 'QR-'.$barang->kode_barang.'.png';
            $qrPng = $this->generateQrPng(route('barang.show', ['barang' => $barang->kode_barang]));

            if (! $archive->addFromString($namaFile, $qrPng)) {
                $archive->close();
                $this->deleteTemporaryQrArchive($zipPath);

                throw new \RuntimeException('QR Code '.$barang->kode_barang.' gagal ditambahkan ke arsip.');
            }

            $jumlahQr++;
        }

        if (! $archive->close()) {
            $this->deleteTemporaryQrArchive($zipPath);

            throw new \RuntimeException('Arsip QR Code gagal disimpan.');
        }

        if ($jumlahQr === 0) {
            $this->deleteTemporaryQrArchive($zipPath);

            abort(404, 'Tidak ada QR Code barang yang tersedia untuk diunduh.');
        }

        return response()
            ->download($zipPath, 'QR-semua-barang.zip')
            ->deleteFileAfterSend(true);
    }

    public function downloadQr(Barang $barang): StreamedResponse
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        if (
            ! $barang->qr_path ||
            ! $disk->exists($barang->qr_path)
        ) {
            abort(404, 'QR Code barang tidak ditemukan.');
        }

        return $disk->download(
            $barang->qr_path,
            'QR-'.$barang->kode_barang.'.'.pathinfo($barang->qr_path, PATHINFO_EXTENSION)
        );
    }

    private function deleteTemporaryQrArchive(string $path): void
    {
        if (is_file($path) && ! unlink($path)) {
            throw new \RuntimeException('File sementara arsip QR Code gagal dihapus.');
        }
    }

    private function generateQrPng(string $url): string
    {
        if (! extension_loaded('gd')) {
            throw new \RuntimeException('Ekstensi GD diperlukan untuk membuat QR Code PNG.');
        }

        $qrCode = Encoder::encode($url, ErrorCorrectionLevel::H());
        $matrix = $qrCode->getMatrix();
        $margin = 2;
        $modules = $matrix->getWidth() + ($margin * 2);
        $scale = max(1, intdiv(400, $modules));
        $size = $modules * $scale;
        $image = imagecreatetruecolor($size, $size);

        if ($image === false) {
            throw new \RuntimeException('Gambar QR Code PNG gagal dibuat.');
        }

        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefill($image, 0, 0, $white);

        for ($y = 0; $y < $matrix->getHeight(); $y++) {
            for ($x = 0; $x < $matrix->getWidth(); $x++) {
                if ($matrix->get($x, $y) === 1) {
                    imagefilledrectangle(
                        $image,
                        ($x + $margin) * $scale,
                        ($y + $margin) * $scale,
                        (($x + $margin + 1) * $scale) - 1,
                        (($y + $margin + 1) * $scale) - 1,
                        $black
                    );
                }
            }
        }

        ob_start();
        $imageCreated = imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        if (! $imageCreated || $png === false) {
            throw new \RuntimeException('Data QR Code PNG gagal dihasilkan.');
        }

        return $png;
    }
}
