<?php

use App\Http\Controllers\Admfak\DashboardController as AdmfakDashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Bprs\DashboardController as BprsDashboardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Kantin\DashboardController as KantinDashboardController;
use App\Http\Controllers\Kantin\SettingAkunController as KantinSettingAkunController;
use App\Http\Controllers\Kantin\TapBelanjaController;
use App\Http\Controllers\Kantin\TransaksiController as KantinTransaksiController;
use App\Http\Controllers\Kasir\DashboardController as KasirDashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\SiswaSuggestController;
use App\Http\Controllers\Yayasan\BlokirKartuController;
use App\Http\Controllers\Yayasan\BuatTagihanExcelController;
use App\Http\Controllers\Yayasan\CashlessPencairanController;
use App\Http\Controllers\Yayasan\CashlessRekapController;
use App\Http\Controllers\Yayasan\CashlessTransaksiController;
use App\Http\Controllers\Yayasan\CekTagihanPembayaranController;
use App\Http\Controllers\Yayasan\DashboardController as YayasanDashboardController;
use App\Http\Controllers\Yayasan\DataPembayaranController;
use App\Http\Controllers\Yayasan\DataSiswaController;
use App\Http\Controllers\Yayasan\DataTransferVaController;
use App\Http\Controllers\Yayasan\ExportImportDataController;
use App\Http\Controllers\Yayasan\KelolaKantinController;
use App\Http\Controllers\Yayasan\ManualPembayaranController;
use App\Http\Controllers\Yayasan\MasterAkunSekolahController;
use App\Http\Controllers\Yayasan\MasterKelasController;
use App\Http\Controllers\Yayasan\MasterSekolahController;
use App\Http\Controllers\Yayasan\MasterTagihanController;
use App\Http\Controllers\Yayasan\MasterTahunAkademikController;
use App\Http\Controllers\Yayasan\PindahKelasController;
use App\Http\Controllers\Yayasan\SaldoVaController;
use App\Http\Controllers\Yayasan\SettingAkunController;
use App\Http\Controllers\Yayasan\SettingBatasanController;
use App\Http\Controllers\Yayasan\SettingKartuController;
use App\Http\Controllers\Yayasan\TagihanLunasController;
use App\Http\Controllers\Yayasan\TagihanSiswaController;
use App\Http\Controllers\Yayasan\UpdateWaWalsanController;
use App\Models\CyberKey;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = Auth::user();

    if ($user instanceof CyberKey) {
        return redirect()->route($user->homeRoute());
    }

    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/siswa/suggest', SiswaSuggestController::class)
        ->middleware('throttle:60,1')
        ->name('siswa.suggest');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::middleware('yayasan')->prefix('yayasan')->name('yayasan.')->group(function () {
        Route::get('/', YayasanDashboardController::class)->name('dashboard');
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');

        Route::prefix('master/sekolah')->name('master.sekolah.')->group(function () {
            Route::get('/', [MasterSekolahController::class, 'index'])->name('index');
            Route::get('/create', [MasterSekolahController::class, 'create'])->name('create');
            Route::post('/', [MasterSekolahController::class, 'store'])->name('store');
        });

        Route::prefix('master/akun-sekolah')->name('master.akun-sekolah.')->group(function () {
            Route::get('/', [MasterAkunSekolahController::class, 'index'])->name('index');
            Route::get('/create', [MasterAkunSekolahController::class, 'create'])->name('create');
            Route::post('/', [MasterAkunSekolahController::class, 'store'])->name('store');
            Route::post('/{cyberKey}/reset-password', [MasterAkunSekolahController::class, 'resetPassword'])->name('reset-password');
        });

        Route::prefix('master/kelas')->name('master.kelas.')->group(function () {
            Route::get('/', [MasterKelasController::class, 'index'])->name('index');
            Route::get('/create', [MasterKelasController::class, 'create'])->name('create');
            Route::post('/', [MasterKelasController::class, 'store'])->name('store');
        });

        Route::prefix('master/tahun-akademik')->name('master.tahun-akademik.')->group(function () {
            Route::get('/', [MasterTahunAkademikController::class, 'index'])->name('index');
            Route::get('/create', [MasterTahunAkademikController::class, 'create'])->name('create');
            Route::post('/', [MasterTahunAkademikController::class, 'store'])->name('store');
        });

        Route::prefix('master/tagihan')->name('master.tagihan.')->group(function () {
            Route::get('/', [MasterTagihanController::class, 'index'])->name('index');
            Route::get('/create', [MasterTagihanController::class, 'create'])->name('create');
            Route::post('/', [MasterTagihanController::class, 'store'])->name('store');
            Route::patch('/{tagihan}', [MasterTagihanController::class, 'update'])->name('update');
        });

        Route::prefix('export-import')->name('export-import.')->group(function () {
            Route::get('/', [ExportImportDataController::class, 'index'])->name('index');
            Route::get('/template', [ExportImportDataController::class, 'template'])->name('template');
            Route::post('/upload', [ExportImportDataController::class, 'upload'])->name('upload');
            Route::get('/preview', [ExportImportDataController::class, 'preview'])->name('preview');
            Route::post('/confirm', [ExportImportDataController::class, 'confirm'])->name('confirm');
            Route::get('/result', [ExportImportDataController::class, 'result'])->name('result');
            Route::post('/cancel', [ExportImportDataController::class, 'cancel'])->name('cancel');
        });

        Route::prefix('data-siswa')->name('data-siswa.')->group(function () {
            Route::get('/', [DataSiswaController::class, 'index'])->name('index');
            Route::post('/{siswa}/reset-password', [DataSiswaController::class, 'resetPassword'])->name('reset-password');
        });

        Route::prefix('pindah-kelas')->name('pindah-kelas.')->group(function () {
            Route::get('/', [PindahKelasController::class, 'index'])->name('index');
            Route::post('/move', [PindahKelasController::class, 'move'])->name('move');
        });

        Route::prefix('update-wa-walsan')->name('update-wa-walsan.')->group(function () {
            Route::get('/', [UpdateWaWalsanController::class, 'index'])->name('index');
            Route::get('/template', [UpdateWaWalsanController::class, 'template'])->name('template');
            Route::post('/open', [UpdateWaWalsanController::class, 'open'])->name('open');
            Route::post('/update', [UpdateWaWalsanController::class, 'update'])->name('update');
            Route::post('/cancel', [UpdateWaWalsanController::class, 'cancel'])->name('cancel');
        });

        Route::get('/keuangan/tagihan-siswa', [TagihanSiswaController::class, 'index'])->name('tagihan-siswa.index');
        Route::get('/keuangan/manual-pembayaran', [ManualPembayaranController::class, 'index'])->name('manual-pembayaran.index');
        Route::post('/keuangan/manual-pembayaran', [ManualPembayaranController::class, 'store'])->name('manual-pembayaran.store');
        Route::get('/keuangan/cek-tagihan-pembayaran', [CekTagihanPembayaranController::class, 'index'])->name('cek-tagihan-pembayaran.index');
        Route::get('/keuangan/tagihan-lunas', [TagihanLunasController::class, 'index'])->name('tagihan-lunas.index');
        Route::get('/keuangan/data-pembayaran', [DataPembayaranController::class, 'index'])->name('data-pembayaran.index');
        Route::get('/keuangan/data-transfer-va', [DataTransferVaController::class, 'index'])->name('data-transfer-va.index');
        Route::get('/keuangan/saldo-va-spp', [SaldoVaController::class, 'spp'])->name('saldo-va-spp.index');
        Route::get('/keuangan/saldo-va-saku', [SaldoVaController::class, 'saku'])->name('saldo-va-saku.index');

        Route::prefix('cashless')->name('cashless.')->group(function () {
            Route::get('/setting-batasan', [SettingBatasanController::class, 'index'])->name('setting-batasan.index');
            Route::post('/setting-batasan', [SettingBatasanController::class, 'store'])->name('setting-batasan.store');

            Route::get('/setting-kartu', [SettingKartuController::class, 'index'])->name('setting-kartu.index');
            Route::post('/setting-kartu', [SettingKartuController::class, 'store'])->name('setting-kartu.store');
            Route::get('/setting-kartu/template', [SettingKartuController::class, 'template'])->name('setting-kartu.template');
            Route::post('/setting-kartu/open', [SettingKartuController::class, 'open'])->name('setting-kartu.open');
            Route::post('/setting-kartu/update-import', [SettingKartuController::class, 'updateImport'])->name('setting-kartu.update-import');
            Route::post('/setting-kartu/cancel-import', [SettingKartuController::class, 'cancelImport'])->name('setting-kartu.cancel-import');

            Route::get('/blokir-kartu', [BlokirKartuController::class, 'index'])->name('blokir-kartu.index');
            Route::post('/blokir-kartu/blokir', [BlokirKartuController::class, 'updateBlokir'])->name('blokir-kartu.blokir');
            Route::post('/blokir-kartu/ganti-pin', [BlokirKartuController::class, 'updatePin'])->name('blokir-kartu.ganti-pin');

            Route::get('/kelola-kantin', [KelolaKantinController::class, 'index'])->name('kelola-kantin.index');
            Route::post('/kelola-kantin', [KelolaKantinController::class, 'store'])->name('kelola-kantin.store');
            Route::post('/kelola-kantin/reset-password', [KelolaKantinController::class, 'resetPassword'])->name('kelola-kantin.reset-password');

            Route::get('/transaksi', [CashlessTransaksiController::class, 'index'])->name('transaksi.index');
            Route::get('/rekap', [CashlessRekapController::class, 'index'])->name('rekap.index');
        });

        Route::get('/setting-akun', [SettingAkunController::class, 'edit'])->name('setting-akun.edit');
        Route::put('/setting-akun', [SettingAkunController::class, 'update'])->name('setting-akun.update');
    });

    Route::middleware('admfak')->prefix('admfak')->name('admfak.')->group(function () {
        Route::get('/', AdmfakDashboardController::class)->name('dashboard');
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');

        Route::prefix('master/kelas')->name('master.kelas.')->group(function () {
            Route::get('/', [MasterKelasController::class, 'index'])->name('index');
            Route::get('/create', [MasterKelasController::class, 'create'])->name('create');
            Route::post('/', [MasterKelasController::class, 'store'])->name('store');
        });

        Route::prefix('master/tagihan')->name('master.tagihan.')->group(function () {
            Route::get('/', [MasterTagihanController::class, 'index'])->name('index');
            Route::get('/create', [MasterTagihanController::class, 'create'])->name('create');
            Route::post('/', [MasterTagihanController::class, 'store'])->name('store');
            Route::patch('/{tagihan}', [MasterTagihanController::class, 'update'])->name('update');
        });

        Route::prefix('export-import')->name('export-import.')->group(function () {
            Route::get('/', [ExportImportDataController::class, 'index'])->name('index');
            Route::get('/template', [ExportImportDataController::class, 'template'])->name('template');
            Route::post('/upload', [ExportImportDataController::class, 'upload'])->name('upload');
            Route::get('/preview', [ExportImportDataController::class, 'preview'])->name('preview');
            Route::post('/confirm', [ExportImportDataController::class, 'confirm'])->name('confirm');
            Route::get('/result', [ExportImportDataController::class, 'result'])->name('result');
            Route::post('/cancel', [ExportImportDataController::class, 'cancel'])->name('cancel');
        });

        Route::prefix('data-siswa')->name('data-siswa.')->group(function () {
            Route::get('/', [DataSiswaController::class, 'index'])->name('index');
            Route::post('/{siswa}/reset-password', [DataSiswaController::class, 'resetPassword'])->name('reset-password');
        });

        Route::prefix('pindah-kelas')->name('pindah-kelas.')->group(function () {
            Route::get('/', [PindahKelasController::class, 'index'])->name('index');
            Route::post('/move', [PindahKelasController::class, 'move'])->name('move');
        });

        Route::prefix('update-wa-walsan')->name('update-wa-walsan.')->group(function () {
            Route::get('/', [UpdateWaWalsanController::class, 'index'])->name('index');
            Route::get('/template', [UpdateWaWalsanController::class, 'template'])->name('template');
            Route::post('/open', [UpdateWaWalsanController::class, 'open'])->name('open');
            Route::post('/update', [UpdateWaWalsanController::class, 'update'])->name('update');
            Route::post('/cancel', [UpdateWaWalsanController::class, 'cancel'])->name('cancel');
        });

        Route::get('/keuangan/tagihan-siswa', [TagihanSiswaController::class, 'index'])->name('tagihan-siswa.index');
        Route::prefix('keuangan/buat-tagihan-excel')->name('buat-tagihan-excel.')->group(function () {
            Route::get('/', [BuatTagihanExcelController::class, 'index'])->name('index');
            Route::get('/template', [BuatTagihanExcelController::class, 'template'])->name('template');
            Route::post('/upload', [BuatTagihanExcelController::class, 'upload'])->name('upload');
            Route::get('/preview', [BuatTagihanExcelController::class, 'preview'])->name('preview');
            Route::post('/confirm', [BuatTagihanExcelController::class, 'confirm'])->name('confirm');
            Route::get('/result', [BuatTagihanExcelController::class, 'result'])->name('result');
            Route::post('/cancel', [BuatTagihanExcelController::class, 'cancel'])->name('cancel');
        });
        Route::get('/keuangan/manual-pembayaran', [ManualPembayaranController::class, 'index'])->name('manual-pembayaran.index');
        Route::post('/keuangan/manual-pembayaran', [ManualPembayaranController::class, 'store'])->name('manual-pembayaran.store');
        Route::get('/keuangan/cek-tagihan-pembayaran', [CekTagihanPembayaranController::class, 'index'])->name('cek-tagihan-pembayaran.index');
        Route::get('/keuangan/tagihan-lunas', [TagihanLunasController::class, 'index'])->name('tagihan-lunas.index');
        Route::get('/keuangan/data-pembayaran', [DataPembayaranController::class, 'index'])->name('data-pembayaran.index');
        Route::get('/keuangan/data-transfer-va', [DataTransferVaController::class, 'index'])->name('data-transfer-va.index');
        Route::get('/keuangan/saldo-va-spp', [SaldoVaController::class, 'spp'])->name('saldo-va-spp.index');
        Route::get('/keuangan/saldo-va-saku', [SaldoVaController::class, 'saku'])->name('saldo-va-saku.index');

        Route::prefix('cashless')->name('cashless.')->group(function () {
            Route::get('/setting-batasan', [SettingBatasanController::class, 'index'])->name('setting-batasan.index');
            Route::post('/setting-batasan', [SettingBatasanController::class, 'store'])->name('setting-batasan.store');
            Route::get('/setting-kartu', [SettingKartuController::class, 'index'])->name('setting-kartu.index');
            Route::post('/setting-kartu', [SettingKartuController::class, 'store'])->name('setting-kartu.store');
            Route::get('/setting-kartu/template', [SettingKartuController::class, 'template'])->name('setting-kartu.template');
            Route::post('/setting-kartu/open', [SettingKartuController::class, 'open'])->name('setting-kartu.open');
            Route::post('/setting-kartu/update-import', [SettingKartuController::class, 'updateImport'])->name('setting-kartu.update-import');
            Route::post('/setting-kartu/cancel-import', [SettingKartuController::class, 'cancelImport'])->name('setting-kartu.cancel-import');

            Route::get('/blokir-kartu', [BlokirKartuController::class, 'index'])->name('blokir-kartu.index');
            Route::post('/blokir-kartu/blokir', [BlokirKartuController::class, 'updateBlokir'])->name('blokir-kartu.blokir');
            Route::post('/blokir-kartu/ganti-pin', [BlokirKartuController::class, 'updatePin'])->name('blokir-kartu.ganti-pin');

            Route::get('/transaksi', [CashlessTransaksiController::class, 'index'])->name('transaksi.index');
        });

        Route::get('/setting-akun', [SettingAkunController::class, 'edit'])->name('setting-akun.edit');
        Route::put('/setting-akun', [SettingAkunController::class, 'update'])->name('setting-akun.update');
    });

    Route::middleware('kantin')->prefix('kantin')->name('kantin.')->group(function () {
        Route::get('/', KantinDashboardController::class)->name('dashboard');

        Route::get('/tap', [TapBelanjaController::class, 'index'])->name('tap.index');
        Route::post('/tap', [TapBelanjaController::class, 'store'])->name('tap.store');

        Route::get('/transaksi', [KantinTransaksiController::class, 'index'])->name('transaksi.index');

        Route::get('/setting-akun', [KantinSettingAkunController::class, 'edit'])->name('setting-akun.edit');
        Route::put('/setting-akun', [KantinSettingAkunController::class, 'update'])->name('setting-akun.update');
    });

    Route::middleware('kasir')->prefix('kasir')->name('kasir.')->group(function () {
        Route::get('/', KasirDashboardController::class)->name('dashboard');

        Route::get('/keuangan/tagihan-siswa', [TagihanSiswaController::class, 'index'])->name('tagihan-siswa.index');
        Route::get('/keuangan/manual-pembayaran', [ManualPembayaranController::class, 'index'])->name('manual-pembayaran.index');
        Route::post('/keuangan/manual-pembayaran', [ManualPembayaranController::class, 'store'])->name('manual-pembayaran.store');
        Route::get('/keuangan/tagihan-lunas', [TagihanLunasController::class, 'index'])->name('tagihan-lunas.index');
        Route::get('/keuangan/data-pembayaran', [DataPembayaranController::class, 'index'])->name('data-pembayaran.index');
    });

    Route::middleware('bprs')->prefix('bprs')->name('bprs.')->group(function () {
        Route::get('/', BprsDashboardController::class)->name('dashboard');

        Route::prefix('data-siswa')->name('data-siswa.')->group(function () {
            Route::get('/', [DataSiswaController::class, 'index'])->name('index');
            Route::post('/{siswa}/reset-password', [DataSiswaController::class, 'resetPassword'])->name('reset-password');
        });

        Route::get('/keuangan/tagihan-siswa', [TagihanSiswaController::class, 'index'])->name('tagihan-siswa.index');
        Route::get('/keuangan/manual-pembayaran', [ManualPembayaranController::class, 'index'])->name('manual-pembayaran.index');
        Route::post('/keuangan/manual-pembayaran', [ManualPembayaranController::class, 'store'])->name('manual-pembayaran.store');
        Route::get('/keuangan/tagihan-lunas', [TagihanLunasController::class, 'index'])->name('tagihan-lunas.index');
        Route::get('/keuangan/data-pembayaran', [DataPembayaranController::class, 'index'])->name('data-pembayaran.index');
        Route::get('/keuangan/data-transfer-va', [DataTransferVaController::class, 'index'])->name('data-transfer-va.index');
        Route::get('/keuangan/saldo-va-spp', [SaldoVaController::class, 'spp'])->name('saldo-va-spp.index');
        Route::get('/keuangan/saldo-va-saku', [SaldoVaController::class, 'saku'])->name('saldo-va-saku.index');

        Route::prefix('cashless')->name('cashless.')->group(function () {
            Route::get('/transaksi', [CashlessTransaksiController::class, 'index'])->name('transaksi.index');
            Route::get('/rekap', [CashlessRekapController::class, 'index'])->name('rekap.index');
            Route::get('/pencairan', [CashlessPencairanController::class, 'index'])->name('pencairan.index');
            Route::post('/pencairan', [CashlessPencairanController::class, 'store'])->name('pencairan.store');
        });
    });
});
