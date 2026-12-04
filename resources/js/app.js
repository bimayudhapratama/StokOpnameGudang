import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode';

function getKodeBarang(qrValue) {
    const value = qrValue.trim();
    const codePattern = /^[A-Za-z0-9_-]{1,50}$/;

    if (codePattern.test(value)) {
        return value;
    }

    try {
        const scannedUrl = new URL(value, window.location.origin);
        const match = scannedUrl.pathname.match(/^\/barang\/([^/]+)\/?$/);

        if (!match) {
            return null;
        }

        const kodeBarang = decodeURIComponent(match[1]);

        return codePattern.test(kodeBarang) ? kodeBarang : null;
    } catch {
        return null;
    }
}

const scannerContainer = document.getElementById('stock-opname-scanner');

if (scannerContainer) {
    const reader = document.getElementById('reader');
    const status = document.getElementById('scanner-status');
    const result = document.getElementById('scanner-result');
    const retryButton = document.getElementById('scanner-retry');
    const fileInput = document.getElementById('file-input');
    const fileScanButton = document.getElementById('file-scan-button');
    const isSessionOpname = scannerContainer.dataset.opnameMode === 'session';
    const scanner = new Html5Qrcode(reader.id, {
        formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
        useBarCodeDetectorIfSupported: true,
    });
    let isProcessing = false;

    function setStatus(message, state = 'info') {
        status.textContent = message;
        status.dataset.state = state;
    }

    async function startScanner() {
        result.hidden = true;
        setStatus('Meminta akses kamera...');

        try {
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 250, height: 250 }, aspectRatio: 1 },
                handleScanSuccess,
                () => {},
            );

            retryButton.hidden = true;
            setStatus('Kamera aktif. Arahkan QR Code ke dalam bingkai.');
        } catch {
            retryButton.hidden = false;
            setStatus(
                'Kamera tidak dapat diakses. Izinkan akses kamera dan buka halaman melalui HTTPS atau localhost.',
                'error',
            );
        }
    }

    async function stopScanner() {
        if (scanner.isScanning) {
            await scanner.stop();
        }
    }

    async function submitStockOpname(kodeBarang, stok) {
        const response = await fetch(scannerContainer.dataset.opnameUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': scannerContainer.dataset.csrfToken,
            },
            body: JSON.stringify(isSessionOpname
                ? { kode_barang: kodeBarang, qty_aktual: stok }
                : { kode_barang: kodeBarang, stok }),
        });
        const payload = await response.json();

        if (!response.ok) {
            const message = payload.errors
                ? Object.values(payload.errors).flat().join(' ')
                : payload.message;

            throw new Error(message || 'Stok opname gagal disimpan.');
        }

        return payload;
    }

    async function lookupBarang(kodeBarang) {
        const lookupUrl = scannerContainer.dataset.lookupUrl.replace(
            '__kode_barang__',
            encodeURIComponent(kodeBarang),
        );
        const response = await fetch(lookupUrl, {
            headers: {
                Accept: 'application/json',
            },
        });
        const payload = await response.json();

        if (!response.ok) {
            const message = response.status === 404
                ? 'Kode barang tidak ditemukan di database.'
                : payload.message;

            throw new Error(message || 'Pengecekan barang gagal. Silakan coba kembali.');
        }

        return payload.barang;
    }

    async function handleScanSuccess(qrValue) {
        if (isProcessing) {
            return;
        }

        isProcessing = true;
        result.hidden = true;
        let resumeScanning = false;

        try {
            await stopScanner();
            const kodeBarang = getKodeBarang(qrValue);

            if (!kodeBarang) {
                throw new Error('QR Code tidak berisi kode barang atau URL detail barang yang valid.');
            }

            const barangTerdaftar = await lookupBarang(kodeBarang);
            const hasilInput = await Swal.fire({
                title: `Stok opname ${kodeBarang}`,
                text: `Masukkan jumlah fisik ${barangTerdaftar.nama_barang} dalam bilangan bulat.`,
                input: 'number',
                inputAttributes: {
                    min: 0,
                    step: 1,
                    inputmode: 'numeric',
                },
                showCancelButton: true,
                confirmButtonText: 'Simpan stok',
                cancelButtonText: 'Batal',
                showLoaderOnConfirm: true,
                allowOutsideClick: () => !Swal.isLoading(),
                inputValidator: (value) => {
                    if (!/^\d+$/.test(value ?? '')) {
                        return 'Stok harus berupa bilangan bulat nol atau lebih.';
                    }
                },
                preConfirm: async (value) => {
                    try {
                        return await submitStockOpname(kodeBarang, value);
                    } catch (error) {
                        Swal.showValidationMessage(error.message);

                        return false;
                    }
                },
            });

            if (!hasilInput.isConfirmed) {
                setStatus('Input dibatalkan. Kamera akan melanjutkan pemindaian.');
                resumeScanning = true;
                return;
            }

            const { barang, redirect_url: redirectUrl } = hasilInput.value;

            result.textContent = `${barang.kode_barang} - ${barang.nama_barang}: stok opname tersimpan ${barang.stok} ${barang.satuan}.`;
            result.hidden = false;

            if (isSessionOpname) {
                setStatus('Hasil scan tersimpan. Siap memindai barang berikutnya.', 'success');
                await Swal.fire({
                    icon: 'success',
                    title: 'Hasil scan tersimpan',
                    text: `${barang.kode_barang}: ${barang.qty_aktual} ${barang.satuan} (selisih ${barang.selisih})`,
                    timer: 1200,
                    showConfirmButton: false,
                });
                resumeScanning = true;

                return;
            }

            setStatus('Stok berhasil diperbarui. Mengalihkan ke dashboard...', 'success');
            await Swal.fire({
                icon: 'success',
                title: 'Stok opname berhasil',
                text: `${barang.kode_barang} - ${barang.nama_barang}: ${barang.stok} ${barang.satuan}`,
                timer: 1200,
                showConfirmButton: false,
            });
            window.location.assign(redirectUrl);
        } catch (error) {
            setStatus(error.message, 'error');
            await Swal.fire({
                icon: 'error',
                title: 'Pemindaian QR gagal',
                text: error.message,
                confirmButtonText: 'Kembali Scan',
            });
            resumeScanning = true;
        } finally {
            isProcessing = false;

            if (resumeScanning) {
                await startScanner();
            }
        }
    }

    async function scanUploadedImage() {
        const imageFile = fileInput.files[0];

        if (!imageFile) {
            setStatus('Pilih gambar QR Code terlebih dahulu.', 'error');
            return;
        }

        fileScanButton.disabled = true;
        result.hidden = true;

        try {
            await stopScanner();
            setStatus('Membaca QR Code dari gambar...');
            const qrValue = await scanner.scanFile(imageFile, false);

            await handleScanSuccess(qrValue);
        } catch {
            setStatus('QR Code tidak dapat dibaca dari gambar tersebut. Pilih gambar yang lebih jelas dan coba kembali.', 'error');

            if (!scanner.isScanning) {
                await startScanner();
            }
        } finally {
            fileInput.value = '';
            fileScanButton.disabled = false;
        }
    }

    retryButton.addEventListener('click', startScanner);
    fileScanButton.addEventListener('click', scanUploadedImage);
    startScanner();

    window.addEventListener('pagehide', () => {
        if (scanner.isScanning) {
            scanner.stop();
        }
    });
}

