<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Claver\AdminClaverController;
use App\Http\Controllers\Claver\KepegawaianController;
use App\Http\Controllers\Claver\KesiswaanController;
use App\Http\Controllers\Claver\KepsekController;

// ==========================================
// HALAMAN PUBLIK / PORTAL CLAVER
// ==========================================
Route::get('/web-claver', function () {
    return view('user.beranda');
})->name('userclaver.beranda');


// ==========================================
// 1. SUPER ADMIN CLAVER (admin_claver, admin)
// ==========================================
Route::middleware(['auth', 'role:admin_claver,admin'])
    ->prefix('web-claver/admin')
    ->name('adminclaver.')
    ->controller(AdminClaverController::class)
    ->group(function () {

        // Dashboard Utama Super Admin Claver
        Route::get('/', 'index')->name('beranda');

        // Log Aktivitas & Audit Sistem
        Route::prefix('logs')->name('logs.')->group(function () {
            Route::get('/', 'logsIndex')->name('index');
            Route::get('/export', 'logsExport')->name('export');
        });

        // Pengaturan Sistem & Identitas Sekolah
        Route::prefix('pengaturan')->name('pengaturan.')->group(function () {
            Route::get('/', 'pengaturanIndex')->name('index');
            Route::match(['put', 'patch', 'post'], '/', 'pengaturanUpdate')->name('update');
            Route::post('/backup', 'pengaturanBackup')->name('backup');
            Route::post('/maintenance', 'pengaturanMaintenance')->name('maintenance');
        });

        // Data GTK / PTK
        Route::prefix('gtk')->name('gtk.')->group(function () {
            Route::get('/', 'gtkIndex')->name('index');
            Route::get('/create', 'gtkCreate')->name('create');
            Route::post('/', 'gtkStore')->name('store');
            Route::get('/{id}', 'gtkShow')->name('show');
            Route::get('/{id}/edit', 'gtkEdit')->name('edit');
            Route::put('/{id}', 'gtkUpdate')->name('update');
            Route::delete('/{id}', 'gtkDestroy')->name('destroy');
        });

        // Data Siswa (bulk-destroy WAJIB di atas /{id})
        Route::prefix('siswa')->name('siswa.')->group(function () {
            Route::get('/', 'siswaIndex')->name('index');
            Route::get('/create', 'siswaCreate')->name('create');
            Route::post('/', 'siswaStore')->name('store');
            Route::match(['delete', 'post'], '/bulk-destroy', 'siswaBulkDestroy')->name('bulk_destroy');
            Route::get('/{id}', 'siswaShow')->name('show');
            Route::get('/{id}/edit', 'siswaEdit')->name('edit');
            Route::put('/{id}', 'siswaUpdate')->name('update');
            Route::delete('/{id}', 'siswaDestroy')->name('destroy');
        });

        // Data Kelas / Rombel
        Route::prefix('kelas')->name('kelas.')->group(function () {
            Route::get('/', 'kelasIndex')->name('index');
            Route::get('/create', 'kelasCreate')->name('create');
            Route::post('/', 'kelasStore')->name('store');
            Route::get('/{id}', 'kelasShow')->name('show');
            Route::get('/{id}/edit', 'kelasEdit')->name('edit');
            Route::put('/{id}', 'kelasUpdate')->name('update');
            Route::delete('/{id}', 'kelasDestroy')->name('destroy');
            Route::post('/{id}/anggota', 'kelasAnggotaStore')->name('anggota.store');
            Route::delete('/{id}/anggota/{riwayatId}', 'kelasAnggotaDestroy')->name('anggota.destroy');
        });

        // Data Tahun Ajaran
        Route::prefix('tahun-ajaran')->name('tahun_ajaran.')->group(function () {
            Route::get('/', 'tahunAjaranIndex')->name('index');
            Route::get('/create', 'tahunAjaranCreate')->name('create');
            Route::post('/', 'tahunAjaranStore')->name('store');
            Route::get('/pengaturan-semester', 'tahunAjaranPengaturan')->name('pengaturan');
            Route::post('/pengaturan-semester', 'tahunAjaranPengaturanUpdate')->name('pengaturan.update');
            Route::get('/{id}/edit', 'tahunAjaranEdit')->name('edit');
            Route::put('/{id}', 'tahunAjaranUpdate')->name('update');
            Route::patch('/{id}/aktifkan', 'tahunAjaranAktifkan')->name('aktifkan');
            Route::delete('/{id}', 'tahunAjaranDestroy')->name('destroy');

            // Agenda Kalender Akademik
            Route::post('/agenda', 'tahunAjaranAgendaStore')->name('agenda.store');
            Route::delete('/agenda/{agendaId}', 'tahunAjaranAgendaDestroy')->name('agenda.destroy');
        });

        // Kenaikan Kelas
        Route::prefix('kenaikan-kelas')->name('kenaikan_kelas.')->group(function () {
            Route::get('/', 'kenaikanKelasIndex')->name('index');
            Route::post('/', 'kenaikanKelasStore')->name('store');
        });

        // Manajemen User & Akun Sistem
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', 'usersIndex')->name('index');
            Route::get('/create', 'usersCreate')->name('create');
            Route::post('/', 'usersStore')->name('store');
            Route::post('/generate-massal', 'usersGenerateMassal')->name('generate_massal');
            Route::get('/{id}/edit', 'usersEdit')->name('edit');
            Route::put('/{id}', 'usersUpdate')->name('update');
            Route::delete('/{id}', 'usersDestroy')->name('destroy');
            Route::patch('/{id}/toggle-status', 'usersToggleStatus')->name('toggle_status');
            Route::post('/{id}/reset-password', 'usersResetPassword')->name('reset_password');
            Route::delete('/{id}/sessions/{sessionId}', 'usersLogoutSession')->name('logout_session');
        });

        // Role & Hak Akses (RBAC)
        Route::prefix('hak-akses')->name('hak_akses.')->group(function () {
            Route::get('/', 'hakAksesIndex')->name('index');
            Route::get('/create', 'hakAksesCreate')->name('create');
            Route::post('/role', 'hakAksesStoreRole')->name('store_role');
            Route::delete('/role/{roleKey}', 'hakAksesDestroyRole')->name('destroy_role');
            Route::put('/{roleKey?}', 'hakAksesUpdate')->name('update');
        });
    });


