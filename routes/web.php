<?php

use App\Http\Controllers\AturanDinamisController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CabangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DivisiController;
use App\Http\Controllers\HostLiveController;
use App\Http\Controllers\HostLiveReportController;
use App\Http\Controllers\HostShiftController;
use App\Http\Controllers\IzinPengajuanController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\JadwalKerjaController;
use App\Http\Controllers\JamKerjaController;
use App\Http\Controllers\KalenderController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\KategoriSopController;
use App\Http\Controllers\KpiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MasterPlatformController;
use App\Http\Controllers\MobilePortalController;
use App\Http\Controllers\NegativePointController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PinjamanController;
use App\Http\Controllers\PresensiController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check() && !auth()->user()->can('dashboard.view')) {
        return redirect()->route('mobile.dashboard');
    }

    return redirect()->route('dashboard');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/impersonate/leave', [UserController::class, 'leaveImpersonate'])->name('impersonate.leave');
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    // Master Data: Divisi & Jabatan
    Route::middleware('permission:master.divisi')->group(function () {
        Route::get('/master/divisi', [DivisiController::class, 'index'])->name('divisi.index');
        Route::post('/master/divisi', [DivisiController::class, 'store'])->name('divisi.store');
        Route::put('/master/divisi/{divisi}', [DivisiController::class, 'update'])->name('divisi.update');
        Route::delete('/master/divisi/{divisi}', [DivisiController::class, 'destroy'])->name('divisi.destroy');
    });

    Route::middleware('permission:master.jabatan')->group(function () {
        Route::get('/master/jabatan', [JabatanController::class, 'index'])->name('jabatan.index');
        Route::post('/master/jabatan', [JabatanController::class, 'store'])->name('jabatan.store');
        Route::put('/master/jabatan/{jabatan}', [JabatanController::class, 'update'])->name('jabatan.update');
        Route::delete('/master/jabatan/{jabatan}', [JabatanController::class, 'destroy'])->name('jabatan.destroy');
    });

    // Cabang / Lokasi Kantor
    Route::middleware('permission:master.cabang')->group(function () {
        Route::get('/master/cabang', [CabangController::class, 'index'])->name('cabang.index');
        Route::post('/master/cabang', [CabangController::class, 'store'])->name('cabang.store');
        Route::put('/master/cabang/{cabang}', [CabangController::class, 'update'])->name('cabang.update');
        Route::delete('/master/cabang/{cabang}', [CabangController::class, 'destroy'])->name('cabang.destroy');
    });

    // Master Data: Kategori SOP
    Route::middleware('permission:master.kategori_sop')->group(function () {
        Route::get('/master/kategori-sop', [KategoriSopController::class, 'index'])->name('kategori-sop.index');
        Route::post('/master/kategori-sop', [KategoriSopController::class, 'store'])->name('kategori-sop.store');
        Route::put('/master/kategori-sop/{kategoriSop}', [KategoriSopController::class, 'update'])->name('kategori-sop.update');
        Route::delete('/master/kategori-sop/{kategoriSop}', [KategoriSopController::class, 'destroy'])->name('kategori-sop.destroy');
    });

    // Master Data: Karyawan
    Route::middleware('permission:master.karyawan')->group(function () {
        Route::get('/master/karyawan/import-template', [KaryawanController::class, 'downloadImportTemplate'])->name('karyawan.import-template');
        Route::post('/master/karyawan/import', [KaryawanController::class, 'importExcel'])->name('karyawan.import');
        Route::post('/master/karyawan/generate-users', [KaryawanController::class, 'generateUsersBulk'])->name('karyawan.generate-users');
        Route::post('/master/karyawan/{karyawan}/generate-user', [KaryawanController::class, 'generateUser'])->name('karyawan.generate-user');
        Route::resource('/master/karyawan', KaryawanController::class)->except(['show']);
    });

    // Master Data: Shift 1-6 & Tarif Khusus Host Live
    Route::middleware('permission:master.host_shift')->group(function () {
        Route::get('/master/host-shifts', [HostShiftController::class, 'index'])->name('host-shifts.index');
        Route::post('/master/host-shifts', [HostShiftController::class, 'storeShift'])->name('host-shifts.store');
        Route::put('/master/host-shifts/{hostShift}', [HostShiftController::class, 'updateShift'])->name('host-shifts.update');
        Route::delete('/master/host-shifts/{hostShift}', [HostShiftController::class, 'destroyShift'])->name('host-shifts.destroy');
        Route::post('/master/host-shifts/rates', [HostShiftController::class, 'storeRate'])->name('host-shifts.rates.store');
        Route::delete('/master/host-shifts/rates/{rate}', [HostShiftController::class, 'destroyRate'])->name('host-shifts.rates.destroy');
    });

    // Master Data: Platform Live
    Route::middleware('permission:master.platform')->group(function () {
        Route::get('/master/platforms', [MasterPlatformController::class, 'index'])->name('platforms.index');
        Route::post('/master/platforms', [MasterPlatformController::class, 'store'])->name('platforms.store');
        Route::put('/master/platforms/{platform}', [MasterPlatformController::class, 'update'])->name('platforms.update');
        Route::delete('/master/platforms/{platform}', [MasterPlatformController::class, 'destroy'])->name('platforms.destroy');
    });

    // Master Data: Kalender & Hari Larangan Izin
    Route::middleware('permission:master.kalender')->group(function () {
        Route::get('/master/kalender', [KalenderController::class, 'index'])->name('kalender.index');
        Route::post('/master/kalender/libur', [KalenderController::class, 'storeLibur'])->name('kalender.libur.store');
        Route::post('/master/kalender/libur/bulk-destroy', [KalenderController::class, 'bulkDestroyLibur'])->name('kalender.libur.bulk-destroy');
        Route::put('/master/kalender/libur/{hariLibur}', [KalenderController::class, 'updateLibur'])->name('kalender.libur.update');
        Route::delete('/master/kalender/libur/{hariLibur}', [KalenderController::class, 'destroyLibur'])->name('kalender.libur.destroy');
        Route::post('/master/kalender/libur-batch/{batchCode}/toggle', [KalenderController::class, 'toggleLiburBatch'])->name('kalender.libur.batch-toggle');
        Route::delete('/master/kalender/libur-batch/{batchCode}', [KalenderController::class, 'destroyLiburBatch'])->name('kalender.libur.batch-destroy');
        Route::post('/master/kalender/larangan', [KalenderController::class, 'storeLarangan'])->name('kalender.larangan.store');
        Route::post('/master/kalender/larangan/bulk-destroy', [KalenderController::class, 'bulkDestroyLarangan'])->name('kalender.larangan.bulk-destroy');
        Route::put('/master/kalender/larangan/{larangan}', [KalenderController::class, 'updateLarangan'])->name('kalender.larangan.update');
        Route::delete('/master/kalender/larangan/{larangan}', [KalenderController::class, 'destroyLarangan'])->name('kalender.larangan.destroy');
    });

    // Pengaturan Perusahaan & Pusat Aturan Dinamis
    Route::middleware('permission:pengaturan.perusahaan')->group(function () {
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
        Route::post('/pengaturan/reset-data', [PengaturanController::class, 'resetData'])->name('pengaturan.reset-data');
    });

    Route::middleware('permission:pengaturan.aturan')->group(function () {
        Route::get('/pengaturan/aturan', [AturanDinamisController::class, 'index'])->name('aturan.index');
        Route::put('/pengaturan/aturan/kebijakan', [AturanDinamisController::class, 'updateKebijakan'])->name('aturan.kebijakan.update');
        Route::post('/pengaturan/aturan/toggle/{type}/{id}', [AturanDinamisController::class, 'toggleStatus'])->name('aturan.toggle');

        Route::post('/pengaturan/aturan/telat', [AturanDinamisController::class, 'storeTelat'])->name('aturan.telat.store');
        Route::put('/pengaturan/aturan/telat/{aturan}', [AturanDinamisController::class, 'updateTelat'])->name('aturan.telat.update');
        Route::delete('/pengaturan/aturan/telat/{aturan}', [AturanDinamisController::class, 'destroyTelat'])->name('aturan.telat.destroy');

        Route::post('/pengaturan/aturan/pelanggaran', [AturanDinamisController::class, 'storePelanggaran'])->name('aturan.pelanggaran.store');
        Route::put('/pengaturan/aturan/pelanggaran/{pelanggaran}', [AturanDinamisController::class, 'updatePelanggaran'])->name('aturan.pelanggaran.update');
        Route::delete('/pengaturan/aturan/pelanggaran/{pelanggaran}', [AturanDinamisController::class, 'destroyPelanggaran'])->name('aturan.pelanggaran.destroy');

        Route::post('/pengaturan/aturan/kategori-pelanggaran', [AturanDinamisController::class, 'storeKategoriPelanggaran'])->name('aturan.kategori-pelanggaran.store');
        Route::put('/pengaturan/aturan/kategori-pelanggaran/{kategori}', [AturanDinamisController::class, 'updateKategoriPelanggaran'])->name('aturan.kategori-pelanggaran.update');
        Route::delete('/pengaturan/aturan/kategori-pelanggaran/{kategori}', [AturanDinamisController::class, 'destroyKategoriPelanggaran'])->name('aturan.kategori-pelanggaran.destroy');

        Route::post('/pengaturan/aturan/cuti', [AturanDinamisController::class, 'storeCuti'])->name('aturan.cuti.store');
        Route::put('/pengaturan/aturan/cuti/{cuti}', [AturanDinamisController::class, 'updateCuti'])->name('aturan.cuti.update');
        Route::delete('/pengaturan/aturan/cuti/{cuti}', [AturanDinamisController::class, 'destroyCuti'])->name('aturan.cuti.destroy');

        Route::post('/pengaturan/aturan/kompensasi', [AturanDinamisController::class, 'storeKompensasi'])->name('aturan.kompensasi.store');
        Route::put('/pengaturan/aturan/kompensasi/{kompensasi}', [AturanDinamisController::class, 'updateKompensasi'])->name('aturan.kompensasi.update');
        Route::delete('/pengaturan/aturan/kompensasi/{kompensasi}', [AturanDinamisController::class, 'destroyKompensasi'])->name('aturan.kompensasi.destroy');
    });

    // Manajemen Akses: Users, Roles & Permissions (Presensigpsv2 style)
    Route::middleware('permission:users.view')->group(function () {
        Route::get('/pengaturan/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/pengaturan/users/export', [UserController::class, 'exportExcel'])->name('users.export');
    });
    Route::middleware('permission:users.manage')->group(function () {
        Route::post('/pengaturan/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/pengaturan/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/pengaturan/users/{user}/login-as', [UserController::class, 'loginAs'])->name('users.login-as');
        Route::delete('/pengaturan/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::middleware('permission:roles.view')->group(function () {
        Route::get('/pengaturan/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/pengaturan/roles/{role}/permissions', [RoleController::class, 'editPermissions'])->name('roles.permissions');
    });
    Route::middleware('permission:roles.manage')->group(function () {
        Route::post('/pengaturan/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('/pengaturan/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::put('/pengaturan/roles/{role}/permissions', [RoleController::class, 'syncPermissions'])->name('roles.permissions.update');
        Route::delete('/pengaturan/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });

    Route::middleware('permission:permissions.manage')->group(function () {
        Route::get('/pengaturan/permissions', [PermissionController::class, 'index'])->name('permissions.index');
        Route::post('/pengaturan/permissions', [PermissionController::class, 'store'])->name('permissions.store');
        Route::post('/pengaturan/permissions/sync', [PermissionController::class, 'syncCatalog'])->name('permissions.sync');
        Route::put('/pengaturan/permissions/{permission}', [PermissionController::class, 'update'])->name('permissions.update');
        Route::delete('/pengaturan/permissions/{permission}', [PermissionController::class, 'destroy'])->name('permissions.destroy');
    });

    // Operasional: Presensi Kantor & Content Creator
    Route::middleware('permission:operasional.presensi')->group(function () {
        Route::get('/operasional/presensi', [PresensiController::class, 'index'])->name('presensi.index');
        Route::post('/operasional/presensi', [PresensiController::class, 'store'])->name('presensi.store');
        Route::delete('/operasional/presensi/{presensi}', [PresensiController::class, 'destroy'])->name('presensi.destroy');
    });

    // Master Jam Kerja (Shift)
    Route::middleware('permission:master.jam_kerja')->group(function () {
        Route::get('/master/jam-kerja', [JamKerjaController::class, 'index'])->name('jam-kerja.index');
        Route::post('/master/jam-kerja', [JamKerjaController::class, 'store'])->name('jam-kerja.store');
        Route::put('/master/jam-kerja/{jamKerja}', [JamKerjaController::class, 'update'])->name('jam-kerja.update');
        Route::post('/master/jam-kerja/{jamKerja}/toggle', [JamKerjaController::class, 'toggle'])->name('jam-kerja.toggle');
        Route::delete('/master/jam-kerja/{jamKerja}', [JamKerjaController::class, 'destroy'])->name('jam-kerja.destroy');
    });

    // Operasional: Jadwal Kerja Karyawan (Mingguan & Override Tanggal)
    Route::middleware('permission:operasional.jadwal_kerja')->group(function () {
        Route::get('/operasional/jadwal-kerja', [JadwalKerjaController::class, 'index'])->name('jadwal-kerja.index');
        Route::post('/operasional/jadwal-kerja/mingguan', [JadwalKerjaController::class, 'saveMingguan'])->name('jadwal-kerja.mingguan.save');
        Route::post('/operasional/jadwal-kerja/tanggal', [JadwalKerjaController::class, 'storeTanggal'])->name('jadwal-kerja.tanggal.store');
        Route::delete('/operasional/jadwal-kerja/tanggal/bulk-destroy', [JadwalKerjaController::class, 'bulkDestroyTanggal'])->name('jadwal-kerja.tanggal.bulk-destroy');
        Route::delete('/operasional/jadwal-kerja/tanggal/{jadwal}', [JadwalKerjaController::class, 'destroyTanggal'])->name('jadwal-kerja.tanggal.destroy');
    });

    // Koreksi Presensi (Staff, CC & Host Live) — khusus role dengan izin koreksi
    Route::middleware('permission:operasional.koreksi_presensi')->group(function () {
        Route::put('/operasional/presensi/{presensi}', [PresensiController::class, 'update'])->name('presensi.update');
        Route::put('/operasional/host-live/sesi/{sesi}', [HostLiveController::class, 'updateSesi'])->name('host-live.sesi.update');
    });

    // Operasional: Host Live (Jadwal 6 Shift, Sesi & Laporan)
    Route::middleware('permission:operasional.host_live')->group(function () {
        Route::get('/operasional/host-live/jadwal', [HostLiveController::class, 'jadwal'])->name('host-live.jadwal');
        Route::get('/operasional/host-live/jadwal/cetak', [HostLiveController::class, 'cetakJadwal'])->name('host-live.jadwal.cetak');
        Route::post('/operasional/host-live/jadwal', [HostLiveController::class, 'storeJadwal'])->name('host-live.jadwal.store');
        Route::post('/operasional/host-live/jadwal/roster-assign', [HostLiveController::class, 'assignRosterSlot'])->name('host-live.jadwal.roster-assign');
        Route::post('/operasional/host-live/jadwal/copy-week', [HostLiveController::class, 'copyWeekRoster'])->name('host-live.jadwal.copy-week');
        Route::put('/operasional/host-live/jadwal/{schedule}/backup', [HostLiveController::class, 'backupJadwal'])->name('host-live.jadwal.backup');
        Route::delete('/operasional/host-live/jadwal/{schedule}/backup', [HostLiveController::class, 'batalBackupJadwal'])->name('host-live.jadwal.backup.cancel');
        Route::delete('/operasional/host-live/jadwal/{schedule}', [HostLiveController::class, 'destroyJadwal'])->name('host-live.jadwal.destroy');
        Route::get('/operasional/host-live/sesi', [HostLiveController::class, 'sesi'])->name('host-live.sesi');
        Route::post('/operasional/host-live/sesi', [HostLiveController::class, 'storeSesi'])->name('host-live.sesi.store');
        Route::delete('/operasional/host-live/sesi/{sesi}', [HostLiveController::class, 'destroySesi'])->name('host-live.sesi.destroy');

        Route::get('/operasional/host-live/laporan', [HostLiveReportController::class, 'index'])->name('host-live.laporan.index');
        Route::post('/operasional/host-live/laporan', [HostLiveReportController::class, 'storeReport'])->name('host-live.laporan.store');
        Route::put('/operasional/host-live/laporan/{report}', [HostLiveReportController::class, 'updateReport'])->name('host-live.laporan.update');
        Route::post('/operasional/host-live/laporan/{report}/approve', [HostLiveReportController::class, 'approveReport'])->name('host-live.laporan.approve');
        Route::post('/operasional/host-live/laporan/{report}/reject', [HostLiveReportController::class, 'rejectReport'])->name('host-live.laporan.reject');
        Route::post('/operasional/host-live/laporan/{report}/cancel', [HostLiveReportController::class, 'cancelReport'])->name('host-live.laporan.cancel');
        Route::delete('/operasional/host-live/laporan/{report}', [HostLiveReportController::class, 'destroyReport'])->name('host-live.laporan.destroy');
        Route::get('/operasional/konten', [HostLiveReportController::class, 'kontenIndex'])->name('konten.index');
        Route::get('/operasional/konten/cetak', [HostLiveReportController::class, 'cetakKonten'])->name('konten.print');
        Route::get('/operasional/konten/export', [HostLiveReportController::class, 'exportKontenExcel'])->name('konten.export');
        Route::post('/operasional/host-live/konten', [HostLiveReportController::class, 'storeKontenGa'])->name('host-live.konten.store');
        Route::put('/operasional/host-live/konten-video/{record}', [HostLiveReportController::class, 'updateVideoReport'])->name('host-live.konten.video.update');
        Route::delete('/operasional/host-live/konten-video/{record}', [HostLiveReportController::class, 'destroyVideoReport'])->name('host-live.konten.video.destroy');
        Route::put('/operasional/host-live/konten/{record}', [HostLiveReportController::class, 'updateKontenGa'])->name('host-live.konten.update');
        Route::post('/operasional/host-live/konten/fetch-meta', [HostLiveReportController::class, 'fetchKontenMeta'])->name('host-live.konten.fetch-meta');
        Route::post('/operasional/host-live/konten/sync-fyp', [HostLiveReportController::class, 'syncFypByLinks'])->name('host-live.konten.sync-fyp');
        Route::post('/operasional/host-live/konten/fyp-tiers', [HostLiveReportController::class, 'saveFypTiers'])->name('host-live.konten.fyp-tiers.save');
        Route::post('/operasional/host-live/konten/cc-fyp-tiers', [HostLiveReportController::class, 'saveCcFypTiers'])->name('host-live.konten.cc-fyp-tiers.save');
        Route::post('/operasional/host-live/konten/like-tiers', [HostLiveReportController::class, 'saveLikeTiers'])->name('host-live.konten.like-tiers.save');
        Route::post('/operasional/host-live/konten/kategori-rates', [HostLiveReportController::class, 'saveKontenKategoriRates'])->name('host-live.konten.kategori-rates.save');
        Route::post('/operasional/host-live/konten/bulk-destroy', [HostLiveReportController::class, 'bulkDestroyKontenGa'])->name('host-live.konten.bulk-destroy');
        Route::post('/operasional/host-live/konten/reset', [HostLiveReportController::class, 'resetKontenGa'])->name('host-live.konten.reset');
        Route::delete('/operasional/host-live/konten/{record}', [HostLiveReportController::class, 'destroyKontenGa'])->name('host-live.konten.destroy');
    });

    // Operasional: Izin, Sakit & Cuti
    Route::middleware('permission:operasional.izin')->group(function () {
        Route::get('/operasional/izin', [IzinPengajuanController::class, 'index'])->name('izin.index');
        Route::post('/operasional/izin', [IzinPengajuanController::class, 'store'])->name('izin.store');
        Route::post('/operasional/izin/{izin}/approve', [IzinPengajuanController::class, 'approve'])->name('izin.approve');
        Route::post('/operasional/izin/{izin}/reject', [IzinPengajuanController::class, 'reject'])->name('izin.reject');
        Route::post('/operasional/izin/{izin}/cancel', [IzinPengajuanController::class, 'cancel'])->name('izin.cancel');
        Route::delete('/operasional/izin/{izin}', [IzinPengajuanController::class, 'destroy'])->name('izin.destroy');
    });

    // Pinjaman / Kasbon
    Route::middleware('permission:operasional.pinjaman')->group(function () {
        Route::get('/operasional/pinjaman', [PinjamanController::class, 'index'])->name('pinjaman.index');
        Route::post('/operasional/pinjaman', [PinjamanController::class, 'store'])->name('pinjaman.store');
        Route::post('/operasional/pinjaman/generate-potong-gaji', [PinjamanController::class, 'generatePotongGaji'])->name('pinjaman.generate-potong-gaji');
        Route::get('/operasional/pinjaman/{pinjaman}', [PinjamanController::class, 'show'])->name('pinjaman.show');
        Route::put('/operasional/pinjaman/{pinjaman}/jadwal-cicilan', [PinjamanController::class, 'updateJadwalCicilan'])->name('pinjaman.jadwal.update');
        Route::post('/operasional/pinjaman/cicilan/{cicilan}/lunas', [PinjamanController::class, 'tandaiLunas'])->name('pinjaman.cicilan.lunas');
        Route::post('/operasional/pinjaman/cicilan/{cicilan}/batal-lunas', [PinjamanController::class, 'batalLunas'])->name('pinjaman.cicilan.batal-lunas');
        Route::post('/operasional/pinjaman/{pinjaman}/cicilan', [PinjamanController::class, 'bayarCicilan'])->name('pinjaman.cicilan');
        Route::delete('/operasional/pinjaman/pembayaran/{pembayaran}', [PinjamanController::class, 'destroyPembayaran'])->name('pinjaman.pembayaran.destroy');
        Route::delete('/operasional/pinjaman/{pinjaman}', [PinjamanController::class, 'destroy'])->name('pinjaman.destroy');
    });

    // Negative Points & Denda Tim Warehouse (Fase 2)
    Route::middleware('permission:operasional.poin')->group(function () {
        Route::get('/operasional/poin', [NegativePointController::class, 'index'])->name('poin.index');
        Route::post('/operasional/poin', [NegativePointController::class, 'store'])->name('poin.store');
        Route::post('/operasional/poin/generate', [NegativePointController::class, 'generateBulanan'])->name('poin.generate');
        Route::delete('/operasional/poin/reset-generate', [NegativePointController::class, 'resetGenerate'])->name('poin.reset-generate');
        Route::post('/operasional/poin/warehouse', [NegativePointController::class, 'storeWarehouseDenda'])->name('poin.warehouse.store');
        Route::delete('/operasional/poin/{poin}', [NegativePointController::class, 'destroy'])->name('poin.destroy');
        Route::delete('/operasional/poin/warehouse/{denda}', [NegativePointController::class, 'destroyWarehouse'])->name('poin.warehouse.destroy');
    });

    // Payroll & Slip Gaji (Fase 2)
    Route::middleware('permission:payroll.view')->group(function () {
        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::get('/payroll/cetak', [PayrollController::class, 'cetakRekap'])->name('payroll.cetak');
        Route::get('/payroll/cetak-slip-massal', [PayrollController::class, 'cetakSlipMassal'])->name('payroll.cetak-slip-massal');
        Route::get('/payroll/slip/{slip}/komponen-detail', [PayrollController::class, 'komponenDetail'])->name('payroll.slip.komponen-detail');
        Route::get('/payroll/slip/{slip}/pdf', [PayrollController::class, 'cetakPdf'])->name('payroll.pdf');
    });

    // Laporan
    Route::middleware('permission:laporan.presensi_reguler')->group(function () {
        Route::get('/laporan/presensi', [LaporanController::class, 'presensiReguler'])->name('laporan.presensi');
        Route::get('/laporan/presensi/cetak', [LaporanController::class, 'cetakPresensiReguler'])->name('laporan.presensi.cetak');
    });
    Route::middleware('permission:laporan.presensi_host')->group(function () {
        Route::get('/laporan/presensi-host', [LaporanController::class, 'presensiHost'])->name('laporan.presensi-host');
        Route::get('/laporan/presensi-host/cetak', [LaporanController::class, 'cetakPresensiHost'])->name('laporan.presensi-host.cetak');
    });
    Route::middleware('permission:payroll.manage')->group(function () {
        Route::post('/payroll/gaji-master', [PayrollController::class, 'storeGajiKaryawan'])->name('payroll.gaji.store');
        Route::post('/payroll/tunjangan', [PayrollController::class, 'storeMasterTunjangan'])->name('payroll.tunjangan.store');
        Route::put('/payroll/tunjangan/{tunjangan}', [PayrollController::class, 'updateMasterTunjangan'])->name('payroll.tunjangan.update');
        Route::delete('/payroll/tunjangan/{tunjangan}', [PayrollController::class, 'destroyMasterTunjangan'])->name('payroll.tunjangan.destroy');
        Route::post('/payroll/generate', [PayrollController::class, 'generate'])->name('payroll.generate');
        Route::put('/payroll/slip/{slip}', [PayrollController::class, 'updateSlip'])->name('payroll.slip.update');
        Route::post('/payroll/period/{period}/finalize', [PayrollController::class, 'finalize'])->name('payroll.finalize');
        Route::post('/payroll/period/{period}/reopen', [PayrollController::class, 'reopen'])->name('payroll.reopen');
    });

    // Fase 3B: KPI Engine Dinamis (20 Jabatan)
    Route::middleware('permission:kpi.template')->group(function () {
        Route::get('/kpi/templates', [KpiController::class, 'templates'])->name('kpi.templates.index');
        Route::get('/kpi/templates/{template}', [KpiController::class, 'showTemplate'])->name('kpi.templates.show');
        Route::post('/kpi/templates/items', [KpiController::class, 'storeItem'])->name('kpi.items.store');
        Route::put('/kpi/templates/items/{item}', [KpiController::class, 'updateItem'])->name('kpi.items.update');
        Route::post('/kpi/templates/items/{item}/toggle', [KpiController::class, 'toggleItem'])->name('kpi.items.toggle');
        Route::delete('/kpi/templates/items/{item}', [KpiController::class, 'destroyItem'])->name('kpi.items.destroy');
    });
    Route::middleware('permission:kpi.penilaian')->group(function () {
        Route::get('/kpi/penilaian', [KpiController::class, 'penilaian'])->name('kpi.penilaian.index');
        Route::post('/kpi/penilaian/omset', [KpiController::class, 'storeOmsetPerusahaan'])->name('kpi.omset.store');
        Route::post('/kpi/penilaian/generate', [KpiController::class, 'generate'])->name('kpi.penilaian.generate');
        Route::put('/kpi/penilaian/{penilaian}', [KpiController::class, 'updatePenilaian'])->name('kpi.penilaian.update');
    });

    // Portal Mobile Karyawan (/m/...)
    Route::prefix('m')->name('mobile.')->group(function () {
        Route::get('/dashboard', [MobilePortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/presensi', [MobilePortalController::class, 'presensi'])->name('presensi');
        Route::get('/histori', [MobilePortalController::class, 'histori'])->name('histori');
        Route::post('/presensi', [MobilePortalController::class, 'storePresensi'])->name('presensi.store');
        Route::post('/presensi/live', [MobilePortalController::class, 'storeLiveSesi'])->name('presensi.live');
        Route::post('/presensi/live/checkin', [MobilePortalController::class, 'checkinLiveSesi'])->name('presensi.live.checkin');
        Route::post('/presensi/live/{session}/checkout', [MobilePortalController::class, 'checkoutLiveSesi'])->name('presensi.live.checkout');
        Route::post('/presensi/live/{session}/laporan', [MobilePortalController::class, 'storeHostLaporan'])->name('presensi.live.laporan');
        Route::get('/izin', [MobilePortalController::class, 'izin'])->name('izin');
        Route::post('/izin', [MobilePortalController::class, 'storeIzin'])->name('izin.store');
        Route::delete('/izin/{izin}', [MobilePortalController::class, 'destroyIzin'])->name('izin.destroy');
        Route::get('/konten', [MobilePortalController::class, 'konten'])->name('konten');
        Route::get('/konten/pdf', [MobilePortalController::class, 'kontenPdf'])->name('konten.pdf');
        Route::get('/konten/excel', [MobilePortalController::class, 'kontenExcel'])->name('konten.excel');
        Route::post('/konten', [MobilePortalController::class, 'storeKonten'])->name('konten.store');
        Route::put('/konten/{record}', [MobilePortalController::class, 'updateKonten'])->name('konten.update');
        Route::delete('/konten/{record}', [MobilePortalController::class, 'destroyKonten'])->name('konten.destroy');
        Route::get('/slip', [MobilePortalController::class, 'slip'])->name('slip');
        Route::get('/slip/{slip}/pdf', [MobilePortalController::class, 'slipPdf'])->name('slip.pdf');
        Route::get('/poin', [MobilePortalController::class, 'poin'])->name('poin');
        Route::get('/pinjaman', [MobilePortalController::class, 'pinjaman'])->name('pinjaman');
        Route::get('/profil', [MobilePortalController::class, 'profil'])->name('profil');
        Route::post('/profil/password', [MobilePortalController::class, 'updatePassword'])->name('password.update');
    });
});
