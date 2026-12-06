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
        Route::get('/guru', 'guruIndex')->name('guru.index');
        Route::get('/tendik', 'tendikIndex')->name('tendik.index');

        // Periode Tugas & SK Semester
        Route::get('/periode-tugas', 'periodeIndex')->name('periode.index');
        Route::post('/periode-tugas', 'periodeStore')->name('periode.store');
        Route::put('/periode-tugas/{id}', 'periodeUpdate')->name('periode.update');
        Route::patch('/periode-tugas/{id}/aktifkan', 'periodeAktifkan')->name('periode.aktifkan');

        // Mutasi & Penugasan PTK
        Route::get('/mutasi-penugasan', 'mutasiIndex')->name('mutasi.index');
        Route::post('/mutasi-penugasan', 'mutasiStore')->name('mutasi.store');
        Route::put('/mutasi-penugasan/{id}', 'mutasiUpdate')->name('mutasi.update');
        Route::patch('/mutasi-penugasan/{id}/sahkan', 'mutasiSahkan')->name('mutasi.sahkan');
        Route::delete('/mutasi-penugasan/{id}', 'mutasiDestroy')->name('mutasi.destroy');

        // Riwayat Kepegawaian & Jejak Karir PTK
        Route::get('/riwayat-kepegawaian', 'riwayatIndex')->name('riwayat.index');
        Route::post('/riwayat-kepegawaian', 'riwayatStore')->name('riwayat.store');

        // Laporan & Rekapitulasi Kepegawaian
        Route::get('/laporan-kepegawaian', 'laporanIndex')->name('laporan.index');
        Route::get('/laporan-kepegawaian/export/{jenis}', 'laporanExport')->name('laporan.export');

        // Import & Export Data Master PTK
        Route::get('/import-export-excel', 'excelIndex')->name('excel.index');
        Route::post('/import-export-excel/import', 'excelImport')->name('excel.import');
        Route::get('/import-export-excel/template/{jenis}', 'excelTemplate')->name('excel.template');
        Route::get('/import-export-excel/export/{jenis}', 'excelExport')->name('excel.export');
    });


// ==========================================
// 3. STAF KESISWAAN (kesiswaan, admin_claver, admin)
// ==========================================
Route::middleware(['auth', 'role:kesiswaan,admin_claver,admin'])
    ->prefix('web-claver/kesiswaan')
    ->name('kesiswaan.')
    ->controller(KesiswaanController::class)
    ->group(function () {
        Route::get('/', 'index')->name('dashboard');
    });


// ==========================================
// 4. KEPALA SEKOLAH (kepsek, kepala_sekolah, admin_claver, admin)
// ==========================================
Route::middleware(['auth', 'role:kepsek,kepala_sekolah,admin_claver,admin'])
    ->prefix('web-claver/kepsek')
    ->name('kepsek.')
    ->controller(KepsekController::class)
    ->group(function () {
        Route::get('/', 'index')->name('dashboard');
    });