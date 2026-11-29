<?php

namespace App\Http\Controllers\Profile\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organisasi;
use Illuminate\Http\Request;

class OrganisasiController extends Controller
{
   
    // Menampilkan semua data organisasi
    public function index()
    {
        $organisasi = Organisasi::orderBy('urutan', 'asc')->get();

        return view('adminprofile.organisasi.index', compact('organisasi'));
    }

    // Menampilkan halaman tambah organisasi
    public function create()
    {
        return view('adminprofile.organisasi.create');
    }

    // Menyimpan data organisasi baru
    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'jabatan' => 'required|string|max:255',
            'urutan' => 'required|integer',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data = $request->only([
            'nama',
            'jabatan',
            'urutan',
        ]);

        // Upload foto organisasi
        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')
                ->store('organisasi', 'public');
        }

        Organisasi::create($data);

        return redirect()
            ->route('adminprofile.organisasi.index')
            ->with('success', 'Data organisasi berhasil ditambahkan.');
    }

    // Menampilkan halaman edit organisasi
    public function edit(string $id)
    {
        $organisasi = Organisasi::findOrFail($id);

        return view('adminprofile.organisasi.edit', compact('organisasi'));
    }

    // Memperbarui data organisasi
    public function update(Request $request, string $id)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'jabatan' => 'required|string|max:255',
            'urutan' => 'required|integer',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $organisasi = Organisasi::findOrFail($id);

        $data = $request->only([
            'nama',
            'jabatan',
            'urutan',
        ]);

        // Jika ada foto baru yang diunggah
        if ($request->hasFile('foto')) {

            // Simpan foto baru
            $fotoBaru = $request->file('foto')
                ->store('organisasi', 'public');

            // Hapus foto lama jika masih tersedia
            if (
                $organisasi->foto &&
                \Illuminate\Support\Facades\Storage::disk('public')
                    ->exists($organisasi->foto)
            ) {
                \Illuminate\Support\Facades\Storage::disk('public')
                    ->delete($organisasi->foto);
            }

            // Simpan nama file foto baru
            $data['foto'] = $fotoBaru;
        }

        $organisasi->update($data);

        return redirect()
            ->route('adminprofile.organisasi.index')
            ->with('success', 'Data organisasi berhasil diperbarui.');
    }

    // Menghapus data organisasi
    public function destroy(string $id)
    {
        $organisasi = Organisasi::findOrFail($id);

        // Hapus foto dari storage jika tersedia
        if (
            $organisasi->foto &&
            \Illuminate\Support\Facades\Storage::disk('public')
                ->exists($organisasi->foto)
        ) {
            \Illuminate\Support\Facades\Storage::disk('public')
                ->delete($organisasi->foto);
        }

        // Hapus data organisasi dari database
        $organisasi->delete();

        return redirect()
            ->route('adminprofile.organisasi.index')
            ->with('success', 'Data organisasi berhasil dihapus.');
    }
}
