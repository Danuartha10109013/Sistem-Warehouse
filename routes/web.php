<?php

use App\Http\Controllers\CoilController;
use App\Http\Controllers\CoilDamageController;
use App\Http\Controllers\CraneController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardControlller;
use App\Http\Controllers\DataMasterController;
use App\Http\Controllers\EUPController;
use App\Http\Controllers\ForkliftController;
use App\Http\Controllers\InputDataExcel;
use App\Http\Controllers\OpenPackingController;
use App\Http\Controllers\KendaraanController;
use App\Http\Controllers\KUserController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\LaporanrepController;
use App\Http\Controllers\MappingController;
use App\Http\Controllers\MappingTrukController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\OpenPackController;
use App\Http\Controllers\PackingL08Controller;
use App\Http\Controllers\PListController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\SuratJalanController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\ScanLayoutController;
use App\Http\Controllers\ShippmentA;
use App\Http\Controllers\ShippmentB;
use App\Http\Controllers\ShippmentC;
use App\Http\Controllers\ShippmentD;
use App\Http\Controllers\ShippmentE;
use App\Http\Controllers\ShippmentF;
use App\Http\Controllers\ShippmentG;
use App\Http\Controllers\ShipmarkSearchController;
use App\Http\Controllers\SIKController;
use App\Http\Controllers\SupplyController;
use App\Http\Controllers\TraillerController;
use App\Http\Controllers\PackingController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SACController;
use App\Http\Controllers\FomController;
use App\Http\Controllers\IdOdController;
use App\Http\Controllers\SidewallController;
use App\Http\Controllers\RekapPrdController;
use App\Http\Controllers\MasterProductController;
use App\Http\Controllers\PackingList2Controller;
use App\Http\Controllers\VerifikasiStikerController;
use App\Http\Middleware\AutoLogout;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Response;

Route::get('/scheduler-run', function () {
    Artisan::call('schedule:run');
    return 'Scheduler executed at ' . now();
});
Route::get('/migrate-run', function () {
    Artisan::call('migrate', ['--force' => true]);
    return '<pre>' . Artisan::output() . '</pre>';
});
Route::get('/country-data/{negara}', function ($negara) {
    $negara = strtolower($negara);
    $count = 0;

    $count += ShippmentA::whereRaw('LOWER(destination) LIKE ?', ["%$negara%"])->count();
    $count += ShippmentB::whereRaw('LOWER(destination) LIKE ?', ["%$negara%"])->count();
    $count += ShippmentC::whereRaw('LOWER(pod) LIKE ?', ["%$negara%"])->count();
    $count += ShippmentD::whereRaw('LOWER(destination) LIKE ?', ["%$negara%"])->count();
    $count += ShippmentE::whereRaw('LOWER(pod) LIKE ?', ["%$negara%"])->count();

    return response()->json(['negara' => $negara, 'total' => $count]);
});

Route::get('/', [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'proses'])->name('login-proses');
Route::get('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/scan', [ScanController::class, 'index']);
Route::post('/api/run-scan', [ScanController::class, 'scan'])->name('laravel.scan');

Route::prefix('scan-koil-eup')->middleware(['Scan-Koil-EUP'])->group(function () {
    Route::get('/', [\App\Http\Controllers\ScanKoilEupController::class, 'index'])->name('scan-koil-eup.index');
    Route::post('/store', [\App\Http\Controllers\ScanKoilEupController::class, 'store'])->name('scan-koil-eup.store');
    Route::get('/export', [\App\Http\Controllers\ScanKoilEupController::class, 'exportExcel'])->name('scan-koil-eup.export');
    Route::delete('/destroy/{id}', [\App\Http\Controllers\ScanKoilEupController::class, 'destroy'])->name('scan-koil-eup.destroy');
    
    Route::post('/layout/store', [\App\Http\Controllers\ScanKoilEupController::class, 'storeLayout'])->name('scan-koil-eup.layout.store');
    Route::delete('/layout/destroy/{id}', [\App\Http\Controllers\ScanKoilEupController::class, 'destroyLayout'])->name('scan-koil-eup.layout.destroy');
    
    Route::post('/palet/store', [\App\Http\Controllers\ScanKoilEupController::class, 'storePalet'])->name('scan-koil-eup.palet.store');
    Route::delete('/palet/destroy/{id}', [\App\Http\Controllers\ScanKoilEupController::class, 'destroyPalet'])->name('scan-koil-eup.palet.destroy');
});
Route::prefix('Laporan-packing')->middleware(['Laporan-Packing'])->group(function () {
    Route::get('/',[PackingController::class,'index'])->name('pac');
    Route::get('/add',[PackingController::class,'add'])->name('pac.add');
    Route::post('/store',[PackingController::class,'store'])->name('pac.store');
    Route::get('/check-attribute',[PackingController::class,'checkAttribute'])->name('pac.checkAttribute');
    Route::delete('/delete/{id}',[PackingController::class,'destroy'])->name('pac.delete');
    Route::get('/edit/{id}',[PackingController::class,'edit'])->name('pac.edit');
    Route::put('/update/{id}',[PackingController::class,'update'])->name('pac.update');
    Route::get('/print/{id}',[PackingController::class,'print'])->name('pac.print');
    Route::get('/export',[PackingController::class,'export'])->name('pac.export');
    Route::get('/check-rekap-so',[PackingController::class,'checkRekapSo'])->name('pac.check_rekap_so');

    Route::middleware(['admin'])->group(function () {
        Route::get('/rekap-so',[PackingController::class,'rekapSo'])->name('pac.rekap_so');
        Route::post('/rekap-so/store',[PackingController::class,'storeRekapSo'])->name('pac.rekap_so.store');
        Route::delete('/rekap-so/clear-all',[PackingController::class,'clearRekapSo'])->name('pac.rekap_so.clear');
        Route::post('/rekap-so/clear-all',[PackingController::class,'clearRekapSo']);
        Route::get('/rekap-so/clear-all', function() {
            return redirect()->route('pac.rekap_so');
        });
        Route::delete('/rekap-so/{id}',[PackingController::class,'destroyRekapSo'])->name('pac.rekap_so.destroy')->whereNumber('id');
        Route::get('/rekap-so/template',[PackingController::class,'templateRekapSo'])->name('pac.rekap_so.template');
    });
});
Route::prefix('openpacking')->group(function () {
    Route::get('/',[OpenPackingController::class,'index'])->name('opc');
    Route::get('/add',[OpenPackingController::class,'add'])->name('opc.add');
    Route::post('/store',[OpenPackingController::class,'store'])->name('opc.store');
    Route::get('/check-attribute',[OpenPackingController::class,'checkAttribute'])->name('opc.checkAttribute');
    Route::delete('/delete/{id}',[OpenPackingController::class,'destroy'])->name('opc.delete');
    Route::get('/edit/{id}',[OpenPackingController::class,'edit'])->name('opc.edit');
    Route::put('/update/{id}',[OpenPackingController::class,'update'])->name('opc.update');
    Route::get('/print/{id}',[OpenPackingController::class,'print'])->name('opc.print');
    Route::get('/export',[OpenPackingController::class,'export'])->name('opc.export');
});
Route::prefix('Surat-Izin-Keluar')->group(function () {
    Route::get('/',[SIKController::class,'index'])->name('sik');
    Route::get('/add',[SIKController::class,'add'])->name('sik.add');
    Route::post('/store',[SIKController::class,'store'])->name('sik.store');
    Route::get('/delete/{id}',[SIKController::class,'delete'])->name('sik.delete');
    Route::get('/edit/{id}',[SIKController::class,'edit'])->name('sik.edit');
    Route::post('/update/{id}',[SIKController::class,'update'])->name('sik.update');
    Route::get('/print/{id}',[SIKController::class,'print'])->name('sik.print');
    Route::get('/export',[SIKController::class,'export'])->name('sik.export');
});
Route::prefix('Pemberi-Izin')->group(function () {
    Route::get('/',[SIKController::class,'pemberi_izin'])->name('pemberi-izin');
    Route::get('/setujui/{id}',[SIKController::class,'pemberi_izin_add'])->name('pemberi-izin.setujui');
    Route::post('/store/{id}',[SIKController::class,'pemberi_izin_store'])->name('pemberi-izin.store');
});
Route::prefix('Security')->group(function () {
    Route::get('/',[SIKController::class,'security'])->name('security');
    Route::get('/setujui/{id}',[SIKController::class,'setujui'])->name('security.setujui');
    Route::post('/store',[SIKController::class,'setujui_store'])->name('security.store');
});

Route::get('/download/{file}', function($file) {
    $filePath = public_path($file);

    if (file_exists($filePath)) {
        return Response::download($filePath);
    } else {
        abort(404, 'File not found.');
    }
})->name('download.file');

Route::get('/download-report/{id}', [CraneController::class, 'downloadReport'])->name('download.report');

