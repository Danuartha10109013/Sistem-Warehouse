<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BreakBulk;
use App\Models\BreakBulkMaster;
use App\Models\BreakBulkScan;
use App\Models\BreakBulkTittle;
use App\Models\BreakBulkTrailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BreakBulkApiController extends Controller
{
    private function resolveTittleId(Request $request): ?int
    {
        return $request->filled('tittle_id') ? (int) $request->input('tittle_id') : null;
    }

    /**
     * Daftar Tittle Break Bulk beserta statistik ringkas
     */
    public function tittles()
    {
        $tittles = BreakBulkTittle::orderBy('id', 'desc')->get()->map(function ($item) {
            return [
                'id'           => (int) $item->id,
                'tittle'       => (string) $item->tittle,
                'created_by'   => $item->created_by,
                'total_data'   => BreakBulk::where('tittle_id', $item->id)->count(),
                'total_scans'  => BreakBulkScan::where('tittle_id', $item->id)->count(),
                'total_weight' => (float) BreakBulkScan::where('tittle_id', $item->id)->sum('weight'),
                'created_at'   => optional($item->created_at)->toIso8601String(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data'    => $tittles,
            'total'   => $tittles->count(),
        ]);
    }

    /**
     * Buat Tittle Break Bulk baru (atau ambil yang sudah ada)
     */
    public function storeTittle(Request $request)
    {
        $request->validate([
            'tittle' => 'required|string|max:150',
        ]);

        $record = BreakBulkTittle::firstOrCreate(
            ['tittle' => trim($request->tittle)],
            ['created_by' => Auth::check() ? Auth::user()->name : 'Mobile Operator']
        );

        return response()->json([
            'success' => true,
            'message' => "Tittle \"{$record->tittle}\" siap digunakan.",
            'data'    => [
                'id'           => (int) $record->id,
                'tittle'       => (string) $record->tittle,
                'created_by'   => $record->created_by,
                'total_data'   => BreakBulk::where('tittle_id', $record->id)->count(),
                'total_scans'  => BreakBulkScan::where('tittle_id', $record->id)->count(),
                'total_weight' => (float) BreakBulkScan::where('tittle_id', $record->id)->sum('weight'),
                'created_at'   => optional($record->created_at)->toIso8601String(),
            ],
        ]);
    }

    /**
     * Pencarian lintas Tittle (Scan & Data Import)
     */
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json(['success' => true, 'data' => []]);
        }

        $tittleMap = BreakBulkTittle::pluck('tittle', 'id');
        $matchingTittleIds = BreakBulkTittle::where('tittle', 'like', "%{$q}%")->pluck('id');

        $scanResults = BreakBulkScan::where(function ($sub) use ($q, $matchingTittleIds) {
                $sub->where('atribut', 'like', "%{$q}%")
                    ->orWhere('trailer', 'like', "%{$q}%")
                    ->orWhere('product', 'like', "%{$q}%")
                    ->orWhere('no_so', 'like', "%{$q}%")
                    ->orWhereIn('tittle_id', $matchingTittleIds);
            })
            ->orderBy('id', 'desc')
            ->limit(50)
            ->get()
            ->map(fn ($item) => [
                'sumber'    => 'Scan',
                'tittle_id' => $item->tittle_id ? (int) $item->tittle_id : null,
                'tittle'    => $tittleMap[$item->tittle_id] ?? '-',
                'atribut'   => $item->atribut,
                'trailer'   => $item->trailer,
                'product'   => $item->product,
                'weight'    => (float) $item->weight,
                'no_so'     => $item->no_so,
            ]);

        $dataResults = BreakBulk::where(function ($sub) use ($q, $matchingTittleIds) {
                $sub->where('atribut', 'like', "%{$q}%")
                    ->orWhere('product', 'like', "%{$q}%")
                    ->orWhere('no_so', 'like', "%{$q}%")
                    ->orWhereIn('tittle_id', $matchingTittleIds);
            })
            ->orderBy('id', 'desc')
            ->limit(50)
            ->get()
            ->map(fn ($item) => [
                'sumber'    => 'Data Import',
                'tittle_id' => $item->tittle_id ? (int) $item->tittle_id : null,
                'tittle'    => $tittleMap[$item->tittle_id] ?? '-',
                'atribut'   => $item->atribut,
                'trailer'   => '-',
                'product'   => $item->product,
                'weight'    => (float) $item->weight,
                'no_so'     => $item->no_so,
            ]);

        return response()->json([
            'success' => true,
            'data'    => $scanResults->merge($dataResults)->values(),
        ]);
    }

    /**
     * KPI Ringkasan Setting Break Bulk untuk Dashboard Mobile
     */
    public function summary(Request $request)
    {
        $tittleId = $this->resolveTittleId($request);

        $scanQuery = BreakBulkScan::query();
        $catalogQuery = BreakBulk::query();
        $weightQuery = BreakBulkScan::leftJoin('break_bulks', function ($join) use ($tittleId) {
            $join->on('break_bulk_scans.atribut', '=', 'break_bulks.atribut');
            if ($tittleId) {
                $join->where('break_bulks.tittle_id', '=', $tittleId);
            }
        });

        if ($tittleId) {
            $scanQuery->where('tittle_id', $tittleId);
            $catalogQuery->where('tittle_id', $tittleId);
            $weightQuery->where('break_bulk_scans.tittle_id', $tittleId);
        }

        $totalScans = (clone $scanQuery)->count();
        $totalWeight = (float) $weightQuery
            ->selectRaw('COALESCE(NULLIF(break_bulks.weight, 0), break_bulk_scans.weight, 0) as effective_weight')
            ->sum(DB::raw('COALESCE(NULLIF(break_bulks.weight, 0), break_bulk_scans.weight, 0)'));

        $totalTrailers = (clone $scanQuery)->distinct('trailer')->count('trailer');
        $totalCatalog = (clone $catalogQuery)->count();
        $totalPending = (clone $catalogQuery)->where('status', 'pending')->count();

        return response()->json([
            'success' => true,
            'data' => [
                'tittle_id'      => $tittleId,
                'total_scans'    => $totalScans,
                'total_weight'   => $totalWeight,
                'total_trailers' => $totalTrailers,
                'total_catalog'  => $totalCatalog,
                'total_pending'  => $totalPending,
            ],
        ]);
    }

    /**
     * Mengambil Master Options (Grouping, POD, Lokasi) untuk form input di Mobile
     */
    public function masterOptions()
    {
        $grouping  = BreakBulkMaster::where('kategori', 'grouping')->orderBy('nama')->pluck('nama');
        $pod       = BreakBulkMaster::where('kategori', 'pod')->orderBy('nama')->pluck('nama');
        $lokasi    = BreakBulkMaster::where('kategori', 'lokasi')->orderBy('nama')->pluck('nama');
        $kapasitas = BreakBulkMaster::where('kategori', 'kapasitas')
            ->orderByRaw('CAST(nama AS DECIMAL(8,2)) ASC')
            ->pluck('nama');

        // Jika master masih kosong di database, berikan fallback default
        if ($grouping->isEmpty()) {
            $grouping = collect(['CR NON OIL', 'CR OIL', 'GI', 'GL']);
        }
        if ($pod->isEmpty()) {
            $pod = collect(['HOUSTON', 'CHARLESTON', 'TAMPA', 'NEW ORLEANS']);
        }
        if ($lokasi->isEmpty()) {
            $lokasi = collect(['TB-1', 'TB-2', 'TB-3', 'WH-A']);
        }
        if ($kapasitas->isEmpty()) {
            $kapasitas = collect(['20', '30', '40']);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'grouping'  => $grouping,
                'pod'       => $pod,
                'lokasi'    => $lokasi,
                'kapasitas' => $kapasitas,
            ],
        ]);
    }

    /**
     * Download seluruh katalog koil Break Bulk untuk offline caching di HP
     */
    public function catalog(Request $request)
    {
        $tittleId = $this->resolveTittleId($request);
        $query = BreakBulk::select('id', 'atribut', 'weight', 'product', 'no_so', 'status', 'scanned_at', 'scanned_by')
            ->when($tittleId, fn ($q) => $q->where('tittle_id', $tittleId))
            ->orderBy('id', 'desc');

        if ($request->boolean('all', true)) {
            $items = $query->get();
            return response()->json([
                'success' => true,
                'data'    => $items,
                'total'   => $items->count(),
            ]);
        }

        $items = $query->paginate(50);
        return response()->json([
            'success' => true,
            'data'    => $items->items(),
            'total'   => $items->total(),
            'has_more'=> $items->hasMorePages(),
        ]);
    }

    /**
     * Cek atribut secara online (dan cek apakah sudah ada scan sebelumnya)
     */
    public function cekAtribut(Request $request, $atribut)
    {
        $tittleId = $this->resolveTittleId($request);
        $cleanAttr = trim($atribut);

        if ($tittleId) {
            $otherScan = BreakBulkScan::where('atribut', $cleanAttr)
                ->where('tittle_id', '!=', $tittleId)
                ->first();
            $otherBulk = !$otherScan
                ? BreakBulk::where('atribut', $cleanAttr)
                    ->where('tittle_id', '!=', $tittleId)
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
        }

        $item = BreakBulk::where('atribut', $cleanAttr)
            ->when($tittleId, fn ($q) => $q->where('tittle_id', $tittleId))
            ->first();
        $existingScan = BreakBulkScan::where('atribut', $cleanAttr)
            ->when($tittleId, fn ($q) => $q->where('tittle_id', $tittleId))
            ->first();

        $scanData = null;
        if ($existingScan) {
            $scanData = [
                'id'       => $existingScan->id,
                'trailer'  => $existingScan->trailer,
                'grouping' => $existingScan->grouping,
                'pod'      => $existingScan->pod,
                'lokasi'   => $existingScan->lokasi,
                'no_so'    => $existingScan->no_so,
                'weight'   => (float)$existingScan->weight,
                'product'  => $existingScan->product,
            ];
        }

        if ($item) {
            return response()->json([
                'success'         => true,
                'exists'          => true,
                'already_scanned' => (bool)$existingScan,
                'existing_scan'   => $scanData,
                'data'            => [
                    'id'      => $item->id,
                    'atribut' => $item->atribut,
                    'weight'  => (float)$item->weight,
                    'product' => $item->product,
                    'no_so'   => $item->no_so,
                    'status'  => $item->status,
                ],
            ]);
        }

        return response()->json([
            'success'         => true,
            'exists'          => false,
            'already_scanned' => (bool)$existingScan,
            'existing_scan'   => $scanData,
            'data'            => [
                'atribut' => $cleanAttr,
                'weight'  => $existingScan ? (float)$existingScan->weight : 0,
                'product' => $existingScan ? $existingScan->product : 'Menunggu Import',
                'no_so'   => $existingScan ? $existingScan->no_so : null,
                'status'  => 'pending',
            ],
            'message'         => 'Atribut belum terdaftar di Tambah Data (tetap bisa discan & disimpan).',
        ]);
    }

    /**
     * Cek setting maksimal tonase & total berat terisi per trailer
     */
    public function cekTrailer(Request $request, $trailer)
    {
        $tittleId = $this->resolveTittleId($request);
        $cleanTrailer = trim($trailer);
        $trailerSetting = BreakBulkTrailer::where('trailer', $cleanTrailer)
            ->when($tittleId, fn ($q) => $q->where('tittle_id', $tittleId))
            ->first();

        $summary = BreakBulkScan::leftJoin('break_bulks', function ($join) use ($tittleId) {
                $join->on('break_bulk_scans.atribut', '=', 'break_bulks.atribut');
                if ($tittleId) {
                    $join->where('break_bulks.tittle_id', '=', $tittleId);
                }
            })
            ->where('break_bulk_scans.trailer', $cleanTrailer)
            ->when($tittleId, fn ($q) => $q->where('break_bulk_scans.tittle_id', $tittleId))
            ->selectRaw('COUNT(*) as total_koil, COALESCE(SUM(COALESCE(NULLIF(break_bulks.weight, 0), break_bulk_scans.weight, 0)), 0) as current_weight_kg')
            ->first();

        $currentWeightKg = $summary ? (float) $summary->current_weight_kg : 0.0;
        $totalKoil = $summary ? (int) $summary->total_koil : 0;

        return response()->json([
            'success'           => true,
            'trailer'           => $cleanTrailer,
            'has_setting'       => (bool) $trailerSetting,
            'max_tonase'        => $trailerSetting ? (float) $trailerSetting->max_tonase : null,
            'current_weight_kg' => $currentWeightKg,
            'current_tonase'    => round($currentWeightKg / 1000, 2),
            'total_koil'        => $totalKoil,
        ]);
    }

    /**
     * Simpan / Update Hasil Scan Operator secara langsung (Online mode)
     */
    public function storeScan(Request $request)
    {
        $request->validate([
            'tittle_id'  => 'nullable|integer',
            'atribut'    => 'required|string',
            'trailer'    => 'required|string',
            'max_tonase' => 'nullable|numeric|min:0.1',
            'weight'     => 'nullable|numeric',
            'product'    => 'nullable|string',
            'grouping'   => 'required|string',
            'pod'        => 'required|string',
            'lokasi'     => 'required|string',
            'no_so'      => 'nullable|string',
        ]);

        $tittleId = $this->resolveTittleId($request);
        $cleanAttr = trim($request->atribut);

        if ($tittleId) {
            $otherScan = BreakBulkScan::where('atribut', $cleanAttr)
                ->where('tittle_id', '!=', $tittleId)
                ->first();
            $otherBulk = !$otherScan
                ? BreakBulk::where('atribut', $cleanAttr)
                    ->where('tittle_id', '!=', $tittleId)
                    ->first()
                : null;
            $otherRecord = $otherScan ?: $otherBulk;

            if ($otherRecord) {
                $otherTittleName = optional(BreakBulkTittle::find($otherRecord->tittle_id))->tittle ?? ('ID ' . $otherRecord->tittle_id);
                return response()->json([
                    'success'         => false,
                    'in_other_tittle' => true,
                    'other_tittle'    => $otherTittleName,
                    'message'         => "Atribut {$cleanAttr} sudah berada di tittle \"{$otherTittleName}\". Tidak dapat discan di tittle ini.",
                ], 422);
            }
        }

        $trailerNo = trim($request->trailer);
        $breakBulkItem = BreakBulk::where('atribut', $cleanAttr)
            ->when($tittleId, fn ($q) => $q->where('tittle_id', $tittleId))
            ->first();

        $weight = $breakBulkItem && $breakBulkItem->weight > 0
            ? (float)$breakBulkItem->weight
            : ($request->filled('weight') ? (float)$request->weight : 0);

        $product = $breakBulkItem && $breakBulkItem->product !== '-'
            ? $breakBulkItem->product
            : ($request->filled('product') ? trim($request->product) : 'Menunggu Import');

        $noSo = !empty($request->no_so)
            ? strtoupper(trim($request->no_so))
            : ($breakBulkItem ? $breakBulkItem->no_so : null);

        $existingScan = BreakBulkScan::where('atribut', $cleanAttr)
            ->when($tittleId, fn ($q) => $q->where('tittle_id', $tittleId))
            ->first();

        $maxTonase = $request->filled('max_tonase')
            ? (float) $request->max_tonase
            : BreakBulkTrailer::where('trailer', $trailerNo)
                ->when($tittleId, fn ($q) => $q->where('tittle_id', $tittleId))
                ->value('max_tonase');

        if ($maxTonase && (float) $maxTonase > 0) {
            $maxTonase = (float) $maxTonase;
            $maxWeightKg = $maxTonase * 1000;

            $currentWeightKg = (float) BreakBulkScan::leftJoin('break_bulks', function ($join) use ($tittleId) {
                    $join->on('break_bulk_scans.atribut', '=', 'break_bulks.atribut');
                    if ($tittleId) {
                        $join->where('break_bulks.tittle_id', '=', $tittleId);
                    }
                })
                ->where('break_bulk_scans.trailer', $trailerNo)
                ->when($tittleId, fn ($q) => $q->where('break_bulk_scans.tittle_id', $tittleId))
                ->selectRaw('COALESCE(SUM(COALESCE(NULLIF(break_bulks.weight, 0), break_bulk_scans.weight, 0)), 0) as total_kg')
                ->value('total_kg');

            if ($existingScan && trim((string) $existingScan->trailer) === $trailerNo) {
                $oldWeightKg = $breakBulkItem && $breakBulkItem->weight > 0
                    ? (float) $breakBulkItem->weight
                    : (float) $existingScan->weight;
                $currentWeightKg = max(0, $currentWeightKg - $oldWeightKg);
            }

            $effectiveWeightKg = ($existingScan && $weight <= 0) ? (float) $existingScan->weight : $weight;
            $projectedWeightKg = $currentWeightKg + $effectiveWeightKg;

            if ($projectedWeightKg > $maxWeightKg) {
                $sisaTon = max(0, ($maxWeightKg - $currentWeightKg) / 1000);
                $terisiTon = $currentWeightKg / 1000;
                $koilTon = $effectiveWeightKg / 1000;

                return response()->json([
                    'success' => false,
                    'message' => "Trailer {$trailerNo} melebihi kapasitas maksimal (" . number_format($maxTonase, 2, ',', '.') . " Ton). " .
                        "Terisi: " . number_format($terisiTon, 2, ',', '.') . " Ton, " .
                        "Koil ini: " . number_format($koilTon, 2, ',', '.') . " Ton, " .
                        "Sisa: " . number_format($sisaTon, 2, ',', '.') . " Ton.",
                ], 422);
            }
        }

        if ($request->filled('max_tonase')) {
            $trailerKeys = ['trailer' => $trailerNo];
            if ($tittleId) {
                $trailerKeys['tittle_id'] = $tittleId;
            }
            BreakBulkTrailer::updateOrCreate(
                $trailerKeys,
                ['max_tonase' => (float) $request->max_tonase]
            );
        }
        $userName = Auth::check() ? Auth::user()->name : 'Mobile Operator';

        if ($existingScan) {
            $existingScan->update([
                'trailer'    => trim($request->trailer),
                'weight'     => $weight > 0 ? $weight : $existingScan->weight,
                'product'    => ($product && $product !== 'Menunggu Import') ? $product : $existingScan->product,
                'grouping'   => trim($request->grouping),
                'pod'        => strtoupper(trim($request->pod)),
                'no_so'      => $noSo ?: $existingScan->no_so,
                'lokasi'     => strtoupper(trim($request->lokasi)),
                'scanned_by' => $userName,
                'scanned_at' => now(),
            ]);

            if ($breakBulkItem) {
                $breakBulkItem->update([
                    'status'     => 'scanned',
                    'scanned_at' => now(),
                    'scanned_by' => Auth::id(),
                    'no_so'      => $noSo ?: $breakBulkItem->no_so,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => "Data scan atribut {$cleanAttr} berhasil diperbarui ke Trailer {$request->trailer}.",
                'data'    => $existingScan,
            ]);
        }

        $scan = BreakBulkScan::create([
            'tittle_id'  => $tittleId,
            'atribut'    => $cleanAttr,
            'trailer'    => trim($request->trailer),
            'weight'     => $weight,
            'product'    => $product ?: 'Menunggu Import',
            'grouping'   => trim($request->grouping),
            'pod'        => strtoupper(trim($request->pod)),
            'no_so'      => $noSo,
            'lokasi'     => strtoupper(trim($request->lokasi)),
            'scanned_by' => $userName,
            'scanned_at' => now(),
        ]);

        if ($breakBulkItem) {
            $breakBulkItem->update([
                'status'     => 'scanned',
                'scanned_at' => now(),
                'scanned_by' => Auth::id(),
                'no_so'      => $noSo ?: $breakBulkItem->no_so,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "Atribut {$cleanAttr} berhasil disimpan ke Trailer {$request->trailer}.",
            'data'    => $scan,
        ]);
    }

    /**
     * List Hasil Scan
     */
    public function scans(Request $request)
    {
        $tittleId = $this->resolveTittleId($request);
        $query = BreakBulkScan::leftJoin('break_bulks', function ($join) use ($tittleId) {
                $join->on('break_bulk_scans.atribut', '=', 'break_bulks.atribut');
                if ($tittleId) {
                    $join->where('break_bulks.tittle_id', '=', $tittleId);
                }
            })
            ->select(
                'break_bulk_scans.id',
                'break_bulk_scans.tittle_id',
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
            ->when($tittleId, fn ($q) => $q->where('break_bulk_scans.tittle_id', $tittleId))
            ->orderBy('break_bulk_scans.id', 'desc');

        if ($request->filled('trailer')) {
            $query->where('break_bulk_scans.trailer', $request->trailer);
        }

        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('break_bulk_scans.atribut', 'like', "%{$q}%")
                    ->orWhere('break_bulk_scans.trailer', 'like', "%{$q}%")
                    ->orWhere('break_bulk_scans.no_so', 'like', "%{$q}%");
            });
        }

        $scans = $query->get();

        return response()->json([
            'success' => true,
            'data'    => $scans,
            'total'   => $scans->count(),
        ]);
    }

    /**
     * Hapus 1 Baris Scan
     */
    public function destroyScan($id)
    {
        $scan = BreakBulkScan::findOrFail($id);
        $attr = $scan->atribut;

        BreakBulk::where('atribut', $attr)->update([
            'status'     => 'pending',
            'scanned_at' => null,
            'scanned_by' => null,
        ]);

        $scan->delete();

        return response()->json([
            'success' => true,
            'message' => "Data scan atribut {$attr} berhasil dihapus.",
        ]);
    }

    /**
     * Monitoring Tonase per Trailer
     */
    public function tonase(Request $request)
    {
        $tittleId = $this->resolveTittleId($request);
        $scans = BreakBulkScan::leftJoin('break_bulks', function ($join) use ($tittleId) {
                $join->on('break_bulk_scans.atribut', '=', 'break_bulks.atribut');
                if ($tittleId) {
                    $join->where('break_bulks.tittle_id', '=', $tittleId);
                }
            })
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
                'break_bulk_scans.scanned_at'
            )
            ->when($tittleId, fn ($q) => $q->where('break_bulk_scans.tittle_id', $tittleId))
            ->get();

        $scans->each(function ($item) {
            if (!empty($item->no_so)) {
                $item->atribut = $item->atribut . ' | ' . $item->no_so;
            }
        });

        $grouped = $scans->groupBy('trailer');
        $trailerCaps = BreakBulkTrailer::when($tittleId, fn ($q) => $q->where('tittle_id', $tittleId))
            ->pluck('max_tonase', 'trailer');

        $trailers = $grouped->map(function ($items, $trailerNo) use ($trailerCaps) {
            $totalWeight = (float) $items->sum('weight');
            $maxTonase = isset($trailerCaps[$trailerNo]) ? (float) $trailerCaps[$trailerNo] : null;
            $persentase = ($maxTonase && $maxTonase > 0)
                ? round(($totalWeight / ($maxTonase * 1000)) * 100, 1)
                : null;

            return [
                'trailer'      => (string) $trailerNo,
                'total_koil'   => $items->count(),
                'total_weight' => $totalWeight,
                'max_tonase'   => $maxTonase,
                'persentase'   => $persentase,
                'pods'         => $items->pluck('pod')->filter()->unique()->values()->all(),
                'groupings'    => $items->pluck('grouping')->filter()->unique()->values()->all(),
                'lokasis'      => $items->pluck('lokasi')->filter()->unique()->values()->all(),
                'items'        => $items->values()->all(),
            ];
        })->sortBy('trailer')->values();

        return response()->json([
            'success' => true,
            'data' => [
                'trailers'           => $trailers,
                'total_trailer'      => $trailers->count(),
                'total_koil'         => $scans->count(),
                'grand_total_weight' => (float) $scans->sum('weight'),
            ],
        ]);
    }
}
