<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\ProfilSekolah;
use App\Models\Prestasi;
use Illuminate\Http\Request;

class PrestasiController extends Controller
{
    public function index(Request $request)
    {
        $profil   = ProfilSekolah::first();
        $prestasi = Prestasi::latest()->get();

        $detail = null;
        if ($request->filled('id')) {
            $detail = Prestasi::find($request->id);
        }

        $prestasiLain = $detail
            ? $prestasi->where('id', '!=', $detail->id)
            : $prestasi;

        return view('user.prestasi.prestasi', compact(
            'profil',
            'prestasi',
            'detail',
            'prestasiLain'
        ));
    }
}