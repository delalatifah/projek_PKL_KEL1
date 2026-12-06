<?php

namespace App\Http\Controllers\Profile\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProfilSekolah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfilSekolahController extends Controller
{
    /**
     * Menampilkan profil sekolah
     */
    public function index()
    {
        $profil = ProfilSekolah::first() ?? new ProfilSekolah();

        return view('adminprofile.profile.index', compact('profil'));
    }

    /**
     * Menampilkan form edit
     */
    public function edit(string $id)
    {
        $profil = ProfilSekolah::find($id) ?? ProfilSekolah::first() ?? new ProfilSekolah();

        return view('adminprofile.profile.edit', compact('profil'));
    }

    /**
     * Menyimpan perubahan profil
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'nama_sekolah'  => 'required|string|max:255',
            'slogan'        => 'nullable|string|max:255',
            'tahun_berdiri' => 'nullable|string|max:10',
            'alamat'        => 'nullable|string',
            'telepon'       => 'nullable|string|max:20',
            'email'         => 'nullable|email|max:255',
            'instagram'     => 'nullable|string|max:255',
            'facebook'      => 'nullable|string|max:255',
            'youtube'       => 'nullable|string|max:255',
            'deskripsi'     => 'nullable|string',

            'logo'          => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'foto_sekolah'  => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        // Ambil profil yang ada, kalau tidak ada buat baru
        $profil = ProfilSekolah::find($id)
            ?? ProfilSekolah::first()
            ?? new ProfilSekolah();

        // Ambil data teks saja
        $data = collect($validated)
            ->except(['logo', 'foto_sekolah'])
            ->toArray();

        // Simpan path file lama untuk dihapus setelah save sukses
        $oldLogo = null;
        $oldFoto = null;

        // Upload logo baru
        if ($request->hasFile('logo')) {
            $oldLogo = $profil->logo;

            $data['logo'] = $request->file('logo')->store('profil', 'public');
        }

        // Upload foto sekolah baru
        if ($request->hasFile('foto_sekolah')) {
            $oldFoto = $profil->foto_sekolah;

            $data['foto_sekolah'] = $request->file('foto_sekolah')->store('profil', 'public');
        }

        $profil->fill($data);
        $profil->save();

        // Hapus file lama SETELAH save sukses
        if ($oldLogo) {
            Storage::disk('public')->delete($oldLogo);
        }

        if ($oldFoto) {
            Storage::disk('public')->delete($oldFoto);
        }

        return redirect()
            ->route('adminprofile.profil.index')
            ->with('success', 'Profil sekolah berhasil diperbarui!');
    }
}