Route::prefix('report-open-pack')->group(function () {
    Route::get('/', [\App\Http\Controllers\ReportOpenPackController::class, 'index'])->name('report-open-pack');
    Route::get('/export/{id}', [\App\Http\Controllers\ReportOpenPackController::class, 'exportPdf'])->name('report-open-pack.export');
});
    Route::middleware([AutoLogout::class])->group(function () {

    Route::get('/welcome', [LoginController::class, 'welcome'])->name('welcome');

    // Modul Download & Manajemen Rilis Aplikasi Mobile (Wajib Login)
    Route::prefix('download-aplikasi')->name('app-releases.')->group(function () {
        Route::get('/', [\App\Http\Controllers\AppReleaseController::class, 'index'])->name('index');
        Route::get('/download/{id}', [\App\Http\Controllers\AppReleaseController::class, 'download'])->name('download');
        Route::middleware(['superadmin'])->group(function () {
            Route::post('/', [\App\Http\Controllers\AppReleaseController::class, 'store'])->name('store');
            Route::patch('/{id}/activate', [\App\Http\Controllers\AppReleaseController::class, 'activate'])->name('activate');
            Route::delete('/{id}', [\App\Http\Controllers\AppReleaseController::class, 'destroy'])->name('destroy');
        });
    });

    // Log Aktivitas Pengguna (Semua Role: Super Admin, Admin, Pegawai)
    Route::prefix('activity-log')->name('activity-log.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ActivityLogController::class, 'index'])->name('index');
        Route::get('/{id}', [\App\Http\Controllers\ActivityLogController::class, 'show'])->name('show');
    });

    Route::prefix('rekap-prd')->middleware(['Rekap-PRD'])->group(function () {
        Route::get('/', [RekapPrdController::class, 'index'])->name('rekap-prd.dashboard');
        Route::get('/input', [RekapPrdController::class, 'input'])->name('rekap-prd.input');
        Route::get('/data', [RekapPrdController::class, 'data'])->name('rekap-prd.data');
        Route::post('/store', [RekapPrdController::class, 'store'])->name('rekap-prd.store');
        Route::post('/export', [RekapPrdController::class, 'exportExcel'])->name('rekap-prd.export');
        Route::delete('/{id}', [RekapPrdController::class, 'destroy'])->name('rekap-prd.destroy');
    });

    // ============================
    // MODUL: VERIFIKASI STIKER
    // ============================
    Route::prefix('verifikasi-stiker')->middleware('auth')->group(function () {
        Route::get('/',                 [VerifikasiStikerController::class, 'index'])->name('verifikasi-stiker.dashboard');
        Route::get('/scan',             [VerifikasiStikerController::class, 'scan'])->name('verifikasi-stiker.scan');
        Route::post('/check-attribute', [VerifikasiStikerController::class, 'checkAttribute'])->name('verifikasi-stiker.check-attribute');
        Route::post('/verify',          [VerifikasiStikerController::class, 'verify'])->name('verifikasi-stiker.verify');
        Route::get('/data',             [VerifikasiStikerController::class, 'data'])->name('verifikasi-stiker.data');
        Route::post('/import',          [VerifikasiStikerController::class, 'import'])->name('verifikasi-stiker.import');
        Route::post('/truncate',        [VerifikasiStikerController::class, 'truncate'])->name('verifikasi-stiker.truncate');
        Route::get('/export-excel',     [VerifikasiStikerController::class, 'exportExcel'])->name('verifikasi-stiker.export-excel');
        Route::delete('/{id}',          [VerifikasiStikerController::class, 'destroy'])->name('verifikasi-stiker.destroy');

        // Fitur Kontak Notifikasi WhatsApp
        Route::get('/notif-wa',                 [VerifikasiStikerController::class, 'notifWaIndex'])->name('verifikasi-stiker.notif-wa');
        Route::post('/notif-wa/store',          [VerifikasiStikerController::class, 'notifWaStore'])->name('verifikasi-stiker.notif-wa.store');
        Route::put('/notif-wa/{id}',            [VerifikasiStikerController::class, 'notifWaUpdate'])->name('verifikasi-stiker.notif-wa.update');
        Route::post('/notif-wa/{id}/toggle',    [VerifikasiStikerController::class, 'notifWaToggle'])->name('verifikasi-stiker.notif-wa.toggle');
        Route::delete('/notif-wa/{id}',         [VerifikasiStikerController::class, 'notifWaDestroy'])->name('verifikasi-stiker.notif-wa.destroy');
        Route::post('/notif-wa/test',           [VerifikasiStikerController::class, 'notifWaTest'])->name('verifikasi-stiker.notif-wa.test');
    });

    // ============================
    // MODUL: PACKING LIST 2.0
    // ============================
    Route::prefix('packing-list-2')->middleware(['Packing-List-2'])->group(function () {
        Route::get('/', [PackingList2Controller::class, 'index'])->name('packing-list-2.dashboard');
        Route::get('/tempel', [PackingList2Controller::class, 'paste'])->name('packing-list-2.paste');
        Route::post('/parse-preview', [PackingList2Controller::class, 'parsePreview'])->name('packing-list-2.parse-preview');
        Route::post('/store', [PackingList2Controller::class, 'store'])->name('packing-list-2.store');
        Route::get('/batch/{id}', [PackingList2Controller::class, 'detail'])->name('packing-list-2.detail');
        Route::get('/batch/{id}/export-excel', [PackingList2Controller::class, 'exportExcel'])->name('packing-list-2.batch.export-excel');
        Route::delete('/batch/{id}', [PackingList2Controller::class, 'destroyBatch'])->name('packing-list-2.batch.destroy');
        Route::get('/laporan', [PackingList2Controller::class, 'laporanHarian'])->name('packing-list-2.laporan');
        Route::get('/laporan/export-excel', [PackingList2Controller::class, 'exportLaporanHarian'])->name('packing-list-2.laporan.export');
    });

    Route::prefix('master-product')->middleware(['Master-Product'])->group(function () {
        Route::get('/', [MasterProductController::class, 'index'])->name('master-product.index');
        Route::post('/store', [MasterProductController::class, 'store'])->name('master-product.store');
        Route::post('/update/{id}', [MasterProductController::class, 'update'])->name('master-product.update');
        Route::post('/import', [MasterProductController::class, 'import'])->name('master-product.import');
        Route::delete('/destroy/{id}', [MasterProductController::class, 'destroy'])->name('master-product.destroy');
        Route::post('/check-search-key', [MasterProductController::class, 'checkSearchKey'])->name('master-product.check-key');
        Route::post('/upload-foto', [MasterProductController::class, 'uploadFoto'])->name('master-product.upload-foto');
    });

    Route::prefix('stock')->middleware(['Kelola-Stock'])->group(function () {
        Route ::get('/',[StockController::class,'index'])->name('stock');
        Route::get('/crc-rekap-masuk', [StockController::class, 'rekapCrcMasuk'])->name('stock.crc.rekap_masuk');
        Route::get('/crc/{type}', [StockController::class, 'crcIndex'])->name('stock.crc');
        Route::post('/crc/import', [StockController::class, 'importCrc'])->name('stock.crc.import');
        Route::delete('/crc/batch-delete', [StockController::class, 'deleteCrcBatch'])->name('stock.crc.batch_delete');
        Route::get('/kode-bahan-baku', [StockController::class, 'indexKodeBahanBaku'])->name('stock.kode_bb.index');
        Route::post('/kode-bahan-baku', [StockController::class, 'storeKodeBahanBaku'])->name('stock.kode_bb.store');
        Route::put('/kode-bahan-baku/{id}', [StockController::class, 'updateKodeBahanBaku'])->name('stock.kode_bb.update');
        Route::delete('/kode-bahan-baku/{id}', [StockController::class, 'destroyKodeBahanBaku'])->name('stock.kode_bb.destroy');
        Route::get('/material/{type}', [StockController::class, 'crcIndex'])->name('stock.material');
        Route ::get('/add',[StockController::class,'add'])->name('stock.add');
        Route ::post('/store',[StockController::class,'store'])->name('stock.store');
        Route ::post('/excel',[StockController::class,'excel'])->name('stock.excel');
        Route ::get('/edit/{id}',[StockController::class,'edit'])->name('stock.edit');
        Route ::put('/update/{id}',[StockController::class,'update'])->name('stock.update');
        Route ::delete('/delete/{id}',[StockController::class,'destroy'])->name('stock.delete');
    });

    Route::prefix('idod')->middleware(['IDOD'])->group(function () {
        Route::get('/', [IdOdController::class, 'index'])->name('idod');
        Route::get('/dashboard-data', [IdOdController::class, 'dashboardData'])->name('idod.dashboard-data');
        Route::get('/add', [IdOdController::class, 'add_idod'])->name('idod.add');
        Route::post('/create', [IdOdController::class, 'create_idod'])->name('idod.create');
        Route::get('/edit/{id}', [IdOdController::class, 'edit_idod'])->name('idod.edit');
        Route::put('/update/{id}', [IdOdController::class, 'update_idod'])->name('idod.update');
        Route::get('/export', [IdOdController::class, 'idod_export'])->name('idod.export');
        Route::get('/print/{id}', [IdOdController::class, 'print_idod'])->name('idod.print');
        Route::get('/show/{id}', [IdOdController::class, 'show_idod'])->name('idod.show');
        Route::delete('/destroy/{id}', [IdOdController::class, 'destroy_idod'])->name('idod.destroy');
    });

    Route::prefix('sidewall')->middleware(['Sidewall'])->group(function () {
        Route::get('/', [SidewallController::class, 'index'])->name('sidewall');
        Route::get('/dashboard-data', [SidewallController::class, 'dashboardData'])->name('sidewall.dashboard-data');
        Route::get('/add', [SidewallController::class, 'add_idod'])->name('sidewall.add');
        Route::post('/create', [SidewallController::class, 'create_idod'])->name('sidewall.create');
        Route::get('/edit/{id}', [SidewallController::class, 'edit_idod'])->name('sidewall.edit');
        Route::put('/update/{id}', [SidewallController::class, 'update_idod'])->name('sidewall.update');
        Route::get('/export', [SidewallController::class, 'idod_export'])->name('sidewall.export');
        Route::get('/print/{id}', [SidewallController::class, 'print_idod'])->name('sidewall.print');
        Route::get('/show/{id}', [SidewallController::class, 'show_idod'])->name('sidewall.show');
        Route::delete('/destroy/{id}', [SidewallController::class, 'destroy_idod'])->name('sidewall.destroy');
        Route::get('/master', [SidewallController::class, 'getMasters'])->name('sidewall.master.get');
        Route::post('/master', [SidewallController::class, 'storeMaster'])->name('sidewall.master.store');
        Route::delete('/master/{id}', [SidewallController::class, 'destroyMaster'])->name('sidewall.master.destroy');
    });

    Route::prefix('laporan-repacking')->middleware(['Laporan-Repacking'])->group(function () {
        Route::get('/', [LaporanrepController::class, 'index'])->name('laporanrepacking');
        Route::get('/dashboard-data', [LaporanrepController::class, 'dashboardData'])->name('laporanrep.dashboard-data');
        Route::get('/add', [LaporanrepController::class, 'add_laporanrepacking'])->name('laporanrepacking.add');
        Route::post('/create', [LaporanrepController::class, 'create_laporanrepacking'])->name('laporanrepacking.create');
        Route::get('/edit/{id}', [LaporanrepController::class, 'edit_laporanrepacking'])->name('laporanrepacking.edit');
        Route::put('/update/{id}', [LaporanrepController::class, 'update_laporanrepacking'])->name('laporanrepacking.update');
        Route::get('/export', [LaporanrepController::class, 'laporanrepacking_export'])->name('laporanrepacking.export');
        Route::get('/print/{id}', [LaporanrepController::class, 'print_laporanrepacking'])->name('laporanrepacking.print');
        Route::get('/show/{id}', [LaporanrepController::class, 'show_laporanrepacking'])->name('laporanrepacking.show');
        Route::delete('/destroy/{id}', [LaporanrepController::class, 'destroy_laporanrepacking'])->name('laporanrepacking.destroy');
        Route::get('/daftar-data', [LaporanrepController::class, 'getDaftarRepacking'])->name('laporanrepacking.daftar-data');
        Route::get('/download-format', [LaporanrepController::class, 'downloadFormatDaftar'])->name('laporanrepacking.download-format');
        Route::post('/upload-daftar', [LaporanrepController::class, 'uploadDaftarRepacking'])->name('laporanrepacking.upload-daftar');
        Route::post('/store-daftar', [LaporanrepController::class, 'storeDaftarRepacking'])->name('laporanrepacking.store-daftar');
    });

    Route::prefix('surat-jalan')->middleware(['Surat-Jalan'])->group(function () {
        Route::get('/', [SuratJalanController::class, 'index'])->name('suratjalan');
        Route::get('/dashboard-data', [SuratJalanController::class, 'dashboardData'])->name('suratjalan.dashboard-data');
        Route::post('/store', [SuratJalanController::class, 'store'])->name('suratjalan.store');
        Route::get('/show/{id}', [SuratJalanController::class, 'show'])->name('suratjalan.show');
        Route::post('/update/{id}', [SuratJalanController::class, 'update'])->name('suratjalan.update');
        Route::post('/destroy/{id}', [SuratJalanController::class, 'destroy'])->name('suratjalan.destroy');
    });

    Route::prefix('fomcheck')->group(function () {
        Route::get('/', [FomController::class, 'index'])->name('fomcheck');

        Route::prefix('crc')->name('fomcheck.crc.')->group(function () {
            Route::get('/add', [FomController::class, 'add_crc'])->name('add');
            Route::post('/create', [FomController::class, 'create_crc'])->name('create');
            Route::get('/edit/{id}', [FomController::class, 'edit_crc'])->name('edit');
            Route::put('/update/{id}', [FomController::class, 'update_crc'])->name('update');
            Route::get('/export', [FomController::class, 'crc_export'])->name('export');
            Route::get('/print/{id}', [FomController::class, 'print_crc'])->name('print');
            Route::get('/show/{id}', [FomController::class, 'show_crc'])->name('show');
            Route::delete('/destroy/{id}', [FomController::class, 'destroy_crc'])->name('destroy');
            Route::post('/upload-checklist', [\App\Http\Controllers\MaterialController::class, 'uploadChecklistExcel'])->name('upload-checklist');
            Route::post('/manual-checklist/{id}', [\App\Http\Controllers\MaterialController::class, 'updateChecklistManual'])->name('manual-checklist');
        });

        Route::prefix('ingot')->name('fomcheck.ingot.')->group(function () {
            Route::get('/add', [FomController::class, 'add_ingot'])->name('add');
            Route::post('/create', [FomController::class, 'create_ingot'])->name('create');
            Route::get('/edit/{id}', [FomController::class, 'edit_ingot'])->name('edit');
            Route::put('/update/{id}', [FomController::class, 'update_ingot'])->name('update');
            Route::get('/export', [FomController::class, 'ingot_export'])->name('export');
            Route::get('/print/{id}', [FomController::class, 'print_ingot'])->name('print');
            Route::get('/show/{id}', [FomController::class, 'show_ingot'])->name('show');
            Route::delete('/destroy/{id}', [FomController::class, 'destroy_ingot'])->name('destroy');
        });

        Route::prefix('resin')->name('fomcheck.resin.')->group(function () {
            Route::get('/add', [FomController::class, 'add_resin'])->name('add');
            Route::post('/create', [FomController::class, 'create_resin'])->name('create');
            Route::get('/edit/{id}', [FomController::class, 'edit_resin'])->name('edit');
            Route::put('/update/{id}', [FomController::class, 'update_resin'])->name('update');
            Route::get('/export', [FomController::class, 'resin_export'])->name('export');
            Route::get('/print/{id}', [FomController::class, 'print_resin'])->name('print');
            Route::get('/show/{id}', [FomController::class, 'show_resin'])->name('show');
            Route::delete('/destroy/{id}', [FomController::class, 'destroy_resin'])->name('destroy');
        });
    });

    Route::prefix('so-sac')->group(function () {
        Route::get('/cs',[SACController::class,'cs'])->name('so.cs');
        Route::get('/utama',[SACController::class,'utama'])->name('so.utama');
        Route::get('/bahan-baku', [SACController::class, 'bahanBaku'])->name('so.bahan_baku');
        Route::get('/barang-jadi', [SACController::class, 'barangJadi'])->name('so.barang_jadi');
        Route::get('/barang-jadi-sliting', [SACController::class, 'barangJadiSliting'])->name('so.barang_jadi_sliting');
        Route::get('/sparepart', [SACController::class, 'sparepart'])->name('so.sparepart');
        Route::get('/kbi', [SACController::class, 'kbi'])->name('so.kbi');
        Route::get('/grp', [SACController::class, 'grp'])->name('so.grp');
        // KATEGORI LAIN
        Route::get('/electric', [SACController::class, 'electric'])->name('so.electric');
        Route::get('/mechanic', [SACController::class, 'mechanic'])->name('so.mechanic');
        Route::get('/proyek', [SACController::class, 'proyek'])->name('so.proyek');
        Route::get('/safety', [SACController::class, 'safety'])->name('so.safety');
        Route::get('/utility', [SACController::class, 'utility'])->name('so.utility');
        Route::get('/general-storage', [SACController::class, 'general'])->name('so.general');
        Route::get('/',[SACController::class,'index'])->name('so');
        Route::get('/so/autofill', [SACController::class, 'autofill'])->name('so.autofill');
        Route::get('/so/autofill-kbi', [SACController::class, 'autofillKbi'])->name('so.autofill.kbi');
        Route::get('/so/autofill-grp', [SACController::class, 'autofillGrp'])->name('so.autofill.grp');
        Route::post('/so/import', [SACController::class, 'import'])->name('so.import');
        Route::post('/kbi/store', [SACController::class, 'storeKbi'])->name('so.kbi.store');
        Route::post('/grp/store', [SACController::class, 'storeGrp'])->name('so.grp.store');
        Route::get('/add',[SACController::class,'add'])->name('so.add');
        Route::post('/store',[SACController::class,'store'])->name('so.store');
        Route::post('/storemanual',[SACController::class,'storemanual'])->name('so.storemanual');
        Route::delete('/delete/{id}',[SACController::class,'destroy'])->name('so.delete');
        Route::get('/edit/{id}',[SACController::class,'edit'])->name('so.edit');
        Route::put('/update/{id}',[SACController::class,'update'])->name('so.update');
        Route::get('/print/{id}',[SACController::class,'print'])->name('so.print');
        Route::get('/export',[SACController::class,'export'])->name('so.export');
    });

    //Profile
    Route::prefix('profile')->group(function () {
        Route::get('/{id}',[ProfileController::class,'index'])->name('profile');
        Route::put('/update/{id}',[ProfileController::class,'update'])->name('update-profile');
    });

    Route::group(['prefix' => 'superadmin', 'middleware' => ['superadmin'], 'as' => 'superadmin.'], function () {

        Route::group(['prefix' => 'Administrator', 'middleware' => ['Administrator'], 'as' => 'Administrator.'], function () {

            Route::get('k-user',[KUserController::class,'index'])->name('kelola-user');
            Route::get('k-user/add',[KUserController::class,'add'])->name('kelola-user.add');
            Route::get('k-user/print',[KUserController::class,'print'])->name('kelola-user.print');
            Route::post('k-user/store',[KUserController::class,'store'])->name('kelola-user.store');
            Route::get('k-user/edit/{id}',[KUserController::class,'edit'])->name('kelola-user.edit');
            Route::put('k-user/update/{id}',[KUserController::class,'update'])->name('kelola-user.update');
            Route::delete('k-user/delete/{id}',[KUserController::class,'destroy'])->name('kelola-user.delete');
        });

        // Log Aktivitas Pengguna (Alias Superadmin)
        Route::prefix('activity-log')->name('activity-log.')->group(function () {
            Route::get('/', function () { return redirect()->route('activity-log.index'); })->name('index');
            Route::get('/{id}', function ($id) { return redirect()->route('activity-log.show', $id); })->name('show');
        });
        Route::prefix('data-master')->group(function () {
            Route::get('/',[DataMasterController::class,'index'])->name('data-master');
            Route::post('/shifts/store', [DataMasterController::class, 'store'])->name('shifts.store');
            Route::patch('/shifts/update/{id}', [DataMasterController::class, 'update'])->name('shifts.update');
            Route::delete('/shifts/delete/{id}', [DataMasterController::class, 'destroy'])->name('shifts.delete');
            Route::name('teamlead.')->group(function () {
                Route::post('/', [DataMasterController::class, 'storetl'])->name('store');
                Route::patch('/{id}', [DataMasterController::class, 'updatetl'])->name('update');
                Route::delete('/{id}', [DataMasterController::class, 'destroytl'])->name('destroy');
            });

            Route::prefix('form-check')->group(function () {
                Route::get('/',[DataMasterController::class,'indexfc'])->name('form-check');
                Route::prefix('kapasitas')->name('kapasitas.')->group(function () {
                    Route::post('/store', [DataMasterController::class, 'storekap'])->name('store');
                    Route::patch('/update/{id}', [DataMasterController::class, 'updatekap'])->name('update');
                    Route::delete('/delete/{id}', [DataMasterController::class, 'deletekap'])->name('delete');
                });
                Route::prefix('trailer')->name('trailer.')->group(function () {
                    Route::post('/store', [DataMasterController::class, 'storetr'])->name('store');
                    Route::patch('/update/{id}', [DataMasterController::class, 'updatetr'])->name('update');
                    Route::delete('/delete/{id}', [DataMasterController::class, 'destroytr'])->name('delete');
                });
                Route::prefix('kondisi')->name('kondisi.')->group(function () {
                    Route::get('/', [DataMasterController::class, 'indexko'])->name('kondisi');
                    Route::post('/store', [DataMasterController::class, 'storeko'])->name('store');
                    Route::patch('/update/{id}', [DataMasterController::class, 'updateko'])->name('update');
                    Route::delete('/delete/{id}', [DataMasterController::class, 'destroyko'])->name('delete');
                });
                Route::prefix('division')->name('division.')->group(function () {
                    Route::get('/', [DataMasterController::class, 'indexdi'])->name('division');
                    Route::post('/store', [DataMasterController::class, 'storedi'])->name('store');
                    Route::put('/update/{id}', [DataMasterController::class, 'updatedi'])->name('update');
                    Route::delete('/delete/{id}', [DataMasterController::class, 'destroydi'])->name('delete');
                });

            });
            Route::prefix('Open-Packing')->group(function () {
                Route::get('/Open-Packing',[DataMasterController::class,'openPacking'])->name('data-master.Open-Packing');

            });
        });

    });

    // Ship-Mark
    Route::group(['prefix' => 'Ship-Mark', 'middleware' => ['Ship-Mark'], 'as' => 'Ship-Mark.'], function () {


        Route::group(['prefix' => 'admin', 'middleware' => ['admin'], 'as' => 'admin.'], function () {

            Route::get('/',[DashboardControlller::class, 'index'])->name('dashboard');
            Route::get('/search-atribute', [ShipmarkSearchController::class, 'index'])->name('search-atribute');

            //A
            Route::prefix('ShipmentA')->group(function () {
                Route::get('/',[ShippmentA::class,'index'])->name('shipment-a');
                Route::get('/add',[ShippmentA::class,'add'])->name('shipment-a-add');
                Route::post('/store',[ShippmentA::class,'storea'])->name('shipment-a-store');
                Route::get('/edit/{id}',[ShippmentA::class,'edit'])->name('shipment-a-edit');
                Route::put('/update/{id}',[ShippmentA::class,'update'])->name('shipment-a-update');
                Route::get('/delete/{id}',[ShippmentA::class,'destroy'])->name('shipment-a-delete');
                Route::delete('/deleteA/{type}',[ShippmentA::class,'destroyA'])->name('shipment-a-deleteA');
                Route::delete('/delete-so/{type}',[ShippmentA::class,'destroyBySo'])->name('shipment-a-delete-so');
                Route::get('/show/{id}',[ShippmentA::class,'show'])->name('shipment-a-show');
                Route::get('/print/{id}',[ShippmentA::class,'print'])->name('shipment-a-print');
                Route::get('/printone/{id}',[ShippmentA::class,'printone'])->name('shipment-a-printone');
                Route::post('/add-excel-a',[ShippmentA::class,'store'])->name('add-shippmenta-excel');
            });
            //B
            Route::prefix('ShipmentB')->group(function () {
                Route::get('/',[ShippmentB::class,'index'])->name('shipment-b');
                Route::get('/add',[ShippmentB::class,'add'])->name('shipment-b-add');
                Route::post('/store',[ShippmentB::class,'storea'])->name('shipment-b-store');
                Route::get('/edit/{id}',[ShippmentB::class,'edit'])->name('shipment-b-edit');
                Route::put('/update/{id}',[ShippmentB::class,'update'])->name('shipment-b-update');
                Route::get('/delete/{id}',[ShippmentB::class,'destroy'])->name('shipment-b-delete');
                Route::delete('/deleteA/{type}',[ShippmentB::class,'destroyA'])->name('shipment-b-deleteA');
                Route::delete('/delete-so/{type}',[ShippmentB::class,'destroyBySo'])->name('shipment-b-delete-so');
                Route::get('/show/{id}',[ShippmentB::class,'show'])->name('shipment-b-show');
                Route::get('/print/{id}',[ShippmentB::class,'print'])->name('shipment-b-print');
                Route::get('/printone/{id}',[ShippmentB::class,'printone'])->name('shipment-b-printone');
                Route::post('/add-excel-a',[ShippmentB::class,'store'])->name('add-shippmentb-excel');
            });
            //C
            Route::prefix('ShipmentC')->group(function () {
                Route::get('/',[ShippmentC::class,'index'])->name('shipment-c');
                Route::get('/add',[ShippmentC::class,'add'])->name('shipment-c-add');
                Route::post('/store',[ShippmentC::class,'storea'])->name('shipment-c-store');
                Route::get('/edit/{id}',[ShippmentC::class,'edit'])->name('shipment-c-edit');
                Route::put('/update/{id}',[ShippmentC::class,'update'])->name('shipment-c-update');
                Route::get('/delete/{id}',[ShippmentC::class,'destroy'])->name('shipment-c-delete');
                Route::delete('/deleteA/{type}',[ShippmentC::class,'destroyA'])->name('shipment-c-deleteA');
                Route::delete('/delete-so/{type}',[ShippmentC::class,'destroyBySo'])->name('shipment-c-delete-so');
                Route::get('/show/{id}',[ShippmentC::class,'show'])->name('shipment-c-show');
                Route::get('/print/{id}',[ShippmentC::class,'print'])->name('shipment-c-print');
                Route::get('/printone/{id}',[ShippmentC::class,'printone'])->name('shipment-c-printone');
                Route::post('/add-excel-a',[ShippmentC::class,'store'])->name('add-shippmentc-excel');
            });
            //D
            Route::prefix('ShipmentD')->group(function () {
                Route::get('/',[ShippmentD::class,'index'])->name('shipment-d');
                Route::get('/add',[ShippmentD::class,'add'])->name('shipment-d-add');
                Route::post('/store',[ShippmentD::class,'storea'])->name('shipment-d-store');
                Route::get('/edit/{id}',[ShippmentD::class,'edit'])->name('shipment-d-edit');
                Route::put('/update/{id}',[ShippmentD::class,'update'])->name('shipment-d-update');
                Route::get('/delete/{id}',[ShippmentD::class,'destroy'])->name('shipment-d-delete');
                Route::delete('/deleteA/{type}',[ShippmentD::class,'destroyA'])->name('shipment-d-deleteA');
                Route::delete('/delete-so/{type}',[ShippmentD::class,'destroyBySo'])->name('shipment-d-delete-so');
                Route::get('/show/{id}',[ShippmentD::class,'show'])->name('shipment-d-show');
                Route::get('/print/{id}',[ShippmentD::class,'print'])->name('shipment-d-print');
                Route::get('/printone/{id}',[ShippmentD::class,'printone'])->name('shipment-d-printone');
                Route::post('/add-excel-a',[ShippmentD::class,'store'])->name('add-shippmentd-excel');
            });
            //E
            Route::prefix('ShipmentE')->group(function () {
                Route::get('/',[ShippmentE::class,'index'])->name('shipment-e');
                Route::get('/add',[ShippmentE::class,'add'])->name('shipment-e-add');
                Route::post('/store',[ShippmentE::class,'storea'])->name('shipment-e-store');
                Route::get('/edit/{id}',[ShippmentE::class,'edit'])->name('shipment-e-edit');
                Route::put('/update/{id}',[ShippmentE::class,'update'])->name('shipment-e-update');
                Route::get('/delete/{id}',[ShippmentE::class,'destroy'])->name('shipment-e-delete');
                Route::delete('/deleteA/{type}',[ShippmentE::class,'destroyA'])->name('shipment-e-deleteA');
                Route::delete('/delete-so/{type}',[ShippmentE::class,'destroyBySo'])->name('shipment-e-delete-so');
                Route::get('/show/{id}',[ShippmentE::class,'show'])->name('shipment-e-show');
                Route::get('/print/{id}',[ShippmentE::class,'print'])->name('shipment-e-print');
                Route::get('/printone/{id}',[ShippmentE::class,'printone'])->name('shipment-e-printone');
                Route::post('/add-excel-a',[ShippmentE::class,'store'])->name('add-shippmente-excel');
            });
            Route::prefix('ShipmentG')->group(function () {
                Route::get('/', [ShippmentG::class, 'index'])->name('shipment-g');
                Route::get('/add', [ShippmentG::class, 'create'])->name('shipment-g-add');
                Route::post('/store', [ShippmentG::class, 'store'])->name('shipment-g-store');
                Route::get('/template', [ShippmentG::class, 'template'])->name('shipment-g-template');
                Route::post('/import', [ShippmentG::class, 'import'])->name('shipment-g-import');
                Route::get('/show/{shipment}', [ShippmentG::class, 'show'])->name('shipment-g-show');
                Route::get('/edit/{shipment}', [ShippmentG::class, 'edit'])->name('shipment-g-edit');
                Route::put('/update/{shipment}', [ShippmentG::class, 'update'])->name('shipment-g-update');
                Route::delete('/delete/{shipment}', [ShippmentG::class, 'destroy'])->name('shipment-g-delete');
                Route::get('/print/{shipment}', [ShippmentG::class, 'print'])->name('shipment-g-print');
                Route::get('/printone/{shipment}', [ShippmentG::class, 'printOne'])->name('shipment-g-printone');
            });
            Route::prefix('ShipmentF')->group(function () {
                Route::get('/', [ShippmentF::class, 'index'])->name('shipment-f');
                Route::get('/add', [ShippmentF::class, 'create'])->name('shipment-f-add');
                Route::post('/store', [ShippmentF::class, 'store'])->name('shipment-f-store');
                Route::get('/template', [ShippmentF::class, 'template'])->name('shipment-f-template');
                Route::post('/import', [ShippmentF::class, 'import'])->name('shipment-f-import');
                Route::get('/show/{shipment}', [ShippmentF::class, 'show'])->name('shipment-f-show');
                Route::get('/edit/{shipment}', [ShippmentF::class, 'edit'])->name('shipment-f-edit');
                Route::put('/update/{shipment}', [ShippmentF::class, 'update'])->name('shipment-f-update');
                Route::delete('/delete/{shipment}', [ShippmentF::class, 'destroy'])->name('shipment-f-delete');
                Route::delete('/delete-so/{type}', [ShippmentF::class, 'destroyBySo'])->name('shipment-f-delete-so');
                Route::get('/print/{shipment}', [ShippmentF::class, 'print'])->name('shipment-f-print');
                Route::get('/printone/{shipment}', [ShippmentF::class, 'printOne'])->name('shipment-f-printone');
            });
        });

        // Pegawai routes group with middleware and prefix
        Route::group(['prefix' => 'pegawai', 'middleware' => ['pegawai'], 'as' => 'pegawai.'], function () {

            Route::get('/',[DashboardControlller::class, 'index'])->name('dashboard');
            Route::get('/search-atribute', [ShipmarkSearchController::class, 'index'])->name('search-atribute');

            //A
            Route::prefix('ShipmentA')->group(function () {
                Route::get('/',[ShippmentA::class,'index'])->name('shipment-a');
                Route::get('/add',[ShippmentA::class,'add'])->name('shipment-a-add');
                Route::post('/store',[ShippmentA::class,'storea'])->name('shipment-a-store');
                Route::get('/edit/{id}',[ShippmentA::class,'edit'])->name('shipment-a-edit');
                Route::put('/update/{id}',[ShippmentA::class,'update'])->name('shipment-a-update');
                Route::get('/delete/{id}',[ShippmentA::class,'destroy'])->name('shipment-a-delete');
                Route::delete('/deleteA/{type}',[ShippmentA::class,'destroyA'])->name('shipment-a-deleteA');
                Route::delete('/delete-so/{type}',[ShippmentA::class,'destroyBySo'])->name('shipment-a-delete-so');
                Route::get('/show/{id}',[ShippmentA::class,'show'])->name('shipment-a-show');
                Route::get('/print/{id}',[ShippmentA::class,'print'])->name('shipment-a-print');
                Route::get('/printone/{id}',[ShippmentA::class,'printone'])->name('shipment-a-printone');
                Route::post('/add-excel-a',[ShippmentA::class,'store'])->name('add-shippmenta-excel');
            });
            //B
            Route::prefix('ShipmentB')->group(function () {
                Route::get('/',[ShippmentB::class,'index'])->name('shipment-b');
                Route::get('/add',[ShippmentB::class,'add'])->name('shipment-b-add');
                Route::post('/store',[ShippmentB::class,'storea'])->name('shipment-b-store');
                Route::get('/edit/{id}',[ShippmentB::class,'edit'])->name('shipment-b-edit');
                Route::put('/update/{id}',[ShippmentB::class,'update'])->name('shipment-b-update');
                Route::get('/delete/{id}',[ShippmentB::class,'destroy'])->name('shipment-b-delete');
                Route::delete('/deleteA/{type}',[ShippmentB::class,'destroyA'])->name('shipment-b-deleteA');
                Route::delete('/delete-so/{type}',[ShippmentB::class,'destroyBySo'])->name('shipment-b-delete-so');
                Route::get('/show/{id}',[ShippmentB::class,'show'])->name('shipment-b-show');
                Route::get('/print/{id}',[ShippmentB::class,'print'])->name('shipment-b-print');
                Route::get('/printone/{id}',[ShippmentB::class,'printone'])->name('shipment-b-printone');
                Route::post('/add-excel-a',[ShippmentB::class,'store'])->name('add-shippmentb-excel');
            });
            //C
            Route::prefix('ShipmentC')->group(function () {
                Route::get('/',[ShippmentC::class,'index'])->name('shipment-c');
                Route::get('/add',[ShippmentC::class,'add'])->name('shipment-c-add');
                Route::post('/store',[ShippmentC::class,'storea'])->name('shipment-c-store');
                Route::get('/edit/{id}',[ShippmentC::class,'edit'])->name('shipment-c-edit');
                Route::put('/update/{id}',[ShippmentC::class,'update'])->name('shipment-c-update');
                Route::get('/delete/{id}',[ShippmentC::class,'destroy'])->name('shipment-c-delete');
                Route::delete('/deleteA/{type}',[ShippmentC::class,'destroyA'])->name('shipment-c-deleteA');
                Route::delete('/delete-so/{type}',[ShippmentC::class,'destroyBySo'])->name('shipment-c-delete-so');
                Route::get('/show/{id}',[ShippmentC::class,'show'])->name('shipment-c-show');
                Route::get('/print/{id}',[ShippmentC::class,'print'])->name('shipment-c-print');
                Route::get('/printone/{id}',[ShippmentC::class,'printone'])->name('shipment-c-printone');
                Route::post('/add-excel-a',[ShippmentC::class,'store'])->name('add-shippmentc-excel');
            });
            //D
            Route::prefix('ShipmentD')->group(function () {
                Route::get('/',[ShippmentD::class,'index'])->name('shipment-d');
                Route::get('/add',[ShippmentD::class,'add'])->name('shipment-d-add');
                Route::post('/store',[ShippmentD::class,'storea'])->name('shipment-d-store');
                Route::get('/edit/{id}',[ShippmentD::class,'edit'])->name('shipment-d-edit');
                Route::put('/update/{id}',[ShippmentD::class,'update'])->name('shipment-d-update');
                Route::get('/delete/{id}',[ShippmentD::class,'destroy'])->name('shipment-d-delete');
                Route::delete('/deleteA/{type}',[ShippmentD::class,'destroyA'])->name('shipment-d-deleteA');
                Route::delete('/delete-so/{type}',[ShippmentD::class,'destroyBySo'])->name('shipment-d-delete-so');
                Route::get('/show/{id}',[ShippmentD::class,'show'])->name('shipment-d-show');
                Route::get('/print/{id}',[ShippmentD::class,'print'])->name('shipment-d-print');
                Route::get('/printone/{id}',[ShippmentD::class,'printone'])->name('shipment-d-printone');
                Route::post('/add-excel-a',[ShippmentD::class,'store'])->name('add-shippmentd-excel');
            });

            Route::prefix('ShipmentG')->group(function () {
                Route::get('/', [ShippmentG::class, 'index'])->name('shipment-g');
                Route::get('/add', [ShippmentG::class, 'create'])->name('shipment-g-add');
                Route::post('/store', [ShippmentG::class, 'store'])->name('shipment-g-store');
                Route::get('/template', [ShippmentG::class, 'template'])->name('shipment-g-template');
                Route::post('/import', [ShippmentG::class, 'import'])->name('shipment-g-import');
                Route::get('/show/{shipment}', [ShippmentG::class, 'show'])->name('shipment-g-show');
                Route::get('/edit/{shipment}', [ShippmentG::class, 'edit'])->name('shipment-g-edit');
                Route::put('/update/{shipment}', [ShippmentG::class, 'update'])->name('shipment-g-update');
                Route::delete('/delete/{shipment}', [ShippmentG::class, 'destroy'])->name('shipment-g-delete');
                Route::get('/print/{shipment}', [ShippmentG::class, 'print'])->name('shipment-g-print');
                Route::get('/printone/{shipment}', [ShippmentG::class, 'printOne'])->name('shipment-g-printone');
            });
            Route::prefix('ShipmentF')->group(function () {
                Route::get('/', [ShippmentF::class, 'index'])->name('shipment-f');
                Route::get('/add', [ShippmentF::class, 'create'])->name('shipment-f-add');
                Route::post('/store', [ShippmentF::class, 'store'])->name('shipment-f-store');
                Route::get('/template', [ShippmentF::class, 'template'])->name('shipment-f-template');
                Route::post('/import', [ShippmentF::class, 'import'])->name('shipment-f-import');
                Route::get('/show/{shipment}', [ShippmentF::class, 'show'])->name('shipment-f-show');
                Route::get('/edit/{shipment}', [ShippmentF::class, 'edit'])->name('shipment-f-edit');
                Route::put('/update/{shipment}', [ShippmentF::class, 'update'])->name('shipment-f-update');
                Route::delete('/delete/{shipment}', [ShippmentF::class, 'destroy'])->name('shipment-f-delete');
                Route::delete('/delete-so/{type}', [ShippmentF::class, 'destroyBySo'])->name('shipment-f-delete-so');
                Route::get('/print/{shipment}', [ShippmentF::class, 'print'])->name('shipment-f-print');
                Route::get('/printone/{shipment}', [ShippmentF::class, 'printOne'])->name('shipment-f-printone');
            });



        });
    });

    // Mapping Container & Trailler
    Route::group(['prefix' => 'Mapping', 'middleware' => ['Mapping'], 'as' => 'Mapping.'], function () {
        //admin
        Route::group(['prefix' => 'admin', 'middleware' => ['admin'], 'as' => 'admin.'], function () {

            Route::prefix('shipment')->group(function () {
                Route::get('/', [DashboardController::class, 'index'])->name('shipment');
                Route::get('/shipment/{id}', [DashboardController::class, 'show'])->name('show-shipment');
                Route::get('/delete/{id}', [DashboardController::class, 'destroy'])->name('delete-shipment');
                Route::get('shipmentcreate/{gs}', [DashboardController::class, 'create'])->name('create-shipment');
                Route::put('shipmentupdate/{id}', [DashboardController::class, 'update'])->name('update-shipment');
                Route::get('shipmentedit/{gs}', [DashboardController::class, 'edit'])->name('edit-shipment');
                Route::post('shipmentcreated', [DashboardController::class, 'store'])->name('store-shipment');
                Route::get('/export', [DashboardController::class, 'export'])->name('export-shipment');
                Route::get('/export-penilaian', [DashboardController::class, 'exporting'])->name('export-penilaian');
            });


            Route::prefix('mapping')->group(function () {
                Route::get('/mapping/{id}', [MappingController::class, 'index'])->name('maping-shipment');
                Route::get('/mapping-truk/{id}', [MappingTrukController::class, 'index'])->name('maping-shipment-truk');
            });
            Route::prefix('coil')->group(function () {
                Route::get('/coil', [CoilController::class, 'indexs'])->name('coil');
                Route::get('/coiling/{no_gs}', [CoilController::class, 'index'])->name('coiling');
                Route::get('/tambah/coil/add/{no_gs}', [CoilController::class, 'create'])->name('tambahcoil');
                Route::post('/tambah/coil/store', [CoilController::class, 'store'])->name('koil.store');
            });
            Route::prefix('mapping-truck')->group(function () {
                Route::post('/store-truck/{no_gs}', [MappingTrukController ::class, 'store'])->name('store-data-truck');
                Route::post('/store/{no_gs}', [MappingController::class, 'store'])->name('store-data');
                // Route::get('/print/{id}', [PrintController::class, 'print'])->name('print');
                Route::get('/print/{id}', [PrintController::class, 'view_pdf'])->name('print');
                Route::get('/print/{id}', [PrintController::class, 'downloadPDF'])->name('print.pdf');
                // Halaman print (seperti semula)
                Route::get('/prints/{id}', [PrintController::class, 'print'])->name('prints-map');
                // Download PDF langsung (untuk tombol download)
                Route::get('/prints/{id}/download', [PrintController::class, 'downloadPDF'])->name('prints-map-download');
                Route::get('/prints-truck/{id}', [PrintController::class, 'printtruck'])->name('prints');
            });
            // Input Data Excelx
            Route::prefix('input-excel')->group(function () {
                Route::get('/input-excel', [InputDataExcel::class, 'index'])->name('input-excel');
                Route::post('/upload-excel', [InputDataExcel::class, 'store'])->name('upload-excel');
                Route::post('/upload-koil-excel', [InputDataExcel::class, 'storekoil'])->name('upload-koil-excel');
            });

        });

        //pegawai
        Route::group(['prefix' => 'pegawai', 'middleware' => ['pegawai'], 'as' => 'pegawai.'], function () {

            Route::prefix('shipment')->group(function () {
                Route::get('/', [DashboardController::class, 'index'])->name('shipment');
                Route::get('/shipment/{id}', [DashboardController::class, 'show'])->name('show-shipment');
                Route::get('/delete/{id}', [DashboardController::class, 'destroy'])->name('delete-shipment');
                Route::get('shipmentcreate', [DashboardController::class, 'create'])->name('create-shipment');
                Route::post('shipmentcreated', [DashboardController::class, 'store'])->name('store-shipment');
            });
            Route::prefix('mapping')->group(function () {
                Route::get('/mapping/{id}', [MappingController::class, 'index'])->name('maping-shipment');
                Route::get('/mapping-truk/{id}', [MappingTrukController::class, 'index'])->name('maping-shipment-truk');
            });
            Route::prefix('coil')->group(function () {
                Route::get('/coil', [CoilController::class, 'indexs'])->name('coil');
                Route::get('/coiling/{no_gs}', [CoilController::class, 'index'])->name('coiling');
                Route::get('/tambah/coil/{no_gs}', [CoilController::class, 'create'])->name('tambahcoil');
                Route::post('/tambah/coil/store', [CoilController::class, 'store'])->name('koil.store');
            });
            Route::prefix('mapping-truck')->group(function () {
                Route::post('/store-truck/{no_gs}', [MappingTrukController ::class, 'store'])->name('store-data-truck');
                Route::post('/store/{no_gs}', [MappingController::class, 'store'])->name('store-data');
                // Route::get('/print/{id}', [PrintController::class, 'print'])->name('print');
                Route::get('/print/{id}', [PrintController::class, 'view_pdf'])->name('print');
                // Halaman print (seperti semula)
                Route::get('/prints/{id}', [PrintController::class, 'print'])->name('prints-map');
                // Download PDF langsung (untuk tombol download)
                Route::get('/prints/{id}/download', [PrintController::class, 'downloadPDF'])->name('prints-map-download');
                Route::get('/prints-truck/{id}', [PrintController::class, 'printtruck'])->name('prints');
            });
            // Input Data Excelx
            Route::prefix('input-excel')->group(function () {
                Route::get('/input-excel', [InputDataExcel::class, 'index'])->name('input-excel');
                Route::post('/upload-excel', [InputDataExcel::class, 'store'])->name('upload-excel');
                Route::post('/upload-koil-excel', [InputDataExcel::class, 'storekoil'])->name('upload-koil-excel');
            });
        });

    });

    // Form-Check
    Route::group(['prefix' => 'Form-Check', 'middleware' => ['Form-Check'], 'as' => 'Form-Check.'], function () {

        //admin
        Route::group(['prefix' => 'admin', 'middleware' => ['admin'], 'as' => 'admin.'], function () {
            //dashboard admin
            Route::get('/',[DashboardControlller::class, 'fcindex'])->name('dashboard');

            //crane
            Route::prefix('crane')->group(function () {
                Route::get('/', [CraneController::class, 'index'])->name('crane');
                Route::get('/add', [CraneController::class, 'add'])->name('crane.add');
                Route::post('/create', [CraneController::class, 'create'])->name('crane.create');
                Route::get('/print/{id}', [CraneController::class, 'print'])->name('crane.print');
                Route::get('/show/{id}', [CraneController::class, 'show'])->name('crane.show');
                Route::delete('/destroy/{id}', [CraneController::class, 'destroy'])->name('crane.destroy');
                Route::get('/export',[CraneController::class, 'exportexcel'])->name('crane.export');


            });
            //foklift
            Route::prefix('forklift')->group(function () {
                Route::get('/', [ForkliftController::class, 'index'])->name('forklift');
                Route::get('/add', [ForkliftController::class, 'add'])->name('forklift.add');
                Route::post('/create', [ForkliftController::class, 'create'])->name('forklift.create');
                Route::get('/print/{id}', [ForkliftController::class, 'print'])->name('forklift.print');
                Route::get('/show/{id}', [ForkliftController::class, 'show'])->name('forklift.show');
                Route::delete('/destroy/{id}', [ForkliftController::class, 'destroy'])->name('forklift.destroy');
                Route::get('/export',[ForkliftController::class, 'exportexcel'])->name('forklift.export');

            });

            //trailler
            Route::prefix('trailler')->group(function () {
                Route::get('/', [TraillerController::class, 'index'])->name('trailler');
                Route::get('/add', [TraillerController::class, 'add'])->name('trailler.add');
                Route::post('/create', [TraillerController::class, 'create'])->name('trailler.create');
                Route::get('/print/{id}', [TraillerController::class, 'print'])->name('trailler.print');
                Route::get('/show/{id}', [TraillerController::class, 'show'])->name('trailler.show');
                Route::delete('/destroy/{id}', [TraillerController::class, 'destroy'])->name('trailler.destroy');
                Route::get('/export', [TraillerController::class, 'export'])->name('trailler.export');

            });

            //Eup
            Route::prefix('eup')->group(function () {
                Route::get('/', [EUPController::class, 'index'])->name('eup');
                Route::get('/add', [EUPController::class, 'add'])->name('eup.add');
                Route::post('/create', [EUPController::class, 'create'])->name('eup.create');
                Route::get('/print/{id}', [EUPController::class, 'print'])->name('eup.print');
                Route::get('/export', [EUPController::class, 'export'])->name('eup.export');
                Route::get('/show/{id}', [EUPController::class, 'show'])->name('eup.show');
                Route::delete('/destroy/{id}', [EUPController::class, 'destroy'])->name('eup.destroy');
            });

            //material
            Route::prefix('material')->group(function () {
                Route::prefix('crc')->group(function () {
                    Route::get('/', [MaterialController::class, 'index_crc'])->name('crc');
                    Route::get('/add', [MaterialController::class, 'add_crc'])->name('crc.add');
                    Route::get('/export', [MaterialController::class, 'crc_export'])->name('crc.export');
                    Route::post('/create', [MaterialController::class, 'create_crc'])->name('crc.create');
                    Route::get('/print/{id}', [MaterialController::class, 'print_crc'])->name('crc.print');
                    Route::get('/show/{id}', [MaterialController::class, 'show_crc'])->name('crc.show');
                    Route::delete('/destroy/{id}', [MaterialController::class, 'destroy_crc'])->name('crc.destroy');

                });
                Route::prefix('ingot')->group(function () {
                    Route::get('/', [MaterialController::class, 'index_ingot'])->name('ingot');
                    Route::get('/add', [MaterialController::class, 'add_ingot'])->name('ingot.add');
                    Route::get('/export', [MaterialController::class, 'ingot_export'])->name('ingot.export');
                    Route::post('/create', [MaterialController::class, 'create_ingot'])->name('ingot.create');
                    Route::get('/print/{id}', [MaterialController::class, 'print_ingot'])->name('ingot.print');
                    Route::get('/show/{id}', [MaterialController::class, 'show_ingot'])->name('ingot.show');
                    Route::delete('/destroy/{id}', [MaterialController::class, 'destroy_ingot'])->name('ingot.destroy');


                });
                Route::prefix('resin')->group(function () {
                    Route::get('/', [MaterialController::class, 'index_resin'])->name('resin');
                    Route::get('/add', [MaterialController::class, 'add_resin'])->name('resin.add');
                    Route::get('/export', [MaterialController::class, 'resin_export'])->name('resin.export');
                    Route::post('/create', [MaterialController::class, 'create_resin'])->name('resin.create');
                    Route::get('/print/{id}', [MaterialController::class, 'print_resin'])->name('resin.print');
                    Route::get('/show/{id}', [MaterialController::class, 'show_resin'])->name('resin.show');
                    Route::delete('/destroy/{id}', [MaterialController::class, 'destroy_resin'])->name('resin.destroy');
                });
            });

        });

        // Pegawai routes group with middleware and prefix
        Route::group(['prefix' => 'pegawai', 'middleware' => ['pegawai'], 'as' => 'pegawai.'], function () {

            Route::get('/',[DashboardControlller::class, 'fc_pegawai'])->name('dashboard');

            //crane
            Route::prefix('crane')->group(function () {
                Route::get('/', [CraneController::class, 'index'])->name('crane');
                Route::get('/add', [CraneController::class, 'add'])->name('crane.add');
                Route::post('/create', [CraneController::class, 'create'])->name('crane.create');
                Route::get('/print/{id}', [CraneController::class, 'print'])->name('crane.print');
                Route::get('/show/{id}', [CraneController::class, 'show'])->name('crane.show');


            });
            //foklift
            Route::prefix('forklift')->group(function () {
                Route::get('/', [ForkliftController::class, 'index'])->name('forklift');
                Route::get('/add', [ForkliftController::class, 'add'])->name('forklift.add');
                Route::post('/create', [ForkliftController::class, 'create'])->name('forklift.create');
                Route::get('/print/{id}', [ForkliftController::class, 'print'])->name('forklift.print');
                Route::get('/show/{id}', [ForkliftController::class, 'show'])->name('forklift.show');

            });

            //trailler
            Route::prefix('trailler')->group(function () {
                Route::get('/', [TraillerController::class, 'index'])->name('trailler');
                Route::get('/add', [TraillerController::class, 'add'])->name('trailler.add');
                Route::post('/create', [TraillerController::class, 'create'])->name('trailler.create');
                Route::get('/print/{id}', [TraillerController::class, 'print'])->name('trailler.print');
                Route::get('/show/{id}', [TraillerController::class, 'show'])->name('trailler.show');

            });

            //material
            Route::prefix('material')->group(function () {
                Route::prefix('crc')->group(function () {
                    Route::get('/', [MaterialController::class, 'index_crc'])->name('crc');
                    Route::get('/add', [MaterialController::class, 'add_crc'])->name('crc.add');
                    Route::post('/create', [MaterialController::class, 'create_crc'])->name('crc.create');
                    Route::get('/print/{id}', [MaterialController::class, 'print_crc'])->name('crc.print');
                    Route::get('/show/{id}', [MaterialController::class, 'show_crc'])->name('crc.show');
                });
                Route::prefix('ingot')->group(function () {
                    Route::get('/', [MaterialController::class, 'index_ingot'])->name('ingot');
                    Route::get('/add', [MaterialController::class, 'add_ingot'])->name('ingot.add');
                    Route::post('/create', [MaterialController::class, 'create_ingot'])->name('ingot.create');
                    Route::get('/print/{id}', [MaterialController::class, 'print_ingot'])->name('ingot.print');

                });
                Route::prefix('resin')->group(function () {
                    Route::get('/', [MaterialController::class, 'index_resin'])->name('resin');
                    Route::get('/add', [MaterialController::class, 'add_resin'])->name('resin.add');
                    Route::post('/create', [MaterialController::class, 'create_resin'])->name('resin.create');
                    Route::get('/print/{id}', [MaterialController::class, 'print_resin'])->name('resin.print');

                });
            });
            //Eup
            Route::prefix('eup')->group(function () {
                Route::get('/', [EUPController::class, 'index'])->name('eup');
                Route::get('/add', [EUPController::class, 'add'])->name('eup.add');
                Route::post('/create', [EUPController::class, 'create'])->name('eup.create');
                Route::get('/print/{id}', [EUPController::class, 'print'])->name('eup.print');
                Route::get('/show/{id}', [EUPController::class, 'show'])->name('eup.show');
            });
        });
    });

    // Open-Packing
    Route::group(['prefix' => 'Open-Packing', 'middleware' => ['Open-Packing'], 'as' => 'Open-Packing.'], function () {


        Route::group(['prefix' => 'admin', 'middleware' => ['admin'], 'as' => 'admin.'], function () {
            Route::get('/',[DashboardControlller::class, 'op_admin'])->name('dashboard');
            Route::get('/backup',[OpenPackController::class, 'backup'])->name('backup');
            Route::prefix('packing')->group(function () {
                Route::get('/',[OpenPackController::class, 'index'])->name('packing');
                Route::get('/add',[OpenPackController::class, 'add'])->name('packing.add');
                Route::post('/store',[OpenPackController::class,'store'])->name('packing.store');
                Route::get('/add-gm',[OpenPackController::class, 'add_gm'])->name('packing.add.gm');
                Route::post('/store/gm',[OpenPackController::class,'store_gm'])->name('packing.store.gm');
                Route::get('/show/{gm}',[OpenPackController::class, 'show'])->name('packing.show');
                Route::get('/edit/{id}',[OpenPackController::class, 'edit'])->name('packing.edit');
                Route::put('/checks/{gm}',[OpenPackController::class, 'checks'])->name('packing.checks');
                Route::get('/update',[OpenPackController::class, 'update'])->name('packing.update');
                Route::get('/delete/{id}',[OpenPackController::class, 'delete'])->name('packing.delete');
                Route::get('/delete/gm/{id}',[OpenPackController::class, 'delete_gm'])->name('packing.delete.gm');
                Route::get('/print/{gm}',[OpenPackController::class, 'print'])->name('packing.print');
                Route::get('/download/{gm}',[OpenPackController::class, 'download'])->name('packing.download');
                Route::post('/excel',[OpenPackController::class,'excel'])->name('packing.excel');
            });
        });
        Route::group(['prefix' => 'pegawai', 'middleware' => ['pegawai'], 'as' => 'pegawai.'], function () {
            Route::get('/',[DashboardControlller::class, 'op_pegawai'])->name('dashboard');

            Route::prefix('packing')->group(function () {
                Route::get('/',[OpenPackController::class, 'index'])->name('packing');
                Route::get('/add',[OpenPackController::class, 'add'])->name('packing.add');
                Route::post('/store',[OpenPackController::class,'store'])->name('packing.store');
                Route::get('/add-gm/{gm}',[OpenPackController::class, 'add_gm'])->name('packing.add.gm');
                Route::post('/store/gm',[OpenPackController::class,'store_gm'])->name('packing.store.gm');
            });
        });
    });

    // Supply
    Route::group(['prefix' => 'Supply', 'middleware' => ['Supply'], 'as' => 'Supply.'], function () {


        Route::group(['prefix' => 'admin', 'middleware' => ['admin'], 'as' => 'admin.'], function () {
            Route::get('/',[DashboardControlller::class, 'sp_admin'])->name('dashboard');
            Route::prefix('supply')->group(function () {
                Route::get('/',[SupplyController::class, 'index'])->name('supply');
                Route::get('/add',[SupplyController::class, 'add'])->name('supply.add');
                Route::post('/store',[SupplyController::class,'store'])->name('supply.store');
                Route::get('/add-gm/{gm}',[SupplyController::class, 'add_gm'])->name('supply.add.gm');
                Route::post('/store/gm',[SupplyController::class,'store_gm'])->name('supply.store.gm');
                Route::get('/show/{gm}',[SupplyController::class, 'show'])->name('supply.show');
                Route::get('/edit/{id}',[SupplyController::class, 'edit'])->name('supply.edit');
                Route::get('/update',[SupplyController::class, 'update'])->name('supply.update');
                Route::get('/delete/{id}',[SupplyController::class, 'delete'])->name('supply.delete');
                Route::get('/print/{gm}',[SupplyController::class, 'print'])->name('supply.print');
            });
        });
        Route::group(['prefix' => 'pegawai', 'middleware' => ['pegawai'], 'as' => 'pegawai.'], function () {
            Route::get('/',[DashboardControlller::class, 'op_pegawai'])->name('dashboard');

            Route::prefix('packing')->group(function () {
                Route::get('/',[OpenPackController::class, 'index'])->name('packing');
                Route::get('/add',[OpenPackController::class, 'add'])->name('packing.add');
                Route::post('/store',[OpenPackController::class,'store'])->name('packing.store');
                Route::get('/add-gm/{gm}',[OpenPackController::class, 'add_gm'])->name('packing.add.gm');
                Route::post('/store/gm',[OpenPackController::class,'store_gm'])->name('packing.store.gm');
            });
        });
    });

    // Packing-List
    Route::group(['prefix' => 'Packing-List', 'middleware' => ['Packing-List'], 'as' => 'Packing-List.'], function () {


        Route::group(['prefix' => 'admin', 'middleware' => ['admin'], 'as' => 'admin.'], function () {
            Route::get('/',[DashboardControlller::class, 'pl_admin'])->name('dashboard');
            Route::prefix('list')->group(function () {
                Route::get('/',[PListController::class, 'index'])->name('list');
                Route::get('/add',[PListController::class, 'add'])->name('list.add');
                Route::post('/store',[PListController::class,'store'])->name('list.store');
                Route::get('/add-gm/{gm}',[PListController::class, 'add_gm'])->name('list.add.gm');
                Route::post('/store/gm',[PListController::class,'store_gm'])->name('list.store.gm');
                Route::get('/show/{gm}',[PListController::class, 'show'])->name('list.show');
                Route::get('/edit/{id}',[PListController::class, 'edit'])->name('list.edit');
                Route::post('/update',[PListController::class, 'update'])->name('list.update');
                Route::get('/delete/{id}',[PListController::class, 'delete'])->name('list.delete');
                Route::get('/print/{gm}',[PListController::class, 'print'])->name('list.print');
                Route::delete('/clearall',[PListController::class, 'clearall'])->name('list.clearall');

            });
            Route::prefix('database')->group(function () {
                Route::get('/',[PListController::class, 'db'])->name('database');
                Route::get('/add',[PListController::class, 'db_add'])->name('database.add');
                Route::post('/store',[PListController::class, 'db_store'])->name('database.store');
                Route::post('/store-excel',[PListController::class, 'db_store_excel'])->name('database.store.excel');
                Route::get('/edit/{id}',[PListController::class, 'db_edit'])->name('database.edit');
                Route::put('/update/{id}',[PListController::class, 'db_update'])->name('database.update');
                Route::put('/update/{id}',[PListController::class, 'db_update'])->name('database.update');
                Route::delete('/delete/{id}',[PListController::class, 'db_destroy'])->name('database.destroy');
                Route::delete('/clear',[PListController::class, 'db_clear'])->name('database.clear');
                Route::get('/confirmation',[PListController::class, 'confir'])->name('database.confir');
                Route::prefix('gm')->group(function () {
                    Route::get('/',[PListController::class, 'db_gm'])->name('gm');
                    Route::get('/add',[PListController::class, 'db_add_gm'])->name('gm.add');
                    Route::post('/store',[PListController::class, 'db_store_gm'])->name('gm.store');
                    Route::post('/store/excel',[PListController::class, 'db_store_excel_gm'])->name('gm.excel.store');
                    Route::post('/store/excel1',[PListController::class, 'db_store_excel_gm1'])->name('gm.excel.store1');
                    Route::get('/edit/{id}',[PListController::class, 'db_edit_gm'])->name('gm.edit');
                    Route::put('/update/{id}',[PListController::class, 'db_update_gm'])->name('gm.update');
                    Route::delete('/delete/{id}',[PListController::class, 'db_delete_gm'])->name('gm.delete');
                    Route::delete('/clear',[PListController::class, 'db_clear_gm'])->name('gm.clear');
                });

            });

            Route::prefix('hasil')->group(function () {
                Route::get('/',[PListController::class, 'hasil_group'])->name('hasil');
                Route::get('/show/{ket}',[PListController::class, 'hasil'])->name('hasil.shows');
                Route::get('/add',[PListController::class, 'hasil_add'])->name('hasil.add');
                Route::post('/store',[PListController::class, 'hasil_store'])->name('hasil.store');
                Route::get('/download/{ket}',[PListController::class, 'exportexcel'])->name('hasil.export');
                Route::get('/download',[PListController::class, 'exportexcels'])->name('hasil.exports');
            });

        });

    });

    //Kendaraan
    Route::group(['prefix' => 'Kendaraan', 'middleware' => ['Kendaraan'], 'as' => 'Kendaraan.'], function () {
        Route::group(['prefix' => 'admin', 'middleware' => ['admin'], 'as' => 'admin.'], function () {
            Route::get('/',[DashboardControlller::class, 'k_admin'])->name('dashboard');
            Route::get('/print/{id}',[KendaraanController::class, 'print'])->name('print');
            Route::get('/export',[KendaraanController::class, 'export'])->name('export');
            Route::prefix('check')->group(function () {
                Route::get('/check',[KendaraanController::class, 'add'])->name('check.add');
                Route::post('/store',[KendaraanController::class, 'store'])->name('check.store');
                Route::post('/autosave', [KendaraanController::class, 'autosave'])->name('kendaraan.autosave');
                Route::put('/update/{id}', [KendaraanController::class, 'update'])->name('kendaraan.update');
                Route::delete('/delete/{id}', [KendaraanController::class, 'delete'])->name('kendaraan.delete');
            });

        });
        Route::group(['prefix' => 'pegawai', 'middleware' => ['pegawai'], 'as' => 'pegawai.'], function () {
            Route::get('/',[DashboardControlller::class, 'k_pegawai'])->name('dashboard');
            Route::get('/print/{id}',[KendaraanController::class, 'print'])->name('print');

            Route::prefix('check')->group(function () {
                Route::get('/check',[KendaraanController::class, 'add'])->name('check.add');
                Route::post('/store',[KendaraanController::class, 'store'])->name('check.store');
                Route::post('/autosave', [KendaraanController::class, 'autosave'])->name('kendaraan.autosave');
                Route::put('/update/{id}', [KendaraanController::class, 'update'])->name('kendaraan.update');
                Route::delete('/delete/{id}', [KendaraanController::class, 'delete'])->name('kendaraan.delete');
            });

        });

    });

    //Scan-Layout
    Route::group(['prefix' => 'Scan-Layout', 'middleware' => ['Scan-Layout'], 'as' => 'Scan-Layout.'], function () {
        Route::group(['prefix' => 'admin', 'middleware' => ['admin'], 'as' => 'admin.'], function () {
            Route::get('/',[DashboardControlller::class, 'a_scan'])->name('dashboard');

            Route::prefix('scan')->group(function () {
                Route::get('/',[ScanLayoutController::class, 'index'])->name('scan');
                Route::get('/add',[ScanLayoutController::class, 'add'])->name('scan.add');
                Route::get('/export',[ScanLayoutController::class, 'export'])->name('scan.export');
                Route::post('/store',[ScanLayoutController::class, 'store'])->name('scan.store');
                Route::put('/update/{id}',[ScanLayoutController::class, 'update'])->name('scan.update');
                Route::delete('/delete/{id}',[ScanLayoutController::class, 'delete'])->name('scan.delete');

            });

        });
        Route::group(['prefix' => 'pegawai', 'middleware' => ['pegawai'], 'as' => 'pegawai.'], function () {
            Route::get('/',[DashboardControlller::class, 'a_scan'])->name('dashboard');

            Route::prefix('scan')->group(function () {
                Route::get('/',[ScanLayoutController::class, 'index'])->name('scan');
                Route::get('/add',[ScanLayoutController::class, 'add'])->name('scan.add');
                Route::get('/export',[ScanLayoutController::class, 'export'])->name('scan.export');
                Route::post('/store',[ScanLayoutController::class, 'store'])->name('scan.store');
                Route::put('/update/{id}',[ScanLayoutController::class, 'update'])->name('scan.update');
                Route::delete('/delete/{id}',[ScanLayoutController::class, 'delete'])->name('scan.delete');

            });
        });

    });

    //Coil Damage
    Route::group(['prefix' => 'Coil-Damage', 'middleware' => ['Coil-Damage'], 'as' => 'Coil-Damage.'], function () {
        Route::group(['prefix' => 'admin', 'middleware' => ['admin'], 'as' => 'admin.'], function () {
            Route::get('/',[DashboardControlller::class, 'coil_damage'])->name('dashboard');

            Route::prefix('damage')->group(function () {
                Route::get('/',[CoilDamageController::class, 'index'])->name('damage');
                Route::get('/add',[CoilDamageController::class, 'add'])->name('damage.add');
                Route::get('/export',[CoilDamageController::class, 'export'])->name('damage.export');
                Route::post('/store',[CoilDamageController::class, 'store'])->name('damage.store');
                Route::put('/update/{id}',[CoilDamageController::class, 'update'])->name('damage.update');
                Route::delete('/delete/{id}',[CoilDamageController::class, 'delete'])->name('damage.delete');
            });

        });
        Route::group(['prefix' => 'pegawai', 'middleware' => ['pegawai'], 'as' => 'pegawai.'], function () {
            Route::get('/',[DashboardControlller::class, 'coil_damage'])->name('dashboard');

            Route::prefix('damage')->group(function () {
                Route::get('/',[CoilDamageController::class, 'index'])->name('damage');
                Route::get('/add',[CoilDamageController::class, 'add'])->name('damage.add');
                Route::get('/export',[CoilDamageController::class, 'export'])->name('damage.export');
                Route::post('/store',[CoilDamageController::class, 'store'])->name('damage.store');
                Route::put('/update/{id}',[CoilDamageController::class, 'update'])->name('damage.update');
                Route::delete('/delete/{id}',[CoilDamageController::class, 'delete'])->name('damage.delete');
            });
        });

    });

    //Packing L08
    Route::group(['prefix' => 'L-08', 'middleware' => ['L-08'], 'as' => 'L-08.'], function () {
        Route::group(['prefix' => 'admin', 'middleware' => ['admin'], 'as' => 'admin.'], function () {
            Route::get('/',[DashboardControlller::class, 'l_08'])->name('dashboard');

            Route::prefix('damage')->group(function () {
                Route::get('/',[PackingL08Controller::class, 'index'])->name('damage');
                Route::get('/add',[PackingL08Controller::class, 'add'])->name('damage.add');
                Route::get('/export',[PackingL08Controller::class, 'export'])->name('damage.export');
                Route::post('/store',[PackingL08Controller::class, 'store'])->name('damage.store');
                Route::put('/update/{id}',[PackingL08Controller::class, 'update'])->name('damage.update');
                Route::delete('/delete/{id}',[PackingL08Controller::class, 'delete'])->name('damage.delete');
            });
            Route::prefix('rekap')->group(function () {
                Route::get('/',[RekapController::class, 'index'])->name('rekap');
                Route::post('/upload',[RekapController::class, 'upload'])->name('rekap.upload');
                Route::get('/detail/{so}',[RekapController::class, 'detail'])->name('rekap.detail');
                Route::put('/rekap/detail/{id}', [RekapController::class, 'update'])->name('rekap.detail.find');
                Route::get('/delete/{so}',[RekapController::class, 'delete'])->name('rekap.delete');
                // Route::get('/search', [PackingL08Controller::class, 'search'])->name('rekap.search');
                Route::get('/search-attributes', [PackingL08Controller::class, 'searchAttributes'])->name('search.attributes');

            });

        });
        Route::group(['prefix' => 'pegawai', 'middleware' => ['pegawai'], 'as' => 'pegawai.'], function () {
            Route::get('/',[DashboardControlller::class, 'l_08'])->name('dashboard');

            Route::prefix('damage')->group(function () {
                Route::get('/',[PackingL08Controller::class, 'index'])->name('damage');
                Route::get('/add',[PackingL08Controller::class, 'add'])->name('damage.add');
                Route::get('/export',[PackingL08Controller::class, 'export'])->name('damage.export');
                Route::post('/store',[PackingL08Controller::class, 'store'])->name('damage.store');
                Route::put('/update/{id}',[PackingL08Controller::class, 'update'])->name('damage.update');
                Route::delete('/delete/{id}',[PackingL08Controller::class, 'delete'])->name('damage.delete');
            });
            Route::prefix('rekap')->group(function () {
                Route::get('/',[RekapController::class, 'index'])->name('rekap');
                Route::post('/upload',[RekapController::class, 'upload'])->name('rekap.upload');
                Route::get('/detail/{so}',[RekapController::class, 'detail'])->name('rekap.detail');
                Route::get('/delete/{so}',[RekapController::class, 'delete'])->name('rekap.delete');
            });
        });

    });

//endautologout
});




