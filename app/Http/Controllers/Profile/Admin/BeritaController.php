<?php

namespace App\Http\Controllers\Profile\Admin;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use Illuminate\Http\Request;

class BeritaController extends Controller
{
    // ==========================================
    // MENAMPILKAN SEMUA DATA BERITA
    // ==========================================
    public function index()
    {
        $berita = Berita::latest()->get();

        return view('adminprofile.berita.index', compact('berita'));
    }

    // ==========================================
    // HALAMAN TAMBAH BERITA
    // ==========================================
    public function create()
    {
        return view('adminprofile.berita.create');
    }

    // ==========================================
    // MENYIMPAN DATA BERITA
    // ==========================================
    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'kategori' => 'required|in:Kegiatan,Prestasi,Pengumuman,Akademik,Informasi,Lainnya',
            'isi' => 'required|string',
            'foto' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ], [
            'judul.required' => 'Judul berita wajib diisi.',
            'judul.string' => 'Judul berita harus berupa teks.',
            'judul.max' => 'Judul berita maksimal 255 karakter.',

            'kategori.required' => 'Kategori berita wajib dipilih.',
            'kategori.in' => 'Kategori berita yang dipilih tidak valid.',

            'isi.required' => 'Isi berita wajib diisi.',
            'isi.string' => 'Isi berita harus berupa teks.',

            'foto.image' => 'File yang diunggah harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        // ==========================================
        // UPLOAD FOTO BERITA
        // ==========================================
        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')
                ->store('berita', 'public');
        }

        // ==========================================
        // SIMPAN DATA KE DATABASE
        // ==========================================
        Berita::create($validated);

        return redirect()
            ->route('adminprofile.berita.index')
            ->with('success', 'Berita berhasil ditambahkan.');
    }

    // ==========================================
    // MENAMPILKAN DETAIL BERITA
    // ==========================================
    public function show(string $id)
    {
        $berita = Berita::findOrFail($id);

        return view('adminprofile.berita.show', compact('berita'));
    }

    // ==========================================
    // HALAMAN EDIT BERITA
    // ==========================================
    public function edit(string $id)
    {
        $berita = Berita::findOrFail($id);

        return view('adminprofile.berita.edit', compact('berita'));
    }

    // ==========================================
    // MEMPERBARUI DATA BERITA
    // ==========================================
    public function update(Request $request, string $id)
    {
        $berita = Berita::findOrFail($id);

        $validated = $request->validate([
            'judul' => 'required|string|max:255',
            'kategori' => 'required|in:Kegiatan,Prestasi,Pengumuman,Akademik,Informasi,Lainnya',
            'isi' => 'required|string',
            'foto' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ], [
            'judul.required' => 'Judul berita wajib diisi.',
            'judul.string' => 'Judul berita harus berupa teks.',
            'judul.max' => 'Judul berita maksimal 255 karakter.',

            'kategori.required' => 'Kategori berita wajib dipilih.',
            'kategori.in' => 'Kategori berita yang dipilih tidak valid.',

            'isi.required' => 'Isi berita wajib diisi.',
            'isi.string' => 'Isi berita harus berupa teks.',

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
                ->store('berita', 'public');

            // Hapus foto lama jika masih tersedia
            if (
                $berita->foto &&
                \Illuminate\Support\Facades\Storage::disk('public')
                    ->exists($berita->foto)
            ) {
                \Illuminate\Support\Facades\Storage::disk('public')
                    ->delete($berita->foto);
            }

            // Masukkan foto baru ke data
            $validated['foto'] = $fotoBaru;
        } else {
            // Pertahankan foto lama jika tidak ada unggahan baru
            unset($validated['foto']);
        }

        // ==========================================
        // UPDATE DATA BERITA
        // ==========================================
        $berita->update($validated);

        return redirect()
            ->route('adminprofile.berita.index')
            ->with('success', 'Berita berhasil diperbarui.');
    }

    // ==========================================
    // MENGHAPUS DATA BERITA
    // ==========================================
    public function destroy(string $id)
    {
        $berita = Berita::findOrFail($id);

        // ==========================================
        // HAPUS FOTO DARI STORAGE
        // ==========================================
        if (
            $berita->foto &&
            \Illuminate\Support\Facades\Storage::disk('public')
                ->exists($berita->foto)
        ) {
            \Illuminate\Support\Facades\Storage::disk('public')
                ->delete($berita->foto);
        }

        // ==========================================
        // HAPUS DATA DARI DATABASE
        // ==========================================
        $berita->delete();

        return redirect()
            ->route('adminprofile.berita.index')
            ->with('success', 'Berita berhasil dihapus.');
    }
}
