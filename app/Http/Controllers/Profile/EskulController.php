<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\ProfilSekolah;
use App\Models\Ekstrakurikuler;
use Illuminate\Http\Request;

class EskulController extends Controller
{
    public function index(Request $request)
    {
        $profil = ProfilSekolah::first();
        $eskul  = Ekstrakurikuler::latest()->get();

        // Ambil ?id= jika ada → detail
        $detail = null;
        if ($request->filled('id')) {
            $detail = Ekstrakurikuler::find($request->id);
        }

        // Sidebar: eskul lain selain yang sedang ditampilkan
        $eskulLain = $eskul;
        if ($detail) {
            $eskulLain = $eskul->where('id', '!=', $detail->id);
        }

        return view('user.eskul.eskul', compact('profil', 'eskul', 'detail', 'eskulLain'));
    }
}