// Modul Kapasitas Routes
use App\Http\Controllers\KapasitasDashboardController;
use App\Http\Controllers\KapasitasStockController;
use App\Http\Controllers\KapasitasCategoryFilterController;
use App\Http\Controllers\KapasitasController;
use App\Http\Controllers\KelolaKapasitasController;

Route::group(['prefix' => 'modul-kapasitas', 'middleware' => ['Modul-Kapasitas'], 'as' => 'modul-kapasitas.'], function () {
    Route::get('/dashboard', [KapasitasDashboardController::class, 'index'])->name('dashboard');

    // Kategori Filter Routes
    Route::get('/filter-kategori', [KapasitasCategoryFilterController::class, 'index'])->name('filter-kategori');
    Route::post('/filter-kategori', [KapasitasCategoryFilterController::class, 'store'])->name('filter-kategori.store');
    Route::delete('/filter-kategori/{id}', [KapasitasCategoryFilterController::class, 'destroy'])->name('filter-kategori.destroy');

    Route::get('/input-harian', [KapasitasStockController::class, 'index'])->name('input-harian');
    Route::post('/input-harian/import', [KapasitasStockController::class, 'import'])->name('input-harian.import');
    Route::delete('/input-harian/delete-source', [KapasitasStockController::class, 'destroySource'])->name('input-harian.delete-source');
    Route::get('/input-harian/check-sources', [KapasitasStockController::class, 'checkImportedSources'])->name('input-harian.check-sources');

    // Kapasitas Routes
    Route::get('/kapasitas/crc', [KapasitasController::class, 'crc'])->name('kapasitas.crc');
    Route::get('/kapasitas/barang-jadi', [KapasitasController::class, 'barangJadi'])->name('kapasitas.barang-jadi');

    // Kelola Kapasitas
    Route::get('/kelola/kapasitas', [KelolaKapasitasController::class, 'index'])->name('kelola-kapasitas');
    Route::post('/kelola/kapasitas', [KelolaKapasitasController::class, 'store'])->name('kelola-kapasitas.store');
});

