<?php

namespace App\Http\Controllers\Claver;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class KepsekController extends Controller
{
    public function index()
{
    $totalPegawai            = Pegawai::count();
    $totalGuru               = Pegawai::where('jenis', 'guru')->count();
    $totalTenagaKependidikan = Pegawai::where('jenis', 'tendik')->count();
    $pegawaiAktif            = Pegawai::where('status', 'aktif')->count();
    $pegawaiNonaktif         = Pegawai::where('status', 'nonaktif')->count(); // ← tambah ini

    // ... data siswa ...

    return view('kepsek.beranda', compact(
        'totalPegawai',
        'totalGuru',
        'totalTenagaKependidikan',
        'pegawaiAktif',
        'pegawaiNonaktif',   // ← tambah ini
        'totalSiswa',
        'siswaLakiLaki',
        'siswaPerempuan',
        'aktivitasTerbaru'
    ));
}
}