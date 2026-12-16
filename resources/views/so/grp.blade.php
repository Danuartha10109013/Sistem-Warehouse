@extends('so.main')
@section('title')
     SO GUNUNG RAJA PAKSI
@endsection
@section('content')

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>

        @if(session('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: @json(session('success')),
                showConfirmButton: false,
                timer: 1700
            })
        </script>
        @endif

        @if($errors->any())
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                html: @json(implode('<br>', $errors->all())),
            })
        </script>
        @endif


    <!-- Page Title -->
    <div class="row mb-4 mt-4">
        <div class="col-12 text-center">
            <h3 class="m-0 fw-bold text-dark">STOCK OPNAME GUNUNG RAJA PAKSI</h3>
        </div>
    </div>
    <!-- Action Buttons + Search -->
    <div class="row g-3 mb-3">

        <!-- New -->
        <div class="col-12 col-md-3">
            <button class="btn btn-primary w-100 rounded-pill py-2"
                data-bs-toggle="modal"
                data-bs-target="#scanModalGRP">
                <i class="fa fa-qrcode me-2"></i> Scan
            </button>
        </div>

        <!-- Modal Scan GRP -->
        <div class="modal fade" id="scanModalGRP" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">

                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">Tambah Data Scan / Manual (GRP)</h5>
                        <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>

                    <form action="{{ route('so.grp.store') }}" method="POST">
                        @csrf

                        <div class="modal-body">
                            <div class="row g-3">

                                <div class="col-md-12">
                                    <div id="scannerWarningGRP" class="text-danger fw-bold mb-2" style="display:none;">
                                        No coil telah di-scan!
                                    </div>

                                    <label class="fw-bold mb-1">No coil</label>

                                    <div class="input-group">
                                        <input type="text" id="attributeInputGRP" name="attribute"
                                            class="form-control rounded-pill px-3 py-2 me-2"
                                            placeholder="Scan / Input Manual" required>

                                        <button type="button" class="btn btn-primary rounded-pill px-3"
                                                onclick="openScannerGRP()">
                                            <i class="fa fa-qrcode"></i>
                                        </button>
                                    </div>

                                    <div id="qrScannerGRP" class="mt-3" style="display:none;">
                                        <video id="cameraPreviewGRP" width="100%" class="rounded" autoplay></video>
                                        <button type="button" class="btn btn-danger rounded-pill mt-2 w-100"
                                                onclick="closeScannerGRP()">
                                            Tutup Kamera
                                        </button>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="fw-bold mb-1">Qty</label>
                                    <input type="number" name="qty" class="form-control rounded-pill px-3 py-2"
                                        placeholder="Qty" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="fw-bold mb-1">Lokasi</label>
                                    <input type="text" name="lokasi" class="form-control rounded-pill px-3 py-2"
                                        placeholder="Lokasi" required>
                                </div>

                                <div class="col-md-12">
                                    <label class="fw-bold mb-1">Nama Barang</label>
                                    <input type="text" name="namabarang" class="form-control rounded-pill px-3 py-2"
                                        placeholder="Nama Barang" required>
                                </div>

                                <div class="col-md-12">
                                    <label class="fw-bold mb-1">Keterangan</label>
                                    <textarea name="keterangan"
                                            class="form-control px-3 py-2 rounded"
                                            rows="3"
                                            placeholder="Keterangan"
                                            ></textarea>
                                </div>

                            </div>
                        </div>

                        <div class="modal-footer">
                            <button class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary rounded-pill" id="submitBtnGRP">Simpan</button>
                        </div>

                    </form>
                </div>
            </div>
        </div>

<script src="https://unpkg.com/@zxing/library@latest"></script>

