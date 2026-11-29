<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use App\Models\ProfilSekolah;
use Illuminate\Http\Request;

class Fasilitas2Controller extends Controller
{
    public function index(Request $request)
    {
        $profil = ProfilSekolah::first();
        
        // Tangkap ID dari URL (?id=...)
        $activeId = $request->query('id');

        // Jika ada ID di URL, ambil fasilitas tersebut
        if ($activeId) {
            $detailFasilitas = Fasilitas::find($activeId);
        }

        // Jika tidak ada ID (user langsung buka /fasilitas), 
        // ambil fasilitas pertama sebagai default
        if (!isset($detailFasilitas) || !$detailFasilitas) {
            $detailFasilitas = Fasilitas::latest()->first();
        }

        // Ambil fasilitas lain untuk sidebar (kecuali yang sedang dibuka)
        $fasilitasLain = Fasilitas::where('id', '!=', $detailFasilitas?->id)
            ->latest()
            ->get();

        // Jika datanya benar-benar kosong di database
        if (!$detailFasilitas) {
            return redirect()->route('user.beranda')->with('error', 'Belum ada data fasilitas.');
        }

        return view('user.fasilitas.fasilitas', compact('profil', 'detailFasilitas', 'fasilitasLain', 'activeId'));
    }

    // Hapus method show() yang lama agar kode lebih bersih
}