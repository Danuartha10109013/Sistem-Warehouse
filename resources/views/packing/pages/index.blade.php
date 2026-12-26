@extends('packing.layout.main')
@section('title')
    Laporan Packing
@endsection
@section('content')

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    @if(session('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: '{{ session('success') }}',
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
                html: `{!! implode('<br>', $errors->all()) !!}`,
            })
        </script>
    @endif


    <!-- Page Title -->
    <div class="row mb-4">
        <div class="col-12 text-center">
            <h3 class="m-0 fw-bold text-dark">Laporan Packing</h3>
        </div>
    </div>
    <!-- Action Buttons + Search -->
    <div class="row g-3 mb-3">

        <!-- New -->
        <div class="col-12 col-md-3">
            <a href="{{ route('pac.add') }}" class="btn btn-primary w-100 rounded-pill py-2">
                <i class="fa fa-plus me-2"></i>New
            </a>
            <!-- Pintasan ala Sheet Excel -->
            <div class="btn-group w-100 mt-2 shadow-sm" role="group" aria-label="Sheet Switcher">
                <button type="button" class="btn btn-sm btn-outline-primary active fw-semibold" id="btnSheetGrafik"
                    onclick="switchPackingSheet('grafik')">
                    <i class="fa fa-bar-chart me-1"></i> Grafik
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="btnSheetTabel"
                    onclick="switchPackingSheet('tabel')">
                    <i class="fa fa-table me-1"></i> Tabel Laporan
                </button>
            </div>
        </div>

        <div class="col-12 col-md-3">
            <!-- Export -->
            <div class="dropdown">
                <button class="btn btn-success dropdown-toggle w-100 rounded-pill py-2" type="button" id="exportMenu"
                    data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fa fa-download me-2"></i> Export
                </button>
                <ul class="dropdown-menu" aria-labelledby="exportMenu">
                    <li>
                        <a class="dropdown-item" href="#" id="exportExcelBtn">
                            <i class="fa fa-file-excel-o text-success me-2"></i> Export to Excel
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="#" id="exportPdfBtn">
                            <i class="fa fa-file-pdf-o text-danger me-2"></i> Export to PDF
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Search -->
        <div class="col-12 col-md-3">
            <div class="d-flex w-100">
                <input type="text" id="tableSearch" class="form-control rounded-pill px-3 py-2"
                    placeholder="Cari di tabel...">
                <button class="btn btn-danger rounded-pill ms-2 px-4 py-2">
                    Search
                </button>
            </div>
        </div>

        <!-- Filter by Date -->
        <div class="col-12 col-md-3">
            <form action="{{ route('pac') }}" method="GET" id="filterForm">
                <label class="form-label small text-muted fw-bold mb-1">
                    <i class="fa fa-filter me-1"></i> Filter Tanggal
                </label>
                <div class="input-group mb-2">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="fa fa-calendar text-primary"></i>
                    </span>
                    <input type="date" name="start_date" id="start_date" class="form-control border-start-0 border-end-0"
                        value="{{ request('start_date') }}" placeholder="Dari Tanggal">
                    <span class="input-group-text bg-white border-start-0 small text-muted">Dari</span>
                </div>
                <div class="input-group mb-2">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="fa fa-calendar text-primary"></i>
                    </span>
                    <input type="date" name="end_date" id="end_date" class="form-control border-start-0 border-end-0"
                        value="{{ request('end_date') }}" placeholder="Sampai Tanggal">
                    <span class="input-group-text bg-white border-start-0 small text-muted">Sampai</span>
                </div>
                <div class="d-flex gap-1">
                    <button type="submit" class="btn btn-primary flex-fill rounded-pill py-2">
                        <i class="fa fa-search me-1"></i> Cari
                    </button>
                    @if(request('start_date') || request('end_date'))
                        <a href="{{ route('pac') }}" class="btn btn-outline-danger rounded-pill px-3 py-2" title="Reset Filter">
                            <i class="fa fa-times"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.25/jspdf.plugin.autotable.min.js"></script>


    <script>
        let currentChartMode = 'daily';

        document.getElementById("exportExcelBtn").addEventListener("click", function (e) {
            e.preventDefault();
            const params = new URLSearchParams();
            const startDate = document.getElementById("start_date")?.value;
            const endDate = document.getElementById("end_date")?.value;
            const search = document.getElementById("tableSearch")?.value?.trim();
            if (startDate) params.set("start_date", startDate);
            if (endDate) params.set("end_date", endDate);
            if (search) params.set("search", search);
            params.set("chart_mode", currentChartMode);
            params.set("chart_month", document.getElementById("chartMonthPicker")?.value || "{{ $chartMonth }}");
            params.set("chart_year", document.getElementById("chartYearPicker")?.value || "{{ $chartYear }}");
            window.location.href = "{{ route('pac.export') }}?" + params.toString();
        });
    </script>
    <script>
        document.getElementById("exportExcelBtnLegacy")?.addEventListener("click", function () {

            let originalTable = document.getElementById("dataTable");
            if (!originalTable) return;

            // Buat tabel tiruan hanya berisi baris yang tampil (lolos filter)
            let clonedTable = document.createElement("table");
            let clonedThead = originalTable.querySelector("thead").cloneNode(true);
            clonedTable.appendChild(clonedThead);

            let clonedTbody = document.createElement("tbody");
            let visibleRows = originalTable.querySelectorAll("tbody tr");
            let counter = 1;
            visibleRows.forEach(tr => {
                if (tr.style.display !== "none" && window.getComputedStyle(tr).display !== "none") {
                    let clonedTr = tr.cloneNode(true);
                    if (clonedTr.cells.length > 0) {
                        clonedTr.cells[0].innerText = counter++;
                    }
                    clonedTbody.appendChild(clonedTr);
                }
            });
            clonedTable.appendChild(clonedTbody);

            let ws = XLSX.utils.table_to_sheet(clonedTable);

            // Hapus kolom ACTION
            let range = XLSX.utils.decode_range(ws["!ref"]);
            for (let R = range.s.r; R <= range.e.r; R++) {
                let addr = XLSX.utils.encode_cell({ r: R, c: range.e.c });
                delete ws[addr];
            }
            range.e.c--;
            ws["!ref"] = XLSX.utils.encode_range(range);

            // Geser isi tabel ke bawah 2 baris
            let newData = {};
            Object.keys(ws).forEach(key => {
                if (key[0] === "!") return;

                let cell = XLSX.utils.decode_cell(key);
                let newKey = XLSX.utils.encode_cell({ r: cell.r + 2, c: cell.c });

                newData[newKey] = ws[key];
            });

            ws = newData;

            let lastCol = range.e.c;
            let lastColLetter = XLSX.utils.encode_col(lastCol);

            // HEADER 2 BARIS
            ws["A1"] = { t: "s", v: "FORM CEK LIST & LAPORAN PACKING" };
            ws["A2"] = { t: "s", v: "" };
            ws[lastColLetter + "2"] = { t: "s", v: "FM.WH.21.00" };

            ws["!ref"] = `A1:${lastColLetter}${range.e.r + 3}`;

            ws["!merges"] = [
                { s: { r: 0, c: 0 }, e: { r: 0, c: lastCol } },
                { s: { r: 1, c: 0 }, e: { r: 1, c: lastCol - 1 } }
            ];

            // STYLING BORDER & FONT
            ws["!cols"] = [];

            let totalRows = range.e.r + 3;
            let totalCols = lastCol + 1;

            for (let c = 0; c < totalCols; c++) {
                let th = originalTable.querySelectorAll("thead th")[c];
                let px = th ? th.offsetWidth : 100;
                ws["!cols"].push({ wch: Math.floor(px / 7) });
            }

            for (let R = 0; R < totalRows; R++) {
                for (let C = 0; C < totalCols; C++) {

                    let addr = XLSX.utils.encode_cell({ r: R, c: C });
                    let cell = ws[addr];
                    if (!cell) continue;

                    cell.s = {
                        font: { name: "Calibri", sz: (R === 0 ? 14 : 12), bold: (R <= 2) },
                        alignment: {
                            horizontal: "center",
                            vertical: "center"
                        },
                        border: {
                            top: { style: "thin", color: { rgb: "000000" } },
                            bottom: { style: "thin", color: { rgb: "000000" } },
                            left: { style: "thin", color: { rgb: "000000" } },
                            right: { style: "thin", color: { rgb: "000000" } }
                        }
                    };

                    if (R === 2) {
                        cell.s.fill = {
                            patternType: "solid",
                            fgColor: { rgb: "BFBFBF" }
                        };
                    }

                    if (R === 0) {
                        cell.s.alignment.horizontal = "center";
                    }
                }
            }

            let wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "Laporan Packing");

            let today = new Date().toISOString().slice(0, 10);
            let filename = `FM.21.00 FORM CEK LIST & LAPORAN PACKING - ${today}.xlsx`;

            XLSX.writeFile(wb, filename);
        });


        // ===============================
        // ===== EXPORT PDF SYSTEM =======
        // ===============================

        document.getElementById("exportPdfBtn").addEventListener("click", function () {
            const { jsPDF } = window.jspdf;

            let doc = new jsPDF('l', 'mm', 'a4');

            let today = new Date().toISOString().slice(0, 10);
            let filename = `FM.21.00 FORM CEK LIST & LAPORAN PACKING - ${today}.pdf`;

            // HEADER PDF
            doc.setFontSize(14);
            doc.text("FORM CEK LIST & LAPORAN PACKING", 148, 15, { align: "center" });

            doc.setFontSize(10);
            doc.text("FM.WH.21.00", 280, 15, { align: "right" });

            // Tabel: hanya ambil baris yang terlihat (lolos filter)
            let table = document.getElementById("dataTable");
            if (!table) return;

            let headers = [...table.querySelectorAll("thead th")].map(th => th.innerText.trim());
            headers.pop(); // hapus kolom action

            let body = [];
            let counter = 1;
            table.querySelectorAll("tbody tr").forEach(tr => {
                if (tr.style.display !== "none" && window.getComputedStyle(tr).display !== "none") {
                    let row = [...tr.querySelectorAll("td")].map(td => td.innerText.trim());
                    row.pop(); // hapus kolom action
                    if (row.length > 0) {
                        row[0] = counter++; // sesuaikan nomor urut
                    }
                    body.push(row);
                }
            });

            let tableStartY = 25;
            const chartCanvas = document.getElementById("packingBarChart");
            if (chartCanvas) {
                const chartImg = chartCanvas.toDataURL("image/png", 1.0);
                doc.addImage(chartImg, "PNG", 14, 22, 268, 80);
                tableStartY = 108;
            }

            doc.autoTable({
                head: [headers],
                body: body,
                startY: tableStartY,
                styles: {
                    fontSize: 7,
                    cellPadding: 2
                },
                headStyles: {
                    fillColor: [200, 200, 200],
                    textColor: 0,
                    halign: 'center'
                },
                theme: 'grid'
            });

            doc.save(filename);
        });

    </script>



    <style>
        th.sortable {
            cursor: pointer;
            position: relative;
            user-select: none;
            padding-right: 20px !important;
        }

        /* Icon panah */
        th.sortable::after {
            content: "↕";
            position: absolute;
            right: 5px;
            opacity: 0.3;
            transition: transform 0.3s ease, opacity 0.2s;
        }

        /* Sort ASC */
        th.sortable.asc::after {
            content: "↑";
            opacity: 1;
            transform: translateY(-2px);
        }

        /* Sort DESC */
        th.sortable.desc::after {
            content: "↓";
            opacity: 1;
            transform: translateY(2px);
        }
    </style>

    <script>
        // ========== SEARCH ==========
        document.getElementById("tableSearch").addEventListener("keyup", function () {
            let input = this.value.toLowerCase();
            let rows = document.querySelectorAll("#dataTable tbody tr");

            rows.forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(input) ? "" : "none";
            });
        });

        // ========== SORT ==========
        document.addEventListener("DOMContentLoaded", function () {
            let currentSortColumn = -1;
            let sortDirection = true;

            document.querySelectorAll("#dataTable th.sortable").forEach((header, columnIndex) => {
                header.addEventListener("click", () => {
                    sortTable(columnIndex, header);
                });
            });

            function sortTable(columnIndex, headerElement) {
                const table = document.getElementById("dataTable");
                const tbody = table.querySelector("tbody");
                const rows = Array.from(tbody.querySelectorAll("tr"));

                document.querySelectorAll("th.sortable").forEach(th => th.classList.remove("asc", "desc"));

                if (currentSortColumn === columnIndex) {
                    sortDirection = !sortDirection;
                } else {
                    sortDirection = true;
                }
                currentSortColumn = columnIndex;

                headerElement.classList.add(sortDirection ? "asc" : "desc");

                rows.sort((a, b) => {
                    let A = a.children[columnIndex].innerText.trim();
                    let B = b.children[columnIndex].innerText.trim();

                    // --- PERBAIKAN: Detect & Sort Date ---
                    let dateA = Date.parse(A);
                    let dateB = Date.parse(B);

                    if (!isNaN(dateA) && !isNaN(dateB)) {
                        return sortDirection ? dateA - dateB : dateB - dateA;
                    }

                    // Detect number
                    let numA = parseFloat(A.replace(/[^0-9.-]/g, ''));
                    let numB = parseFloat(B.replace(/[^0-9.-]/g, ''));

                    if (!isNaN(numA) && !isNaN(numB)) {
                        return sortDirection ? numA - numB : numB - numA;
                    }

                    return sortDirection ? A.localeCompare(B) : B.localeCompare(A);
                });

                rows.forEach(row => tbody.appendChild(row));
            }
        });

    </script>


    </div>
    <style>
        #dataTable thead th {
            position: sticky;
            top: 0;
            background: #fff;
            /* atau #f8f9fa agar cocok dengan bootstrap */
            z-index: 10;
        }

        /* Untuk scroll hanya di body tabel */
        .table-responsive {
            max-height: 500px;
            /* sesuaikan */
            overflow-y: auto;
        }

        .table-wrapper {
            overflow-x: hidden;
            overflow-y: auto;
        }

        #dataTable thead th {
            box-shadow: 0 2px 3px rgba(0, 0, 0, 0.1);
        }
    </style>




    <!-- SHEET 1: GRAFIK DASHBOARD -->
    <div id="sheetGrafik" class="mb-5">
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold mb-1" style="color: #1e293b;">Grafik Total Perform Packing Per Group</h5>
                        <small class="text-muted">Perbandingan Group A, Group B &amp; Group Lokal</small>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <input type="month" id="chartMonthPicker" class="form-control form-control-sm" style="width: 155px;"
                            value="{{ $chartMonth }}" onchange="reloadChartPeriod('daily')">
                        <select id="chartYearPicker" class="form-select form-select-sm" style="width: 110px; display: none;"
                            onchange="reloadChartPeriod('monthly')">
                            @foreach($availableYears as $yr)
                                <option value="{{ $yr }}" {{ (string) $chartYear === (string) $yr ? 'selected' : '' }}>{{ $yr }}
                                </option>
                            @endforeach
                        </select>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="chartSettingBtn"
                                data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                <i class="fa fa-cog me-1"></i> Setting
                            </button>
                            <div class="dropdown-menu dropdown-menu-end p-3 shadow-sm" aria-labelledby="chartSettingBtn" style="min-width: 210px;">
                                <div class="fw-bold small text-muted mb-2">Mode Grafik</div>
                                <div class="btn-group w-100 mb-3" role="group" aria-label="Mode Grafik">
                                    <button type="button" class="btn btn-sm btn-primary active" id="btnModeDaily"
                                        onclick="renderPackingChart('daily')">
                                        Per Hari
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnModeMonthly"
                                        onclick="renderPackingChart('monthly')">
                                        Per Bulan
                                    </button>
                                </div>
                                <div class="fw-bold small text-muted mb-2">Tampilkan Group</div>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="toggleGroupA" checked onchange="onGroupToggleChange()">
                                    <label class="form-check-label small" for="toggleGroupA">Group A</label>
                                </div>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="toggleGroupB" checked onchange="onGroupToggleChange()">
                                    <label class="form-check-label small" for="toggleGroupB">Group B</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="toggleGroupLokal" checked onchange="onGroupToggleChange()">
                                    <label class="form-check-label small" for="toggleGroupLokal">Group Lokal</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div style="position: relative; height: 340px; width: 100%;">
                    <canvas id="packingBarChart"></canvas>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0" style="border-radius: 12px;">
            <div class="card-body p-4">
                <div class="mb-3">
                    <h5 class="fw-bold mb-1" style="color: #1e293b;">Grafik Total Perfom Team Packing</h5>
                    <small class="text-muted" id="totalChartSubtitle">Total keseluruhan per hari</small>
                </div>
                <div style="position: relative; height: 260px; width: 100%;">
                    <canvas id="packingTotalChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- SHEET 2: TABEL LAPORAN PACKING -->
    <div id="sheetTabel" class="card shadow-sm border-0 mb-5 pb-3" style="border-radius: 12px; display: none;">
        <div class="card-body p-3">
            <!-- SCROLLBAR ATAS -->
            <div id="scrollTop" style="overflow-x: auto; overflow-y: hidden; height: 16px;">
                <div id="scrollTopInner"></div>
            </div>

            <!-- TABEL ASLI -->
            <div id="scrollBottom" style="max-height: 520px; overflow: auto; padding-bottom: 12px;">
                <table class="table table-striped" id="dataTable">
                    <thead>
                        <tr>
                            <th class="sortable">No</th>
                            <th class="sortable">Date</th>
                            <th class="sortable">Attribute</th>
                            <th class="sortable">Group</th>
                            <th class="sortable">Layout</th>
                            <th class="sortable">No Sales Order/Customer</th>
                            <th class="sortable">Kondisi Coil</th>
                            <th class="sortable">Plastik PE & VCI</th>
                            <th class="sortable">Wrapping</th>
                            <th class="sortable">Impraboard</th>
                            <th class="sortable">ID & OD</th>
                            <th class="sortable">Pallet</th>
                            <th class="sortable">Ikatan Bandazer</th>
                            <th class="sortable">Label</th>
                            <th class="sortable">Plat Inner</th>
                            <th class="sortable">Plat Outer</th>
                            <th class="sortable">Iner Protector</th>
                            <th class="sortable">Lainnya</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        @if ($data)
                            @foreach ($data as $d)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $d->date }}</td>
                                    <td>{{ $d->attribute }}</td>
                                    <td>Group {{ $d->group }}</td>
                                    <td>{{ $d->layout }}</td>
                                    <td style="text-transform: uppercase;">{{ $d->no_so }}</td>
                                    <td>{{ $d->kondisi }}</td>
                                    <td>{{ $d->plastik }}</td>
                                    <td>{{ $d->wrapping }}</td>
                                    <td>{{ $d->impraboard }}</td>
                                    <td>{{ $d->idod }}</td>
                                    <td>{{ $d->pallet }}</td>
                                    <td>{{ $d->bandazer }}</td>
                                    <td>{{ $d->label }}</td>
                                    <td>{{ $d->inner }}</td>
                                    <td>{{ $d->outer }}</td>
                                    <td>{{ $d->inerprotector }}</td>
                                    <td>{{ $d->lainnya }}</td>
                                    <td>
                                        <!-- Tombol Edit -->
                                        <button class="btn btn-warning btn-sm" data-bs-toggle="modal"
                                            data-bs-target="#editModal{{ $d->id }}">
                                            Edit
                                        </button>



                                        <!-- Tombol Delete -->
                                        <button class="btn btn-danger btn-sm" data-bs-toggle="modal"
                                            data-bs-target="#deleteModal{{ $d->id }}">
                                            Delete
                                        </button>

                                    </td>

                                </tr>
                            @endforeach



                        @endif
                    </tbody>
                </table>
            </div>

            @if ($data)

                @foreach ($data as $d)

                    <!-- Modal Edit -->
                    <div class="modal fade" id="editModal{{ $d->id }}" tabindex="-1">
                        <div class="modal-dialog modal-xl">
                            <div class="modal-content rounded-4">

                                <form method="POST" action="{{ route('pac.update', $d->id) }}">
                                    @csrf
                                    @method('PUT')

                                    <div class="modal-header bg-primary text-white rounded-top-4">
                                        <h5 class="modal-title">Edit Laporan {{ $d->id }}</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>

                                    <div class="modal-body">

                                        <div class="row g-3">

                                            <div class="col-md-4">
                                                <label class="fw-bold mb-1">Date</label>
                                                <input type="datetime-local" name="date" class="form-control rounded-pill"
                                                    value="{{ $d->date }}">
                                            </div>

                                            <div class="col-md-4">
                                                <label class="fw-bold mb-1">Attribute</label>
                                                <input type="text" name="attribute" class="form-control rounded-pill"
                                                    value="{{ $d->attribute }}">
                                            </div>

                                            <div class="col-md-4">
                                                <label class="fw-bold mb-1">Group</label>
                                                <select name="group" class="form-select rounded-pill">
                                                    <option value="A" {{ $d->group == 'A' ? 'selected' : '' }}>Group A</option>
                                                    <option value="B" {{ $d->group == 'B' ? 'selected' : '' }}>Group B</option>
                                                    <option value="Lokal" {{ $d->group == 'Lokal' ? 'selected' : '' }}>Group Lokal
                                                    </option>
                                                </select>
                                            </div>

                                            <div class="col-md-4">
                                                <label class="fw-bold mb-1">Layout</label>
                                                <input type="text" name="layout" class="form-control rounded-pill"
                                                    value="{{ $d->layout }}">
                                            </div>

                                            <div class="col-md-4">
                                                <label class="fw-bold mb-1">No SO</label>
                                                <input type="text" name="no_so" class="form-control rounded-pill"
                                                    value="{{ $d->no_so }}">
                                            </div>

                                            <div class="col-md-4">
                                                <label class="fw-bold mb-1">Kondisi</label>
                                                <select name="kondisi" class="form-select rounded-pill">
                                                    <option value="Baik" {{ $d->kondisi == 'Baik' ? 'selected' : '' }}>Baik</option>
                                                    <option value="Damage Realese QA" {{ $d->kondisi == 'Damage Realese QA' ? 'selected' : '' }}>Damage Realese QA</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="fw-bold mb-1">PE & VCI</label>
                                                <select name="plastik" class="form-select rounded-pill">
                                                    <option value="OK" {{ $d->plastik == 'OK' ? 'selected' : '' }}>OK</option>
                                                    <option value="Not OK" {{ $d->plastik == 'Not OK' ? 'selected' : '' }}>Not OK</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="fw-bold mb-1">Wrapping</label>
                                                <select name="wrapping" class="form-select rounded-pill">
                                                    <option value="Pakai" {{ $d->wrapping == 'Pakai' ? 'selected' : '' }}>Pakai</option>
                                                    <option value="Tidak Pakai" {{ $d->wrapping == 'Tidak Pakai' ? 'selected' : '' }}>
                                                        Tidak Pakai</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="fw-bold mb-1">Impraboard</label>
                                                <select name="impraboard" class="form-select rounded-pill">
                                                    <option value="Pakai" {{ $d->impraboard == 'Pakai' ? 'selected' : '' }}>Pakai</option>
                                                    <option value="Tidak Pakai" {{ $d->impraboard == 'Tidak Pakai' ? 'selected' : '' }}>
                                                        Tidak Pakai</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="fw-bold mb-1">ID & OD</label>
                                                <select name="idod" class="form-select rounded-pill">
                                                    <option value="OK" {{ $d->idod == 'OK' ? 'selected' : '' }}>OK</option>
                                                    <option value="Not OK" {{ $d->idod == 'Not OK' ? 'selected' : '' }}>Not OK</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="fw-bold mb-1">Pallet</label>
                                                <select name="pallet" class="form-select rounded-pill">
                                                    <option value="Pakai" {{ $d->pallet == 'Pakai' ? 'selected' : '' }}>Pakai</option>
                                                    <option value="Tidak Pakai" {{ $d->pallet == 'Tidak Pakai' ? 'selected' : '' }}>Tidak
                                                        Pakai</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="fw-bold mb-1">Bandazer</label>
                                                <select name="bandazer" class="form-select rounded-pill">
                                                    <option value="OK" {{ $d->bandazer == 'OK' ? 'selected' : '' }}>OK</option>
                                                    <option value="Not OK" {{ $d->bandazer == 'Not OK' ? 'selected' : '' }}>Not OK
                                                    </option>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="fw-bold mb-1">label</label>
                                                <select name="label" class="form-select rounded-pill">
                                                    <option value="Lengkap" {{ $d->label == 'Lengkap' ? 'selected' : '' }}>Lengkap
                                                    </option>
                                                    <option value="Tidak Lengkap" {{ $d->label == 'Tidak Lengkap' ? 'selected' : '' }}>
                                                        Tidak Lengkap</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="fw-bold mb-1">Plat Inner</label>
                                                <select name="inner" class="form-select rounded-pill">
                                                    <option value="Pakai" {{ $d->inner == 'Pakai' ? 'selected' : '' }}>Pakai</option>
                                                    <option value="Tidak Pakai" {{ $d->inner == 'Tidak Pakai' ? 'selected' : '' }}>Tidak
                                                        Pakai</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="fw-bold mb-1">Plat Outer</label>
                                                <select name="outer" class="form-select rounded-pill">
                                                    <option value="Pakai" {{ $d->outer == 'Pakai' ? 'selected' : '' }}>Pakai</option>
                                                    <option value="Tidak Pakai" {{ $d->outer == 'Tidak Pakai' ? 'selected' : '' }}>Tidak
                                                        Pakai</option>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="fw-bold mb-1">Inner Protector</label>
                                                <select name="inerprotector" class="form-select rounded-pill px-3 py-2" required>
                                                    <option value="" disabled {{ empty($d->inerprotector) ? 'selected' : '' }}>
                                                        Pilih Kondisi
                                                    </option>
                                                    <option value="Tidak Pakai" {{ $d->inerprotector == 'Tidak Pakai' ? 'selected' : '' }}>
                                                        Tidak Pakai
                                                    </option>
                                                    <option value="Steel Ring" {{ $d->inerprotector == 'Steel Ring' ? 'selected' : '' }}>
                                                        Steel Ring
                                                    </option>
                                                    <option value="Duplek" {{ $d->inerprotector == 'Duplek' ? 'selected' : '' }}>
                                                        Duplek
                                                    </option>
                                                    <option value="Steel Sleeve" {{ $d->inerprotector == 'Steel Sleeve' ? 'selected' : '' }}>
                                                        Steel Sleeve
                                                    </option>
                                                </select>
                                            </div>


                                            <div class="col-md-12">
                                                <label class="fw-bold mb-1">Lainnya</label>
                                                <textarea name="lainnya" class="form-control rounded-4 px-3 py-2"
                                                    rows="4">{{ $d->lainnya }}</textarea>
                                            </div>



                                        </div>

                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary rounded-pill"
                                            data-bs-dismiss="modal">Close</button>
                                        <button type="submit" class="btn btn-primary rounded-pill px-4">Update</button>
                                    </div>

                                </form>

                            </div>
                        </div>
                    </div>

                @endforeach

                @foreach ($data as $d)

                    <!-- Modal Delete -->
                    <div class="modal fade" id="deleteModal{{ $d->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">

                                <form method="POST" action="{{ route('pac.delete', $d->id) }}">
                                    @csrf
                                    @method('DELETE')

                                    <div class="modal-header bg-danger text-white">
                                        <h5 class="modal-title">Confirm Delete</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>

                                    <div class="modal-body">
                                        <p class="fw-bold">Yakin ingin menghapus data ini?</p>
                                        <p class="text-muted">No SO: {{ $d->no_so }} | Attribute: {{ $d->attribute }}</p>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-danger">Delete</button>
                                    </div>

                                </form>

                            </div>
                        </div>
                    </div>
                @endforeach

            @else
            @endif
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        const chartDataDaily = @json($chartDaily);
        const chartDataMonthly = @json($chartMonthly);
        let packingChartInstance = null;
        let packingTotalChartInstance = null;

        function reloadChartPeriod(mode) {
            const url = new URL(window.location.href);
            url.searchParams.set('chart_mode', mode);
            const monthVal = document.getElementById('chartMonthPicker')?.value;
            const yearVal = document.getElementById('chartYearPicker')?.value;
            if (monthVal) url.searchParams.set('chart_month', monthVal);
            if (yearVal) url.searchParams.set('chart_year', yearVal);
            window.location.href = url.toString();
        }

        function switchPackingSheet(sheet) {
            sessionStorage.setItem('activePackingSheet', sheet);
            const sheetGrafik = document.getElementById('sheetGrafik');
            const sheetTabel = document.getElementById('sheetTabel');
            const btnGrafik = document.getElementById('btnSheetGrafik');
            const btnTabel = document.getElementById('btnSheetTabel');

            if (sheet === 'grafik') {
                sheetGrafik.style.display = 'block';
                sheetTabel.style.display = 'none';
                btnGrafik.classList.add('active');
                btnTabel.classList.remove('active');
            } else {
                sheetGrafik.style.display = 'none';
                sheetTabel.style.display = 'block';
                btnTabel.classList.add('active');
                btnGrafik.classList.remove('active');
                if (typeof syncWidth === 'function') {
                    setTimeout(syncWidth, 50);
                }
            }
        }

        function getActiveGroups() {
        return {
            A: document.getElementById('toggleGroupA')?.checked ?? true,
            B: document.getElementById('toggleGroupB')?.checked ?? true,
            Lokal: document.getElementById('toggleGroupLokal')?.checked ?? true,
        };
    }

    function onGroupToggleChange() {
        localStorage.setItem('packingChartGroups', JSON.stringify(getActiveGroups()));
        renderPackingChart(currentChartMode);
    }

    function renderPackingChart(mode) {
            currentChartMode = mode;
            const btnDaily = document.getElementById('btnModeDaily');
            const btnMonthly = document.getElementById('btnModeMonthly');
            const monthPicker = document.getElementById('chartMonthPicker');
            const yearPicker = document.getElementById('chartYearPicker');
            const totalSubtitle = document.getElementById('totalChartSubtitle');

            if (mode === 'daily') {
                btnDaily.className = 'btn btn-sm btn-primary active';
                btnMonthly.className = 'btn btn-sm btn-outline-primary';
                if (monthPicker) monthPicker.style.display = 'block';
                if (yearPicker) yearPicker.style.display = 'none';
                if (totalSubtitle) totalSubtitle.textContent = 'Total keseluruhan per hari';
            } else {
                btnMonthly.className = 'btn btn-sm btn-primary active';
                btnDaily.className = 'btn btn-sm btn-outline-primary';
                if (monthPicker) monthPicker.style.display = 'none';
                if (yearPicker) yearPicker.style.display = 'block';
                if (totalSubtitle) totalSubtitle.textContent = 'Total keseluruhan per bulan';
            }

            const source = mode === 'monthly' ? chartDataMonthly : chartDataDaily;
            const active = getActiveGroups();
            const labels = source.labels || [];

            const datasets = [];
            if (active.A) {
                datasets.push({ label: 'Group A', data: source.A || [], backgroundColor: '#135b9f', borderRadius: 4 });
            }
            if (active.B) {
                datasets.push({ label: 'Group B', data: source.B || [], backgroundColor: '#0ea5e9', borderRadius: 4 });
            }
            if (active.Lokal) {
                datasets.push({ label: 'Group Lokal', data: source.Lokal || [], backgroundColor: '#10b981', borderRadius: 4 });
            }

            const filteredTotals = labels.map((_, idx) => {
                let sum = 0;
                if (active.A) sum += Number((source.A || [])[idx] || 0);
                if (active.B) sum += Number((source.B || [])[idx] || 0);
                if (active.Lokal) sum += Number((source.Lokal || [])[idx] || 0);
                return sum;
            });

            const ctx = document.getElementById('packingBarChart').getContext('2d');
            const ctxTotal = document.getElementById('packingTotalChart').getContext('2d');

            if (packingChartInstance) packingChartInstance.destroy();
            if (packingTotalChartInstance) packingTotalChartInstance.destroy();

            const barValueLabelPlugin = {
                id: 'barValueLabelPlugin',
                afterDatasetsDraw(chart, args, pluginOptions) {
                    const { ctx: chartCtx } = chart;
                    const fontSize = (pluginOptions && pluginOptions.fontSize) || 10;
                    chartCtx.save();
                    chartCtx.font = `600 ${fontSize}px sans-serif`;
                    chartCtx.fillStyle = '#1e293b';
                    chartCtx.textAlign = 'center';
                    chartCtx.textBaseline = 'bottom';

                    chart.data.datasets.forEach((dataset, datasetIndex) => {
                        const meta = chart.getDatasetMeta(datasetIndex);
                        if (meta.hidden) return;
                        meta.data.forEach((bar, index) => {
                            const value = Number(dataset.data[index] || 0);
                            if (value <= 0) return;
                            chartCtx.fillText(value, bar.x, bar.y - 3);
                        });
                    });

                    chartCtx.restore();
                }
            };

            packingChartInstance = new Chart(ctx, {
                type: 'bar',
                data: { labels, datasets },
                plugins: [barValueLabelPlugin],
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top' },
                        barValueLabelPlugin: { fontSize: 9 }
                    },
                    scales: { y: { beginAtZero: true, grace: '12%', ticks: { precision: 0 } } }
                }
            });

            packingTotalChartInstance = new Chart(ctxTotal, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Total Attribute',
                            data: filteredTotals,
                            backgroundColor: '#f59e0b',
                            borderRadius: 4
                        }
                    ]
                },
                plugins: [barValueLabelPlugin],
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top' },
                        barValueLabelPlugin: { fontSize: 10 }
                    },
                    scales: { y: { beginAtZero: true, grace: '12%', ticks: { precision: 0 } } }
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            try {
                const savedGroups = JSON.parse(localStorage.getItem('packingChartGroups'));
                if (savedGroups) {
                    if (typeof savedGroups.A === 'boolean') document.getElementById('toggleGroupA').checked = savedGroups.A;
                    if (typeof savedGroups.B === 'boolean') document.getElementById('toggleGroupB').checked = savedGroups.B;
                    if (typeof savedGroups.Lokal === 'boolean') document.getElementById('toggleGroupLokal').checked = savedGroups.Lokal;
                }
            } catch (e) {}

            renderPackingChart("{{ $chartMode ?? 'daily' }}");

            const savedSheet = sessionStorage.getItem('activePackingSheet');
            if (savedSheet === 'tabel' || savedSheet === 'grafik') {
                switchPackingSheet(savedSheet);
            }

            const filterForm = document.getElementById('filterForm');
            if (filterForm) {
                filterForm.addEventListener('submit', function () {
                    sessionStorage.setItem('activePackingSheet', 'tabel');
                });
            }
        });
    </script>

    <script>
        const scrollTop = document.getElementById("scrollTop");
        const scrollTopInner = document.getElementById("scrollTopInner");
        const scrollBottom = document.getElementById("scrollBottom");

        function syncWidth() {
            scrollTopInner.style.width = scrollBottom.scrollWidth + "px";
        }

        window.addEventListener("load", syncWidth);
        window.addEventListener("resize", syncWidth);

        scrollTop.addEventListener("scroll", () => {
            scrollBottom.scrollLeft = scrollTop.scrollLeft;
        });

        scrollBottom.addEventListener("scroll", () => {
            scrollTop.scrollLeft = scrollBottom.scrollLeft;
        });
    </script>

    {{-- </div> --}}
@endsection