{{-- SCANNER GRP --}}
<script>
    let streamGRP;
    let codeReaderGRP;

    function openScannerGRP() {
        const qrBox = document.getElementById("qrScannerGRP");
        qrBox.style.display = "block";

        codeReaderGRP = new ZXing.BrowserMultiFormatReader();

        navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } })
            .then(s => {
                streamGRP = s;
                const video = document.getElementById("cameraPreviewGRP");
                video.srcObject = s;
                video.play();

                codeReaderGRP.decodeFromVideoDevice(null, "cameraPreviewGRP", (result, err) => {
                    if (result) {
                        document.getElementById("attributeInputGRP").value = result.text;
                        document.getElementById("attributeInputGRP").dispatchEvent(new Event('input'));
                        closeScannerGRP();
                    }
                });
            })
            .catch(err => {
                alert("Tidak bisa mengakses kamera");
                console.error(err);
            });
    }

    function closeScannerGRP() {
        const qrBox = document.getElementById("qrScannerGRP");
        qrBox.style.display = "none";
        if (streamGRP) streamGRP.getTracks().forEach(t => t.stop());
        if (codeReaderGRP) codeReaderGRP.reset();
    }
</script>

{{-- AUTOFILL GRP --}}
<script>
    const autofillUrlGrp = "{{ route('so.autofill.grp') }}";

    document.getElementById('attributeInputGRP').addEventListener('input', function () {
        let attr = this.value;
        if (attr.length < 3) return;

        fetch(`${autofillUrlGrp}?attribute=${encodeURIComponent(attr)}`)
            .then(response => response.json())
            .then(data => {
                const warning = document.getElementById("scannerWarningGRP");
                const submitBtn = document.getElementById("submitBtnGRP");

                if (data.status === true) {
                    document.querySelector('#scanModalGRP input[name="qty"]').value = data.qty ?? '';
                    document.querySelector('#scanModalGRP input[name="lokasi"]').value = data.lokasi ?? '';
                    document.querySelector('#scanModalGRP input[name="namabarang"]').value = data.namabarang ?? '';
                    document.querySelector('#scanModalGRP textarea[name="keterangan"]').value = data.keterangan ?? '';

                    const selisih = Number(data.selisih ?? 0);
                    const sudahLengkap =
                        data.scanner &&
                        (data.weight_scan ?? null) !== null &&
                        (data.waktu_scan ?? null) !== null &&
                        selisih === 0;

                    if (sudahLengkap) {
                        warning.style.display = "block";
                        if (submitBtn) submitBtn.disabled = true;
                    } else {
                        warning.style.display = "none";
                        if (submitBtn) submitBtn.disabled = false;
                    }
                } else {
                    warning.style.display = "none";
                    if (submitBtn) submitBtn.disabled = false;
                }
            })
            .catch(() => {
                const warning = document.getElementById("scannerWarningGRP");
                const submitBtn = document.getElementById("submitBtnGRP");
                if (warning) warning.style.display = "none";
                if (submitBtn) submitBtn.disabled = false;
            });
    });
</script>

        <style>
            th.sortable { cursor: pointer; position: relative; user-select: none; padding-right: 20px !important; }
            th.sortable::after { content: "↕"; position: absolute; right: 5px; opacity: 0.3; transition: transform 0.3s ease, opacity 0.2s; }
            th.sortable.asc::after { content: "↑"; opacity: 1; transform: translateY(-2px); }
            th.sortable.desc::after { content: "↓"; opacity: 1; transform: translateY(2px); }
        </style>

   <!-- BUTTON FILTER -->
<div class="mb-3">
    <button id="btnBelum" class="btn btn-outline-danger rounded-pill px-3">Belum Scan</button>
    <button id="btnSudah" class="btn btn-outline-success rounded-pill px-3">Sudah Scan</button>
    <button id="btnSelisih" class="btn btn-outline-warning rounded-pill px-3">Selisih</button>
</div>

<div class="row g-2 mb-3">
    <div class="col-12 col-md-8">
        <input type="search" id="searchGRP" class="form-control" placeholder="Cari semua kolom (minimal 3 karakter)" aria-label="Cari semua kolom tabel GRP">
    </div>
    <div class="col-12 col-md-4">
        <button type="button" id="exportGRP" class="btn btn-success w-100">
            <i class="fa fa-file-excel me-2"></i> Export Excel
        </button>
    </div>
</div>

