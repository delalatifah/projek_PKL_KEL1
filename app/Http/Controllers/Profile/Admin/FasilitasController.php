<?php

namespace App\Http\Controllers\Profile\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use Illuminate\Http\Request;

class FasilitasController extends Controller
{
    public function index()
    {
        $fasilitas = Fasilitas::latest()->get();

        return view('adminprofile.fasilitas.index', compact('fasilitas'));
    }

    // ==========================================
    // HALAMAN TAMBAH FASILITAS
    // ==========================================
    public function create()
    {
        return view('adminprofile.fasilitas.create');
    }

    // ==========================================
    // MENYIMPAN DATA FASILITAS
    // ==========================================
    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data = $request->only([
            'nama',
            'deskripsi',
        ]);

        // Upload foto fasilitas
        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')
                ->store('fasilitas', 'public');
        }

        Fasilitas::create($data);

        return redirect()
            ->route('adminprofile.fasilitas.index')
            ->with('success', 'Fasilitas berhasil ditambahkan.');
    }

    // ==========================================
    // HALAMAN DETAIL FASILITAS
    // ==========================================
    public function show(string $id)
    {
        $fasilitas = Fasilitas::findOrFail($id);

        return view('adminprofile.fasilitas.show', compact('fasilitas'));
    }

    // ==========================================
    // HALAMAN EDIT FASILITAS
    // ==========================================
    public function edit(string $id)
    {
        $fasilitas = Fasilitas::findOrFail($id);

        return view('adminprofile.fasilitas.edit', compact('fasilitas'));
    }

    // ==========================================
    // MEMPERBARUI DATA FASILITAS
    // ==========================================
    public function update(Request $request, string $id)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $fasilitas = Fasilitas::findOrFail($id);

        $data = $request->only([
            'nama',
            'deskripsi',
        ]);

        // Jika ada foto baru yang diunggah
        if ($request->hasFile('foto')) {

            // Simpan foto baru
            $fotoBaru = $request->file('foto')
                ->store('fasilitas', 'public');

            // Hapus foto lama jika tersedia
            if (
                $fasilitas->foto &&
                \Illuminate\Support\Facades\Storage::disk('public')
                    ->exists($fasilitas->foto)
            ) {
                \Illuminate\Support\Facades\Storage::disk('public')
                    ->delete($fasilitas->foto);
            }

            // Simpan foto baru ke database
            $data['foto'] = $fotoBaru;
        }

        $fasilitas->update($data);

        return redirect()
            ->route('adminprofile.fasilitas.index')
            ->with('success', 'Fasilitas berhasil diperbarui.');
    }

    // ==========================================
    // MENGHAPUS DATA FASILITAS
    // ==========================================
    public function destroy(string $id)
    {
        $fasilitas = Fasilitas::findOrFail($id);

        // Hapus foto dari storage jika tersedia
        if (
            $fasilitas->foto &&
            \Illuminate\Support\Facades\Storage::disk('public')
                ->exists($fasilitas->foto)
        ) {
            \Illuminate\Support\Facades\Storage::disk('public')
                ->delete($fasilitas->foto);
        }

        // Hapus data fasilitas dari database
        $fasilitas->delete();

        return redirect()
            ->route('adminprofile.fasilitas.index')
            ->with('success', 'Fasilitas berhasil dihapus.');
    }
}
