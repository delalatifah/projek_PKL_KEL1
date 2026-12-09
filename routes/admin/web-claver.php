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