// ==========================================
// 2. STAF KEPEGAWAIAN (kepegawaian, staff_kepegawaian, operator_tu, super_admin, admin_claver, admin)
// ==========================================
Route::middleware(['auth', 'role:kepegawaian,staff_kepegawaian,operator_tu,super_admin,admin_claver,admin'])
    ->prefix('web-claver/kepegawaian')
    ->name('kepegawaian.')
    ->controller(KepegawaianController::class)
    ->group(function () {

        Route::get('/', 'index')->name('dashboard');

        // Data Master Guru (CRUD Terpisah)
        Route::prefix('guru')->name('guru.')->group(function () {
            Route::get('/', 'guruIndex')->name('index');
            Route::get('/create', 'guruCreate')->name('create');
            Route::post('/', 'guruStore')->name('store');
            Route::get('/{id}', 'guruShow')->name('show');
            Route::get('/{id}/edit', 'guruEdit')->name('edit');
            Route::put('/{id}', 'guruUpdate')->name('update');
            Route::delete('/{id}', 'guruDestroy')->name('destroy');
        });

        // Data Master Tenaga Kependidikan / Tendik (CRUD Terpisah)
        Route::prefix('tendik')->name('tendik.')->group(function () {
            Route::get('/', 'tendikIndex')->name('index');
            Route::get('/create', 'tendikCreate')->name('create');
            Route::post('/', 'tendikStore')->name('store');
            Route::get('/{id}', 'tendikShow')->name('show');
            Route::get('/{id}/edit', 'tendikEdit')->name('edit');
            Route::put('/{id}', 'tendikUpdate')->name('update');
            Route::delete('/{id}', 'tendikDestroy')->name('destroy');
        });

        // Periode Tugas & SK Semester (Sinkron Read-Only dari Tahun Ajaran Admin Claver)
        Route::prefix('periode-tugas')->name('periode.')->group(function () {
            Route::get('/', 'periodeIndex')->name('index');
            Route::get('/{id}', 'periodeShow')->name('show');
            Route::post('/{id}/tambah-guru', 'periodeTambahGuru')->name('tambah_guru');
        });

        // Mutasi & Penugasan PTK
        Route::prefix('mutasi-penugasan')->name('mutasi.')->group(function () {
            Route::get('/', 'mutasiIndex')->name('index');
            Route::get('/create', 'mutasiCreate')->name('create');
            Route::post('/', 'mutasiStore')->name('store');
            Route::get('/{id}', 'mutasiShow')->name('show');
            Route::get('/{id}/edit', 'mutasiEdit')->name('edit');
            Route::put('/{id}', 'mutasiUpdate')->name('update');
            Route::patch('/{id}/sahkan', 'mutasiSahkan')->name('sahkan');
            Route::delete('/{id}', 'mutasiDestroy')->name('destroy');
        });

        // Riwayat Kepegawaian & Jejak Karir PTK
        Route::prefix('riwayat-kepegawaian')->name('riwayat.')->group(function () {
            Route::get('/', 'riwayatIndex')->name('index');
            Route::get('/create', 'riwayatCreate')->name('create');
            Route::post('/', 'riwayatStore')->name('store');
            Route::get('/drh', 'riwayatDrh')->name('drh');
            Route::get('/{id}/dokumen', 'riwayatDokumen')->name('dokumen');
            Route::delete('/{id}', 'riwayatDestroy')->name('destroy');
        });

        // Laporan & Rekapitulasi Kepegawaian
        Route::prefix('laporan-kepegawaian')->name('laporan.')->group(function () {
            Route::get('/', 'laporanIndex')->name('index');
            Route::get('/unduh-paket', function () {
                return redirect()->route('kepegawaian.laporan.export', 'paket-lengkap');
            })->name('zip');
            Route::get('/{jenis}/pratinjau', 'laporanPratinjau')->name('pratinjau');
            Route::get('/{jenis}/pdf', 'laporanPdf')->name('pdf');
            Route::get('/{jenis}/excel', 'laporanExcel')->name('excel');
            Route::get('/export/{jenis}', 'laporanExport')->name('export');
        });

        Route::get('/', 'index')->name('dashboard')->middleware('rbac:dashboard,read');
        Route::get('/guru', 'guruIndex')->name('guru.index')->middleware('rbac:gtk,read');
        Route::get('/tendik', 'tendikIndex')->name('tendik.index')->middleware('rbac:gtk,read');

        // Periode Tugas & SK Semester
        Route::get('/periode-tugas', 'periodeIndex')->name('periode.index')->middleware('rbac:gtk,read');
        Route::post('/periode-tugas', 'periodeStore')->name('periode.store')->middleware('rbac:gtk,create');
        Route::put('/periode-tugas/{id}', 'periodeUpdate')->name('periode.update')->middleware('rbac:gtk,update');
        Route::patch('/periode-tugas/{id}/aktifkan', 'periodeAktifkan')->name('periode.aktifkan')->middleware('rbac:gtk,update');

        // Mutasi & Penugasan PTK
        Route::get('/mutasi-penugasan', 'mutasiIndex')->name('mutasi.index')->middleware('rbac:gtk,read');
        Route::post('/mutasi-penugasan', 'mutasiStore')->name('mutasi.store')->middleware('rbac:gtk,create');
        Route::put('/mutasi-penugasan/{id}', 'mutasiUpdate')->name('mutasi.update')->middleware('rbac:gtk,update');
        Route::patch('/mutasi-penugasan/{id}/sahkan', 'mutasiSahkan')->name('mutasi.sahkan')->middleware('rbac:gtk,update');
        Route::delete('/mutasi-penugasan/{id}', 'mutasiDestroy')->name('mutasi.destroy')->middleware('rbac:gtk,delete');

        // Riwayat Kepegawaian & Jejak Karir PTK
        Route::get('/riwayat-kepegawaian', 'riwayatIndex')->name('riwayat.index')->middleware('rbac:gtk,read');
        Route::post('/riwayat-kepegawaian', 'riwayatStore')->name('riwayat.store')->middleware('rbac:gtk,create');

        // Laporan & Rekapitulasi Kepegawaian
        Route::get('/laporan-kepegawaian', 'laporanIndex')->name('laporan.index')->middleware('rbac:gtk,read');
        Route::get('/laporan-kepegawaian/export/{jenis}', 'laporanExport')->name('laporan.export')->middleware('rbac:gtk,export');


        // Import & Export Data Master PTK
        Route::get('/import-export-excel', 'excelIndex')->name('excel.index')->middleware('rbac:gtk,read');
        Route::post('/import-export-excel/import', 'excelImport')->name('excel.import')->middleware('rbac:gtk,create');
        Route::get('/import-export-excel/template/{jenis}', 'excelTemplate')->name('excel.template')->middleware('rbac:gtk,read');
        Route::get('/import-export-excel/export/{jenis}', 'excelExport')->name('excel.export')->middleware('rbac:gtk,export');
    });

