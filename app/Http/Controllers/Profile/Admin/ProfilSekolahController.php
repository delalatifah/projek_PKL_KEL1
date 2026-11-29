<?php

namespace App\Http\Controllers\Profile\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProfilSekolah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfilSekolahController extends Controller
{
       // Menampilkan profil sekolah
    public function index()
    {
        $profil = ProfilSekolah::first();

        if (!$profil) {
            $profil = new ProfilSekolah();
        }

        return view('adminprofile.profile.index', compact('profil'));
    }

    // Menampilkan form edit
    public function edit(string $id)
    {
        $profil = ProfilSekolah::find($id);

        if (!$profil) {
            $profil = new ProfilSekolah();
        }

        return view('adminprofile.profile.edit', compact('profil'));
    }

    // Menyimpan perubahan profil
    public function update(Request $request, string $id)
    {
        $request->validate([
            'nama_sekolah' => 'required|string|max:255',
            'slogan' => 'nullable|string|max:255',
            'tahun_berdiri' => 'nullable|string|max:10',
            'alamat' => 'nullable|string',
            'telepon' => 'nullable|string|max:20',
            'email' => 'nullable|email',
            'instagram' => 'nullable|url',
            'facebook' => 'nullable|url',
            'youtube' => 'nullable|url',
            'deskripsi' => 'nullable|string',

            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'foto_sekolah' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

$profil = ProfilSekolah::find($id);

if (!$profil) {
    $profil = ProfilSekolah::first() ?? new ProfilSekolah();
}

        $data = $request->except(['logo', 'foto_sekolah', '_token', '_method']);

        // Upload logo baru
        if ($request->hasFile('logo')) {
            $logoLama = $profil->logo;

            $data['logo'] = $request->file('logo')
                ->store('profil', 'public');

            if ($logoLama) {
                Storage::disk('public')->delete($logoLama);
            }
        }

        // Upload foto sekolah baru
        if ($request->hasFile('foto_sekolah')) {
            $fotoLama = $profil->foto_sekolah;

            $data['foto_sekolah'] = $request->file('foto_sekolah')
                ->store('profil', 'public');

            if ($fotoLama) {
                Storage::disk('public')->delete($fotoLama);
            }
        }

        $profil->fill($data);
        $profil->save();

        return redirect()
            ->route('adminprofile.profil.index')
            ->with('success', 'Profil sekolah berhasil diperbarui!');
    }
}