const barangKeluarContainer = document.getElementById('barang-keluar-scanner');

if (barangKeluarContainer) {
    const reader = document.getElementById('barang-keluar-reader');
    const status = document.getElementById('barang-keluar-status');
    const result = document.getElementById('barang-keluar-result');
    const retryButton = document.getElementById('barang-keluar-retry');
    const fileInput = document.getElementById('barang-keluar-file');
    const fileScanButton = document.getElementById('barang-keluar-file-scan');
    const scanner = new Html5Qrcode(reader.id, {
        formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
        useBarCodeDetectorIfSupported: true,
    });
    let isProcessing = false;

    function setStatus(message, state = 'info') {
        status.textContent = message;
        status.dataset.state = state;
    }

    async function startScanner() {
        result.hidden = true;
        setStatus('Meminta akses kamera...');

        try {
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 250, height: 250 }, aspectRatio: 1 },
                handleScanSuccess,
                () => {},
            );

            retryButton.hidden = true;
            setStatus('Kamera aktif. Arahkan QR Code barang ke dalam bingkai.');
        } catch {
            retryButton.hidden = false;
            setStatus(
                'Kamera tidak dapat diakses. Izinkan akses kamera dan buka halaman melalui HTTPS atau localhost.',
                'error',
            );
        }
    }

    async function stopScanner() {
        if (scanner.isScanning) {
            await scanner.stop();
        }
    }

    async function submitBarangKeluar(kodeBarang, qty) {
        const response = await fetch(barangKeluarContainer.dataset.withdrawalUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': barangKeluarContainer.dataset.csrfToken,
            },
            body: JSON.stringify({ kode_barang: kodeBarang, qty }),
        });
        const payload = await response.json();

        if (!response.ok) {
            const errors = payload.errors ?? {};
            const message = Object.keys(errors).length > 0
                ? Object.values(errors).flat().join(' ')
                : payload.message;
            const error = new Error(message || 'Barang keluar gagal disimpan.');
            error.code = Object.prototype.hasOwnProperty.call(errors, 'stok_kosong')
                ? 'stock_empty'
                : null;

            throw error;
        }

        return payload;
    }

    async function handleScanSuccess(qrValue) {
        if (isProcessing) {
            return;
        }

        isProcessing = true;
        result.hidden = true;
        let resumeScanning = false;

        try {
            await stopScanner();
            const kodeBarang = getKodeBarang(qrValue);

            if (!kodeBarang) {
                throw new Error('QR Code tidak berisi kode barang atau URL detail barang yang valid.');
            }

            const hasilInput = await Swal.fire({
                title: 'Ambil Barang',
                text: `Kode barang: ${kodeBarang}. Masukkan jumlah yang akan diambil.`,
                input: 'number',
                inputAttributes: {
                    min: 1,
                    step: 1,
                    inputmode: 'numeric',
                },
                showCancelButton: true,
                confirmButtonText: 'Ambil',
                cancelButtonText: 'Batal',
                showLoaderOnConfirm: true,
                allowOutsideClick: () => !Swal.isLoading(),
                inputValidator: (value) => {
                    if (!/^[1-9]\d*$/.test(value ?? '')) {
                        return 'Jumlah yang diambil harus berupa bilangan bulat lebih dari nol.';
                    }
                },
                preConfirm: async (qty) => {
                    try {
                        return await submitBarangKeluar(kodeBarang, qty);
                    } catch (error) {
                        if (error.code === 'stock_empty') {
                            return { stockEmpty: true, message: error.message };
                        }

                        Swal.showValidationMessage(error.message);

                        return false;
                    }
                },
            });

            if (!hasilInput.isConfirmed) {
                setStatus('Pengambilan dibatalkan. Kamera melanjutkan pemindaian.');
                resumeScanning = true;
                return;
            }

            if (hasilInput.value?.stockEmpty) {
                setStatus(hasilInput.value.message, 'error');
                await Swal.fire({
                    icon: 'warning',
                    title: 'Barang tidak ada atau kosong',
                    text: hasilInput.value.message,
                    confirmButtonText: 'Kembali Scan',
                });
                resumeScanning = true;
                return;
            }

            const { barang, username } = hasilInput.value;
            result.textContent =
                `${barang.kode_barang} - ${barang.nama_barang}: diambil ${barang.qty} ${barang.satuan}. ` +
                `Sisa stok ${barang.stok} ${barang.satuan}. Dicatat untuk ${username}.`;
            result.hidden = false;
            setStatus('Barang keluar berhasil dicatat. Kamera melanjutkan pemindaian.', 'success');
            await Swal.fire({
                icon: 'success',
                title: 'Barang berhasil diambil',
                text: `${barang.kode_barang}: ${barang.qty} ${barang.satuan}. Sisa stok: ${barang.stok} ${barang.satuan}.`,
                confirmButtonText: 'OK',
            });
            resumeScanning = true;
        } catch (error) {
            setStatus(error.message, 'error');
            await Swal.fire({
                icon: 'error',
                title: 'Scan barang gagal',
                text: error.message,
                confirmButtonText: 'Kembali Scan',
            });
            resumeScanning = true;
        } finally {
            isProcessing = false;

            if (resumeScanning) {
                await startScanner();
            }
        }
    }

    async function scanUploadedImage() {
        const imageFile = fileInput.files[0];

        if (!imageFile) {
            setStatus('Pilih gambar QR Code terlebih dahulu.', 'error');
            return;
        }

        fileScanButton.disabled = true;
        result.hidden = true;

        try {
            await stopScanner();
            setStatus('Membaca QR Code dari gambar...');
            const qrValue = await scanner.scanFile(imageFile, false);

            await handleScanSuccess(qrValue);
        } catch {
            setStatus('QR Code tidak dapat dibaca dari gambar tersebut. Pilih gambar yang lebih jelas.', 'error');

            if (!scanner.isScanning) {
                await startScanner();
            }
        } finally {
            fileInput.value = '';
            fileScanButton.disabled = false;
        }
    }

    retryButton.addEventListener('click', startScanner);
    fileScanButton.addEventListener('click', scanUploadedImage);
    startScanner();

    window.addEventListener('pagehide', () => {
        if (scanner.isScanning) {
            scanner.stop();
        }
    });
}