// ==========================================
// 3. STAF KESISWAAN (kesiswaan, admin_claver, admin)
// ==========================================
Route::middleware(['auth', 'role:kesiswaan,admin_claver,admin'])
    ->prefix('web-claver/kesiswaan')
    ->name('kesiswaan.')
    ->controller(KesiswaanController::class)
    ->group(function () {
        Route::get('/', 'index')->name('dashboard')->middleware('rbac:dashboard,read');

        // Bantuan Kesiswaan (Kirim ke Email Support)
        Route::post('/bantuan/kirim', 'kirimBantuan')->name('bantuan.kirim')->middleware('rbac:dashboard,read');

        // Data Master & Rombel (Formulir F-PD)
        Route::get('/siswa', 'siswaIndex')->name('siswa.index')->middleware('rbac:siswa,read');
        Route::get('/siswa/create', 'siswaCreate')->name('siswa.create')->middleware('rbac:siswa,create');
        Route::post('/siswa', 'siswaStore')->name('siswa.store')->middleware('rbac:siswa,create');
        Route::get('/siswa/{id}', 'siswaShow')->name('siswa.show')->middleware('rbac:siswa,read');
        Route::get('/siswa/{id}/edit', 'siswaEdit')->name('siswa.edit')->middleware('rbac:siswa,update');
        Route::put('/siswa/{id}', 'siswaUpdate')->name('siswa.update')->middleware('rbac:siswa,update');
        Route::delete('/siswa/{id}', 'siswaDestroy')->name('siswa.destroy')->middleware('rbac:siswa,delete');

        // Data Kelas / Rombel (CRUD + Kelola Anggota Rombel)
        Route::prefix('kelas')->name('kelas.')->group(function () {
            Route::get('/', 'kelasIndex')->name('index')->middleware('rbac:kelas,read');
            Route::get('/create', 'kelasCreate')->name('create')->middleware('rbac:kelas,create');
            Route::post('/', 'kelasStore')->name('store')->middleware('rbac:kelas,create');
            Route::get('/{id}', 'kelasShow')->name('show')->middleware('rbac:kelas,read');
            Route::get('/{id}/edit', 'kelasEdit')->name('edit')->middleware('rbac:kelas,update');
            Route::put('/{id}', 'kelasUpdate')->name('update')->middleware('rbac:kelas,update');
            Route::delete('/{id}', 'kelasDestroy')->name('destroy')->middleware('rbac:kelas,delete');
            Route::post('/{id}/anggota', 'kelasAnggotaStore')->name('anggota.store')->middleware('rbac:kelas,update');
            Route::delete('/{id}/anggota/{riwayatId}', 'kelasAnggotaDestroy')->name('anggota.destroy')->middleware('rbac:kelas,update');
        });

        // Tahun Ajaran & Semester SD (Terintegrasi Admin & Kepegawaian)
        Route::prefix('tahun-ajaran')->name('tahun_ajaran.')->group(function () {
            Route::get('/', 'tahunAjaranIndex')->name('index')->middleware('rbac:tahun_ajaran,read');
            Route::get('/create', 'tahunAjaranCreate')->name('create')->middleware('rbac:tahun_ajaran,create');
            Route::post('/', 'tahunAjaranStore')->name('store')->middleware('rbac:tahun_ajaran,create');
            Route::get('/pengaturan-semester', 'tahunAjaranPengaturan')->name('pengaturan')->middleware('rbac:tahun_ajaran,update');
            Route::post('/pengaturan-semester', 'tahunAjaranPengaturanUpdate')->name('pengaturan.update')->middleware('rbac:tahun_ajaran,update');
            Route::get('/{id}/edit', 'tahunAjaranEdit')->name('edit')->middleware('rbac:tahun_ajaran,update');
            Route::put('/{id}', 'tahunAjaranUpdate')->name('update')->middleware('rbac:tahun_ajaran,update');
            Route::patch('/{id}/aktifkan', 'tahunAjaranAktifkan')->name('aktifkan')->middleware('rbac:tahun_ajaran,update');
            Route::get('/{id}/arsip', 'tahunAjaranArsip')->name('arsip')->middleware('rbac:tahun_ajaran,read');
        });

        // Pergerakan & Riwayat
        Route::prefix('kenaikan-kelas')->name('kenaikan_kelas.')->group(function () {
            Route::get('/', 'kenaikanKelasIndex')->name('index')->middleware('rbac:kenaikan,read');
            Route::post('/proses', 'kenaikanKelasProses')->name('proses')->middleware('rbac:kenaikan,update');
        });

        Route::prefix('mutasi-siswa')->name('mutasi.')->group(function () {
            Route::get('/', 'mutasiIndex')->name('index')->middleware('rbac:siswa,read');
            Route::get('/create', 'mutasiCreate')->name('create')->middleware('rbac:siswa,create');
            Route::post('/', 'mutasiStore')->name('store')->middleware('rbac:siswa,create');
            Route::get('/{id}', 'mutasiShow')->name('show')->middleware('rbac:siswa,read');
            Route::get('/{id}/surat', 'mutasiSurat')->name('surat')->middleware('rbac:siswa,read');
        });

        Route::prefix('kelulusan-alumni')->name('kelulusan.')->group(function () {
            Route::get('/', 'kelulusanIndex')->name('index')->middleware('rbac:kenaikan,read');
            Route::get('/proses', 'kelulusanProsesForm')->name('proses')->middleware('rbac:kenaikan,update');
            Route::post('/proses', 'kelulusanProsesStore')->name('proses.store')->middleware('rbac:kenaikan,update');
            Route::get('/{id}', 'kelulusanShow')->name('show')->middleware('rbac:kenaikan,read');
            Route::put('/{id}', 'kelulusanUpdate')->name('update')->middleware('rbac:kenaikan,update');
            Route::get('/{id}/dokumen', 'kelulusanDokumen')->name('dokumen')->middleware('rbac:kenaikan,export');
        });

        // Arsip dan Riwayat Siswa (Retensi & Auto-Purge 5 Tahun)
        Route::prefix('riwayat-siswa')->name('riwayat.')->group(function () {
            Route::get('/', 'riwayatIndex')->name('index')->middleware('rbac:siswa,read');
            Route::post('/retensi', 'riwayatRetensiUpdate')->name('retensi.update')->middleware('rbac:siswa,update');
            Route::get('/backup-semua', 'riwayatBackupSemua')->name('backup.semua')->middleware('rbac:siswa,export');
            Route::get('/{tahun}', 'riwayatShow')->name('show')->middleware('rbac:siswa,read');
            Route::get('/{tahun}/excel', 'riwayatExportExcel')->name('excel')->middleware('rbac:siswa,export');
            Route::post('/{tahun}/backup', 'riwayatBackupTahun')->name('backup')->middleware('rbac:siswa,export');
            Route::post('/{tahun}/hapus-sekarang', 'riwayatHapusSekarang')->name('hapus_sekarang')->middleware('rbac:siswa,delete');
            Route::delete('/{tahun}/hapus-permanen', 'riwayatHapusPermanen')->name('hapus_permanen')->middleware('rbac:siswa,delete');
        });

        // Laporan & Statistik Kesiswaan
        Route::prefix('laporan-kesiswaan')->name('laporan.')->group(function () {
            Route::get('/', 'laporanIndex')->name('index')->middleware('rbac:siswa,read');
            Route::get('/paket-lpb', 'laporanPaketLpb')->name('paket_lpb')->middleware('rbac:siswa,export');
            Route::get('/{jenis}/pdf', 'laporanPdf')->name('pdf')->middleware('rbac:siswa,export');
            Route::get('/{jenis}/excel', 'laporanExcel')->name('excel')->middleware('rbac:siswa,export');
        });

        // Import & Export Data Master Siswa via Template Excel
        Route::get('/import-export-excel', 'excelIndex')->name('excel.index')->middleware('rbac:siswa,read');
        Route::get('/import-export-excel/template', 'excelTemplate')->name('excel.template')->middleware('rbac:siswa,read');
        Route::get('/import-export-excel/export', 'excelExport')->name('excel.export')->middleware('rbac:siswa,export');
        Route::post('/import-export-excel/import', 'excelImport')->name('excel.import')->middleware('rbac:siswa,create');
        Route::get('/import-export-excel/log/{id}', 'excelLogDownload')->name('excel.log')->middleware('rbac:siswa,read');
    });


Route::middleware(['auth', 'role:kepsek,kepala_sekolah,admin_claver,admin'])
    ->prefix('web-claver/kepsek')
    ->name('kepsek.')
    ->controller(KepsekController::class)
    ->group(function () {
        Route::get('/', 'index')->name('dashboard')->middleware('rbac:dashboard,read');
        Route::get('/rekap-ptk', 'rekapPtk')->name('rekap_ptk')->middleware('rbac:gtk,read');
        Route::get('/rekap-ptk/{id}', 'rekapPtkShow')->name('rekap_ptk.show')->middleware('rbac:gtk,read');
        Route::get('/laporan-kepegawaian', 'laporan')->name('laporan')->middleware('rbac:gtk,read');
        Route::get('/monitoring-sekolah', 'monitoring')->name('monitoring')->middleware('rbac:dashboard,read');
        Route::get('/monitoring-sekolah/tingkat/{tingkat}', 'monitoringShow')->name('monitoring.show')->middleware('rbac:dashboard,read');
    });