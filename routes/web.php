<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Profile\HomeController;

/*
|--------------------------------------------------------------------------
| 1. RUTE PUBLIC (Halaman Depan)
|--------------------------------------------------------------------------
| Halaman profil sekolah yang bisa diakses tanpa login.
*/
Route::get('/', [HomeController::class, 'index'])->name('home');


/*
|--------------------------------------------------------------------------
| 2. RUTE ADMIN (Dipisah ke folder admin/)
|--------------------------------------------------------------------------
| Memanggil file route yang sudah kita buat di dalam folder admin.
*/
require __DIR__.'/admin/web-profile.php';
require __DIR__.'/admin/web-claver.php';


/*
|--------------------------------------------------------------------------
| 3. RUTE BAWAAN BREEZE
|--------------------------------------------------------------------------
| Jika ada user yang iseng ngetik /dashboard, kembalikan ke depan.
*/
Route::get('/dashboard', function () {
    return redirect('/'); 
})->middleware(['auth'])->name('dashboard');

require __DIR__.'/auth.php';