// Modul Verifikasi Timbangan Open Pack
use App\Http\Controllers\VerifikasiTimbanganController;

Route::group(['prefix' => 'verifikasi-timbangan', 'middleware' => ['Verifikasi-Timbangan'], 'as' => 'verifikasi-timbangan.'], function () {
    Route::get('/', [VerifikasiTimbanganController::class, 'index'])->name('index');
    Route::post('/store', [VerifikasiTimbanganController::class, 'store'])->name('store');
    Route::put('/update/{id}', [VerifikasiTimbanganController::class, 'update'])->name('update');
    Route::delete('/destroy/{id}', [VerifikasiTimbanganController::class, 'destroy'])->name('destroy');
    Route::get('/export', [VerifikasiTimbanganController::class, 'export'])->name('export');
});

// Modul Setting Break Bulk
use App\Http\Controllers\BreakBulkController;

Route::group(['prefix' => 'break-bulk', 'middleware' => ['Setting-Break-Bulk'], 'as' => 'break-bulk.'], function () {
    Route::get('/', [BreakBulkController::class, 'welcome'])->name('index');
    Route::post('/select-tittle', [BreakBulkController::class, 'selectTittle'])->name('select-tittle');
    Route::put('/tittle/{id}', [BreakBulkController::class, 'updateTittle'])->name('tittle.update');
    Route::get('/dashboard', [BreakBulkController::class, 'index'])->name('dashboard');
    
    // Menu Scan
    Route::get('/scan', [BreakBulkController::class, 'scan'])->name('scan');
    Route::get('/export-excel', [BreakBulkController::class, 'exportExcel'])->name('scan.export-excel');
    Route::post('/scan/store', [BreakBulkController::class, 'storeScan'])->name('scan.store');
    Route::delete('/scan/destroy/{id}', [BreakBulkController::class, 'destroyScan'])->name('scan.destroy');
    Route::delete('/scan/destroy-all', [BreakBulkController::class, 'destroyAllScan'])->name('scan.destroy-all');
    Route::get('/cek-atribut/{atribut}', [BreakBulkController::class, 'cekAtribut'])->name('cek-atribut');
    Route::get('/cek-trailer/{trailer}', [BreakBulkController::class, 'cekTrailer'])->name('cek-trailer');

    // Menu Tambah Data (Excel)
    Route::get('/tambah-data', [BreakBulkController::class, 'tambahData'])->name('tambah-data');
    Route::get('/tambah-data/export-excel', [BreakBulkController::class, 'exportTambahData'])->name('tambah-data.export-excel');
    Route::post('/import', [BreakBulkController::class, 'importExcel'])->name('import');
    Route::put('/update/{id}', [BreakBulkController::class, 'update'])->name('update');
    Route::delete('/destroy/{id}', [BreakBulkController::class, 'destroy'])->name('destroy');
    Route::delete('/destroy-all', [BreakBulkController::class, 'destroyAll'])->name('destroy-all');
    Route::get('/template-excel', [BreakBulkController::class, 'downloadTemplate'])->name('template-excel');
    
    // Menu Tonase
    Route::get('/tonase', [BreakBulkController::class, 'tonase'])->name('tonase');

    // Menu Master Data (Admin/Superadmin)
    Route::get('/master-data', [BreakBulkController::class, 'masterData'])->name('master-data');
    Route::post('/master-data/store', [BreakBulkController::class, 'storeMaster'])->name('master-data.store');
    Route::delete('/master-data/destroy/{id}', [BreakBulkController::class, 'destroyMaster'])->name('master-data.destroy');
});