<div class="card">
    <div class="card-header">
        Data Stock | Total
        <span id="totalBelum" class="text-danger">
            {{ $data->whereNull('scanner')->count() }}
        </span>
        <span id="totalSudah" class="text-success" style="display:none;">
            {{ $data->filter(function ($d) {
                if (!$d->scanner) return false;
                $delv = (float) ($d->delv_weight ?? 0);
                $scan = (float) ($d->weight_scan ?? 0);
                return $delv === $scan;
            })->count() }}
        </span>
        <span id="totalSelisih" class="text-warning" style="display:none;">
            {{ $data->filter(function ($d) {
                if (!$d->scanner) return false;
                $delv = (float) ($d->delv_weight ?? 0);
                $scan = (float) ($d->weight_scan ?? 0);
                return $delv !== $scan;
            })->count() }}
        </span>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped" id="dataTable">
                <thead>
                    <tr>
                        <th class="sortable">No</th>
                        <th class="sortable">Date</th>
                        <th class="sortable">NO COIL</th>
                        <th class="sortable">Berat</th>
                        <th class="sortable">Lokasi</th>
                        <th class="sortable">Ukuran</th>
                        <th class="col-scan sortable">Scanner</th>
                        <th class="col-scan sortable">Berat SO</th>
                        <th class="col-scan sortable">Selisih SO</th>
                        <th class="sortable">Keterangan</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($data as $d)
                    @php
                        $hasScan  = !is_null($d->scanner);
                        $delv     = (float)($d->delv_weight ?? 0);
                        $scan     = (float)($d->weight_scan ?? 0);
                        $isSelisih = $hasScan && $delv !== $scan;
                        $isSudah   = $hasScan && !$isSelisih;
                    @endphp
                    <tr class="{{ $isSudah ? 'row-sudah' : '' }} {{ !$hasScan ? 'row-belum' : '' }} {{ $isSelisih ? 'row-selisih' : '' }}">
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $d->date }}</td>
                        <td>{{ $d->coil_no }}</td>
                        <td>{{ $d->delv_weight }}</td>
                        <td>{{ $d->storagebin_grp }}</td>
                        <td>{{ $d->thicknes }}</td>
                        <td class="col-scan">{{ $d->scanner ?? '-' }}</td>
                        <td class="col-scan">{{ $d->scanner ? $d->weight_scan : '-' }}</td>
                        <td class="col-scan">
                            {{ $d->scanner ? ($d->delv_weight - $d->weight_scan) : '-' }}
                        </td>
                        <td>{!! nl2br(e($d->keterangan)) !!}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- JAVASCRIPT SWITCH MODE -->
