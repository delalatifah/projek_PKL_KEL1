<?php

use Illuminate\Support\Facades\Route;

// ==========================================
// CONTROLLER ADMIN PROFILE
// ==========================================
use App\Http\Controllers\Profile\Admin\DashboardController;
use App\Http\Controllers\Profile\Admin\ProfilSekolahController;
use App\Http\Controllers\Profile\Admin\BeritaController;
use App\Http\Controllers\Profile\Admin\FasilitasController;
use App\Http\Controllers\Profile\Admin\GaleriController;
use App\Http\Controllers\Profile\Admin\GuruController;
use App\Http\Controllers\Profile\Admin\OrganisasiController;
use App\Http\Controllers\Profile\Admin\EkstrakurikulerController;
use App\Http\Controllers\Profile\Admin\PrestasiController as PrestasiAdminController;

// ==========================================
// CONTROLLER USER PROFILE
// ==========================================
use App\Http\Controllers\Profile\Fasilitas2Controller;
use App\Http\Controllers\Profile\EskulController;
use App\Http\Controllers\Profile\PrestasiController;
use App\Http\Controllers\Profile\BeritaUserController;

// ==========================================
// MODEL UNTUK BERANDA USER
// ==========================================
use App\Models\ProfilSekolah;
use App\Models\Guru;
use App\Models\Fasilitas;
use App\Models\Prestasi;
use App\Models\Organisasi;
use App\Models\Ekstrakurikuler;
use App\Models\Galeri;
use App\Models\Berita;


// ==========================================
// RUTE USER (PUBLIC)
// ==========================================

// Beranda user
Route::get('/', function () {
    $profil     = ProfilSekolah::first();
    $guru       = Guru::latest()->get();
    $fasilitas  = Fasilitas::latest()->get();
    $prestasi   = Prestasi::latest()->get();
    $organisasi = Organisasi::all();
    $eskul      = Ekstrakurikuler::all();
    $galeri     = Galeri::latest()->get();
    $berita     = Berita::latest()->get();

    return view('user.beranda', compact(
        'profil',
        'guru',
        'fasilitas',
        'prestasi',
        'organisasi',
        'eskul',
        'galeri',
        'berita'
    ));
})->name('user.beranda');

// Halaman daftar fasilitas user
Route::get('/fasilitas', [Fasilitas2Controller::class, 'index'])
    ->name('user.fasilitas');

// Halaman daftar & detail ekstrakurikuler user
Route::get('/ekstrakurikuler/{id?}', [EskulController::class, 'index'])
    ->name('user.ekstrakurikuler');

// Halaman daftar & detail prestasi user
Route::get('/prestasi', [PrestasiController::class, 'index'])
    ->name('user.prestasi');

// Halaman daftar & detail berita user
Route::get('/berita', [BeritaUserController::class, 'index'])
    ->name('user.berita');


// ==========================================
// RUTE WEB PROFILE - ADMIN PROFILE
// ==========================================

// PERBAIKAN: Tambahkan 'admin' agar bisa mengakses
Route::middleware(['auth', 'role:admin_profile,admin'])
    ->prefix('web-profile')
    ->name('adminprofile.')
    ->group(function () {

        // ==========================================
        // DASHBOARD
        // ==========================================

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');


        // ==========================================
        // PROFIL SEKOLAH
        // ==========================================

        Route::get('/profil', [ProfilSekolahController::class, 'index'])
            ->name('profil.index');

        Route::get('/profil/{id}/edit', [ProfilSekolahController::class, 'edit'])
            ->name('profil.edit');

        Route::put('/profil/{id}', [ProfilSekolahController::class, 'update'])
            ->name('profil.update');


        // ==========================================
        // MENU BERITA (ADMIN)
        // ==========================================

        Route::resource('berita', BeritaController::class);


        // ==========================================
        // MENU FASILITAS
        // ==========================================

        Route::resource('fasilitas', FasilitasController::class);


        // ==========================================
        // MENU GALERI
        // ==========================================

        Route::resource('galeri', GaleriController::class);


        // ==========================================
        // MENU KEPEGAWAIAN
        // ==========================================

        Route::resource('guru', GuruController::class);

        Route::resource('organisasi', OrganisasiController::class);


        // ==========================================
        // MENU KESISWAAN
        // ==========================================

        Route::resource('ekstrakurikuler', EkstrakurikulerController::class);

        Route::resource('prestasi', PrestasiAdminController::class);

        // ==========================================
// RUTE AUTENTIKASI (LOGIN & LOGOUT)
// ==========================================

// Halaman Login
Route::get('/login', [App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'create'])
    ->middleware('guest')
    ->name('login');

// Proses Login
Route::post('/login', [App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'store'])
    ->middleware('guest');

// Logout
Route::post('/logout', [App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
    });

    