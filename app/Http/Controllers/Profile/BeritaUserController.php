<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\ProfilSekolah;
use App\Models\Berita;
use Illuminate\Http\Request;

class BeritaUserController extends Controller
{
    /**
     * Halaman daftar berita (opsional)
     * Bisa menampilkan semua berita jika tidak ada ?id=
     */
    public function index(Request $request)
    {
        $profil  = ProfilSekolah::first();
        $berita  = Berita::latest()->get();

        $detail = null;
        if ($request->filled('id')) {
            $detail = Berita::find($request->id);
        }

        // Berita lain (selain yang sedang ditampilkan)
        $beritaLain = $detail
            ? $berita->where('id', '!=', $detail->id)
            : $berita;

        return view('user.berita2.berita2', compact(
            'profil',
            'berita',
            'detail',
            'beritaLain'
        ));
    }

    /**
     * Halaman detail berita saja
     */
    public function show(Request $request)
    {
        $profil = ProfilSekolah::first();

        $detail = null;
        if ($request->filled('id')) {
            $detail = Berita::find($request->id);
        }

        // Berita lain untuk referensi (opsional)
        $beritaLain = Berita::where('id', '!=', $detail->id ?? 0)
            ->latest()
            ->take(5)
            ->get();

        return view('user.berita2.berita2', compact(
            'profil',
            'detail',
            'beritaLain'
        ));
    }
}