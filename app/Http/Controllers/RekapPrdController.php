<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class RekapPrdController extends Controller
{
    public function index(Request $request)
    {
        // [TAG: FILTER AWAL] Mengambil filter dari URL, secara default menampilkan grafik 'harian'
        $filter = $request->query('filter', 'harian'); 
        
        $latest = \App\Models\RekapPrd::orderBy('tanggal', 'desc')->first();
        $defaultMonth = $latest ? date('Y-m', strtotime($latest->tanggal)) : date('Y-m');
        $filter_month = $request->query('filter_month', $defaultMonth);
        $filter_year = $request->query('filter_year', date('Y'));
        
        if ($filter == 'bulanan') {
            // [TAG: QUERY BULANAN] Mengelompokkan semua data menjadi per Bulan
            $data = \App\Models\RekapPrd::selectRaw('
                DATE_FORMAT(tanggal, "%Y-%m") as periode, 
                SUM(hasil_prd) as hasil_prd,
                SUM(pengeluaran_tml) as pengeluaran_tml,
                SUM(total_pengeluaran) as total_pengeluaran
            ')
            ->groupBy('periode')
            ->orderBy('periode', 'desc')
            ->get();

            foreach ($data as $item) {
                $latestItem = \App\Models\RekapPrd::whereRaw('DATE_FORMAT(tanggal, "%Y-%m") = ?', [$item->periode])->orderBy('tanggal', 'desc')->first();
                $item->sisa_stock = $latestItem ? $latestItem->sisa_stock : 0;
            }
        } elseif ($filter == 'tahunan') {
            // [TAG: QUERY TAHUNAN] Mengelompokkan semua data ke total Per Tahun
            $data = \App\Models\RekapPrd::selectRaw('
                YEAR(tanggal) as periode, 
                SUM(hasil_prd) as hasil_prd,
                SUM(pengeluaran_tml) as pengeluaran_tml,
                SUM(total_pengeluaran) as total_pengeluaran
            ')
            ->groupBy('periode')
            ->orderBy('periode', 'desc')
            ->get();

            foreach ($data as $item) {
                $latestItem = \App\Models\RekapPrd::whereYear('tanggal', $item->periode)->orderBy('tanggal', 'desc')->first();
                $item->sisa_stock = $latestItem ? $latestItem->sisa_stock : 0;
            }
        } else {
            // [TAG: QUERY HARIAN] Mengambil data harian per bulan yang dipilih
            $year = substr($filter_month, 0, 4);
            $month = substr($filter_month, 5, 2);
            $data = \App\Models\RekapPrd::whereYear('tanggal', $year)
                                        ->whereMonth('tanggal', $month)
                                        ->orderBy('tanggal', 'asc')
                                        ->get();
        }

        $year = substr($filter_month, 0, 4);

        return view('rekap_prd.dashboard.index', compact('data', 'latest', 'year', 'filter', 'filter_month', 'filter_year'));
    }

    public function input(Request $request)
    {
        $latestInput = \App\Models\RekapPrd::orderBy('tanggal', 'desc')->first();
        
        // Akumulasi 1 bulan terakhir berdasarkan bulan dari latest input
        $akumulasiBulanIni = null;
        if ($latestInput) {
            $month = date('m', strtotime($latestInput->tanggal));
            $year = date('Y', strtotime($latestInput->tanggal));
            
            $akumulasiBulanIni = \App\Models\RekapPrd::whereYear('tanggal', $year)
                                                    ->whereMonth('tanggal', $month)
                                                    ->selectRaw('SUM(hasil_prd) as total_prd, SUM(total_pengeluaran) as total_pengeluaran, SUM(pengeluaran_tml) as pengeluaran_tml')
                                                    ->first();
        }

        return view('rekap_prd.dashboard.input', compact('latestInput', 'akumulasiBulanIni'));
    }

    public function data(Request $request)
    {
        // [TAG: FILTER SPESIFIK] Mengambil nilai filter dan inputan spesifik tanggal dari halaman
        $filter = $request->query('filter', 'bulanan'); 
        $filter_date = $request->query('filter_date', date('Y-m-d'));
        $filter_month = $request->query('filter_month', date('Y-m'));
        $filter_year = $request->query('filter_year', date('Y'));
        
        if ($filter == 'harian') {
            $data = \App\Models\RekapPrd::whereDate('tanggal', $filter_date)->orderBy('tanggal', 'asc')->get();
        } elseif ($filter == 'bulanan') {
            $year = substr($filter_month, 0, 4);
            $month = substr($filter_month, 5, 2);
            $data = \App\Models\RekapPrd::whereYear('tanggal', $year)
                                        ->whereMonth('tanggal', $month)
                                        ->orderBy('tanggal', 'asc')
                                        ->get();
        } elseif ($filter == 'tahunan') {
            $data = \App\Models\RekapPrd::selectRaw('
                MONTH(tanggal) as periode, 
                SUM(hasil_prd) as hasil_prd,
                SUM(pengeluaran_tml) as pengeluaran_tml,
                SUM(total_pengeluaran) as total_pengeluaran
            ')
            ->whereYear('tanggal', $filter_year)
            ->groupBy('periode')
            ->orderBy('periode', 'asc')
            ->get();

            foreach ($data as $item) {
                $latest = \App\Models\RekapPrd::whereYear('tanggal', $filter_year)
                                              ->whereMonth('tanggal', $item->periode)
                                              ->orderBy('tanggal', 'desc')
                                              ->first();
                $item->sisa_stock = $latest ? $latest->sisa_stock : 0;
            }
        } else {
            $data = \App\Models\RekapPrd::orderBy('tanggal', 'desc')->get();
        }

        return view('rekap_prd.dashboard.data', compact('data', 'filter', 'filter_date', 'filter_month', 'filter_year'));
    }

    public function store(Request $request)
    {
        $mode = $request->input('mode_input', 'harian');
        return $this->storeByExcelDate($request, $mode);
    }

    private function storeByExcelDate(Request $request, string $mode)
    {
        // [TAG: VALIDASI] Memastikan file PRD dan TML diunggah dengan format benar (tanpa input tanggal manual)
        $request->validate([
            'file_prd' => 'required|mimes:xlsx,xls,csv',
            'file_tml' => 'required|mimes:xlsx,xls,csv',
        ]);

        // [TAG: GROUPING PER TANGGAL] Membaca kedua file Excel (mendukung header multi-baris) dan mengelompokkan nilai per tanggal
        $prdRows = \PhpOffice\PhpSpreadsheet\IOFactory::load($request->file('file_prd')->getRealPath())
            ->getActiveSheet()->toArray(null, true, false, false);
        $tmlRows = \PhpOffice\PhpSpreadsheet\IOFactory::load($request->file('file_tml')->getRealPath())
            ->getActiveSheet()->toArray(null, true, false, false);

        $prdResult = $this->parseSheetByDate($prdRows, 'prd');
        if ($prdResult['error']) {
            return redirect()->back()->with('error', $prdResult['error']);
        }

        $tmlResult = $this->parseSheetByDate($tmlRows, 'tml');
        if ($tmlResult['error']) {
            return redirect()->back()->with('error', $tmlResult['error']);
        }

        $prdByDate = $prdResult['data'];
        $tmlByDate = $tmlResult['data'];

        $allDates = array_unique(array_merge(array_keys($prdByDate), array_keys($tmlByDate)));
        sort($allDates);

        if (empty($allDates)) {
            return redirect()->back()->with('error', 'Kolom tanggal tidak ditemukan atau tidak ada data tanggal valid di file Excel!');
        }

        // [TAG: SIMPAN & REKALKULASI] Simpan semua tanggal secara berurutan dan rekalkulasi sisa stock
        $minDate = $allDates[0];
        $previousData = \App\Models\RekapPrd::where('tanggal', '<', $minDate)
                                            ->orderBy('tanggal', 'desc')
                                            ->first();
        $currentSisaStock = $previousData ? $previousData->sisa_stock : 0;

        foreach ($allDates as $tgl) {
            $totalPrd = $prdByDate[$tgl] ?? 0;
            $totalTml = $tmlByDate[$tgl] ?? 0;

            \App\Models\RekapPrd::updateOrCreate(
                ['tanggal' => $tgl],
                [
                    'hasil_prd' => $totalPrd,
                    'pengeluaran_tml' => $totalTml,
                    'total_pengeluaran' => $totalTml,
                    'sisa_stock' => 0,
                ]
            );
        }

        // Rekalkulasi seluruh record mulai dari $minDate agar sisa_stock berantai tetap akurat
        $recordsToRecalculate = \App\Models\RekapPrd::where('tanggal', '>=', $minDate)
                                                      ->orderBy('tanggal', 'asc')
                                                      ->get();
        foreach ($recordsToRecalculate as $record) {
            $currentSisaStock = $currentSisaStock + $record->hasil_prd - $record->total_pengeluaran;
            $record->update(['sisa_stock' => $currentSisaStock]);
        }

        $msg = $mode === 'bulanan'
            ? 'Data rekap 1 bulan berhasil dihitung dan disimpan (' . count($allDates) . ' hari diproses)!'
            : 'Data rekap harian berhasil dihitung dan disimpan (' . count($allDates) . ' hari diproses)!';

        return redirect()->back()->with('success', $msg);
    }

    private function parseSheetByDate(array $rows, string $type): array
    {
        // [TAG: DETEKSI HEADER MULTI-BARIS] Scan maksimal 10 baris pertama untuk menemukan kolom tanggal & nilai
        $maxScan      = min(10, count($rows));
        $dateCol      = null;
        $valCol       = null;
        $headerRowIdx = 0;

        $exactDateKeys = [
            'coil_cut_time', 'tanggal', 'tgl', 'date', 'posting_date', 'movement_date',
            'document_date', 'transaction_date', 'delivery_date', 'shipment_date',
            'issue_date', 'gi_date', 'doc_date', 'post_date', 'tgl_keluar',
            'tanggal_keluar', 'tgl_kirim', 'tanggal_kirim', 'tgl_sj', 'tgl_do', 'created_at',
        ];

        // 1. Cari kolom tanggal (prioritas: coil_cut_time -> exactDateKeys -> regex)
        for ($r = 0; $r < $maxScan && $dateCol === null; $r++) {
            foreach ($rows[$r] as $c => $cell) {
                $norm = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '_', trim((string) $cell))), '_');
                if ($norm === 'coil_cut_time' || str_contains($norm, 'coil_cut_time')) {
                    $dateCol      = $c;
                    $headerRowIdx = $r;
                    break;
                }
            }
        }
        for ($r = 0; $r < $maxScan && $dateCol === null; $r++) {
            foreach ($rows[$r] as $c => $cell) {
                $norm = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '_', trim((string) $cell))), '_');
                if (in_array($norm, $exactDateKeys, true)) {
                    $dateCol      = $c;
                    $headerRowIdx = $r;
                    break;
                }
            }
        }
        for ($r = 0; $r < $maxScan && $dateCol === null; $r++) {
            foreach ($rows[$r] as $c => $cell) {
                $norm = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '_', trim((string) $cell))), '_');
                if ($norm !== '' && preg_match('/(cut_time|date|tgl|tanggal|waktu)/i', $norm)) {
                    $dateCol      = $c;
                    $headerRowIdx = $r;
                    break;
                }
            }
        }

        // 2. Cari kolom nilai (PRD: utamakan baris yang sama dengan dateCol agar ambil Output Data -> Weight)
        $valKeys = $type === 'prd'
            ? ['weight', 'movement_quantity', 'movement_qty', 'qty']
            : ['movement_qty', 'movement_quantity', 'qty', 'weight'];

        if ($dateCol !== null && $type === 'prd') {
            foreach ($rows[$headerRowIdx] as $c => $cell) {
                $norm = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '_', trim((string) $cell))), '_');
                if (in_array($norm, $valKeys, true)) {
                    $valCol = $c;
                    break;
                }
            }
        }

        for ($r = 0; $r < $maxScan && $valCol === null; $r++) {
            foreach ($rows[$r] as $c => $cell) {
                $norm = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '_', trim((string) $cell))), '_');
                if (in_array($norm, $valKeys, true)) {
                    $valCol = $c;
                    if ($r > $headerRowIdx) {
                        $headerRowIdx = $r;
                    }
                    break;
                }
            }
        }

        if ($dateCol === null || $valCol === null) {
            return ['data' => [], 'error' => 'Kolom tanggal/nilai di File ' . strtoupper($type) . ' tidak ditemukan!'];
        }

        $byDate = [];
        $totalRows = count($rows);
        for ($r = $headerRowIdx + 1; $r < $totalRows; $r++) {
            $tgl = $this->parseDateValue($rows[$r][$dateCol] ?? null);
            if (!$tgl) {
                continue;
            }
            $rawVal = $rows[$r][$valCol] ?? 0;
            if (is_string($rawVal)) {
                $rawVal = str_replace(',', '', trim($rawVal));
            }
            $qty = (int) round((float) $rawVal);
            $byDate[$tgl] = ($byDate[$tgl] ?? 0) + $qty;
        }

        if (empty($byDate)) {
            return ['data' => [], 'error' => 'Tidak ada baris tanggal valid di File ' . strtoupper($type) . '!'];
        }

        return ['data' => $byDate, 'error' => null];
    }

    private function parseDateValue($rawDate): ?string
    {
        // [TAG: PARSING TANGGAL EXCEL] Mendukung serial Excel, d/m/Y H:i:s, dan string tanggal
        if ($rawDate === null || $rawDate === '') {
            return null;
        }

        try {
            if (is_numeric($rawDate)) {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($rawDate)->format('Y-m-d');
            }
            $rawStr = trim((string) $rawDate);
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}\s+\d{1,2}:\d{2}(:\d{2})?$/', $rawStr)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', explode(' ', $rawStr)[0])->format('Y-m-d');
            }
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{2}\s+\d{1,2}:\d{2}(:\d{2})?$/', $rawStr)) {
                return \Carbon\Carbon::createFromFormat('d/m/y', explode(' ', $rawStr)[0])->format('Y-m-d');
            }
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $rawStr)) {
                return \Carbon\Carbon::createFromFormat('d/m/Y', $rawStr)->format('Y-m-d');
            }
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{2}$/', $rawStr)) {
                return \Carbon\Carbon::createFromFormat('d/m/y', $rawStr)->format('Y-m-d');
            }
            return \Carbon\Carbon::parse($rawStr)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    public function exportExcel(Request $request)
    {
        $filter = $request->input('filter', 'harian');
        $filter_date = $request->input('filter_date', date('Y-m-d'));
        $filter_month = $request->input('filter_month', date('Y-m'));
        $filter_year = $request->input('filter_year', date('Y'));
        
        $chartImage = $request->input('chart_image');
        
        if ($filter == 'harian') {
            $data = \App\Models\RekapPrd::whereDate('tanggal', $filter_date)->orderBy('tanggal', 'asc')->get();
            $exportName = 'Harian_' . $filter_date;
        } elseif ($filter == 'bulanan') {
            $year = substr($filter_month, 0, 4);
            $month = substr($filter_month, 5, 2);
            $data = \App\Models\RekapPrd::whereYear('tanggal', $year)
                                        ->whereMonth('tanggal', $month)
                                        ->orderBy('tanggal', 'asc')
                                        ->get();
            $exportName = 'Bulanan_' . $filter_month;
        } elseif ($filter == 'tahunan') {
            $data = \App\Models\RekapPrd::selectRaw('
                MONTH(tanggal) as periode, 
                SUM(hasil_prd) as hasil_prd,
                SUM(pengeluaran_tml) as pengeluaran_tml,
                SUM(total_pengeluaran) as total_pengeluaran
            ')
            ->whereYear('tanggal', $filter_year)
            ->groupBy('periode')
            ->orderBy('periode', 'asc')
            ->get();
            
            foreach ($data as $item) {
                $latest = \App\Models\RekapPrd::whereYear('tanggal', $filter_year)
                                              ->whereMonth('tanggal', $item->periode)
                                              ->orderBy('tanggal', 'desc')
                                              ->first();
                $item->sisa_stock = $latest ? $latest->sisa_stock : 0;
            }
            $exportName = 'Tahunan_' . $filter_year;
        } else {
            $data = \App\Models\RekapPrd::orderBy('tanggal', 'asc')->get();
            $exportName = 'Semua';
        }

        // Decode Base64 Image
        $imagePath = null;
        if ($chartImage) {
            $imageParts = explode(";base64,", $chartImage);
            if (count($imageParts) == 2) {
                $imageBase64 = base64_decode($imageParts[1]);
                $fileName = 'chart_rekap_' . time() . '.png';
                $imagePath = storage_path('app/public/' . $fileName);
                
                // Pastikan direktori public ada
                if(!file_exists(storage_path('app/public'))) {
                    mkdir(storage_path('app/public'), 0777, true);
                }
                file_put_contents($imagePath, $imageBase64);
            }
        }

        $fileName = 'Rekap_PRD_' . $exportName . '_' . date('YmdHis') . '.xlsx';
        
        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\RekapPrdExport($data, $filter, $imagePath), $fileName);
    }

    public function destroy($id)
    {
        $rekap = \App\Models\RekapPrd::findOrFail($id);
        $tanggal = $rekap->tanggal;
        $rekap->delete();

        // [TAG: REKALKULASI SETELAH HAPUS] Menghitung ulang sisa stock hari-hari setelahnya
        $subsequentData = \App\Models\RekapPrd::where('tanggal', '>', $tanggal)
                                              ->orderBy('tanggal', 'asc')
                                              ->get();
        
        // Ambil sisa stock hari sebelum yang dihapus
        $previousData = \App\Models\RekapPrd::where('tanggal', '<', $tanggal)
                                            ->orderBy('tanggal', 'desc')
                                            ->first();
        $currentSisaStock = $previousData ? $previousData->sisa_stock : 0;
        
        foreach ($subsequentData as $data) {
            $currentSisaStock = $currentSisaStock + $data->hasil_prd - $data->total_pengeluaran;
            $data->update(['sisa_stock' => $currentSisaStock]);
        }

        return redirect()->back()->with('success', 'Data berhasil dihapus dan Sisa Stock telah disesuaikan kembali!');
    }
}
