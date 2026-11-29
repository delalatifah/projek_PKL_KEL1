<?php

namespace App\Http\Controllers\Profile\Admin;

use App\Http\Controllers\Controller;
use App\Models\Galeri;
use Illuminate\Http\Request;

class GaleriController extends Controller
{
    // ==========================================
    // MENAMPILKAN SEMUA DATA GALERI
    // ==========================================
    public function index()
    {
        $galeri = Galeri::latest()->get();

        return view('adminprofile.galeri.index', compact('galeri'));
    }

    // ==========================================
    // HALAMAN TAMBAH GALERI
    // ==========================================
    public function create()
    {
        return view('adminprofile.galeri.create');
    }

    // ==========================================
    // MENYIMPAN DATA GALERI
    // ==========================================
    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => 'nullable|string|max:255',
            'foto' => 'required|image|mimes:jpeg,jpg,png,webp|max:2048',
        ], [
            'judul.string' => 'Judul galeri harus berupa teks.',
            'judul.max' => 'Judul galeri maksimal 255 karakter.',

            'foto.required' => 'Foto galeri wajib diunggah.',
            'foto.image' => 'File yang diunggah harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        // ==========================================
        // UPLOAD FOTO GALERI
        // ==========================================
        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')
                ->store('galeri', 'public');
        }

        // ==========================================
        // SIMPAN DATA KE DATABASE
        // ==========================================
        Galeri::create($validated);

        return redirect()
            ->route('adminprofile.galeri.index')
            ->with('success', 'Foto galeri berhasil ditambahkan.');
    }

    // ==========================================
    // HALAMAN EDIT GALERI
    // ==========================================
    public function edit(string $id)
    {
        $galeri = Galeri::findOrFail($id);

        return view('adminprofile.galeri.edit', compact('galeri'));
    }

    // ==========================================
    // MEMPERBARUI DATA GALERI
    // ==========================================
    public function update(Request $request, string $id)
    {
        $galeri = Galeri::findOrFail($id);

        $validated = $request->validate([
            'judul' => 'nullable|string|max:255',
            'foto' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ], [
            'judul.string' => 'Judul galeri harus berupa teks.',
            'judul.max' => 'Judul galeri maksimal 255 karakter.',

            'foto.image' => 'File yang diunggah harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        // ==========================================
        // JIKA ADA FOTO BARU
        // ==========================================
        if ($request->hasFile('foto')) {

            // Simpan foto baru
            $fotoBaru = $request->file('foto')
                ->store('galeri', 'public');

            // Hapus foto lama jika masih tersedia
            if (
                $galeri->foto &&
                \Illuminate\Support\Facades\Storage::disk('public')
                    ->exists($galeri->foto)
            ) {
                \Illuminate\Support\Facades\Storage::disk('public')
                    ->delete($galeri->foto);
            }

            $validated['foto'] = $fotoBaru;
        } else {
            // Pertahankan foto lama
            unset($validated['foto']);
        }

        // ==========================================
        // UPDATE DATA GALERI
        // ==========================================
        $galeri->update($validated);

        return redirect()
            ->route('adminprofile.galeri.index')
            ->with('success', 'Galeri berhasil diperbarui.');
    }

    // ==========================================
    // MENGHAPUS DATA GALERI
    // ==========================================
    public function destroy(string $id)
    {
        $galeri = Galeri::findOrFail($id);

        // ==========================================
        // HAPUS FOTO DARI STORAGE
        // ==========================================
        if (
            $galeri->foto &&
            \Illuminate\Support\Facades\Storage::disk('public')
                ->exists($galeri->foto)
        ) {
            \Illuminate\Support\Facades\Storage::disk('public')
                ->delete($galeri->foto);
        }

        // ==========================================
        // HAPUS DATA DARI DATABASE
        // ==========================================
        $galeri->delete();

        return redirect()
            ->route('adminprofile.galeri.index')
            ->with('success', 'Foto galeri berhasil dihapus.');
    }
}
