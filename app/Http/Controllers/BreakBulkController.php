<?php

namespace App\Http\Controllers;

use App\Exports\BreakBulkDataExport;
use App\Exports\BreakBulkScanExport;
use App\Exports\BreakBulkTemplateExport;
use App\Imports\BreakBulkImport;
use App\Models\BreakBulk;
use App\Models\BreakBulkMaster;
use App\Models\BreakBulkScan;
use App\Models\BreakBulkTittle;
use App\Models\BreakBulkTrailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class BreakBulkController extends Controller
{
    private function getActiveTittleId(): ?int
    {
        $id = session('break_bulk_tittle_id');
        return $id ? (int) $id : null;
    }

    // [TAG: HALAMAN WELCOME] Pilih Tittle Break Bulk, Pencarian Umum & Akses Master Data
    public function welcome(Request $request)
    {
        $this->ensureInitialMasterData();

        $tittles = BreakBulkTittle::orderBy('id', 'desc')->get();
        $tittleMap = $tittles->pluck('tittle', 'id');

        $tittleStats = $tittles->map(function ($item) {
            return (object) [
                'id'           => $item->id,
                'tittle'       => $item->tittle,
                'total_data'   => BreakBulk::where('tittle_id', $item->id)->count(),
                'total_scans'  => BreakBulkScan::where('tittle_id', $item->id)->count(),
                'total_weight' => BreakBulkScan::where('tittle_id', $item->id)->sum('weight'),
            ];
        });

        $searchQuery = trim((string) $request->query('q', ''));
        $searchResults = collect();

        if ($searchQuery !== '') {
            $matchingTittleIds = BreakBulkTittle::where('tittle', 'like', "%{$searchQuery}%")->pluck('id');

            $scanResults = BreakBulkScan::where(function ($q) use ($searchQuery, $matchingTittleIds) {
                    $q->where('atribut', 'like', "%{$searchQuery}%")
                      ->orWhere('trailer', 'like', "%{$searchQuery}%")
                      ->orWhere('product', 'like', "%{$searchQuery}%")
                      ->orWhere('no_so', 'like', "%{$searchQuery}%")
                      ->orWhereIn('tittle_id', $matchingTittleIds);
                })
                ->orderBy('id', 'desc')
                ->limit(50)
                ->get()
                ->map(function ($item) use ($tittleMap) {
                    return (object) [
                        'sumber'    => 'Scan',
                        'tittle_id' => $item->tittle_id,
                        'tittle'    => $tittleMap[$item->tittle_id] ?? '-',
                        'atribut'   => $item->atribut,
                        'trailer'   => $item->trailer,
                        'product'   => $item->product,
                        'weight'    => $item->weight,
                        'no_so'     => $item->no_so,
                    ];
                });

            $dataResults = BreakBulk::where(function ($q) use ($searchQuery, $matchingTittleIds) {
                    $q->where('atribut', 'like', "%{$searchQuery}%")
                      ->orWhere('product', 'like', "%{$searchQuery}%")
                      ->orWhere('no_so', 'like', "%{$searchQuery}%")
                      ->orWhereIn('tittle_id', $matchingTittleIds);
                })
                ->orderBy('id', 'desc')
                ->limit(50)
                ->get()
                ->map(function ($item) use ($tittleMap) {
                    return (object) [
                        'sumber'    => 'Data Import',
                        'tittle_id' => $item->tittle_id,
                        'tittle'    => $tittleMap[$item->tittle_id] ?? '-',
                        'atribut'   => $item->atribut,
                        'trailer'   => '-',
                        'product'   => $item->product,
                        'weight'    => $item->weight,
                        'no_so'     => $item->no_so,
                    ];
                });

            $searchResults = $scanResults->merge($dataResults);
        }

        return view('break_bulk.welcome.index', compact('tittleStats', 'searchQuery', 'searchResults'));
    }

    // [TAG: PILIH TITTLE] Simpan tittle_id ke session lalu masuk ke dashboard
    public function selectTittle(Request $request)
    {
        if ($request->filled('tittle_id')) {
            $tittleRecord = BreakBulkTittle::findOrFail($request->tittle_id);
        } else {
            $request->validate([
                'tittle' => 'required|string|max:150',
            ]);
            $tittleRecord = BreakBulkTittle::firstOrCreate(
                ['tittle' => trim($request->tittle)],
                ['created_by' => Auth::check() ? Auth::user()->name : 'Operator']
            );
        }

        session([
            'break_bulk_tittle_id' => $tittleRecord->id,
            'break_bulk_tittle'    => $tittleRecord->tittle,
        ]);

        return redirect()->route('break-bulk.dashboard');
    }

    // [TAG: EDIT TITTLE] Ubah nama Tittle
    public function updateTittle(Request $request, $id)
    {
        $tittleRecord = BreakBulkTittle::findOrFail($id);

        $request->validate([
            'tittle' => 'required|string|max:150|unique:break_bulk_tittles,tittle,' . $tittleRecord->id,
        ]);

        $newTittle = trim($request->tittle);
        $tittleRecord->update(['tittle' => $newTittle]);

        if ((int) session('break_bulk_tittle_id') === (int) $tittleRecord->id) {
            session(['break_bulk_tittle' => $newTittle]);
        }

        return redirect()->route('break-bulk.index')->with('success', "Tittle berhasil diubah menjadi \"{$newTittle}\".");
    }

    // [TAG: HALAMAN UTAMA] Setting Break Bulk (Form Pemindaian & Tabel Scan)
    public function index(Request $request)
    {
        $tittle = $this->getActiveTittleId();
        if (!$tittle) {
            return redirect()->route('break-bulk.index');
        }

        $this->ensureInitialMasterData();

        // Query relasi JOIN atribut agar weight & product selalu tersinkron dinamis
        $scans = BreakBulkScan::leftJoin('break_bulks', function ($join) use ($tittle) {
                $join->on('break_bulk_scans.atribut', '=', 'break_bulks.atribut')
                     ->where('break_bulks.tittle_id', '=', $tittle);
            })
            ->where('break_bulk_scans.tittle_id', $tittle)
            ->select(
                'break_bulk_scans.id',
                'break_bulk_scans.atribut',
                'break_bulk_scans.trailer',
                DB::raw('COALESCE(NULLIF(break_bulks.weight, 0), break_bulk_scans.weight, 0) as weight'),
                DB::raw('COALESCE(NULLIF(break_bulks.product, "-"), NULLIF(break_bulk_scans.product, "-"), "Menunggu Import") as product'),
                DB::raw('COALESCE(break_bulk_scans.no_so, break_bulks.no_so) as no_so'),
                'break_bulk_scans.grouping',
                'break_bulk_scans.pod',
                'break_bulk_scans.lokasi',
                'break_bulk_scans.scanned_by',
                'break_bulk_scans.scanned_at',
                'break_bulk_scans.created_at',
                'break_bulks.id as master_id',
                'break_bulks.status as master_status'
            )
            ->orderBy('break_bulk_scans.id', 'desc')
            ->get();

        $groupingOptions  = BreakBulkMaster::where('kategori', 'grouping')->pluck('nama');
        $podOptions       = BreakBulkMaster::where('kategori', 'pod')->pluck('nama');
        $lokasiOptions    = BreakBulkMaster::where('kategori', 'lokasi')->pluck('nama');
        $kapasitasOptions = BreakBulkMaster::where('kategori', 'kapasitas')
            ->orderByRaw('CAST(nama AS DECIMAL(8,2)) ASC')
            ->pluck('nama');

        $totalScans = $scans->count();
        $totalWeightScanned = $scans->sum('weight');
        $tittleName = session('break_bulk_tittle') ?: optional(BreakBulkTittle::find($tittle))->tittle;

        return view('break_bulk.dashboard.index', compact(
            'scans',
            'groupingOptions',
            'podOptions',
            'lokasiOptions',
            'kapasitasOptions',
            'totalScans',
            'totalWeightScanned',
            'tittleName'
        ));
    }

    // [TAG: REDIRECT SCAN LAMA] Arahkan route scan lama ke index Setting Break Bulk
    public function scan(Request $request)
    {
        return redirect()->route('break-bulk.dashboard');
    }

    // [TAG: AJAX CEK ATRIBUT] Cek dan Ambil Data Otomatis dari Tabel Tambah Data
    public function cekAtribut($atribut)
    {
        $tittle = $this->getActiveTittleId();
        $cleanAttr = trim($atribut);

        $otherScan = BreakBulkScan::where('atribut', $cleanAttr)
            ->when($tittle, fn ($q) => $q->where('tittle_id', '!=', $tittle))
            ->first();
        $otherBulk = !$otherScan
            ? BreakBulk::where('atribut', $cleanAttr)
                ->when($tittle, fn ($q) => $q->where('tittle_id', '!=', $tittle))
                ->first()
            : null;
        $otherRecord = $otherScan ?: $otherBulk;

        if ($otherRecord) {
            $otherTittleName = optional(BreakBulkTittle::find($otherRecord->tittle_id))->tittle ?? ('ID ' . $otherRecord->tittle_id);
            return response()->json([
                'success'         => false,
                'in_other_tittle' => true,
                'other_tittle'    => $otherTittleName,
                'exists'          => false,
                'already_scanned' => false,
                'message'         => "Atribut {$cleanAttr} sudah berada di tittle \"{$otherTittleName}\". Tidak dapat discan di tittle ini.",
            ]);
        }

        $item = BreakBulk::where('tittle_id', $tittle)->where('atribut', $cleanAttr)->first();
        $existingScan = BreakBulkScan::where('tittle_id', $tittle)->where('atribut', $cleanAttr)->first();

        $scanData = null;
        if ($existingScan) {
            $scanData = [
                'trailer'  => $existingScan->trailer,
                'grouping' => $existingScan->grouping,
                'pod'      => $existingScan->pod,
                'lokasi'   => $existingScan->lokasi,
                'no_so'    => $existingScan->no_so,
            ];
        }

        if ($item) {
            return response()->json([
                'success'         => true,
                'exists'          => true,
                'already_scanned' => (bool)$existingScan,
                'existing_scan'   => $scanData,
                'data'            => [
                    'atribut' => $item->atribut,
                    'weight'  => (float)$item->weight,
                    'product' => $item->product,
                    'no_so'   => $item->no_so,
                ],
            ]);
        }

        return response()->json([
            'success'         => true,
            'exists'          => false,
            'already_scanned' => (bool)$existingScan,
            'existing_scan'   => $scanData,
            'message'         => 'Atribut belum terdaftar di Tambah Data (tetap bisa discan & disimpan, akan sinkron otomatis saat Excel di-upload).',
        ]);
    }

    // [TAG: AJAX CEK TRAILER] Cek Setting Maksimal Tonase & Total Berat Terisi per Trailer
    public function cekTrailer($trailer)
    {
        $tittle = $this->getActiveTittleId();
        $cleanTrailer = trim($trailer);
        $trailerSetting = BreakBulkTrailer::where('tittle_id', $tittle)->where('trailer', $cleanTrailer)->first();

        $summary = BreakBulkScan::leftJoin('break_bulks', function ($join) use ($tittle) {
                $join->on('break_bulk_scans.atribut', '=', 'break_bulks.atribut')
                     ->where('break_bulks.tittle_id', '=', $tittle);
            })
            ->where('break_bulk_scans.tittle_id', $tittle)
            ->where('break_bulk_scans.trailer', $cleanTrailer)
            ->selectRaw('COUNT(*) as total_koil, COALESCE(SUM(COALESCE(NULLIF(break_bulks.weight, 0), break_bulk_scans.weight, 0)), 0) as current_weight_kg')
            ->first();

        $currentWeightKg = $summary ? (float)$summary->current_weight_kg : 0.0;
        $totalKoil = $summary ? (int)$summary->total_koil : 0;

        return response()->json([
            'success'           => true,
            'trailer'           => $cleanTrailer,
            'has_setting'       => (bool)$trailerSetting,
            'max_tonase'        => $trailerSetting ? (float)$trailerSetting->max_tonase : null,
            'current_weight_kg' => $currentWeightKg,
            'current_tonase'    => round($currentWeightKg / 1000, 2),
            'total_koil'        => $totalKoil,
        ]);
    }

    // [TAG: SIMPAN SCAN] Simpan / Update Hasil Scan Operator (Upsert)
    public function storeScan(Request $request)
    {
        $request->validate([
            'atribut'    => 'required|string',
            'trailer'    => 'required|string',
            'max_tonase' => 'required|numeric|min:0.1',
            'weight'     => 'nullable|numeric',
            'product'    => 'nullable|string',
            'grouping'   => 'required|string',
            'pod'        => 'required|string',
            'lokasi'     => 'required|string',
            'no_so'      => 'nullable|string',
        ]);

        $tittle = $this->getActiveTittleId();
        if (!$tittle) {
            return redirect()->route('break-bulk.index');
        }

        $cleanAttr  = trim($request->atribut);

        // Blokir jika atribut sudah terdaftar di tittle lain
        $otherScan = BreakBulkScan::where('atribut', $cleanAttr)
            ->where('tittle_id', '!=', $tittle)
            ->first();
        $otherBulk = !$otherScan
            ? BreakBulk::where('atribut', $cleanAttr)
                ->where('tittle_id', '!=', $tittle)
                ->first()
            : null;
        $otherRecord = $otherScan ?: $otherBulk;

        if ($otherRecord) {
            $otherTittleName = optional(BreakBulkTittle::find($otherRecord->tittle_id))->tittle ?? ('ID ' . $otherRecord->tittle_id);
            return redirect()->back()->withInput()->with(
                'error',
                "Atribut {$cleanAttr} sudah berada di tittle \"{$otherTittleName}\". Tidak dapat discan di tittle ini."
            );
        }

        $trailerNo  = trim($request->trailer);
        $maxTonase  = (float)$request->max_tonase;
        $maxWeightKg = $maxTonase * 1000;

        // Cek data di Tambah Data Break Bulk jika sudah ada
        $breakBulkItem = BreakBulk::where('tittle_id', $tittle)->where('atribut', $cleanAttr)->first();
        $weight = $breakBulkItem && $breakBulkItem->weight > 0
            ? (float)$breakBulkItem->weight
            : ($request->filled('weight') ? (float)$request->weight : 0);
        $product = $breakBulkItem && $breakBulkItem->product !== '-'
            ? $breakBulkItem->product
            : ($request->filled('product') ? trim($request->product) : 'Menunggu Import');
        $noSo = !empty($request->no_so)
            ? strtoupper(trim($request->no_so))
            : ($breakBulkItem ? $breakBulkItem->no_so : null);

        // Cek apakah atribut sudah pernah discan sebelumnya (Jika ya -> UPDATE)
        $existingScan = BreakBulkScan::where('tittle_id', $tittle)->where('atribut', $cleanAttr)->first();

        // [TAG: VALIDASI KAPASITAS TRAILER] Hitung total berat saat ini di trailer target
        $currentWeightKg = (float)BreakBulkScan::leftJoin('break_bulks', function ($join) use ($tittle) {
                $join->on('break_bulk_scans.atribut', '=', 'break_bulks.atribut')
                     ->where('break_bulks.tittle_id', '=', $tittle);
            })
            ->where('break_bulk_scans.tittle_id', $tittle)
            ->where('break_bulk_scans.trailer', $trailerNo)
            ->selectRaw('COALESCE(SUM(COALESCE(NULLIF(break_bulks.weight, 0), break_bulk_scans.weight, 0)), 0) as total_kg')
            ->value('total_kg');

        if ($existingScan && trim((string)$existingScan->trailer) === $trailerNo) {
            $oldWeightKg = $breakBulkItem && $breakBulkItem->weight > 0
                ? (float)$breakBulkItem->weight
                : (float)$existingScan->weight;
            $currentWeightKg = max(0, $currentWeightKg - $oldWeightKg);
        }

        $effectiveWeightKg = ($existingScan && $weight <= 0) ? (float)$existingScan->weight : $weight;
        $projectedWeightKg = $currentWeightKg + $effectiveWeightKg;

        if ($projectedWeightKg > $maxWeightKg) {
            $sisaTon = max(0, ($maxWeightKg - $currentWeightKg) / 1000);
            $terisiTon = $currentWeightKg / 1000;
            $koilTon = $effectiveWeightKg / 1000;

            return redirect()->back()->withInput()->with(
                'error',
                "Trailer {$trailerNo} melebihi kapasitas maksimal (" . number_format($maxTonase, 2, ',', '.') . " Ton). " .
                "Terisi: " . number_format($terisiTon, 2, ',', '.') . " Ton, " .
                "Koil ini: " . number_format($koilTon, 2, ',', '.') . " Ton, " .
                "Sisa kapasitas: " . number_format($sisaTon, 2, ',', '.') . " Ton."
            );
        }

        // [TAG: SIMPAN KAPASITAS TRAILER] Simpan atau perbarui batas maksimal trailer
        BreakBulkTrailer::updateOrCreate(
            ['tittle_id' => $tittle, 'trailer' => $trailerNo],
            ['max_tonase' => $maxTonase]
        );

        if ($existingScan) {
            $existingScan->update([
                'trailer'    => trim($request->trailer),
                'weight'     => $weight > 0 ? $weight : $existingScan->weight,
                'product'    => ($product && $product !== 'Menunggu Import') ? $product : $existingScan->product,
                'grouping'   => trim($request->grouping),
                'pod'        => strtoupper(trim($request->pod)),
                'no_so'      => $noSo ?: $existingScan->no_so,
                'lokasi'     => strtoupper(trim($request->lokasi)),
                'scanned_by' => Auth::check() ? Auth::user()->name : ($existingScan->scanned_by ?? 'Operator'),
                'scanned_at' => now(),
            ]);

            if ($breakBulkItem) {
                $updateData = [
                    'status'     => 'scanned',
                    'scanned_at' => now(),
                    'scanned_by' => Auth::id(),
                ];
                if (empty($breakBulkItem->no_so) && !empty($noSo)) {
                    $updateData['no_so'] = $noSo;
                }
                $breakBulkItem->update($updateData);
            }

            return redirect()->route('break-bulk.dashboard')->with('success', "Data scan atribut {$cleanAttr} berhasil diperbarui ke Trailer {$request->trailer}!");
        }

        // Jika belum pernah discan, simpan sebagai data scan baru
        BreakBulkScan::create([
            'tittle_id'  => $tittle,
            'atribut'    => $cleanAttr,
            'trailer'    => trim($request->trailer),
            'weight'     => $weight,
            'product'    => $product ?: 'Menunggu Import',
            'grouping'   => trim($request->grouping),
            'pod'        => strtoupper(trim($request->pod)),
            'no_so'      => $noSo,
            'lokasi'     => strtoupper(trim($request->lokasi)),
            'scanned_by' => Auth::check() ? Auth::user()->name : 'Operator',
            'scanned_at' => now(),
        ]);

        if ($breakBulkItem) {
            $updateData = [
                'status'     => 'scanned',
                'scanned_at' => now(),
                'scanned_by' => Auth::id(),
            ];
            if (empty($breakBulkItem->no_so) && !empty($noSo)) {
                $updateData['no_so'] = $noSo;
            }
            $breakBulkItem->update($updateData);
        }

        $successMsg = $breakBulkItem
            ? "Atribut {$cleanAttr} berhasil diverifikasi & disimpan ke Trailer {$request->trailer}!"
            : "Atribut {$cleanAttr} berhasil disimpan ke Trailer {$request->trailer}! (Menunggu data spesifikasi di-import ke Tambah Data)";

        return redirect()->route('break-bulk.dashboard')->with('success', $successMsg);
    }

    // [TAG: HAPUS SCAN] Hapus/Batalkan 1 Baris Scan
    public function destroyScan($id)
    {
        $tittle = $this->getActiveTittleId();
        $scan = BreakBulkScan::where('tittle_id', $tittle)->findOrFail($id);
        $attr = $scan->atribut;

        // Kembalikan status di master impor ke pending
        BreakBulk::where('tittle_id', $tittle)->where('atribut', $attr)->update([
            'status'     => 'pending',
            'scanned_at' => null,
            'scanned_by' => null,
        ]);

        $scan->delete();

        return redirect()->route('break-bulk.dashboard')->with('success', "Data scan atribut {$attr} berhasil dihapus.");
    }

    // [TAG: RESET SCAN] Reset Seluruh Scan Hari Ini
    public function destroyAllScan()
    {
        $tittle = $this->getActiveTittleId();
        if (!Auth::check() || (Auth::user()->role != 0 && Auth::user()->role !== 'admin')) {
            return redirect()->route('break-bulk.dashboard')->with('error', 'Akses ditolak: Hanya role Admin yang dapat mereset sesi scan.');
        }

        BreakBulkScan::where('tittle_id', $tittle)->delete();
        BreakBulk::where('tittle_id', $tittle)->update([
            'status'     => 'pending',
            'scanned_at' => null,
            'scanned_by' => null,
        ]);

        return redirect()->route('break-bulk.dashboard')->with('success', 'Seluruh data scan berhasil direset.');
    }

    // [TAG: EXPORT EXCEL SCAN] Export hasil scan break bulk terurut per trailer dengan merge tonase
    public function exportExcel()
    {
        $tittle = $this->getActiveTittleId();
        $scans = BreakBulkScan::leftJoin('break_bulks', function ($join) use ($tittle) {
                $join->on('break_bulk_scans.atribut', '=', 'break_bulks.atribut')
                     ->where('break_bulks.tittle_id', '=', $tittle);
            })
            ->where('break_bulk_scans.tittle_id', $tittle)
            ->select(
                'break_bulk_scans.id',
                'break_bulk_scans.atribut',
                'break_bulk_scans.trailer',
                DB::raw('COALESCE(NULLIF(break_bulks.weight, 0), break_bulk_scans.weight, 0) as weight'),
                DB::raw('COALESCE(NULLIF(break_bulks.product, "-"), NULLIF(break_bulk_scans.product, "-"), "Menunggu Import") as product'),
                DB::raw('COALESCE(break_bulk_scans.no_so, break_bulks.no_so) as no_so'),
                'break_bulk_scans.grouping',
                'break_bulk_scans.pod',
                'break_bulk_scans.lokasi',
                'break_bulk_scans.scanned_by',
                'break_bulk_scans.scanned_at',
                'break_bulk_scans.created_at'
            )
            ->orderByRaw('CAST(break_bulk_scans.trailer AS UNSIGNED) ASC')
            ->orderBy('break_bulk_scans.trailer', 'asc')
            ->orderBy('break_bulk_scans.atribut', 'asc')
            ->get();

        if ($scans->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ada data hasil scan untuk diexport.');
        }

        $groupedScans = $scans->groupBy('trailer');
        $totalItems   = $scans->count();
        $totalWeight  = $scans->sum('weight');
        $tittleName   = session('break_bulk_tittle') ?: optional(BreakBulkTittle::find($tittle))->tittle;
        $safeTittle   = $tittleName ? '_' . trim(preg_replace('/[^A-Za-z0-9\-_]+/', '_', $tittleName), '_') : '';

        $fileName = 'Hasil_Scan_Break_Bulk' . $safeTittle . '_' . date('Ymd_His') . '.xlsx';

        return Excel::download(new BreakBulkScanExport($groupedScans, $totalItems, $totalWeight, $tittleName), $fileName);
    }

    // [TAG: HALAMAN TONASE] Halaman Perhitungan / Monitoring Tonase per Trailer
    public function tonase(Request $request)
    {
        $tittle = $this->getActiveTittleId();
        if (!$tittle) {
            return redirect()->route('break-bulk.index');
        }

        // Query relasi JOIN atribut agar tonase selalu tersinkron dinamis
        $scans = BreakBulkScan::leftJoin('break_bulks', function ($join) use ($tittle) {
                $join->on('break_bulk_scans.atribut', '=', 'break_bulks.atribut')
                     ->where('break_bulks.tittle_id', '=', $tittle);
            })
            ->where('break_bulk_scans.tittle_id', $tittle)
            ->select(
                'break_bulk_scans.id',
                'break_bulk_scans.atribut',
                'break_bulk_scans.trailer',
                DB::raw('COALESCE(NULLIF(break_bulks.weight, 0), break_bulk_scans.weight, 0) as weight'),
                DB::raw('COALESCE(NULLIF(break_bulks.product, "-"), NULLIF(break_bulk_scans.product, "-"), "Menunggu Import") as product'),
                DB::raw('COALESCE(break_bulk_scans.no_so, break_bulks.no_so) as no_so'),
                'break_bulk_scans.grouping',
                'break_bulk_scans.pod',
                'break_bulk_scans.lokasi',
                'break_bulk_scans.scanned_by',
                'break_bulk_scans.scanned_at',
                'break_bulk_scans.created_at',
                'break_bulks.id as master_id'
            )
            ->orderBy('break_bulk_scans.created_at', 'desc')
            ->get();

        $grouped = $scans->groupBy('trailer');
        $trailerCaps = BreakBulkTrailer::where('tittle_id', $tittle)->pluck('max_tonase', 'trailer');

        $trailers = $grouped->map(function ($items, $trailerNo) use ($trailerCaps) {
            $totalWeight = $items->sum('weight');
            $maxTonase = isset($trailerCaps[$trailerNo]) ? (float)$trailerCaps[$trailerNo] : null;
            $persentase = ($maxTonase && $maxTonase > 0)
                ? round(($totalWeight / ($maxTonase * 1000)) * 100, 1)
                : null;

            return (object)[
                'trailer'      => $trailerNo,
                'total_koil'   => $items->count(),
                'total_weight' => $totalWeight,
                'max_tonase'   => $maxTonase,
                'persentase'   => $persentase,
                'pods'         => $items->pluck('pod')->filter()->unique()->values(),
                'groupings'    => $items->pluck('grouping')->filter()->unique()->values(),
                'lokasis'      => $items->pluck('lokasi')->filter()->unique()->values(),
                'items'        => $items,
            ];
        })->sortBy('trailer')->values();

        $totalTrailer = $trailers->count();
        $totalKoil = $scans->count();
        $grandTotalWeight = $scans->sum('weight');
        $tittleName = session('break_bulk_tittle') ?: optional(BreakBulkTittle::find($tittle))->tittle;

        return view('break_bulk.tonase.index', compact('trailers', 'totalTrailer', 'totalKoil', 'grandTotalWeight', 'tittleName'));
    }

    // [TAG: HALAMAN TAMBAH DATA] Halaman Tambah & Import Data Excel
    public function tambahData(Request $request)
    {
        $tittle = $this->getActiveTittleId();
        if (!$tittle) {
            return redirect()->route('break-bulk.index');
        }

        $data = BreakBulk::where('tittle_id', $tittle)->orderBy('id', 'desc')->get();
        $totalItems = $data->count();
        $totalWeight = $data->sum('weight');
        $tittleName = session('break_bulk_tittle') ?: optional(BreakBulkTittle::find($tittle))->tittle;

        return view('break_bulk.tambah_data.index', compact('data', 'totalItems', 'totalWeight', 'tittleName'));
    }

    // [TAG: IMPORT EXCEL] Proses Import File Excel
    public function importExcel(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|file|max:20480',
        ], [
            'file_excel.required' => 'Pilih file Excel terlebih dahulu.',
            'file_excel.max'      => 'Ukuran file maksimal 20 MB.',
        ]);

        $file = $request->file('file_excel');
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, ['xlsx', 'xls', 'csv'])) {
            return redirect()->route('break-bulk.tambah-data')->with('error', 'Format file harus berupa .xlsx, .xls, atau .csv.');
        }

        $tittle = $this->getActiveTittleId();
        if (!$tittle) {
            return redirect()->route('break-bulk.index');
        }

        try {
            $import = new BreakBulkImport($tittle);
            Excel::import($import, $request->file('file_excel'));

            $pesan = "Import selesai. Berhasil tambah {$import->insertedCount} data baru";
            if ($import->updatedCount > 0) {
                $pesan .= ", memperbarui {$import->updatedCount} data";
            }
            $pesan .= ".";

            return redirect()->route('break-bulk.tambah-data')->with('success', $pesan);
        } catch (\Exception $e) {
            return redirect()->route('break-bulk.tambah-data')->with('error', 'Gagal memproses file: ' . $e->getMessage());
        }
    }

    // [TAG: EDIT DATA TAMBAH] Update 1 Baris Data & Sinkronkan ke Scan
    public function update(Request $request, $id)
    {
        $tittle = $this->getActiveTittleId();
        $item = BreakBulk::where('tittle_id', $tittle)->findOrFail($id);

        $request->validate([
            'atribut' => 'required|string|max:100',
            'weight'  => 'required|numeric|min:0',
            'product' => 'required|string|max:255',
            'no_so'   => 'nullable|string|max:100',
        ]);

        $oldAtribut = $item->atribut;
        $newAtribut = trim($request->atribut);
        $newWeight  = (float) $request->weight;
        $newProduct = trim($request->product);
        $newNoSo    = $request->filled('no_so') ? strtoupper(trim($request->no_so)) : null;

        $item->update([
            'atribut' => $newAtribut,
            'weight'  => $newWeight,
            'product' => $newProduct,
            'no_so'   => $newNoSo,
        ]);

        // Sinkronkan ke tabel break_bulk_scans jika atribut sudah pernah discan
        BreakBulkScan::where('tittle_id', $tittle)
            ->where('atribut', $oldAtribut)
            ->update([
                'atribut' => $newAtribut,
                'weight'  => $newWeight,
                'product' => $newProduct,
                'no_so'   => $newNoSo,
            ]);

        return redirect()->route('break-bulk.tambah-data')->with('success', "Data atribut {$newAtribut} berhasil diperbarui & disinkronkan.");
    }

    // [TAG: HAPUS DATA TAMBAH] Hapus 1 Baris Data
    public function destroy($id)
    {
        $tittle = $this->getActiveTittleId();
        $item = BreakBulk::where('tittle_id', $tittle)->findOrFail($id);
        $item->delete();

        return redirect()->route('break-bulk.tambah-data')->with('success', 'Data berhasil dihapus.');
    }

    // [TAG: HAPUS SEMUA DATA TAMBAH] Reset / Hapus Seluruh Data Tambah
    public function destroyAll()
    {
        $tittle = $this->getActiveTittleId();
        if (!Auth::check() || (Auth::user()->role != 0 && Auth::user()->role !== 'admin')) {
            return redirect()->route('break-bulk.tambah-data')->with('error', 'Akses ditolak: Hanya role Admin yang dapat mereset data break bulk.');
        }

        BreakBulk::where('tittle_id', $tittle)->delete();
        return redirect()->route('break-bulk.tambah-data')->with('success', 'Seluruh data Break Bulk berhasil direset.');
    }

    // [TAG: DOWNLOAD TEMPLATE] Unduh Contoh Format Excel (.xlsx)
    public function downloadTemplate()
    {
        $fileName = 'Template_Import_Break_Bulk.xlsx';
        return Excel::download(new BreakBulkTemplateExport(), $fileName);
    }

    // [TAG: EXPORT DATA BREAK BULK] Export daftar data break bulk ke Excel (mendukung filter pencarian)
    public function exportTambahData(Request $request)
    {
        $tittle = $this->getActiveTittleId();
        $search = trim((string) $request->query('search', ''));

        $query = BreakBulk::where('tittle_id', $tittle)->orderBy('id', 'desc');
        if ($search !== '') {
            $hasExactNoSo = BreakBulk::where('tittle_id', $tittle)->whereRaw('LOWER(TRIM(no_so)) = ?', [strtolower($search)])->exists();
            if ($hasExactNoSo) {
                $query->whereRaw('LOWER(TRIM(no_so)) = ?', [strtolower($search)]);
            } else {
                $query->where(function ($q) use ($search) {
                    $q->where('atribut', 'like', "%{$search}%")
                      ->orWhere('product', 'like', "%{$search}%")
                      ->orWhere('no_so', 'like', "%{$search}%");
                });
            }
        }

        $data = $query->get();
        if ($data->isEmpty()) {
            return redirect()->route('break-bulk.tambah-data')->with('error', 'Tidak ada data Break Bulk untuk diexport.');
        }

        $totalItems  = $data->count();
        $totalWeight = $data->sum('weight');
        $tittleName  = session('break_bulk_tittle') ?: optional(BreakBulkTittle::find($tittle))->tittle;
        $safeTittle  = $tittleName ? '_' . trim(preg_replace('/[^A-Za-z0-9\-_]+/', '_', $tittleName), '_') : '';
        $suffix      = $search !== '' ? '_Filter' : '';
        $fileName    = 'Daftar_Data_Break_Bulk' . $safeTittle . $suffix . '_' . date('Ymd_His') . '.xlsx';

        return Excel::download(new BreakBulkDataExport($data, $totalItems, $totalWeight, $search, $tittleName), $fileName);
    }

    // [TAG: HALAMAN MASTER DATA] Master Data (Grouping, POD, Lokasi)
    public function masterData(Request $request)
    {
        $this->ensureInitialMasterData();

        $groupings = BreakBulkMaster::where('kategori', 'grouping')->orderBy('nama')->get();
        $pods      = BreakBulkMaster::where('kategori', 'pod')->orderBy('nama')->get();
        $lokasis   = BreakBulkMaster::where('kategori', 'lokasi')->orderBy('nama')->get();
        $kapasitas = BreakBulkMaster::where('kategori', 'kapasitas')
            ->orderByRaw('CAST(nama AS DECIMAL(8,2)) ASC')
            ->get();

        return view('break_bulk.master_data.index', compact('groupings', 'pods', 'lokasis', 'kapasitas'));
    }

    // [TAG: SIMPAN MASTER DATA] Tambah Opsi Master Baru
    public function storeMaster(Request $request)
    {
        $request->validate([
            'kategori'   => 'required|in:grouping,pod,lokasi,kapasitas',
            'nama'       => 'required|string|max:100',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $nama = strtoupper(trim($request->nama));
        if ($request->kategori === 'kapasitas') {
            if (!is_numeric($request->nama) || (float)$request->nama <= 0) {
                return redirect()->back()->withInput()->with('error', 'Kapasitas trailer harus berupa angka lebih dari 0 (satuan Ton).');
            }
            $nama = rtrim(rtrim(number_format((float)$request->nama, 2, '.', ''), '0'), '.');
        }

        BreakBulkMaster::create([
            'kategori'   => $request->kategori,
            'nama'       => $nama,
            'keterangan' => $request->keterangan,
        ]);

        return redirect()->route('break-bulk.master-data', ['tab' => $request->kategori])->with('success', 'Master data berhasil ditambahkan.');
    }

    // [TAG: HAPUS MASTER DATA] Hapus Opsi Master
    public function destroyMaster($id)
    {
        $master = BreakBulkMaster::findOrFail($id);
        $kategori = $master->kategori;
        $master->delete();

        return redirect()->route('break-bulk.master-data', ['tab' => $kategori])->with('success', 'Master data berhasil dihapus.');
    }

    // Helper: Buat data default jika master data masih kosong
    private function ensureInitialMasterData(): void
    {
        if (BreakBulkMaster::count() === 0) {
            $initials = [
                // Grouping
                ['kategori' => 'grouping', 'nama' => 'CR NON OIL', 'keterangan' => 'Standar Cold Rolled non-oil'],
                ['kategori' => 'grouping', 'nama' => 'CR OIL', 'keterangan' => 'Cold Rolled oiled'],
                ['kategori' => 'grouping', 'nama' => 'GI', 'keterangan' => 'Galvanized Iron'],
                ['kategori' => 'grouping', 'nama' => 'GL', 'keterangan' => 'Galvalume'],
                // POD (Port of Discharge)
                ['kategori' => 'pod', 'nama' => 'HOUSTON', 'keterangan' => 'Port of Houston'],
                ['kategori' => 'pod', 'nama' => 'CHARLESTON', 'keterangan' => 'Port of Charleston'],
                ['kategori' => 'pod', 'nama' => 'TAMPA', 'keterangan' => 'Port of Tampa'],
                ['kategori' => 'pod', 'nama' => 'NEW ORLEANS', 'keterangan' => 'Port of New Orleans'],
                // Lokasi
                ['kategori' => 'lokasi', 'nama' => 'TB-1', 'keterangan' => 'Area Muat Trailer Bay 1'],
                ['kategori' => 'lokasi', 'nama' => 'TB-2', 'keterangan' => 'Area Muat Trailer Bay 2'],
                ['kategori' => 'lokasi', 'nama' => 'TB-3', 'keterangan' => 'Area Muat Trailer Bay 3'],
                ['kategori' => 'lokasi', 'nama' => 'WH-A', 'keterangan' => 'Gudang Utama A'],
            ];

            foreach ($initials as $item) {
                BreakBulkMaster::create($item);
            }
        }

        if (BreakBulkMaster::where('kategori', 'kapasitas')->count() === 0) {
            foreach ([20, 30, 40] as $ton) {
                BreakBulkMaster::create([
                    'kategori'   => 'kapasitas',
                    'nama'       => (string)$ton,
                    'keterangan' => "Maksimal {$ton} Ton",
                ]);
            }
        }
    }
}
