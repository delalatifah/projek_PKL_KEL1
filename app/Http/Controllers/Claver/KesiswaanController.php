<?php

namespace App\Http\Controllers\Claver;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class KesiswaanController extends Controller
{
    public function index(): View
    {
        // DATA STATISTIK SEMENTARA
        $totalSiswa = 0;
        $siswaLakiLaki = 0;
        $siswaPerempuan = 0;
        $siswaAktif = 0;
        $totalMutasi = 0;

        // DATA SISWA TERBARU SEMENTARA
        $siswaTerbaru = [];

        return view('kesiswaan.beranda', compact(
            'totalSiswa',
            'siswaLakiLaki',
            'siswaPerempuan',
            'siswaAktif',
            'totalMutasi',
            'siswaTerbaru'
        ));
    }
}