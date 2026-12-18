<?php

namespace App\Http\Controllers;
use App\Exports\SIKExport;
use App\Exports\PackingReportExport;
use App\Models\SuratM;
use Carbon\Carbon;
use App\Models\PackingReport;
use App\Models\RekapNoSo;
use App\Imports\RekapNoSoImport;
use App\Exports\TemplateRekapNoSoExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class PackingController extends Controller
{
    // [TAG: HALAMAN UTAMA] Menampilkan data laporan packing dan data grafik harian/bulanan
    public function index(Request $request)
    {
        $query = $this->buildFilteredQuery($request)->orderBy('date', 'desc');
        if (!$request->filled('start_date') && !$request->filled('end_date')) {
            $query->limit(200);
        }
        $data = $query->get();

        $latestDate = PackingReport::max('date');
        $defaultMonth = $latestDate ? Carbon::parse($latestDate)->format('Y-m') : now()->format('Y-m');
        $defaultYear = $latestDate ? Carbon::parse($latestDate)->format('Y') : now()->format('Y');

        $chartMonth = $request->input('chart_month', $defaultMonth);
        $chartYear = $request->input('chart_year', $defaultYear);
        $chartMode = $request->input('chart_mode', 'daily') === 'monthly' ? 'monthly' : 'daily';

        $availableYears = PackingReport::selectRaw('DISTINCT YEAR(date) as yr')
            ->whereNotNull('date')
            ->orderBy('yr', 'desc')
            ->pluck('yr')
            ->filter()
            ->values()
            ->toArray();

        if (empty($availableYears)) {
            $availableYears = [(int) now()->format('Y')];
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $chartDaily = $this->buildChartDataSql('daily', $chartMonth, $chartYear, $startDate, $endDate);
        $chartMonthly = $this->buildChartDataSql('monthly', $chartMonth, $chartYear, $startDate, $endDate);

        return view('packing.pages.index', compact(
            'data',
            'chartDaily',
            'chartMonthly',
            'chartMonth',
            'chartYear',
            'chartMode',
            'availableYears'
        ));
    }

    // [TAG: EXPORT EXCEL] Export laporan packing beserta grafik batang native Excel
    public function export(Request $request)
    {
        $mode = $request->input('chart_mode', 'daily') === 'monthly' ? 'monthly' : 'daily';
        $latestDate = PackingReport::max('date');
        $chartMonth = $request->input('chart_month', $latestDate ? Carbon::parse($latestDate)->format('Y-m') : now()->format('Y-m'));
        $chartYear = $request->input('chart_year', $latestDate ? Carbon::parse($latestDate)->format('Y') : now()->format('Y'));

        $data = $this->buildFilteredQuery($request)
            ->orderBy('date', 'desc')
            ->get();

        $chartData = $this->buildChartDataSql(
            $mode,
            $chartMonth,
            $chartYear,
            $request->input('start_date'),
            $request->input('end_date')
        );
        $filename = 'Laporan_Packing_' . now()->format('Ymd_His') . '.xlsx';

        return (new PackingReportExport($data, $chartData, $mode))->download($filename);
    }

    // [TAG: FILTER TANGGAL] Query dasar dengan filter rentang tanggal inklusif
    private function buildFilteredQuery(Request $request)
    {
        $query = PackingReport::query();

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $startDate = Carbon::parse($request->start_date)->startOfDay();
            $endDate = Carbon::parse($request->end_date)->endOfDay();
            $query->whereBetween('date', [$startDate, $endDate]);
        } elseif ($request->filled('start_date')) {
            $startDate = Carbon::parse($request->start_date)->startOfDay();
            $query->where('date', '>=', $startDate);
        } elseif ($request->filled('end_date')) {
            $endDate = Carbon::parse($request->end_date)->endOfDay();
            $query->where('date', '<=', $endDate);
        }

        // [TAG: FILTER SEARCH] Filter pencarian pada seluruh kolom tabel
        if ($request->filled('search')) {
            $search = '%' . $request->input('search') . '%';
            $columns = [
                'date', 'attribute', 'group', 'layout', 'no_so', 'kondisi',
                'plastik', 'wrapping', 'impraboard', 'idod', 'pallet',
                'bandazer', 'label', 'inner', 'outer', 'inerprotector', 'lainnya',
            ];
            $query->where(function ($q) use ($columns, $search) {
                foreach ($columns as $col) {
                    $q->orWhere($col, 'like', $search);
                }
            });
        }

        return $query;
    }

    // [TAG: AGREGASI GRAFIK SQL] Hitung jumlah attribute per hari (1 bulan) atau per bulan (1 tahun)
    private function buildChartDataSql(string $mode, string $chartMonth, string $chartYear, ?string $startDate = null, ?string $endDate = null): array
    {
        $query = PackingReport::query()
            ->whereNotNull('date')
            ->whereNotNull('attribute');

        if ($startDate || $endDate) {
            if ($startDate && $endDate) {
                $query->whereBetween('date', [Carbon::parse($startDate)->startOfDay(), Carbon::parse($endDate)->endOfDay()]);
            } elseif ($startDate) {
                $query->where('date', '>=', Carbon::parse($startDate)->startOfDay());
            } else {
                $query->where('date', '<=', Carbon::parse($endDate)->endOfDay());
            }
            $periodFormat = $mode === 'monthly' ? "DATE_FORMAT(date, '%Y-%m')" : "DATE(date)";
            $query->selectRaw("{$periodFormat} as period, `group`, COUNT(attribute) as total")
                ->groupBy('period', 'group')
                ->orderBy('period');
        } elseif ($mode === 'monthly') {
            $query->whereYear('date', (int) $chartYear)
                ->selectRaw("DATE_FORMAT(date, '%Y-%m') as period, `group`, COUNT(attribute) as total")
                ->groupBy('period', 'group')
                ->orderBy('period');
        } else {
            $parsedMonth = Carbon::createFromFormat('Y-m', $chartMonth);
            $query->whereYear('date', $parsedMonth->year)
                ->whereMonth('date', $parsedMonth->month)
                ->selectRaw("DATE(date) as period, `group`, COUNT(attribute) as total")
                ->groupBy('period', 'group')
                ->orderBy('period');
        }

        $rows = $query->get();
        $grouped = [];

        foreach ($rows as $row) {
            $period = $row->period;
            if (!isset($grouped[$period])) {
                $grouped[$period] = ['A' => 0, 'B' => 0, 'Lokal' => 0, 'Total' => 0];
            }
            $cnt = (int) $row->total;
            if (in_array($row->group, ['A', 'B', 'Lokal'], true)) {
                $grouped[$period][$row->group] += $cnt;
            }
            $grouped[$period]['Total'] += $cnt;
        }

        ksort($grouped);

        $labels = [];
        $seriesA = [];
        $seriesB = [];
        $seriesLokal = [];
        $seriesTotal = [];

        foreach ($grouped as $period => $counts) {
            $labels[] = $mode === 'monthly'
                ? Carbon::createFromFormat('Y-m', $period)->translatedFormat('M Y')
                : Carbon::createFromFormat('Y-m-d', $period)->format('d/m/Y');
            $seriesA[] = $counts['A'];
            $seriesB[] = $counts['B'];
            $seriesLokal[] = $counts['Lokal'];
            $seriesTotal[] = $counts['Total'];
        }

        return [
            'labels' => $labels,
            'A' => $seriesA,
            'B' => $seriesB,
            'Lokal' => $seriesLokal,
            'Total' => $seriesTotal,
        ];
    }

    public function add (){
        $attributes = PackingReport::pluck('attribute')->filter()->values()->toArray();
        return view ('packing.pages.add', compact('attributes'));
    }

    public function checkAttribute(Request $request)
    {
        $attribute = $request->input('attribute');
        if (!$attribute) {
            return response()->json(['exists' => false]);
        }

        $exists = PackingReport::where('attribute', $attribute)->exists();

        return response()->json(['exists' => $exists]);
    }

    public function store(Request $request)
    {
        // dd($request->all());
        // --- VALIDATION ---
        $validated = $request->validate([
            'date'        => 'required|date',
            'attribute'   => 'required|string|max:255',
            'group'       => 'required|string|max:50',
            'layout'      => 'required|string|max:255',
            'no_so'       => 'nullable|string|max:255',
            'kondisi'     => 'required|string|max:255',
            'plastik'     => 'required|string|max:255',
            'wrapping'    => 'required|string|max:255',
            'impraboard'  => 'required|string|max:255',
            'idod'        => 'required|string|max:255',
            'pallet'      => 'required|string|max:255',
            'bandazer'    => 'required|string|max:255',
            'label'    => 'required|string|max:255',
            'inner'    => 'required|string|max:255',
            'outer'    => 'required|string|max:255',
            'inerprotector'    => 'required|string|max:255',
            'lainnya'    => 'nullable',
        ]);

        // --- SAVE DATA ---

        $validated['no_so'] = isset($validated['no_so'])
            ? strtoupper($validated['no_so'])
            : null;

        PackingReport::create($validated);

        // --- SWEET ALERT SUCCESS ---
        // Flash session untuk SweetAlert di blade
        return redirect()->route('pac')
            ->with('success', 'Data berhasil disimpan!');
    }

//     public function update(Request $request, $id)
// {
//     // Validasi sesuai field
//     $validated = $request->validate([
//         'date'       => 'required',
//         'attribute'  => 'required|string|max:255',
//         'group'      => 'required|string',
//         'layout'     => 'required|string',
//         'no_so'      => 'required|string',
//         'kondisi'    => 'required|string',
//         'plastik'    => 'required|string',
//         'wrapping'   => 'required|string',
//         'impraboard' => 'required|string',
//         'idod'       => 'required|string',
//         'pallet'     => 'required|string',
//         'bandazer'   => 'required|string',
//         'label'   => 'required|string',
//         'inner'   => 'required|string',
//         'outer'   => 'required|string',
//         'lainnya'   => 'nullable|string',
//     ]);


//     // Ambil data berdasarkan ID
//     $data = PackingReport::findOrFail($id);
//     $validated['no_so'] = strtoupper($validated['no_so']);

//     // Update data
//     $data->update([
//         'date'       => $request->date,
//         'attribute'  => $request->attribute,
//         'group'      => $request->group,
//         'layout'     => $request->layout,
//         'no_so'      => $request->no_so,
//         'kondisi'    => $request->kondisi,
//         'plastik'    => $request->plastik,
//         'wrapping'   => $request->wrapping,
//         'impraboard' => $request->impraboard,
//         'idod'       => $request->idod,
//         'pallet'     => $request->pallet,
//         'bandazer'   => $request->bandazer,
//         'label'   => $request->label,
//         'inner'   => $request->inner,
//         'outer'   => $request->outer,
//         'lainnya'   => $request->lainnya,
//     ]);

//     return redirect()->back()->with('success', 'Data berhasil diperbarui!');
// }

public function update(Request $request, $id)
{
    $validated = $request->validate([
        'date'       => 'required',
        'attribute'  => 'required|string|max:255',
        'group'      => 'required|string',
        'layout'     => 'required|string',
        'no_so'      => 'required|string',
        'kondisi'    => 'required|string',
        'plastik'    => 'required|string',
        'wrapping'   => 'required|string',
        'impraboard' => 'required|string',
        'idod'       => 'required|string',
        'pallet'     => 'required|string',
        'bandazer'   => 'required|string',
        'label'      => 'required|string',
        'inner'      => 'required|string',
        'outer'      => 'required|string',
        'inerprotector'      => 'required|string',
        'lainnya'    => 'nullable|string',
    ]);

    // AUTO UPPERCASE
    $validated['no_so'] = strtoupper($validated['no_so']);

    $data = PackingReport::findOrFail($id);

    $data->update($validated);

    return redirect()->back()->with('success', 'Data berhasil diperbarui!');
}

public function destroy($id)
{
    // Cari data berdasarkan ID
    $data = PackingReport::findOrFail($id);

    // Hapus data
    $data->delete();

    return redirect()->back()->with('success', 'Data berhasil dihapus!');
}

    // [TAG: HALAMAN REKAP SO] Tampilan form input & import rekap nomor SO
    public function rekapSo(Request $request)
    {
        $search = $request->input('search');
        $query = RekapNoSo::query();

        if ($search) {
            $query->where('attribute', 'like', "%{$search}%")
                  ->orWhere('no_so', 'like', "%{$search}%")
                  ->orWhere('catatan', 'like', "%{$search}%");
        }

        $rekapData = $query->orderBy('created_at', 'desc')->paginate(15);

        return view('packing.pages.rekap_so', compact('rekapData', 'search'));
    }

    // [TAG: SIMPAN / IMPORT REKAP SO]
    public function storeRekapSo(Request $request)
    {
        // Jika upload file excel
        if ($request->hasFile('file_excel')) {
            $request->validate([
                'file_excel' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            ]);

            $import = new RekapNoSoImport;
            Excel::import($import, $request->file('file_excel'));

            $inserted = $import->insertedCount;
            $duplicates = $import->duplicates;

            return redirect()->route('pac.rekap_so')
                ->with('import_summary', [
                    'inserted'   => $inserted,
                    'duplicates' => $duplicates,
                ]);
        }

        // Jika input manual 1 data
        $validated = $request->validate([
            'attribute' => 'required|string|max:255',
            'no_so'     => 'required|string|max:255',
            'catatan'   => 'nullable|string',
        ]);

        $attr = trim($validated['attribute']);
        if (RekapNoSo::where('attribute', $attr)->exists()) {
            return redirect()->back()
                ->with('error', "Attribute '{$attr}' sudah ada di Daftar Master Rekap No SO dan tidak dapat ditambahkan kembali.");
        }

        RekapNoSo::create([
            'attribute' => $attr,
            'no_so'     => strtoupper(trim($validated['no_so'])),
            'catatan'   => $validated['catatan'] ? trim($validated['catatan']) : null,
        ]);

        return redirect()->route('pac.rekap_so')
            ->with('success', "Data Attribute '{$attr}' berhasil ditambahkan ke Rekap No SO!");
    }

    // [TAG: HAPUS REKAP SO] Hanya menghapus di tabel rekap_no_sos, tidak berpengaruh ke packing_reports
    public function destroyRekapSo($id)
    {
        $item = RekapNoSo::findOrFail($id);
        $item->delete();

        return redirect()->back()
            ->with('success', 'Data Rekap No SO berhasil dihapus!');
    }

    // [TAG: AJAX CHECK REKAP SO] Lookup attribute untuk autofill no_so & catatan di form tambah packing
    public function checkRekapSo(Request $request)
    {
        $attribute = trim((string)$request->input('attribute'));
        if (empty($attribute)) {
            return response()->json(['found' => false]);
        }

        $rekap = RekapNoSo::where('attribute', $attribute)->first();

        if ($rekap) {
            return response()->json([
                'found'   => true,
                'no_so'   => $rekap->no_so,
                'catatan' => $rekap->catatan ?? '',
            ]);
        }

        return response()->json(['found' => false]);
    }

    // [TAG: TEMPLATE EXCEL REKAP SO] Download format Excel (.xlsx) sesuai template
    public function templateRekapSo()
    {
        return Excel::download(new TemplateRekapNoSoExport, 'Template_Rekap_No_SO.xlsx');
    }

    // [TAG: CLEAR SEMUA REKAP SO] Mengosongkan seluruh tabel rekap_no_sos, packing_reports tidak terpengaruh
    public function clearRekapSo()
    {
        RekapNoSo::truncate();

        return redirect()->route('pac.rekap_so')
            ->with('success', 'Semua data Rekap No SO berhasil dibersihkan!');
    }
}
