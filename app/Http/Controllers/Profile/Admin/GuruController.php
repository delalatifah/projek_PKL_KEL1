<?php

namespace App\Http\Controllers\Profile\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use Illuminate\Http\Request;

class GuruController extends Controller
{
    public function index()
    {
        $guru = Guru::latest()->get();
        return view('profile.admin.guru.index', compact('guru'));
    }

    public function store(Request $request)
    {
        $request->validate(['nama' => 'required', 'foto' => 'image|mimes:jpeg,png,jpg|max:2048']);
        
        $data = $request->all();
        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('guru', 'public');
        }
        
        Guru::create($data);
        return redirect()->back()->with('success', 'Data Guru berhasil ditambahkan');
    }

    public function update(Request $request, string $id)
    {
        $request->validate(['nama' => 'required']);
        $guru = Guru::findOrFail($id);
        $data = $request->all();

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('guru', 'public');
        }

        $guru->update($data);
        return redirect()->back()->with('success', 'Data Guru berhasil diperbarui');
    }

    public function destroy(string $id)
    {
        Guru::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Data Guru berhasil dihapus');
    }
}