<script>
    let modeGRP = 'belum';

    function filterTabelGRP() {
        const search = document.getElementById('searchGRP').value.trim().toLocaleLowerCase();
        document.querySelectorAll('#dataTable tbody tr').forEach(row => {
            const sesuaiMode = row.classList.contains('row-' + modeGRP);
            const sesuaiPencarian = search.length < 3 || Array.from(row.cells).some(cell =>
                cell.style.display !== 'none' && cell.textContent.toLocaleLowerCase().includes(search)
            );
            row.style.display = sesuaiMode && sesuaiPencarian ? 'table-row' : 'none';
        });
    }

    function aktifkanModeBelum() {
        modeGRP = 'belum';
        document.getElementById("btnBelum").classList.remove("btn-outline-danger");
        document.getElementById("btnBelum").classList.add("btn-danger");
        document.getElementById("btnSudah").classList.remove("btn-success");
        document.getElementById("btnSudah").classList.add("btn-outline-success");
        document.getElementById("btnSelisih").classList.remove("btn-warning");
        document.getElementById("btnSelisih").classList.add("btn-outline-warning");
        document.querySelectorAll(".col-scan").forEach(col => col.style.display = "none");
        document.querySelectorAll(".row-sudah").forEach(r => r.style.display = "none");
        document.querySelectorAll(".row-belum").forEach(r => r.style.display = "table-row");
        document.querySelectorAll(".row-selisih").forEach(r => r.style.display = "none");
        const totalBelum = document.getElementById("totalBelum");
        const totalSudah = document.getElementById("totalSudah");
        const totalSelisih = document.getElementById("totalSelisih");
        if (totalBelum && totalSudah && totalSelisih) {
            totalBelum.style.display = "inline";
            totalSudah.style.display = "none";
            totalSelisih.style.display = "none";
        }
        filterTabelGRP();
    }

    function aktifkanModeSudah() {
        modeGRP = 'sudah';
        document.getElementById("btnSudah").classList.remove("btn-outline-success");
        document.getElementById("btnSudah").classList.add("btn-success");
        document.getElementById("btnBelum").classList.remove("btn-danger");
        document.getElementById("btnBelum").classList.add("btn-outline-danger");
        document.getElementById("btnSelisih").classList.remove("btn-warning");
        document.getElementById("btnSelisih").classList.add("btn-outline-warning");
        document.querySelectorAll(".col-scan").forEach(col => col.style.display = "");
        document.querySelectorAll(".row-belum").forEach(r => r.style.display = "none");
        document.querySelectorAll(".row-sudah").forEach(r => r.style.display = "table-row");
        document.querySelectorAll(".row-selisih").forEach(r => r.style.display = "none");
        const totalBelum = document.getElementById("totalBelum");
        const totalSudah = document.getElementById("totalSudah");
        const totalSelisih = document.getElementById("totalSelisih");
        if (totalBelum && totalSudah && totalSelisih) {
            totalBelum.style.display = "none";
            totalSudah.style.display = "inline";
            totalSelisih.style.display = "none";
        }
        filterTabelGRP();
    }

    function aktifkanModeSelisih() {
        modeGRP = 'selisih';
        document.getElementById("btnSelisih").classList.remove("btn-outline-warning");
        document.getElementById("btnSelisih").classList.add("btn-warning");
        document.getElementById("btnBelum").classList.remove("btn-danger");
        document.getElementById("btnBelum").classList.add("btn-outline-danger");
        document.getElementById("btnSudah").classList.remove("btn-success");
        document.getElementById("btnSudah").classList.add("btn-outline-success");
        document.querySelectorAll(".col-scan").forEach(col => col.style.display = "");
        document.querySelectorAll(".row-belum").forEach(r => r.style.display = "none");
        document.querySelectorAll(".row-sudah").forEach(r => r.style.display = "none");
        document.querySelectorAll(".row-selisih").forEach(r => r.style.display = "table-row");
        const totalBelum = document.getElementById("totalBelum");
        const totalSudah = document.getElementById("totalSudah");
        const totalSelisih = document.getElementById("totalSelisih");
        if (totalBelum && totalSudah && totalSelisih) {
            totalBelum.style.display = "none";
            totalSudah.style.display = "none";
            totalSelisih.style.display = "inline";
        }
        filterTabelGRP();
    }

    document.getElementById('searchGRP').addEventListener('input', filterTabelGRP);
    document.getElementById('exportGRP').addEventListener('click', function () {
        if (typeof XLSX === 'undefined') {
            alert('Fitur export Excel gagal dimuat. Periksa koneksi internet Anda.');
            return;
        }

        const table = document.getElementById('dataTable');
        const headers = Array.from(table.tHead.rows[0].cells);
        const visibleColumns = headers.map((cell, index) => cell.style.display !== 'none' ? index : -1)
            .filter(index => index !== -1);
        const rows = [visibleColumns.map(index => headers[index].textContent.trim())];
        table.querySelectorAll('tbody tr').forEach(row => {
            if (row.style.display !== 'none') {
                rows.push(visibleColumns.map(index => row.cells[index].innerText.trim()));
            }
        });
        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, XLSX.utils.aoa_to_sheet(rows), 'Stock GRP');
        XLSX.writeFile(workbook, 'Stock_GRP_' + modeGRP + '.xlsx');
    });

    window.addEventListener("load", aktifkanModeBelum);

    document.getElementById("btnBelum").addEventListener("click", function () {
        aktifkanModeBelum();
    });

    document.getElementById("btnSudah").addEventListener("click", function () {
        aktifkanModeSudah();
    });

    document.getElementById("btnSelisih").addEventListener("click", function () {
        aktifkanModeSelisih();
    });
</script>

</div>
@endsection
