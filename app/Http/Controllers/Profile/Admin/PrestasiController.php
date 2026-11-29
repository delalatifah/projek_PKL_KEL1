<?php

namespace App\Http\Controllers\Profile\Admin;

use App\Http\Controllers\Controller;
use App\Models\Prestasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PrestasiController extends Controller
{
    public function index()
    {
        $prestasi = Prestasi::latest()->get();

        return view('adminprofile.prestasi.index', compact('prestasi'));
    }

    // =========================================
    // CREATE - HALAMAN TAMBAH PRESTASI
    // =========================================
    public function create()
    {
        return view('adminprofile.prestasi.create');
    }

    // =========================================
    // STORE - MENYIMPAN PRESTASI BARU
    // =========================================
    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data = $request->only(['nama']);

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('prestasi', 'public');
        }

        Prestasi::create($data);

        return redirect()
            ->route('adminprofile.prestasi.index')
            ->with('success', 'Prestasi berhasil ditambahkan.');
    }

    // =========================================
    // SHOW - DETAIL PRESTASI
    // =========================================
    public function show(string $id)
    {
        $prestasi = Prestasi::findOrFail($id);

        return view('adminprofile.prestasi.show', compact('prestasi'));
    }

    // =========================================
    // EDIT - HALAMAN EDIT PRESTASI
    // =========================================
    public function edit(string $id)
    {
        $prestasi = Prestasi::findOrFail($id);

        return view('adminprofile.prestasi.edit', compact('prestasi'));
    }

    // =========================================
    // UPDATE - MEMPERBARUI PRESTASI
    // =========================================
    public function update(Request $request, string $id)
    {
        $prestasi = Prestasi::findOrFail($id);

        $request->validate([
            'nama' => 'required|string|max:255',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data = $request->only(['nama']);

        if ($request->hasFile('foto')) {

            // Hapus foto lama jika tersedia
            if (
                $prestasi->foto &&
                Storage::disk('public')->exists($prestasi->foto)
            ) {
                Storage::disk('public')->delete($prestasi->foto);
            }

            // Simpan foto baru
            $data['foto'] = $request->file('foto')->store('prestasi', 'public');
        }

        $prestasi->update($data);

        return redirect()
            ->route('adminprofile.prestasi.index')
            ->with('success', 'Prestasi berhasil diperbarui.');
    }

    // =========================================
    // DESTROY - MENGHAPUS PRESTASI
    // =========================================
    public function destroy(string $id)
    {
        $prestasi = Prestasi::findOrFail($id);

        // Hapus foto dari storage
        if (
            $prestasi->foto &&
            Storage::disk('public')->exists($prestasi->foto)
        ) {
            Storage::disk('public')->delete($prestasi->foto);
        }

        $prestasi->delete();

        return redirect()
            ->route('adminprofile.prestasi.index')
            ->with('success', 'Prestasi berhasil dihapus.');
    }
}