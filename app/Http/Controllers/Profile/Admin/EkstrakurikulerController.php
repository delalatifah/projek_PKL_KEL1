<?php

namespace App\Http\Controllers\Profile\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ekstrakurikuler;
use Illuminate\Http\Request;

class EkstrakurikulerController extends Controller
{
    // ==========================================
    // MENAMPILKAN SEMUA DATA EKSTRAKURIKULER
    // ==========================================
    public function index()
    {
        $eskul = Ekstrakurikuler::latest()->get();

        return view('adminprofile.ekstrakurikuler.index', compact('eskul'));
    }

    // ==========================================
    // HALAMAN TAMBAH DATA
    // ==========================================
    public function create()
    {
        return view('adminprofile.ekstrakurikuler.create');
    }

    // ==========================================
    // MENYIMPAN DATA EKSTRAKURIKULER
    // ==========================================
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'nama.required' => 'Nama ekstrakurikuler wajib diisi.',
            'nama.string' => 'Nama ekstrakurikuler harus berupa teks.',
            'nama.max' => 'Nama ekstrakurikuler maksimal 255 karakter.',

            'deskripsi.required' => 'Deskripsi ekstrakurikuler wajib diisi.',
            'deskripsi.string' => 'Deskripsi harus berupa teks.',

            'foto.required' => 'Foto ekstrakurikuler wajib diunggah.',
            'foto.image' => 'File yang diunggah harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        // Upload foto
        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')
                ->store('eskul', 'public');
        }

        Ekstrakurikuler::create($validated);

        return redirect()
            ->route('adminprofile.ekstrakurikuler.index')
            ->with('success', 'Ekstrakurikuler berhasil ditambahkan.');
    }

    // ==========================================
    // MENAMPILKAN DETAIL EKSTRAKURIKULER
    // ==========================================
    public function show(string $id)
    {
        $eskul = Ekstrakurikuler::findOrFail($id);

        return view('adminprofile.ekstrakurikuler.show', compact('eskul'));
    }

    // ==========================================
    // HALAMAN EDIT EKSTRAKURIKULER
    // ==========================================
    public function edit(string $id)
    {
        $eskul = Ekstrakurikuler::findOrFail($id);

        return view('adminprofile.ekstrakurikuler.edit', compact('eskul'));
    }

    // ==========================================
    // MEMPERBARUI DATA EKSTRAKURIKULER
    // ==========================================
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'nama.required' => 'Nama ekstrakurikuler wajib diisi.',
            'nama.string' => 'Nama ekstrakurikuler harus berupa teks.',
            'nama.max' => 'Nama ekstrakurikuler maksimal 255 karakter.',

            'deskripsi.required' => 'Deskripsi ekstrakurikuler wajib diisi.',
            'deskripsi.string' => 'Deskripsi harus berupa teks.',

            'foto.image' => 'File yang diunggah harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $eskul = Ekstrakurikuler::findOrFail($id);

        // Jika ada foto baru yang diunggah
        if ($request->hasFile('foto')) {

            // Simpan foto baru
            $fotoBaru = $request->file('foto')
                ->store('eskul', 'public');

            // Hapus foto lama jika tersedia
            if (
                $eskul->foto &&
                \Illuminate\Support\Facades\Storage::disk('public')
                    ->exists($eskul->foto)
            ) {
                \Illuminate\Support\Facades\Storage::disk('public')
                    ->delete($eskul->foto);
            }

            $validated['foto'] = $fotoBaru;
        } else {
            // Jangan mengubah foto jika tidak ada unggahan baru
            unset($validated['foto']);
        }

        $eskul->update($validated);

        return redirect()
            ->route('adminprofile.ekstrakurikuler.index')
            ->with('success', 'Ekstrakurikuler berhasil diperbarui.');
    }

    // ==========================================
    // MENGHAPUS DATA EKSTRAKURIKULER
    // ==========================================
    public function destroy(string $id)
    {
        $eskul = Ekstrakurikuler::findOrFail($id);

        // Hapus foto dari storage jika tersedia
        if (
            $eskul->foto &&
            \Illuminate\Support\Facades\Storage::disk('public')
                ->exists($eskul->foto)
        ) {
            \Illuminate\Support\Facades\Storage::disk('public')
                ->delete($eskul->foto);
        }

        // Hapus data dari database
        $eskul->delete();

        return redirect()
            ->route('adminprofile.ekstrakurikuler.index')
            ->with('success', 'Ekstrakurikuler berhasil dihapus.');
    }
}
