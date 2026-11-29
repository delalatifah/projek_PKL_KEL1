<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\ProfilSekolah;
use App\Models\Organisasi;
use App\Models\Guru;
use App\Models\Fasilitas;
use App\Models\Ekstrakurikuler;
use App\Models\Berita;
use App\Models\Galeri;
use App\Models\Prestasi;

class HomeController extends Controller
{
    public function index()
    {
        // Mengambil data pertama untuk profil sekolah
        $profil = ProfilSekolah::first();
        
        // Mengambil semua data untuk ditampilkan di halaman depan
        $organisasi = Organisasi::orderBy('urutan', 'asc')->get();
        $guru = Guru::all();
        $fasilitas = Fasilitas::all();
        $eskul = Ekstrakurikuler::all();
        $berita = Berita::latest()->get();
        $galeri = Galeri::latest()->get();
        $prestasi = Prestasi::latest()->get();

        // Arahkan ke file blade (misal: resources/views/profile/home.blade.php)
        return view('user.beranda', compact(
            'profil', 'organisasi', 'guru', 'fasilitas', 
            'eskul', 'berita', 'galeri', 'prestasi'
        ));
    }
}