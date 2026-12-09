<?php

namespace App\Http\Controllers\Claver;

use App\Http\Controllers\Controller;
use App\Models\Agama;
use App\Models\Guru;
use App\Models\JenisKelamin;
use App\Models\Kelas;
use App\Models\RiwayatKelas;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminClaverController extends Controller
{
    // =========================================================================
    // DASHBOARD UTAMA
    // =========================================================================
    public function index()
    {
        $taAktif     = TahunAjaran::where('is_aktif', true)->first();
        $totalSiswa  = Siswa::where('status', 'Aktif')->count();
        $totalGuru   = Guru::where('is_aktif', true)->count();
        $totalKelas  = $taAktif
            ? Kelas::where('tahun_ajaran_id', $taAktif->id)->count()
            : Kelas::count();
        $tahunAjaran = $taAktif?->tahun ?? '2026/2027';

        $pertumbuhan = Siswa::select('angkatan', DB::raw('count(*) as total'))
            ->whereNotNull('angkatan')
            ->groupBy('angkatan')
            ->orderBy('angkatan', 'asc')
            ->take(7)
            ->get();

        $chartLabels = $pertumbuhan->isNotEmpty()
            ? $pertumbuhan->pluck('angkatan')->map(fn($y) => (string) $y)->toArray()
            : ['2020', '2021', '2022', '2023', '2024', '2025', '2026'];

        $chartValues = $pertumbuhan->isNotEmpty()
            ? $pertumbuhan->pluck('total')->toArray()
            : [110, 128, 127, 152, 168, 185, $totalSiswa];

        return view('adminclaver.beranda', compact(
            'totalSiswa',
            'totalGuru',
            'totalKelas',
            'tahunAjaran',
            'chartLabels',
            'chartValues'
        ));
    }

    // =========================================================================
    // MANAJEMEN DATA GTK (GURU & TENAGA KEPENDIDIKAN)
    // =========================================================================
    public function gtkIndex(Request $request)
    {
        $query = Guru::with(['jenis_kelamin', 'agama', 'kelas_diampu']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('nuptk', 'like', "%{$search}%")
                  ->orWhere('mapel', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kategori')) {
            $kat = $request->kategori;
            if ($kat === 'wali_kelas') {
                $query->whereHas('kelas_diampu');
            } elseif ($kat === 'tendik') {
                $query->whereNotIn('jenis_ptk', ['Guru', 'Kepala Sekolah']);
            } elseif ($kat === 'guru_kelas') {
                $query->where('jenis_ptk', 'Guru')->whereHas('kelas_diampu');
            } elseif ($kat === 'guru_mapel') {
                $query->where('jenis_ptk', 'Guru')->whereDoesntHave('kelas_diampu');
            }
        }

        $gtk = $query->orderBy('nama_lengkap', 'asc')->paginate(6)->withQueryString();

        $selectedGtk = $request->filled('jadwal_id')
            ? Guru::with('kelas_diampu')->find($request->jadwal_id)
            : $gtk->first();

        $totalGtk     = Guru::count();
        $totalPns     = Guru::where('status_kepegawaian', 'PNS')->count();
        $totalPppk    = Guru::where('status_kepegawaian', 'PPPK')->count();
        $totalHonorer = Guru::whereNotIn('status_kepegawaian', ['PNS', 'PPPK'])->count();

        $persenPns     = $totalGtk > 0 ? round(($totalPns / $totalGtk) * 100, 1) : 53;
        $persenPppk    = $totalGtk > 0 ? round(($totalPppk / $totalGtk) * 100, 1) : 30;
        $persenHonorer = $totalGtk > 0 ? max(0, 100 - $persenPns - $persenPppk) : 17;

        $bersertifikat     = Guru::whereNotNull('tunjangan')->where('tunjangan', '!=', '')->count();
        $persenSertifikasi = $totalGtk > 0 && $bersertifikat > 0
            ? round(($bersertifikat / $totalGtk) * 100, 1)
            : 82.5;

        return view('adminclaver.gtk.index', compact(
            'gtk',
            'selectedGtk',
            'totalGtk',
            'totalPns',
            'totalPppk',
            'totalHonorer',
            'persenPns',
            'persenPppk',
            'persenHonorer',
            'persenSertifikasi'
        ));
    }

    public function gtkCreate()
    {
        $jenisKelamin = JenisKelamin::all();
        $agamaList    = Agama::all();

        return view('adminclaver.gtk.create', compact('jenisKelamin', 'agamaList'));
    }

    public function gtkStore(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap'               => 'required|string|max:255',
            'nuptk'                      => 'nullable|string|max:30|unique:guru,nuptk',
            'nip'                        => 'nullable|string|max:30|unique:guru,nip',
            'nik'                        => 'nullable|string|max:20|unique:guru,nik',
            'no_kk'                      => 'nullable|string|max:20',
            'id_jenis_kelamin'           => 'required|exists:jenis_kelamin,id_jenis_kelamin',
            'id_agama'                   => 'nullable|exists:agama,id_agama',
            'tempat_lahir'               => 'nullable|string|max:150',
            'tanggal_lahir'              => 'nullable|date',
            'kewarganegaraan'            => 'nullable|string|max:50',
            'nama_ibu_kandung'           => 'nullable|string|max:255',
            'alamat'                     => 'nullable|string',
            'rt'                         => 'nullable|string|max:5',
            'rw'                         => 'nullable|string|max:5',
            'dusun'                      => 'nullable|string|max:150',
            'kelurahan'                  => 'nullable|string|max:150',
            'kecamatan'                  => 'nullable|string|max:150',
            'kode_pos'                   => 'nullable|string|max:10',
            'lintang'                    => 'nullable|string|max:30',
            'bujur'                      => 'nullable|string|max:30',
            'telepon'                    => 'nullable|string|max:20',
            'no_hp'                      => 'nullable|string|max:20',
            'email'                      => 'nullable|email|max:255',
            'status_kepegawaian'         => 'required|string|max:100',
            'jenis_ptk'                  => 'required|string|max:100',
            'tugas_tambahan'             => 'nullable|string|max:150',
            'jabatan'                    => 'nullable|string|max:150',
            'mapel'                      => 'nullable|string|max:150',
            'sk_cpns'                    => 'nullable|string|max:100',
            'tanggal_cpns'               => 'nullable|date',
            'sk_pengangkatan'            => 'nullable|string|max:100',
            'tmt_pengangkatan'           => 'nullable|date',
            'lembaga_pengangkatan'       => 'nullable|string|max:150',
            'pangkat_golongan'           => 'nullable|string|max:50',
            'tmt_pns'                    => 'nullable|date',
            'sumber_gaji'                => 'nullable|string|max:100',
            'karpeg'                     => 'nullable|string|max:50',
            'karis_karsu'                => 'nullable|string|max:50',
            'sudah_lisensi_kepsek'       => 'nullable|boolean',
            'nuks'                       => 'nullable|string|max:50',
            'pernah_diklat_kepengawasan' => 'nullable|boolean',
            'keahlian_braille'           => 'nullable|boolean',
            'keahlian_bahasa_isyarat'    => 'nullable|boolean',
            'status_perkawinan'          => 'nullable|string|max:50',
            'nama_suami_istri'           => 'nullable|string|max:255',
            'nip_suami_istri'            => 'nullable|string|max:30',
            'pekerjaan_suami_istri'      => 'nullable|string|max:150',
            'npwp'                       => 'nullable|string|max:30',
            'nama_wajib_pajak'           => 'nullable|string|max:255',
            'bank'                       => 'nullable|string|max:100',
            'nomor_rekening_bank'        => 'nullable|string|max:50',
            'rekening_atas_nama'         => 'nullable|string|max:255',
            'riwayat_pendidikan'         => 'nullable|string',
            'diklat'                     => 'nullable|string',
            'penghargaan'                => 'nullable|string',
            'beasiswa'                   => 'nullable|string',
            'tunjangan'                  => 'nullable|string',
            'is_aktif'                   => 'nullable|boolean',
            'foto'                       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $validated['kewarganegaraan']            = $request->filled('kewarganegaraan') ? $request->kewarganegaraan : 'Indonesia';
        $validated['sudah_lisensi_kepsek']       = $request->boolean('sudah_lisensi_kepsek');
        $validated['pernah_diklat_kepengawasan'] = $request->boolean('pernah_diklat_kepengawasan');
        $validated['keahlian_braille']           = $request->boolean('keahlian_braille');
        $validated['keahlian_bahasa_isyarat']    = $request->boolean('keahlian_bahasa_isyarat');
        $validated['is_aktif']                   = $request->boolean('is_aktif', true);

        if ($request->hasFile('foto')) {
            $file     = $request->file('foto');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('storage/gtk'), $filename);
            $validated['foto'] = 'gtk/' . $filename;
        }

        Guru::create($validated);

        return redirect()->route('adminclaver.gtk.index')
            ->with('success', 'Data GTK berhasil ditambahkan.');
    }

    public function gtkShow($id)
    {
        $gtk = Guru::with(['jenis_kelamin', 'agama', 'kelas_diampu'])->findOrFail($id);
        return view('adminclaver.gtk.show', compact('gtk'));
    }

    public function gtkEdit($id)
    {
        $gtk          = Guru::findOrFail($id);
        $jenisKelamin = JenisKelamin::all();
        $agamaList    = Agama::all();

        return view('adminclaver.gtk.edit', compact('gtk', 'jenisKelamin', 'agamaList'));
    }

    public function gtkUpdate(Request $request, $id)
    {
        $gtk = Guru::findOrFail($id);

        $validated = $request->validate([
            'nama_lengkap'               => 'required|string|max:255',
            'nuptk'                      => 'nullable|string|max:30|unique:guru,nuptk,' . $gtk->id,
            'nip'                        => 'nullable|string|max:30|unique:guru,nip,' . $gtk->id,
            'nik'                        => 'nullable|string|max:20|unique:guru,nik,' . $gtk->id,
            'no_kk'                      => 'nullable|string|max:20',
            'id_jenis_kelamin'           => 'required|exists:jenis_kelamin,id_jenis_kelamin',
            'id_agama'                   => 'nullable|exists:agama,id_agama',
            'tempat_lahir'               => 'nullable|string|max:150',
            'tanggal_lahir'              => 'nullable|date',
            'kewarganegaraan'            => 'nullable|string|max:50',
            'nama_ibu_kandung'           => 'nullable|string|max:255',
            'alamat'                     => 'nullable|string',
            'rt'                         => 'nullable|string|max:5',
            'rw'                         => 'nullable|string|max:5',
            'dusun'                      => 'nullable|string|max:150',
            'kelurahan'                  => 'nullable|string|max:150',
            'kecamatan'                  => 'nullable|string|max:150',
            'kode_pos'                   => 'nullable|string|max:10',
            'lintang'                    => 'nullable|string|max:30',
            'bujur'                      => 'nullable|string|max:30',
            'telepon'                    => 'nullable|string|max:20',
            'no_hp'                      => 'nullable|string|max:20',
            'email'                      => 'nullable|email|max:255',
            'status_kepegawaian'         => 'required|string|max:100',
            'jenis_ptk'                  => 'required|string|max:100',
            'tugas_tambahan'             => 'nullable|string|max:150',
            'jabatan'                    => 'nullable|string|max:150',
            'mapel'                      => 'nullable|string|max:150',
            'sk_cpns'                    => 'nullable|string|max:100',
            'tanggal_cpns'               => 'nullable|date',
            'sk_pengangkatan'            => 'nullable|string|max:100',
            'tmt_pengangkatan'           => 'nullable|date',
            'lembaga_pengangkatan'       => 'nullable|string|max:150',
            'pangkat_golongan'           => 'nullable|string|max:50',
            'tmt_pns'                    => 'nullable|date',
            'sumber_gaji'                => 'nullable|string|max:100',
            'karpeg'                     => 'nullable|string|max:50',
            'karis_karsu'                => 'nullable|string|max:50',
            'sudah_lisensi_kepsek'       => 'nullable|boolean',
            'nuks'                       => 'nullable|string|max:50',
            'pernah_diklat_kepengawasan' => 'nullable|boolean',
            'keahlian_braille'           => 'nullable|boolean',
            'keahlian_bahasa_isyarat'    => 'nullable|boolean',
            'status_perkawinan'          => 'nullable|string|max:50',
            'nama_suami_istri'           => 'nullable|string|max:255',
            'nip_suami_istri'            => 'nullable|string|max:30',
            'pekerjaan_suami_istri'      => 'nullable|string|max:150',
            'npwp'                       => 'nullable|string|max:30',
            'nama_wajib_pajak'           => 'nullable|string|max:255',
            'bank'                       => 'nullable|string|max:100',
            'nomor_rekening_bank'        => 'nullable|string|max:50',
            'rekening_atas_nama'         => 'nullable|string|max:255',
            'riwayat_pendidikan'         => 'nullable|string',
            'diklat'                     => 'nullable|string',
            'penghargaan'                => 'nullable|string',
            'beasiswa'                   => 'nullable|string',
            'tunjangan'                  => 'nullable|string',
            'is_aktif'                   => 'nullable|boolean',
            'foto'                       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $validated['sudah_lisensi_kepsek']       = $request->boolean('sudah_lisensi_kepsek');
        $validated['pernah_diklat_kepengawasan'] = $request->boolean('pernah_diklat_kepengawasan');
        $validated['keahlian_braille']           = $request->boolean('keahlian_braille');
        $validated['keahlian_bahasa_isyarat']    = $request->boolean('keahlian_bahasa_isyarat');
        $validated['is_aktif']                   = $request->boolean('is_aktif', true);

        if ($request->hasFile('foto')) {
            if ($gtk->foto && File::exists(public_path('storage/' . $gtk->foto))) {
                File::delete(public_path('storage/' . $gtk->foto));
            }
            $file     = $request->file('foto');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('storage/gtk'), $filename);
            $validated['foto'] = 'gtk/' . $filename;
        }

        $gtk->update($validated);

        return redirect()->route('adminclaver.gtk.index')
            ->with('success', 'Data GTK berhasil diperbarui.');
    }

    public function gtkDestroy($id)
    {
        $gtk = Guru::findOrFail($id);

        if ($gtk->foto && File::exists(public_path('storage/' . $gtk->foto))) {
            File::delete(public_path('storage/' . $gtk->foto));
        }

        if (method_exists($gtk, 'forceDelete')) {
            $gtk->forceDelete();
        } else {
            $gtk->delete();
        }

        return redirect()->route('adminclaver.gtk.index')
            ->with('success', 'Data GTK berhasil dihapus permanen.');
    }

    // =========================================================================
    // MANAJEMEN DATA SISWA
    // =========================================================================
    public function siswaIndex(Request $request)
    {
        $query = Siswa::with(['jenis_kelamin', 'agama', 'riwayat_kelas.kelas']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%")
                  ->orWhere('nisn', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kelas_id')) {
            $query->whereHas('riwayat_kelas', function ($q) use ($request) {
                $q->where('kelas_id', $request->kelas_id);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $sort = $request->input('sort', 'asc');
        $query->orderBy('nama_lengkap', $sort);

        $siswa = $query->paginate(7)->withQueryString();

        $totalSiswaTerdaftar = Siswa::count();
        $totalLaki = Siswa::whereHas('jenis_kelamin', function ($q) {
            $q->where('nama_jenis_kelamin', 'like', '%Laki%');
        })->count();
        $totalPerempuan = Siswa::whereHas('jenis_kelamin', function ($q) {
            $q->where('nama_jenis_kelamin', 'like', '%Perempuan%');
        })->count();

        $persenLaki      = $totalSiswaTerdaftar > 0 ? round(($totalLaki / $totalSiswaTerdaftar) * 100, 1) : 0;
        $persenPerempuan = $totalSiswaTerdaftar > 0 ? round(($totalPerempuan / $totalSiswaTerdaftar) * 100, 1) : 0;

        $tahunIni       = date('Y');
        $totalSiswaBaru = Siswa::where('angkatan', $tahunIni)->count();

        $statusList = ['Aktif', 'Lulus', 'Pindah', 'Meninggal', 'Keluar'];
        $kelasList  = Kelas::orderBy('tingkat', 'asc')->orderBy('nama_kelas', 'asc')->get();

        return view('adminclaver.siswa.index', compact(
            'siswa',
            'totalSiswaTerdaftar',
            'totalLaki',
            'totalPerempuan',
            'persenLaki',
            'persenPerempuan',
            'totalSiswaBaru',
            'tahunIni',
            'statusList',
            'kelasList'
        ));
    }

    public function siswaCreate()
    {
        $kelasList        = Kelas::orderBy('tingkat', 'asc')->orderBy('nama_kelas', 'asc')->get();
        $jenisKelaminList = JenisKelamin::all();
        $agamaList        = Agama::all();
        $statusList       = ['Aktif', 'Lulus', 'Pindah', 'Meninggal', 'Keluar'];

        return view('adminclaver.siswa.create', compact('kelasList', 'jenisKelaminList', 'agamaList', 'statusList'));
    }

    public function siswaStore(Request $request)
    {
        $validated = $request->validate([
            'nis'                 => 'nullable|string|max:20|unique:siswa,nis',
            'nisn'                => 'nullable|string|max:20|unique:siswa,nisn',
            'nik'                 => 'nullable|string|max:20|unique:siswa,nik',
            'no_kk'               => 'nullable|string|max:20',
            'no_reg_akta_lahir'   => 'nullable|string|max:50',
            'nama_lengkap'        => 'required|string|max:255',
            'nama_panggilan'      => 'nullable|string|max:255',
            'id_jenis_kelamin'    => 'required|exists:jenis_kelamin,id_jenis_kelamin',
            'id_agama'            => 'nullable|exists:agama,id_agama',
            'tempat_lahir'        => 'nullable|string|max:255',
            'tanggal_lahir'       => 'nullable|date',
            'kebutuhan_khusus'    => 'nullable|string|max:255',
            'alamat'              => 'nullable|string',
            'rt'                  => 'nullable|string|max:5',
            'rw'                  => 'nullable|string|max:5',
            'dusun'               => 'nullable|string|max:255',
            'kelurahan'           => 'nullable|string|max:255',
            'kecamatan'           => 'nullable|string|max:255',
            'kode_pos'            => 'nullable|string|max:10',
            'lintang'             => 'nullable|string|max:30',
            'bujur'               => 'nullable|string|max:30',
            'jenis_tinggal'       => 'nullable|string|max:255',
            'alat_transportasi'   => 'nullable|string|max:255',
            'telepon'             => 'nullable|string|max:20',
            'no_hp'               => 'nullable|string|max:20',
            'email'               => 'nullable|email|max:255',
            'nama_ayah'           => 'nullable|string|max:255',
            'nik_ayah'            => 'nullable|string|max:20',
            'tahun_lahir_ayah'    => 'nullable|digits:4',
            'pendidikan_ayah'     => 'nullable|string|max:255',
            'pekerjaan_ayah'      => 'nullable|string|max:255',
            'penghasilan_ayah'    => 'nullable|string|max:255',
            'nama_ibu'            => 'nullable|string|max:255',
            'nik_ibu'             => 'nullable|string|max:20',
            'tahun_lahir_ibu'     => 'nullable|digits:4',
            'pendidikan_ibu'      => 'nullable|string|max:255',
            'pekerjaan_ibu'       => 'nullable|string|max:255',
            'penghasilan_ibu'     => 'nullable|string|max:255',
            'nama_wali'           => 'nullable|string|max:255',
            'nik_wali'            => 'nullable|string|max:20',
            'tahun_lahir_wali'    => 'nullable|digits:4',
            'pendidikan_wali'     => 'nullable|string|max:255',
            'pekerjaan_wali'      => 'nullable|string|max:255',
            'penghasilan_wali'    => 'nullable|string|max:255',
            'penerima_kps'        => 'nullable|boolean',
            'no_kps'              => 'nullable|string|max:50',
            'penerima_kip'        => 'nullable|boolean',
            'nomor_kip'           => 'nullable|string|max:50',
            'nama_di_kip'         => 'nullable|string|max:255',
            'nomor_kks'           => 'nullable|string|max:50',
            'bank'                => 'nullable|string|max:255',
            'nomor_rekening_bank' => 'nullable|string|max:50',
            'rekening_atas_nama'  => 'nullable|string|max:255',
            'layak_pip'           => 'nullable|boolean',
            'alasan_layak_pip'    => 'nullable|string|max:255',
            'anak_ke'             => 'nullable|integer|min:1|max:50',
            'jml_saudara_kandung' => 'nullable|integer|min:0|max:50',
            'jarak_rumah_km'      => 'nullable|numeric|min:0',
            'berat_badan'         => 'nullable|numeric|min:0',
            'tinggi_badan'        => 'nullable|numeric|min:0',
            'lingkar_kepala'      => 'nullable|numeric|min:0',
            'status'              => 'required|in:Aktif,Lulus,Pindah,Meninggal,Keluar',
            'angkatan'            => 'nullable|string|max:4',
            'foto'                => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'sekolah_asal'        => 'nullable|string|max:255',
            'sekolah_tujuan'      => 'nullable|string|max:255',
            'tanggal_mutasi'      => 'nullable|date',
            'tanggal_lulus'       => 'nullable|date',
            'no_peserta_un'       => 'nullable|string|max:50',
            'skhun'               => 'nullable|string|max:50',
            'no_seri_ijazah'      => 'nullable|string|max:50',
            'kelas_id'            => 'nullable|exists:kelas,id',
        ]);

        $validated['kebutuhan_khusus'] = $request->filled('kebutuhan_khusus') ? $request->kebutuhan_khusus : 'Tidak ada';
        $validated['penerima_kps']     = $request->boolean('penerima_kps');
        $validated['penerima_kip']     = $request->boolean('penerima_kip');
        $validated['layak_pip']        = $request->boolean('layak_pip');
        $validated['angkatan']         = $request->filled('angkatan') ? $request->angkatan : date('Y');

        if ($request->hasFile('foto')) {
            $file     = $request->file('foto');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('storage/siswa'), $filename);
            $validated['foto'] = 'siswa/' . $filename;
        }

        $siswa = Siswa::create($validated);

        if ($request->filled('kelas_id')) {
            $taAktif = TahunAjaran::where('is_aktif', true)->first();
            $siswa->riwayat_kelas()->create([
                'kelas_id'        => $request->kelas_id,
                'tahun_ajaran_id' => $taAktif?->id,
                'tanggal_masuk'   => now(),
                'status'          => 'Aktif',
            ]);
        }

        return redirect()
            ->route('adminclaver.siswa.index')
            ->with('success', 'Data lengkap peserta didik berhasil ditambahkan.');
    }

    public function siswaShow($id)
    {
        $siswa = Siswa::with(['jenis_kelamin', 'agama', 'riwayat_kelas.kelas'])->findOrFail($id);
        return view('adminclaver.siswa.show', compact('siswa'));
    }

    public function siswaEdit($id)
    {
        $siswa            = Siswa::with(['jenis_kelamin', 'agama', 'riwayat_kelas.kelas'])->findOrFail($id);
        $kelasList        = Kelas::orderBy('tingkat', 'asc')->orderBy('nama_kelas', 'asc')->get();
        $jenisKelaminList = JenisKelamin::all();
        $agamaList        = Agama::all();
        $statusList       = ['Aktif', 'Lulus', 'Pindah', 'Meninggal', 'Keluar'];

        return view('adminclaver.siswa.edit', compact('siswa', 'kelasList', 'jenisKelaminList', 'agamaList', 'statusList'));
    }

    public function siswaUpdate(Request $request, $id)
    {
        $siswa = Siswa::findOrFail($id);

        $validated = $request->validate([
            'nis'                 => 'nullable|string|max:20|unique:siswa,nis,' . $siswa->id,
            'nisn'                => 'nullable|string|max:20|unique:siswa,nisn,' . $siswa->id,
            'nik'                 => 'nullable|string|max:20|unique:siswa,nik,' . $siswa->id,
            'no_kk'               => 'nullable|string|max:20',
            'no_reg_akta_lahir'   => 'nullable|string|max:50',
            'nama_lengkap'        => 'required|string|max:255',
            'nama_panggilan'      => 'nullable|string|max:255',
            'id_jenis_kelamin'    => 'required|exists:jenis_kelamin,id_jenis_kelamin',
            'id_agama'            => 'nullable|exists:agama,id_agama',
            'tempat_lahir'        => 'nullable|string|max:255',
            'tanggal_lahir'       => 'nullable|date',
            'kebutuhan_khusus'    => 'nullable|string|max:255',
            'alamat'              => 'nullable|string',
            'rt'                  => 'nullable|string|max:5',
            'rw'                  => 'nullable|string|max:5',
            'dusun'               => 'nullable|string|max:255',
            'kelurahan'           => 'nullable|string|max:255',
            'kecamatan'           => 'nullable|string|max:255',
            'kode_pos'            => 'nullable|string|max:10',
            'lintang'             => 'nullable|string|max:30',
            'bujur'               => 'nullable|string|max:30',
            'jenis_tinggal'       => 'nullable|string|max:255',
            'alat_transportasi'   => 'nullable|string|max:255',
            'telepon'             => 'nullable|string|max:20',
            'no_hp'               => 'nullable|string|max:20',
            'email'               => 'nullable|email|max:255',
            'nama_ayah'           => 'nullable|string|max:255',
            'nik_ayah'            => 'nullable|string|max:20',
            'tahun_lahir_ayah'    => 'nullable|digits:4',
            'pendidikan_ayah'     => 'nullable|string|max:255',
            'pekerjaan_ayah'      => 'nullable|string|max:255',
            'penghasilan_ayah'    => 'nullable|string|max:255',
            'nama_ibu'            => 'nullable|string|max:255',
            'nik_ibu'             => 'nullable|string|max:20',
            'tahun_lahir_ibu'     => 'nullable|digits:4',
            'pendidikan_ibu'      => 'nullable|string|max:255',
            'pekerjaan_ibu'       => 'nullable|string|max:255',
            'penghasilan_ibu'     => 'nullable|string|max:255',
            'nama_wali'           => 'nullable|string|max:255',
            'nik_wali'            => 'nullable|string|max:20',
            'tahun_lahir_wali'    => 'nullable|digits:4',
            'pendidikan_wali'     => 'nullable|string|max:255',
            'pekerjaan_wali'      => 'nullable|string|max:255',
            'penghasilan_wali'    => 'nullable|string|max:255',
            'penerima_kps'        => 'nullable|boolean',
            'no_kps'              => 'nullable|string|max:50',
            'penerima_kip'        => 'nullable|boolean',
            'nomor_kip'           => 'nullable|string|max:50',
            'nama_di_kip'         => 'nullable|string|max:255',
            'nomor_kks'           => 'nullable|string|max:50',
            'bank'                => 'nullable|string|max:255',
            'nomor_rekening_bank' => 'nullable|string|max:50',
            'rekening_atas_nama'  => 'nullable|string|max:255',
            'layak_pip'           => 'nullable|boolean',
            'alasan_layak_pip'    => 'nullable|string|max:255',
            'anak_ke'             => 'nullable|integer|min:1|max:50',
            'jml_saudara_kandung' => 'nullable|integer|min:0|max:50',
            'jarak_rumah_km'      => 'nullable|numeric|min:0',
            'berat_badan'         => 'nullable|numeric|min:0',
            'tinggi_badan'        => 'nullable|numeric|min:0',
            'lingkar_kepala'      => 'nullable|numeric|min:0',
            'status'              => 'required|in:Aktif,Lulus,Pindah,Meninggal,Keluar',
            'angkatan'            => 'nullable|string|max:4',
            'foto'                => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'sekolah_asal'        => 'nullable|string|max:255',
            'sekolah_tujuan'      => 'nullable|string|max:255',
            'tanggal_mutasi'      => 'nullable|date',
            'tanggal_lulus'       => 'nullable|date',
            'no_peserta_un'       => 'nullable|string|max:50',
            'skhun'               => 'nullable|string|max:50',
            'no_seri_ijazah'      => 'nullable|string|max:50',
            'kelas_id'            => 'nullable|exists:kelas,id',
        ]);

        $validated['kebutuhan_khusus'] = $request->filled('kebutuhan_khusus') ? $request->kebutuhan_khusus : 'Tidak ada';
        $validated['penerima_kps']     = $request->boolean('penerima_kps');
        $validated['penerima_kip']     = $request->boolean('penerima_kip');
        $validated['layak_pip']        = $request->boolean('layak_pip');
        $validated['angkatan']         = $request->filled('angkatan') ? $request->angkatan : $siswa->angkatan;

        if ($request->hasFile('foto')) {
            if ($siswa->foto && File::exists(public_path('storage/' . $siswa->foto))) {
                File::delete(public_path('storage/' . $siswa->foto));
            }
            $file     = $request->file('foto');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('storage/siswa'), $filename);
            $validated['foto'] = 'siswa/' . $filename;
        }

        $siswa->update($validated);

        if ($request->filled('kelas_id')) {
            $riwayatTerakhir = $siswa->riwayat_kelas()->latest('id')->first();
            if ($riwayatTerakhir) {
                $riwayatTerakhir->update(['kelas_id' => $request->kelas_id]);
            } else {
                $taAktif = TahunAjaran::where('is_aktif', true)->first();
                $siswa->riwayat_kelas()->create([
                    'kelas_id'        => $request->kelas_id,
                    'tahun_ajaran_id' => $taAktif?->id,
                    'tanggal_masuk'   => now(),
                    'status'          => 'Aktif',
                ]);
            }
        }

        return redirect()
            ->route('adminclaver.siswa.index')
            ->with('success', 'Perubahan data lengkap siswa berhasil disimpan.');
    }

    public function siswaDestroy($id)
    {
        $siswa = Siswa::findOrFail($id);

        if ($siswa->foto && File::exists(public_path('storage/' . $siswa->foto))) {
            File::delete(public_path('storage/' . $siswa->foto));
        }

        $siswa->riwayat_kelas()->delete();
        $siswa->forceDelete();

        return redirect()
            ->route('adminclaver.siswa.index')
            ->with('success', 'Data siswa berhasil dihapus permanen dari database.');
    }
    public function siswaBulkDestroy(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'exists:siswa,id',
        ]);

        $siswaList = Siswa::whereIn('id', $request->ids)->get();
        $jumlah    = $siswaList->count();

        foreach ($siswaList as $siswa) {
            if ($siswa->foto && File::exists(public_path('storage/' . $siswa->foto))) {
                File::delete(public_path('storage/' . $siswa->foto));
            }
            $siswa->riwayat_kelas()->delete();
            $siswa->forceDelete();
        }

        return redirect()
            ->route('adminclaver.siswa.index')
            ->with('success', "{$jumlah} data siswa terpilih berhasil dihapus permanen.");
    }

    // =========================================================================
    // MANAJEMEN DATA KELAS (ROMBEL)
    // =========================================================================
    public function kelasIndex(Request $request)
    {
        $taAktif = TahunAjaran::where('is_aktif', true)->first();

        $query = Kelas::with([
                'tahun_ajaran',
                'wali_kelas',
                'riwayat_kelas' => function ($q) {
                    $q->where('status', 'Aktif')->with('siswa.jenis_kelamin');
                },
            ])
            ->withCount(['riwayat_kelas as jumlah_siswa' => function ($q) {
                $q->where('status', 'Aktif');
            }]);

        if ($taAktif && !$request->filled('tahun_ajaran_id')) {
            $query->where('tahun_ajaran_id', $taAktif->id);
        } elseif ($request->filled('tahun_ajaran_id')) {
            $query->where('tahun_ajaran_id', $request->tahun_ajaran_id);
        }

        if ($request->filled('tingkat')) {
            $query->where('tingkat', $request->tingkat);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_kelas', 'like', "%{$search}%")
                  ->orWhereHas('wali_kelas', function ($qw) use ($search) {
                      $qw->where('nama_lengkap', 'like', "%{$search}%");
                  });
            });
        }

        $kelas = $query->orderBy('tingkat', 'asc')
            ->orderBy('nama_kelas', 'asc')
            ->get();

        $allKelasTa = Kelas::withCount(['riwayat_kelas as jumlah_siswa' => function ($q) {
                $q->where('status', 'Aktif');
            }])
            ->when($taAktif, fn($q) => $q->where('tahun_ajaran_id', $taAktif->id))
            ->get();

        $faseSummary = [
            [
                'kode'      => 'A',
                'judul'     => 'Fase A (Kelas 1 – 2)',
                'rombel'    => $allKelasTa->whereIn('tingkat', [1, 2])->count(),
                'siswa'     => $allKelasTa->whereIn('tingkat', [1, 2])->sum('jumlah_siswa'),
                'kapasitas' => max(1, $allKelasTa->whereIn('tingkat', [1, 2])->sum('kapasitas')),
                'theme'     => 'amber',
            ],
            [
                'kode'      => 'B',
                'judul'     => 'Fase B (Kelas 3 – 4)',
                'rombel'    => $allKelasTa->whereIn('tingkat', [3, 4])->count(),
                'siswa'     => $allKelasTa->whereIn('tingkat', [3, 4])->sum('jumlah_siswa'),
                'kapasitas' => max(1, $allKelasTa->whereIn('tingkat', [3, 4])->sum('kapasitas')),
                'theme'     => 'blue',
            ],
            [
                'kode'      => 'C',
                'judul'     => 'Fase C (Kelas 5 – 6)',
                'rombel'    => $allKelasTa->whereIn('tingkat', [5, 6])->count(),
                'siswa'     => $allKelasTa->whereIn('tingkat', [5, 6])->sum('jumlah_siswa'),
                'kapasitas' => max(1, $allKelasTa->whereIn('tingkat', [5, 6])->sum('kapasitas')),
                'theme'     => 'teal',
            ],
        ];

        $jumlahPerTingkat = [];
        for ($t = 1; $t <= 6; $t++) {
            $jumlahPerTingkat[$t] = $allKelasTa->where('tingkat', $t)->count();
        }
        $totalSemuaRombel = $allKelasTa->count();

        return view('adminclaver.kelas.index', compact(
            'kelas',
            'taAktif',
            'faseSummary',
            'jumlahPerTingkat',
            'totalSemuaRombel'
        ));
    }

    public function kelasCreate()
    {
        $tahunAjaranList = TahunAjaran::orderBy('tahun', 'desc')->get();
        $taAktif         = TahunAjaran::where('is_aktif', true)->first();
        $guruList        = Guru::orderByDesc('is_aktif')
            ->orderBy('nama_lengkap', 'asc')
            ->get();

        return view('adminclaver.kelas.create', compact('tahunAjaranList', 'taAktif', 'guruList'));
    }

    public function kelasStore(Request $request)
    {
        $request->validate([
            'tahun_ajaran_id' => 'required|exists:tahun_ajaran,id',
            'tingkat'         => 'required|integer|min:1|max:6',
            'nama_kelas'      => 'required|string|max:100',
            'ruangan'         => 'nullable|string|max:100',
            'kapasitas'       => 'required|integer|min:1|max:60',
            'wali_kelas_id'   => 'nullable|exists:guru,id',
            'ketua_kelas'     => 'nullable|string|max:255',
        ]);

        $columns = Schema::getColumnListing('kelas');
        $payload = [
            'tahun_ajaran_id' => $request->tahun_ajaran_id,
            'tingkat'         => $request->tingkat,
            'nama_kelas'      => $request->nama_kelas,
            'kapasitas'       => $request->kapasitas,
        ];

        foreach ($columns as $col) {
            if (in_array($col, ['ruangan', 'ruang', 'nama_ruang', 'lokasi', 'kode_ruang'])) {
                $payload[$col] = $request->ruangan;
            }
            if (in_array($col, ['wali_kelas_id', 'guru_id', 'id_guru', 'id_wali_kelas'])) {
                $payload[$col] = $request->wali_kelas_id ?: null;
            }
        }

        $ketuaInput = trim((string) $request->ketua_kelas);
        $siswaKetua = $ketuaInput !== ''
            ? Siswa::where('nama_lengkap', $ketuaInput)->orWhere('id', $ketuaInput)->first()
            : null;
        $namaKetuaFinal = $siswaKetua ? $siswaKetua->nama_lengkap : ($ketuaInput !== '' ? $ketuaInput : null);

        foreach ($columns as $col) {
            if (str_contains($col, 'ketua')) {
                if (str_ends_with($col, '_id') || str_starts_with($col, 'id_')) {
                    $payload[$col] = $siswaKetua?->id;
                } else {
                    $payload[$col] = $namaKetuaFinal;
                }
            }
        }

        $kelas = new Kelas();
        $kelas->forceFill($payload)->save();

        if ($namaKetuaFinal) {
            $ketuaPath = storage_path('app/ketua_kelas.json');
            $ketuaMap  = File::exists($ketuaPath) ? (json_decode(File::get($ketuaPath), true) ?? []) : [];
            $ketuaMap[(string) $kelas->id] = $namaKetuaFinal;
            File::put($ketuaPath, json_encode($ketuaMap, JSON_PRETTY_PRINT));
        }

        return redirect()->route('adminclaver.kelas.index')
            ->with('success', 'Rombongan belajar ' . $kelas->nama_kelas . ' berhasil dibuat.');
    }

    public function kelasShow($id)
    {
        $kelas = Kelas::with([
            'tahun_ajaran',
            'wali_kelas',
            'riwayat_kelas' => function ($q) {
                $q->where('status', 'Aktif')->with('siswa.jenis_kelamin');
            },
        ])->findOrFail($id);

        $guruList = Guru::orderByDesc('is_aktif')
            ->orderBy('nama_lengkap', 'asc')
            ->get();

        $siswaSudahPunyaKelasIds = RiwayatKelas::where('status', 'Aktif')
            ->when($kelas->tahun_ajaran_id, fn($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
            ->pluck('siswa_id')
            ->toArray();

        $siswaTersedia = Siswa::with('jenis_kelamin')
            ->where('status', 'Aktif')
            ->whereNotIn('id', $siswaSudahPunyaKelasIds)
            ->orderBy('nama_lengkap', 'asc')
            ->get();

        return view('adminclaver.kelas.show', compact('kelas', 'guruList', 'siswaTersedia'));
    }

    public function kelasEdit($id)
    {
        return redirect()->route('adminclaver.kelas.show', $id);
    }

    public function kelasUpdate(Request $request, $id)
    {
        $kelas = Kelas::findOrFail($id);

        $request->validate([
            'tingkat'       => 'required|integer|min:1|max:6',
            'nama_kelas'    => 'required|string|max:100',
            'ruangan'       => 'nullable|string|max:100',
            'kapasitas'     => 'required|integer|min:1|max:60',
            'wali_kelas_id' => 'nullable|exists:guru,id',
            'ketua_kelas'   => 'nullable|string|max:255',
        ]);

        $columns = Schema::getColumnListing('kelas');
        $payload = [
            'tingkat'    => $request->tingkat,
            'nama_kelas' => $request->nama_kelas,
            'kapasitas'  => $request->kapasitas,
        ];

        foreach ($columns as $col) {
            if (in_array($col, ['ruangan', 'ruang', 'nama_ruang', 'lokasi', 'kode_ruang'])) {
                $payload[$col] = $request->ruangan;
            }
            if (in_array($col, ['wali_kelas_id', 'guru_id', 'id_guru', 'id_wali_kelas'])) {
                $payload[$col] = $request->wali_kelas_id ?: null;
            }
        }

        $ketuaInput = trim((string) $request->ketua_kelas);
        $siswaKetua = $ketuaInput !== ''
            ? Siswa::where('nama_lengkap', $ketuaInput)->orWhere('id', $ketuaInput)->first()
            : null;
        $namaKetuaFinal = $siswaKetua ? $siswaKetua->nama_lengkap : ($ketuaInput !== '' ? $ketuaInput : null);

        foreach ($columns as $col) {
            if (str_contains($col, 'ketua')) {
                if (str_ends_with($col, '_id') || str_starts_with($col, 'id_')) {
                    $payload[$col] = $siswaKetua?->id;
                } else {
                    $payload[$col] = $namaKetuaFinal;
                }
            }
        }

        $kelas->forceFill($payload)->save();

        $ketuaPath = storage_path('app/ketua_kelas.json');
        $ketuaMap  = File::exists($ketuaPath) ? (json_decode(File::get($ketuaPath), true) ?? []) : [];
        if ($namaKetuaFinal) {
            $ketuaMap[(string) $kelas->id] = $namaKetuaFinal;
        } else {
            unset($ketuaMap[(string) $kelas->id]);
        }
        File::put($ketuaPath, json_encode($ketuaMap, JSON_PRETTY_PRINT));

        return redirect()->route('adminclaver.kelas.index')
            ->with('success', 'Pengaturan kelas ' . $kelas->nama_kelas . ' berhasil disimpan.');
    }

    public function kelasDestroy($id)
    {
        $kelas = Kelas::findOrFail($id);

        $ketuaPath = storage_path('app/ketua_kelas.json');
        if (File::exists($ketuaPath)) {
            $ketuaMap = json_decode(File::get($ketuaPath), true) ?? [];
            unset($ketuaMap[(string) $kelas->id]);
            File::put($ketuaPath, json_encode($ketuaMap, JSON_PRETTY_PRINT));
        }

        $kelas->riwayat_kelas()->delete();
        $kelas->delete();

        return redirect()->route('adminclaver.kelas.index')
            ->with('success', 'Rombongan belajar berhasil dihapus.');
    }

    public function kelasAnggotaStore(Request $request, $id)
    {
        $kelas = Kelas::findOrFail($id);

        $request->validate([
            'siswa_ids'   => 'required|array|min:1',
            'siswa_ids.*' => 'exists:siswa,id',
        ]);

        $jumlahAktif = $kelas->riwayat_kelas()->where('status', 'Aktif')->count();
        $kapasitas   = $kelas->kapasitas ?? 30;
        $sisaKursi   = max(0, $kapasitas - $jumlahAktif);

        if (count($request->siswa_ids) > $sisaKursi) {
            return back()->with('error', "Sisa kursi di {$kelas->nama_kelas} hanya {$sisaKursi} kursi.");
        }

        foreach ($request->siswa_ids as $siswaId) {
            RiwayatKelas::updateOrCreate(
                [
                    'siswa_id'        => $siswaId,
                    'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                    'status'          => 'Aktif',
                ],
                [
                    'kelas_id'      => $kelas->id,
                    'tanggal_masuk' => now(),
                ]
            );
        }

        return redirect()->route('adminclaver.kelas.show', $kelas->id)
            ->with('success', count($request->siswa_ids) . ' peserta didik berhasil ditambahkan ke ' . $kelas->nama_kelas . '.');
    }

    public function kelasAnggotaDestroy($id, $riwayatId)
    {
        $kelas   = Kelas::findOrFail($id);
        $riwayat = RiwayatKelas::with('siswa')->where('kelas_id', $id)->findOrFail($riwayatId);
        $columns = Schema::getColumnListing('kelas');

        $ketuaPath = storage_path('app/ketua_kelas.json');
        $ketuaMap  = File::exists($ketuaPath) ? (json_decode(File::get($ketuaPath), true) ?? []) : [];

        $namaKetuaSaatIni = $ketuaMap[(string) $kelas->id]
            ?? $kelas->ketua_kelas
            ?? $kelas->nama_ketua_kelas
            ?? null;

        if ($namaKetuaSaatIni && strcasecmp($namaKetuaSaatIni, $riwayat->siswa?->nama_lengkap ?? '') === 0) {
            $clearKetua = [];
            foreach ($columns as $c) {
                if (str_contains($c, 'ketua')) {
                    $clearKetua[$c] = null;
                }
            }
            if (!empty($clearKetua)) {
                $kelas->forceFill($clearKetua)->save();
            }
            unset($ketuaMap[(string) $kelas->id]);
            File::put($ketuaPath, json_encode($ketuaMap, JSON_PRETTY_PRINT));
        }

        $riwayat->delete();

        return redirect()->route('adminclaver.kelas.show', $id)
            ->with('success', 'Peserta didik berhasil dikeluarkan dari rombel.');
    }

    // =========================================================================
    // MANAJEMEN KENAIKAN KELAS & KELULUSAN
    // =========================================================================
    public function kenaikanKelasIndex(Request $request)
    {
        $taAktif         = TahunAjaran::where('is_aktif', true)->first();
        $tahunAjaranList = TahunAjaran::orderBy('tahun', 'desc')->get();

        $kelasAsalList = Kelas::with(['tahun_ajaran', 'wali_kelas'])
            ->withCount(['riwayat_kelas as jumlah_siswa' => fn($q) => $q->where('status', 'Aktif')])
            ->when($taAktif, fn($q) => $q->where('tahun_ajaran_id', $taAktif->id))
            ->orderBy('tingkat', 'asc')
            ->orderBy('nama_kelas', 'asc')
            ->get();

        $kelasTujuanList = Kelas::with('tahun_ajaran')
            ->orderBy('tahun_ajaran_id', 'desc')
            ->orderBy('tingkat', 'asc')
            ->orderBy('nama_kelas', 'asc')
            ->get();

        $selectedKelasAsal = $request->filled('kelas_asal_id')
            ? Kelas::with([
                'tahun_ajaran',
                'wali_kelas',
                'riwayat_kelas' => fn($q) => $q->where('status', 'Aktif')->with('siswa.jenis_kelamin'),
            ])->find($request->kelas_asal_id)
            : $kelasAsalList->first();

        if ($selectedKelasAsal && !$selectedKelasAsal->relationLoaded('riwayat_kelas')) {
            $selectedKelasAsal->load([
                'tahun_ajaran',
                'wali_kelas',
                'riwayat_kelas' => fn($q) => $q->where('status', 'Aktif')->with('siswa.jenis_kelamin'),
            ]);
        }

        return view('adminclaver.kelas.kenaikan', compact(
            'taAktif',
            'tahunAjaranList',
            'kelasAsalList',
            'kelasTujuanList',
            'selectedKelasAsal'
        ));
    }

    public function kenaikanKelasStore(Request $request)
    {
        $request->validate([
            'kelas_asal_id'   => 'required|exists:kelas,id',
            'mode_kenaikan'   => 'required|in:naik_kelas,tinggal_kelas,lulus',
            'kelas_tujuan_id' => 'required_unless:mode_kenaikan,lulus|nullable|exists:kelas,id',
            'siswa_ids'       => 'required|array|min:1',
            'siswa_ids.*'     => 'exists:siswa,id',
        ], [
            'siswa_ids.required' => 'Pilih minimal satu peserta didik yang akan diproses.',
        ]);

        $kelasAsal   = Kelas::findOrFail($request->kelas_asal_id);
        $riwayatList = RiwayatKelas::where('kelas_id', $kelasAsal->id)
            ->where('status', 'Aktif')
            ->whereIn('siswa_id', $request->siswa_ids)
            ->get();

        if ($riwayatList->isEmpty()) {
            return back()->with('error', 'Tidak ada peserta didik aktif yang valid untuk diproses.');
        }

        $jumlahDiproses = $riwayatList->count();

        if ($request->mode_kenaikan === 'lulus') {
            foreach ($riwayatList as $rw) {
                $rw->update(['status' => 'Lulus']);
                Siswa::where('id', $rw->siswa_id)->update([
                    'status'        => 'Lulus',
                    'tanggal_lulus' => now(),
                ]);
            }

            return redirect()->route('adminclaver.kelas.index')
                ->with('success', "{$jumlahDiproses} peserta didik dari {$kelasAsal->nama_kelas} berhasil diluluskan.");
        }

        $kelasTujuan = Kelas::findOrFail($request->kelas_tujuan_id);
        $statusLama  = $request->mode_kenaikan === 'tinggal_kelas' ? 'Tinggal Kelas' : 'Naik Kelas';

        foreach ($riwayatList as $rw) {
            $rw->update(['status' => $statusLama]);

            RiwayatKelas::updateOrCreate(
                [
                    'siswa_id'        => $rw->siswa_id,
                    'tahun_ajaran_id' => $kelasTujuan->tahun_ajaran_id,
                    'status'          => 'Aktif',
                ],
                [
                    'kelas_id'      => $kelasTujuan->id,
                    'tanggal_masuk' => now(),
                ]
            );
        }

        $labelAksi = $request->mode_kenaikan === 'tinggal_kelas' ? 'ditempatkan ulang (tinggal kelas)' : 'dinaikkan';

        return redirect()->route('adminclaver.kelas.index')
            ->with('success', "{$jumlahDiproses} peserta didik dari {$kelasAsal->nama_kelas} berhasil {$labelAksi} ke {$kelasTujuan->nama_kelas}.");
    }
public function tahunAjaranIndex()
    {
        $tahunAjaran = TahunAjaran::orderByDesc('is_aktif')
            ->orderByDesc('tahun')
            ->orderByRaw("FIELD(semester, 'Genap', 'Ganjil')")
            ->get();

        $taAktif = $tahunAjaran->firstWhere('is_aktif', true) ?? $tahunAjaran->first();

        // Hitung otomatis periode tahun ajaran berikutnya
        $nextPeriode = $this->hitungPeriodeBerikutnya($taAktif);

        // Ambil nama kepala sekolah dari pengaturan sistem
        $settingsPath  = storage_path('app/sistem_settings.json');
        $sysSettings   = File::exists($settingsPath) ? (json_decode(File::get($settingsPath), true) ?? []) : [];
        $kepalaSekolah = !empty($sysSettings['kepala_sekolah']) ? $sysSettings['kepala_sekolah'] : 'Rani Noviawati';

        // Baca konfigurasi semester aktif
        $semConfigPath = storage_path('app/semester_config.json');
        $semConfig     = File::exists($semConfigPath) ? (json_decode(File::get($semConfigPath), true) ?? []) : [];

        // Hitung progres pekan efektif
        $totalPekan    = (int) ($semConfig['total_pekan'] ?? 23);
        $pekanBerjalan = 1;
        $persenPekan   = 0;

        if ($taAktif && !empty($taAktif->tanggal_mulai) && !empty($taAktif->tanggal_selesai)) {
            $mulai    = \Carbon\Carbon::parse($taAktif->tanggal_mulai);
            $selesai  = \Carbon\Carbon::parse($taAktif->tanggal_selesai);
            $sekarang = now();

            $totalHari = max(1, $mulai->diffInDays($selesai));
            $hariLewat = $sekarang->lt($mulai) ? 0 : min($totalHari, $mulai->diffInDays($sekarang));

            $persenPekan   = (int) round(($hariLewat / $totalHari) * 100);
            $pekanBerjalan = max(1, min($totalPekan, (int) ceil(($persenPekan / 100) * $totalPekan)));
        }

        // Ambil data global langsung dari tabel Siswa, Kelas, dan Guru
        $totalSiswaAktif  = Siswa::where('status', 'Aktif')->count();
        $totalRombelAktif = Kelas::count();
        $totalGuruAktif   = class_exists(Guru::class) ? Guru::count() : (Schema::hasTable('guru') ? DB::table('guru')->count() : 0);

        // Sinkronisasi data riwayat kelas dari modul Kesiswaan secara presisi per Tahun Ajaran
        $hasRiwayat   = Schema::hasTable('riwayat_kelas');
        $hasRiwayatTa = $hasRiwayat && Schema::hasColumn('riwayat_kelas', 'tahun_ajaran_id');
        $riwayatAll   = $hasRiwayat ? \App\Models\RiwayatKelas::all() : collect();

        foreach ($tahunAjaran as $taItem) {
            $rombelTerkait = (int) ($taItem->jumlah_rombel ?? 0);
            $siswaTerkait  = (int) ($taItem->jumlah_siswa ?? 0);

            if ($hasRiwayatTa) {
                // Ambil data dari riwayat kelas yang terhubung ke tahun ajaran ini
                $rowsRiwayat = $riwayatAll->where('tahun_ajaran_id', $taItem->id);
                if ($rowsRiwayat->isNotEmpty()) {
                    $rombelTerkait = $rowsRiwayat->pluck('kelas_id')->filter()->unique()->count();
                    $siswaTerkait  = $rowsRiwayat->pluck('siswa_id')->filter()->unique()->count();
                }
            }

            // Jika untuk tahun ajaran aktif belum ada di riwayat, gunakan total keseluruhan data Kesiswaan saat ini
            if ((bool) $taItem->is_aktif) {
                if ($siswaTerkait <= 0) {
                    $siswaTerkait = $totalSiswaAktif;
                }
                if ($rombelTerkait <= 0) {
                    $rombelTerkait = $totalRombelAktif;
                }
            }

            $taItem->setAttribute('jumlah_rombel', $rombelTerkait);
            $taItem->setAttribute('jumlah_siswa', $siswaTerkait);
        }

        // Agenda Kalender Akademik
        $agendaPath = storage_path('app/agenda_kalender.json');
        $agendaList = File::exists($agendaPath)
            ? (json_decode(File::get($agendaPath), true) ?? [])
            : [
                [
                    'id'         => 1,
                    'tanggal'    => date('Y') . '-12-07',
                    'judul'      => 'Penilaian Akhir Semester (PAS)',
                    'keterangan' => '7 – 12 Des ' . date('Y') . ' • Seluruh Tingkat',
                    'tema'       => 'teal',
                ],
                [
                    'id'         => 2,
                    'tanggal'    => date('Y') . '-12-15',
                    'judul'      => 'Batas Akhir Input Nilai Rapor',
                    'keterangan' => 'Oleh Guru Mata Pelajaran & Wali',
                    'tema'       => 'blue',
                ],
                [
                    'id'         => 3,
                    'tanggal'    => date('Y') . '-12-19',
                    'judul'      => 'Pembagian Rapor Semester ' . ($taAktif->semester ?? 'Ganjil'),
                    'keterangan' => 'Sabtu, 19 Des ' . date('Y') . ' • Pukul 08.00',
                    'tema'       => 'amber',
                ],
            ];

        return view('adminclaver.tahun_ajaran.index', compact(
            'tahunAjaran',
            'taAktif',
            'nextPeriode',
            'kepalaSekolah',
            'pekanBerjalan',
            'totalPekan',
            'persenPekan',
            'totalSiswaAktif',
            'totalRombelAktif',
            'totalGuruAktif',
            'agendaList'
        ));
    }

    public function tahunAjaranCreate()
    {
        $taTerbaru = TahunAjaran::orderByDesc('tahun')
            ->orderByRaw("FIELD(semester, 'Genap', 'Ganjil')")
            ->first();

        $nextPeriode = $this->hitungPeriodeBerikutnya($taTerbaru);

        // Daftar tahun yang diizinkan (hanya tahun berikutnya yang valid)
        $allowedYears = [$nextPeriode['tahun']];

        if ($taTerbaru && strcasecmp($taTerbaru->semester, 'Ganjil') === 0) {
            preg_match('/(\d{4})\s*\/\s*(\d{4})/', $taTerbaru->tahun, $m);
            $nextYearStr = isset($m[2]) ? "{$m[2]}/" . ((int) $m[2] + 1) : $nextPeriode['tahun'];
            if (!in_array($nextYearStr, $allowedYears, true)) {
                $allowedYears[] = $nextYearStr;
            }
        }

        return view('adminclaver.tahun_ajaran.create', compact('nextPeriode', 'taTerbaru', 'allowedYears'));
    }

    public function tahunAjaranStore(Request $request)
    {
        $taTerbaru = TahunAjaran::orderByDesc('tahun')
            ->orderByRaw("FIELD(semester, 'Genap', 'Ganjil')")
            ->first();

        $nextPeriode  = $this->hitungPeriodeBerikutnya($taTerbaru);
        $allowedYears = [$nextPeriode['tahun']];

        if ($taTerbaru && strcasecmp($taTerbaru->semester, 'Ganjil') === 0) {
            preg_match('/(\d{4})\s*\/\s*(\d{4})/', $taTerbaru->tahun, $m);
            $nextYearStr = isset($m[2]) ? "{$m[2]}/" . ((int) $m[2] + 1) : $nextPeriode['tahun'];
            if (!in_array($nextYearStr, $allowedYears, true)) {
                $allowedYears[] = $nextYearStr;
            }
        }

        $request->validate([
            'tahun'           => ['required', 'string', 'max:20', \Illuminate\Validation\Rule::in($allowedYears)],
            'semester'        => 'required|in:Ganjil,Genap',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'jumlah_siswa'    => 'nullable|integer|min:0',
            'jumlah_rombel'   => 'nullable|integer|min:0',
        ], [
            'tahun.in' => 'Tahun pelajaran hanya dapat berpacu ke periode berikutnya (' . implode(' atau ', $allowedYears) . ').',
        ]);

        // Cegah duplikasi kombinasi tahun + semester yang sama
        $sudahAda = TahunAjaran::where('tahun', $request->tahun)
            ->where('semester', $request->semester)
            ->exists();

        if ($sudahAda) {
            return back()
                ->withInput()
                ->withErrors(['semester' => "Periode Tahun Ajaran {$request->tahun} — Semester {$request->semester} sudah terdaftar."]);
        }

        $isAktif = $request->boolean('is_aktif');
        if ($isAktif) {
            TahunAjaran::query()->update(['is_aktif' => false]);
        }

        TahunAjaran::create([
            'tahun'           => $request->tahun,
            'semester'        => $request->semester,
            'tanggal_mulai'   => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai,
            'jumlah_siswa'    => $request->filled('jumlah_siswa') ? (int) $request->input('jumlah_siswa') : ($isAktif ? Siswa::where('status', 'Aktif')->count() : 0),
            'jumlah_rombel'   => $request->filled('jumlah_rombel') ? (int) $request->input('jumlah_rombel') : ($isAktif ? Kelas::count() : 0),
            'is_aktif'        => $isAktif,
        ]);

        return redirect()->route('adminclaver.tahun_ajaran.index')
            ->with('success', "Periode Tahun Ajaran {$request->tahun} — Semester {$request->semester} berhasil ditambahkan.");
    }

    public function tahunAjaranPengaturan()
    {
        $taAktif = TahunAjaran::where('is_aktif', true)->first() ?? TahunAjaran::orderByDesc('id')->first();

        $configPath = storage_path('app/semester_config.json');
        $semConfig  = File::exists($configPath)
            ? (json_decode(File::get($configPath), true) ?? [])
            : [
                'kurikulum'          => 'Kurikulum Merdeka',
                'total_pekan'        => 23,
                'kkm_default'        => 75,
                'hari_efektif'       => 'Senin – Jumat',
                'batas_input_nilai'  => '',
                'tanggal_rapor'      => $taAktif?->tanggal_selesai ? \Carbon\Carbon::parse($taAktif->tanggal_selesai)->format('Y-m-d') : '',
                'izinkan_input_guru' => true,
                'kunci_rapor'        => false,
                'catatan_semester'   => '',
            ];

        return view('adminclaver.tahun_ajaran.pengaturan', compact('taAktif', 'semConfig'));
    }

    public function tahunAjaranPengaturanUpdate(Request $request)
    {
        $request->validate([
            'kurikulum'         => 'required|string|max:80',
            'total_pekan'       => 'required|integer|min:10|max:30',
            'kkm_default'       => 'required|integer|min:50|max:100',
            'hari_efektif'      => 'required|string|max:50',
            'batas_input_nilai' => 'nullable|date',
            'tanggal_rapor'     => 'nullable|date',
            'catatan_semester'  => 'nullable|string|max:255',
        ]);

        $data = [
            'kurikulum'          => $request->kurikulum,
            'total_pekan'        => (int) $request->total_pekan,
            'kkm_default'        => (int) $request->kkm_default,
            'hari_efektif'       => $request->hari_efektif,
            'batas_input_nilai'  => $request->batas_input_nilai,
            'tanggal_rapor'      => $request->tanggal_rapor,
            'izinkan_input_guru' => $request->boolean('izinkan_input_guru'),
            'kunci_rapor'        => $request->boolean('kunci_rapor'),
            'catatan_semester'   => $request->catatan_semester,
        ];

        File::put(storage_path('app/semester_config.json'), json_encode($data, JSON_PRETTY_PRINT));

        return redirect()->route('adminclaver.tahun_ajaran.index')
            ->with('success', 'Konfigurasi operasional Semester Aktif berhasil disimpan.');
    }

    public function tahunAjaranEdit($id)
    {
        $ta               = TahunAjaran::findOrFail($id);
        $totalSiswaAktif  = Siswa::where('status', 'Aktif')->count();
        $totalRombelAktif = Kelas::count();

        return view('adminclaver.tahun_ajaran.edit', compact('ta', 'totalSiswaAktif', 'totalRombelAktif'));
    }

    public function tahunAjaranUpdate(Request $request, $id)
    {
        $ta = TahunAjaran::findOrFail($id);

        $request->validate([
            'tahun'           => 'required|string|max:20',
            'semester'        => 'required|in:Ganjil,Genap',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'jumlah_siswa'    => 'nullable|integer|min:0',
            'jumlah_rombel'   => 'nullable|integer|min:0',
        ]);

        $isAktif = $request->boolean('is_aktif');
        if ($isAktif) {
            TahunAjaran::where('id', '!=', $ta->id)->update(['is_aktif' => false]);
        }

        $ta->update([
            'tahun'           => $request->tahun,
            'semester'        => $request->semester,
            'tanggal_mulai'   => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai,
            'jumlah_siswa'    => $request->input('jumlah_siswa', $ta->jumlah_siswa),
            'jumlah_rombel'   => $request->input('jumlah_rombel', $ta->jumlah_rombel),
            'is_aktif'        => $isAktif,
        ]);

        return redirect()->route('adminclaver.tahun_ajaran.index')
            ->with('success', "Pengaturan Tahun Ajaran {$ta->tahun} — Semester {$ta->semester} berhasil diperbarui.");
    }

    public function tahunAjaranAktifkan($id)
    {
        $ta = TahunAjaran::findOrFail($id);
        TahunAjaran::query()->update(['is_aktif' => false]);
        $ta->update(['is_aktif' => true]);

        return redirect()->route('adminclaver.tahun_ajaran.index')
            ->with('success', "Tahun Ajaran {$ta->tahun} — Semester {$ta->semester} berhasil diaktifkan.");
    }

    public function tahunAjaranDestroy($id)
    {
        $ta = TahunAjaran::findOrFail($id);

        if ($ta->is_aktif) {
            return redirect()->route('adminclaver.tahun_ajaran.index')
                ->with('error', 'Periode Tahun Ajaran yang sedang aktif tidak dapat dihapus. Aktifkan periode lain terlebih dahulu.');
        }

        $ta->delete();

        return redirect()->route('adminclaver.tahun_ajaran.index')
            ->with('success', 'Arsip Tahun Ajaran berhasil dihapus.');
    }

    public function tahunAjaranAgendaStore(Request $request)
    {
        $request->validate([
            'judul'      => 'required|string|max:120',
            'tanggal'    => 'required|date',
            'keterangan' => 'nullable|string|max:160',
            'tema'       => 'nullable|in:teal,blue,amber',
        ]);

        $agendaPath = storage_path('app/agenda_kalender.json');
        $existing   = File::exists($agendaPath) ? (json_decode(File::get($agendaPath), true) ?? []) : [];

        $existing[] = [
            'id'         => time(),
            'tanggal'    => $request->tanggal,
            'judul'      => $request->judul,
            'keterangan' => $request->keterangan ?: \Carbon\Carbon::parse($request->tanggal)->translatedFormat('l, d M Y'),
            'tema'       => $request->input('tema', 'teal'),
        ];

        usort($existing, fn ($a, $b) => strcmp($a['tanggal'], $b['tanggal']));
        File::put($agendaPath, json_encode($existing, JSON_PRETTY_PRINT));

        return redirect()->route('adminclaver.tahun_ajaran.index')
            ->with('success', 'Agenda kalender akademik berhasil ditambahkan.');
    }

    public function tahunAjaranAgendaDestroy($agendaId)
    {
        $agendaPath = storage_path('app/agenda_kalender.json');
        if (File::exists($agendaPath)) {
            $existing = json_decode(File::get($agendaPath), true) ?? [];
            $filtered = array_values(array_filter($existing, fn ($item) => (string) ($item['id'] ?? '') !== (string) $agendaId));
            File::put($agendaPath, json_encode($filtered, JSON_PRETTY_PRINT));
        }

        return redirect()->route('adminclaver.tahun_ajaran.index')
            ->with('success', 'Agenda kalender berhasil dihapus.');
    }

    private function hitungPeriodeBerikutnya($ta): array
    {
        if (!$ta) {
            $y = (int) date('Y');
            return [
                'tahun'           => "{$y}/" . ($y + 1),
                'semester'        => 'Ganjil',
                'tanggal_mulai'   => "{$y}-07-13",
                'tanggal_selesai' => "{$y}-12-19",
            ];
        }

        preg_match('/(\d{4})\s*\/\s*(\d{4})/', $ta->tahun, $matches);
        $tahunAwal  = isset($matches[1]) ? (int) $matches[1] : (int) date('Y');
        $tahunAkhir = isset($matches[2]) ? (int) $matches[2] : ($tahunAwal + 1);

        if (strcasecmp($ta->semester, 'Ganjil') === 0) {
            return [
                'tahun'           => "{$tahunAwal}/{$tahunAkhir}",
                'semester'        => 'Genap',
                'tanggal_mulai'   => "{$tahunAkhir}-01-04",
                'tanggal_selesai' => "{$tahunAkhir}-06-19",
            ];
        }

        $nextAwal  = $tahunAkhir;
        $nextAkhir = $tahunAkhir + 1;

        return [
            'tahun'           => "{$nextAwal}/{$nextAkhir}",
            'semester'        => 'Ganjil',
            'tanggal_mulai'   => "{$nextAwal}-07-12",
            'tanggal_selesai' => "{$nextAwal}-12-18",
        ];
    }
    // =========================================================================
    // MANAJEMEN PENGGUNA (USERS) & AKUN SISTEM
    // =========================================================================
    public function usersIndex(Request $request)
    {
        $roleList = Role::all();
        $roles    = $roleList;
        $roleMap  = $roleList->keyBy('id');
        $columns  = Schema::getColumnListing('users');

        $statusCol = in_array('is_active', $columns)
            ? 'is_active'
            : (in_array('is_aktif', $columns) ? 'is_aktif' : null);

        // 1. Statistik 4 Kartu KPI
        $totalAkun    = User::count();
        $totalUsers   = $totalAkun;
        $sedangOnline = Schema::hasTable('sessions')
            ? max(1, DB::table('sessions')
                ->whereNotNull('user_id')
                ->where('last_activity', '>=', now()->subMinutes(30)->timestamp)
                ->distinct('user_id')
                ->count('user_id'))
            : 1;

        $mintaReset = in_array('reset_requested', $columns)
            ? User::where('reset_requested', true)->count()
            : 0;

        $akunNonaktif = $statusCol
            ? User::where($statusCol, false)->count()
            : 0;

        // 2. Query & Filter Pencarian + Tab Kategori
        $query = User::query();

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($sub) use ($s, $columns) {
                $sub->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%");
                if (in_array('username', $columns)) {
                    $sub->orWhere('username', 'like', "%{$s}%");
                }
            });
        }

        if ($request->filled('kategori')) {
            $kat = strtolower($request->kategori);
            if ($kat === 'admin') {
                $ids = $roleList->filter(function ($r) {
                    $n = strtolower($r->name ?? $r->nama_role ?? '');
                    return str_contains($n, 'admin')
                        || str_contains($n, 'kepsek')
                        || str_contains($n, 'kepala')
                        || str_contains($n, 'kepegawaian')
                        || str_contains($n, 'kesiswaan');
                })->pluck('id');
                $query->where(function ($q) use ($ids) {
                    $q->whereIn('role_id', $ids)
                      ->orWhere('role', 'admin_profile');
                });
            } elseif ($kat === 'guru') {
                $ids = $roleList->filter(function ($r) {
                    $n = strtolower($r->name ?? $r->nama_role ?? '');
                    return str_contains($n, 'guru') || str_contains($n, 'wali');
                })->pluck('id');
                $query->whereIn('role_id', $ids);
            } elseif ($kat === 'siswa') {
                $ids = $roleList->filter(function ($r) {
                    $n = strtolower($r->name ?? $r->nama_role ?? '');
                    return str_contains($n, 'siswa');
                })->pluck('id');
                $query->whereIn('role_id', $ids);
            }
        }

        $users = $query->orderBy('id', 'asc')->paginate(10)->withQueryString();

        // 3. Ambil Data Sesi Perangkat Asli dari Tabel `sessions`
        $sessionsByUser = Schema::hasTable('sessions')
            ? DB::table('sessions')
                ->whereNotNull('user_id')
                ->orderByDesc('last_activity')
                ->get()
                ->groupBy('user_id')
            : collect();

        $users->getCollection()->transform(function ($u) use ($roleMap, $statusCol, $sessionsByUser) {
            if ($u->role === 'admin_profile') {
                $roleObj = (object) ['name' => 'admin_profile', 'label' => 'Admin Profile'];
            } else {
                $roleObj = $roleMap->get($u->role_id);
                if ($roleObj && !isset($roleObj->name) && isset($roleObj->nama_role)) {
                    $roleObj->name = $roleObj->nama_role;
                }
            }
            $u->setRelation('claverRole', $roleObj);
            $u->setRelation('role', $roleObj);

            if ($statusCol === 'is_aktif') {
                $u->is_active = (bool) $u->is_aktif;
            } elseif ($statusCol === null) {
                $u->is_active = true;
            }

            $uSessions = $sessionsByUser->get($u->id, collect())->map(function ($s) use ($u) {
                $ua = $s->user_agent ?? '';
                $device = str_contains($ua, 'iPhone') ? 'iPhone • Safari'
                    : (str_contains($ua, 'Android') ? 'Android • Chrome'
                    : (str_contains($ua, 'Mac') ? 'MacBook • Browser' : 'Windows PC • Chrome'));

                return [
                    'id'         => $s->id,
                    'device'     => $device,
                    'ip'         => $s->ip_address ?? '127.0.0.1',
                    'last'       => Carbon::createFromTimestamp($s->last_activity)->diffForHumans(),
                    'is_current' => $s->id === session()->getId(),
                    'kick_url'   => route('adminclaver.users.logout_session', [$u->id, $s->id]),
                ];
            })->values();

            $u->device_sessions  = $uSessions;
            $u->ganti_sandi_text = $u->updated_at ? $u->updated_at->diffForHumans() : 'Baru dibuat';

            return $u;
        });

        return view('adminclaver.users.index', compact(
            'users',
            'roles',
            'roleList',
            'totalAkun',
            'totalUsers',
            'sedangOnline',
            'mintaReset',
            'akunNonaktif'
        ));
    }

    public function usersCreate()
    {
        $roleList  = Role::all();
        $roles     = $roleList;
        $guruList  = Guru::orderBy('nama_lengkap', 'asc')->get();
        $siswaList = Siswa::orderBy('nama_lengkap', 'asc')->get();

        return view('adminclaver.users.create', compact('roleList', 'roles', 'guruList', 'siswaList'));
    }

    public function usersStore(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'username' => 'nullable|string|max:100',
            'email'    => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'role_id'  => 'nullable|exists:roles,id',
        ]);

        $columns = Schema::getColumnListing('users');
        $payload = [
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ];

        if ($request->input('role') === 'admin_profile') {
            $payload['role']    = 'admin_profile';
            $payload['role_id'] = null;
        } else {
            $roleObj            = $request->filled('role_id') ? Role::find($request->role_id) : null;
            $payload['role_id'] = $roleObj?->id;
            if (in_array('role', $columns)) {
                $payload['role'] = $roleObj?->name ?? 'user';
            }
        }

        if (in_array('username', $columns)) {
            $payload['username'] = $request->filled('username')
                ? $request->username
                : Str::slug($request->name, '_');
        }
        if (in_array('is_active', $columns)) {
            $payload['is_active'] = $request->boolean('is_active', true);
        }
        if (in_array('is_aktif', $columns)) {
            $payload['is_aktif'] = $request->boolean('is_active', $request->boolean('is_aktif', true));
        }
        if (in_array('guru_id', $columns) && $request->filled('guru_id')) {
            $payload['guru_id'] = $request->guru_id;
        }
        if (in_array('siswa_id', $columns) && $request->filled('siswa_id')) {
            $payload['siswa_id'] = $request->siswa_id;
        }

        $user = new User();
        $user->forceFill($payload)->save();

        return redirect()->route('adminclaver.users.index')
            ->with('success', 'Akun pengguna ' . $user->name . ' berhasil ditambahkan.');
    }

    public function usersEdit($id)
    {
        $user      = User::findOrFail($id);
        $roleList  = Role::all();
        $roles     = $roleList;
        $guruList  = Guru::orderBy('nama_lengkap', 'asc')->get();
        $siswaList = Siswa::orderBy('nama_lengkap', 'asc')->get();

        return view('adminclaver.users.edit', compact('user', 'roleList', 'roles', 'guruList', 'siswaList'));
    }

    public function usersUpdate(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name'     => 'required|string|max:255',
            'username' => 'nullable|string|max:100',
            'email'    => 'required|email|max:255|unique:users,email,' . $user->id,
            'role_id'  => 'nullable|exists:roles,id',
            'password' => 'nullable|string|min:6|confirmed',
        ]);

        $columns = Schema::getColumnListing('users');
        $payload = [
            'name'  => $request->name,
            'email' => $request->email,
        ];

        // Pertahankan role = 'admin_profile' agar tidak tertimpa menjadi role Claver
        if ($user->role === 'admin_profile' || $request->input('role') === 'admin_profile') {
            $payload['role']    = 'admin_profile';
            $payload['role_id'] = null;
        } else {
            $roleObj            = $request->filled('role_id') ? Role::find($request->role_id) : null;
            $payload['role_id'] = $roleObj?->id;
            if (in_array('role', $columns) && $roleObj) {
                $payload['role'] = $roleObj->name ?? $user->role ?? 'user';
            }
        }

        if (in_array('username', $columns) && $request->filled('username')) {
            $payload['username'] = $request->username;
        }
        if ($request->filled('password')) {
            $payload['password'] = Hash::make($request->password);
        }
        if (in_array('is_active', $columns)) {
            $payload['is_active'] = $request->boolean('is_active');
        }
        if (in_array('is_aktif', $columns)) {
            $payload['is_aktif'] = $request->boolean('is_active');
        }
        if (in_array('guru_id', $columns)) {
            $payload['guru_id'] = $request->guru_id ?: null;
        }
        if (in_array('siswa_id', $columns)) {
            $payload['siswa_id'] = $request->siswa_id ?: null;
        }

        $user->forceFill($payload)->save();

        return redirect()->route('adminclaver.users.index')
            ->with('success', 'Perubahan akun ' . $user->name . ' berhasil disimpan.');
    }

    public function usersToggleStatus($id)
    {
        $user    = User::findOrFail($id);
        $columns = Schema::getColumnListing('users');

        if (auth()->id() === $user->id) {
            return back()->with('error', 'Akun yang sedang Anda gunakan tidak dapat dinonaktifkan.');
        }

        if (in_array('is_active', $columns)) {
            $next = !((bool) ($user->is_active ?? true));
            $user->forceFill(['is_active' => $next])->save();
            return back()->with('success', 'Status akun ' . $user->name . ' berhasil ' . ($next ? 'diaktifkan.' : 'dinonaktifkan.'));
        }

        if (in_array('is_aktif', $columns)) {
            $next = !((bool) ($user->is_aktif ?? true));
            $user->forceFill(['is_aktif' => $next])->save();
            return back()->with('success', 'Status akun ' . $user->name . ' berhasil ' . ($next ? 'diaktifkan.' : 'dinonaktifkan.'));
        }

        return back()->with('error', 'Kolom is_active / is_aktif tidak ditemukan di tabel users.');
    }

    public function usersResetPassword($id)
    {
        $user    = User::findOrFail($id);
        $columns = Schema::getColumnListing('users');

        // Hanya ubah password (jangan sentuh kolom role maupun role_id)
        $payload = ['password' => Hash::make('password123')];
        if (in_array('reset_requested', $columns)) {
            $payload['reset_requested'] = false;
        }

        $user->forceFill($payload)->save();

        return back()->with('success', 'Password ' . $user->name . ' berhasil direset menjadi: password123');
    }

    public function usersGenerateMassal(Request $request)
    {
        $target  = $request->input('target', 'guru');
        $columns = Schema::getColumnListing('users');
        $created = 0;

        if ($target === 'guru') {
            $roleGuru = Role::where('name', 'like', '%guru%')
                ->orWhere('label', 'like', '%Guru%')
                ->first() ?? Role::first();
            $gurus = Guru::where('is_aktif', true)->get();

            foreach ($gurus as $guru) {
                $email = $guru->email ?: (Str::slug($guru->nama_lengkap, '.') . '@claver.sch.id');
                if (User::where('email', $email)->exists()) {
                    continue;
                }

                $payload = [
                    'name'     => $guru->nama_lengkap,
                    'email'    => $email,
                    'password' => Hash::make($guru->nip ?: $guru->nik ?: 'GuruClaver123'),
                    'role_id'  => $roleGuru?->id ?? 2,
                ];
                if (in_array('role', $columns)) {
                    $payload['role'] = $roleGuru?->name ?? 'guru';
                }
                if (in_array('username', $columns)) {
                    $payload['username'] = $guru->nip ?: Str::slug($guru->nama_lengkap, '_');
                }
                if (in_array('guru_id', $columns)) {
                    $payload['guru_id'] = $guru->id;
                }
                if (in_array('is_active', $columns)) {
                    $payload['is_active'] = true;
                }
                if (in_array('is_aktif', $columns)) {
                    $payload['is_aktif'] = true;
                }

                (new User())->forceFill($payload)->save();
                $created++;
            }
        } else {
            $roleSiswa = Role::where('name', 'like', '%siswa%')
                ->orWhere('label', 'like', '%Siswa%')
                ->first() ?? Role::first();
            $siswas = Siswa::where('status', 'Aktif')->get();

            foreach ($siswas as $siswa) {
                $kode  = $siswa->nisn ?: $siswa->nis ?: ('siswa' . $siswa->id);
                $email = $siswa->email ?: ($kode . '@siswa.claver.sch.id');
                if (User::where('email', $email)->exists()) {
                    continue;
                }

                $payload = [
                    'name'     => $siswa->nama_lengkap,
                    'email'    => $email,
                    'password' => Hash::make($kode),
                    'role_id'  => $roleSiswa?->id ?? 3,
                ];
                if (in_array('role', $columns)) {
                    $payload['role'] = $roleSiswa?->name ?? 'siswa';
                }
                if (in_array('username', $columns)) {
                    $payload['username'] = $kode;
                }
                if (in_array('siswa_id', $columns)) {
                    $payload['siswa_id'] = $siswa->id;
                }
                if (in_array('is_active', $columns)) {
                    $payload['is_active'] = true;
                }
                if (in_array('is_aktif', $columns)) {
                    $payload['is_aktif'] = true;
                }

                (new User())->forceFill($payload)->save();
                $created++;
            }
        }

        return redirect()->route('adminclaver.users.index')
            ->with('success', "Generate massal selesai: {$created} akun baru berhasil dibuat.");
    }

    public function usersLogoutSession($id, $sessionId)
    {
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $id)
                ->where('id', $sessionId)
                ->delete();
        }

        return back()->with('success', 'Sesi perangkat berhasil dikeluarkan.');
    }

    public function usersDestroy($id)
    {
        $user = User::findOrFail($id);

        if (auth()->id() === $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if (method_exists($user, 'forceDelete')) {
            $user->forceDelete();
        } else {
            $user->delete();
        }

        return redirect()->route('adminclaver.users.index')
            ->with('success', 'Akun pengguna berhasil dihapus.');
    }

/// =========================================================================
    // HAK AKSES & MATRIX ROLE
    // =========================================================================
    private function normalizeMatrixPermissions(array $rawPermissions): array
    {
        $normalized = [];

        foreach ($rawPermissions as $modKey => $acts) {
            if (!is_array($acts)) {
                continue;
            }

            foreach ($acts as $actKey => $val) {
                $normalized[(string) $modKey][(string) $actKey] = filter_var($val, FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $normalized;
    }

    public function hakAksesIndex(Request $request)
    {
        $rolesDb    = Role::withCount('users')->get();
        $themes     = ['teal', 'blue', 'amber', 'purple', 'rose', 'indigo'];
        $matrixPath = storage_path('app/hak_akses_matrix.json');
        $matrix     = File::exists($matrixPath) ? (json_decode(File::get($matrixPath), true) ?? []) : [];
        $metaMap    = $matrix['_meta'] ?? [];

        $roleList = [];
        foreach ($rolesDb as $idx => $r) {
            $key  = $r->name ?? Str::slug($r->label ?? $r->nama_role ?? ('role_' . $r->id), '_');
            $nama = $r->label ?? $r->nama_role ?? ucwords(str_replace('_', ' ', $key));

            $roleList[$key] = [
                'id'       => $r->id,
                'key'      => $key,
                'nama'     => $nama,
                'pengguna' => (int) ($r->users_count ?? 0),
                'theme'    => $metaMap[$key]['theme'] ?? $themes[$idx % count($themes)],
                'badge'    => str_contains(strtolower($key), 'admin') ? 'Akses Penuh' : 'Akses Terbatas',
                'desc'     => $r->description ?? "Peran {$nama} pada sistem manajemen sekolah",
            ];
        }

        if (empty($roleList)) {
            $roleList['admin_claver'] = [
                'id'       => 1,
                'key'      => 'admin_claver',
                'nama'     => 'Admin Claver',
                'pengguna' => 1,
                'theme'    => 'teal',
                'badge'    => 'Akses Penuh',
                'desc'     => 'Super Admin pengelola seluruh data induk dan sistem',
            ];
        }

        $firstKey        = array_key_first($roleList);
        $selectedRoleKey = $request->input('role', $firstKey);
        if (!isset($roleList[$selectedRoleKey])) {
            $selectedRoleKey = $firstKey;
        }
        $activeRole = $roleList[$selectedRoleKey];

        $savedPerms  = $matrix[$selectedRoleKey] ?? [];
        $isAdminRole = str_contains(strtolower($selectedRoleKey), 'admin');

        $rawModules = [
            [
                'key'     => 'dashboard',
                'nama'    => 'Dashboard & Statistik Utama',
                'desc'    => 'Ringkasan data akademik, grafik pertumbuhan siswa, dan KPI sekolah',
                'allowed' => ['read' => true, 'create' => null, 'update' => null, 'delete' => null, 'export' => true],
            ],
            [
                'key'     => 'gtk',
                'nama'    => 'Manajemen Data GTK',
                'desc'    => 'Data induk guru, tenaga kependidikan, kepegawaian, dan jadwal mengajar',
                'allowed' => ['read' => true, 'create' => true, 'update' => true, 'delete' => true, 'export' => true],
            ],
            [
                'key'     => 'siswa',
                'nama'    => 'Manajemen Data Peserta Didik',
                'desc'    => 'Buku induk siswa, biodata Dapodik, data orang tua, dan mutasi',
                'allowed' => ['read' => true, 'create' => true, 'update' => true, 'delete' => true, 'export' => true],
            ],
            [
                'key'     => 'kelas',
                'nama'    => 'Manajemen Rombel & Kelas',
                'desc'    => 'Pembagian rombongan belajar, wali kelas, dan anggota kelas aktif',
                'allowed' => ['read' => true, 'create' => true, 'update' => true, 'delete' => true, 'export' => true],
            ],
            [
                'key'     => 'kenaikan',
                'nama'    => 'Kenaikan Kelas & Kelulusan',
                'desc'    => 'Proses kenaikan tingkat massal, tinggal kelas, dan kelulusan siswa akhir',
                'allowed' => ['read' => true, 'create' => true, 'update' => true, 'delete' => null, 'export' => true],
            ],
            [
                'key'     => 'tahun_ajaran',
                'nama'    => 'Tahun Ajaran & Kalender Akademik',
                'desc'    => 'Pengaturan tahun pelajaran aktif, semester, dan rentang pekan efektif',
                'allowed' => ['read' => true, 'create' => true, 'update' => true, 'delete' => true, 'export' => null],
            ],
            [
                'key'     => 'users',
                'nama'    => 'Manajemen Pengguna & Akun',
                'desc'    => 'Pembuatan akun login, reset sandi, dan kontrol sesi perangkat aktif',
                'allowed' => ['read' => true, 'create' => true, 'update' => true, 'delete' => true, 'export' => null],
            ],
            [
                'key'     => 'hak_akses',
                'nama'    => 'Role & Hak Akses (RBAC)',
                'desc'    => 'Konfigurasi matriks izin modul dan pembuatan peran baru',
                'allowed' => ['read' => true, 'create' => true, 'update' => true, 'delete' => null, 'export' => null],
            ],
            [
                'key'     => 'logs',
                'nama'    => 'Log Aktivitas & Audit Sistem',
                'desc'    => 'Riwayat login, jejak perubahan data, dan ekspor audit log',
                'allowed' => ['read' => true, 'create' => null, 'update' => null, 'delete' => null, 'export' => true],
            ],
            [
                'key'     => 'pengaturan',
                'nama'    => 'Pengaturan Sistem & Backup',
                'desc'    => 'Identitas sekolah, backup database JSON, dan mode pemeliharaan',
                'allowed' => ['read' => true, 'create' => null, 'update' => true, 'delete' => null, 'export' => true],
            ],
        ];

        $modules = [];
        foreach ($rawModules as $m) {
            $actions = [];
            foreach (['read', 'create', 'update', 'delete', 'export'] as $act) {
                if ($m['allowed'][$act] === null) {
                    $actions[$act] = null;
                } elseif (!empty($savedPerms)) {
                    $rawSaved      = $savedPerms[$m['key']][$act] ?? false;
                    $actions[$act] = filter_var($rawSaved, FILTER_VALIDATE_BOOLEAN);
                } else {
                    $actions[$act] = $isAdminRole ? true : ($act === 'read');
                }
            }

            $modules[] = [
                'key'     => $m['key'],
                'nama'    => $m['nama'],
                'desc'    => $m['desc'],
                'actions' => $actions,
            ];
        }

        return view('adminclaver.hak_akses.index', compact(
            'roleList',
            'selectedRoleKey',
            'activeRole',
            'modules'
        ));
    }

    public function hakAksesCreate()
    {
        $rolesDb        = Role::all();
        $matrixPath     = storage_path('app/hak_akses_matrix.json');
        $existingMatrix = File::exists($matrixPath) ? (json_decode(File::get($matrixPath), true) ?? []) : [];

        $modules = [
            [
                'key'     => 'dashboard',
                'nama'    => 'Dashboard & Statistik',
                'desc'    => 'Grafik rekapitulasi siswa, guru, & rombel',
                'allowed' => ['read' => true, 'create' => null, 'update' => null, 'delete' => null, 'export' => true],
            ],
            [
                'key'     => 'siswa',
                'nama'    => 'Data Siswa',
                'desc'    => 'Biodata peserta didik, NISN, & penempatan kelas',
                'allowed' => ['read' => true, 'create' => true, 'update' => true, 'delete' => true, 'export' => true],
            ],
            [
                'key'     => 'gtk',
                'nama'    => 'Data Guru & Tendik',
                'desc'    => 'Daftar pengajar, NIP/NUPTK, & beban jam mengajar',
                'allowed' => ['read' => true, 'create' => true, 'update' => true, 'delete' => true, 'export' => true],
            ],
            [
                'key'     => 'kelas',
                'nama'    => 'Data Kelas & Rombel',
                'desc'    => 'Pembagian kelas, wali kelas, & kapasitas ruang',
                'allowed' => ['read' => true, 'create' => true, 'update' => true, 'delete' => true, 'export' => true],
            ],
            [
                'key'     => 'tahun_ajaran',
                'nama'    => 'Tahun Ajaran & Kalender',
                'desc'    => 'Pengaturan semester aktif & jadwal ujian',
                'allowed' => ['read' => true, 'create' => true, 'update' => true, 'delete' => true, 'export' => true],
            ],
            [
                'key'     => 'users',
                'nama'    => 'Manajemen Akun User',
                'desc'    => 'Pembuatan akun login & reset password pengguna',
                'allowed' => ['read' => true, 'create' => true, 'update' => true, 'delete' => true, 'export' => true],
            ],
            [
                'key'     => 'sistem',
                'nama'    => 'Role, Log & Pengaturan Inti',
                'desc'    => 'Konfigurasi sistem dan rekam jejak audit',
                'allowed' => ['read' => true, 'create' => true, 'update' => true, 'delete' => true, 'export' => true],
            ],
        ];

        return view('adminclaver.hak_akses.create', compact('rolesDb', 'existingMatrix', 'modules'));
    }

    public function hakAksesStoreRole(Request $request)
    {
        $request->validate([
            'display_name' => 'required|string|max:100',
            'description'  => 'nullable|string|max:255',
            'theme'        => 'nullable|string|max:30',
        ]);

        $columns = Schema::getColumnListing('roles');
        $slug    = Str::slug($request->display_name, '_');
        $payload = [];

        if (in_array('name', $columns)) {
            $payload['name'] = $slug;
        }
        if (in_array('label', $columns)) {
            $payload['label'] = $request->display_name;
        }
        if (in_array('nama_role', $columns)) {
            $payload['nama_role'] = $request->display_name;
        }
        if (in_array('description', $columns)) {
            $payload['description'] = $request->description;
        }

        $role = Role::where('name', $slug)->first() ?? new Role();
        $role->forceFill($payload)->save();

        // Simpan matriks izin & warna tema role baru ke JSON
        $matrixPath = storage_path('app/hak_akses_matrix.json');
        $dir        = dirname($matrixPath);
        if (!File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $existing = File::exists($matrixPath) ? (json_decode(File::get($matrixPath), true) ?? []) : [];
        if (!is_array($existing)) {
            $existing = [];
        }

        $existing[$slug] = $this->normalizeMatrixPermissions($request->input('permissions', []));
        $existing['_meta'][$slug] = [
            'theme'     => $request->input('theme', 'teal'),
            'is_active' => $request->boolean('is_active', true),
        ];

        File::put($matrixPath, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return redirect()->route('adminclaver.hak_akses.index', ['role' => $slug])
            ->with('success', 'Role baru "' . $request->display_name . '" berhasil ditambahkan beserta hak aksesnya.');
    }

    public function hakAksesUpdate(Request $request, $roleKey = null)
    {
        $matrixPath = storage_path('app/hak_akses_matrix.json');
        $dir        = dirname($matrixPath);
        if (!File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $existing = File::exists($matrixPath) ? (json_decode(File::get($matrixPath), true) ?? []) : [];
        if (!is_array($existing)) {
            $existing = [];
        }

        $metaBackup = $existing['_meta'] ?? null;
        $normalized = $this->normalizeMatrixPermissions($request->input('permissions', []));

        if ($roleKey) {
            $existing[$roleKey] = $normalized;
        } else {
            $existing = $normalized;
        }

        if ($metaBackup !== null) {
            $existing['_meta'] = $metaBackup;
        }

        File::put($matrixPath, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return redirect()->route('adminclaver.hak_akses.index', ['role' => $roleKey])
            ->with('success', 'Konfigurasi matriks hak akses berhasil disimpan.');
    }
    public function hakAksesDestroyRole($roleKey)
    {
        // 1. Lindungi role bawaan inti agar sistem tidak terkunci
        $protectedRoles = ['admin', 'admin_claver', 'super_admin'];
        if (in_array(strtolower($roleKey), $protectedRoles)) {
            return back()->with('error', 'Role bawaan sistem (' . $roleKey . ') tidak dapat dihapus.');
        }

        $role = Role::where('name', $roleKey)->first();
        if (!$role) {
            return back()->with('error', 'Data role tidak ditemukan.');
        }

        // 2. Cek apakah masih ada user yang memakai role ini
        $jumlahPengguna = User::where('role_id', $role->id)->count();
        if ($jumlahPengguna > 0) {
            return back()->with('error', "Role \"{$role->label}\" tidak dapat dihapus karena masih digunakan oleh {$jumlahPengguna} pengguna. Pindahkan user tersebut ke role lain terlebih dahulu.");
        }

        $namaRole = $role->label ?? $role->name;

        // 3. Hapus role dari database
        $role->delete();

        // 4. Bersihkan konfigurasi izin & metadata role tersebut di hak_akses_matrix.json
        $matrixPath = storage_path('app/hak_akses_matrix.json');
        if (File::exists($matrixPath)) {
            $matrix = json_decode(File::get($matrixPath), true) ?? [];
            unset($matrix[$roleKey]);
            if (isset($matrix['_meta'][$roleKey])) {
                unset($matrix['_meta'][$roleKey]);
            }
            File::put($matrixPath, json_encode($matrix, JSON_PRETTY_PRINT));
        }

        return redirect()->route('adminclaver.hak_akses.index')
            ->with('success', "Role \"{$namaRole}\" berhasil dihapus permanen.");
    }

    // =========================================================================
    // LOG AKTIVITAS & PENGATURAN SISTEM
    // =========================================================================
    public function logsIndex(Request $request)
    {
        $periode = $request->input('periode', 'today');
        $startDate = match ($periode) {
            '7d'    => now()->subDays(7)->startOfDay(),
            '30d'   => now()->subDays(30)->startOfDay(),
            default => now()->startOfDay(),
        };

        $kpi = [
            'hari_ini'       => 0,
            'perubahan_data' => 0,
            'ekspor_berkas'  => 0,
            'gagal_login'    => 0,
        ];

        $formatItem = function ($row) {
            $id        = $row->id ?? 1;
            $action    = strtolower((string) ($row->action ?? 'system'));
            $module    = strtolower((string) ($row->module ?? 'sistem'));
            $desc      = (string) ($row->description ?? 'Aktivitas sistem tercatat');
            $aktorNama = (string) ($row->user_name ?? 'System');
            $aktorUser = (string) ($row->user_email ?? $row->user_username ?? $aktorNama);
            $ip        = (string) ($row->ip_address ?? '127.0.0.1');
            $ua        = (string) ($row->user_agent ?? '');
            $createdAt = !empty($row->created_at) ? Carbon::parse($row->created_at) : now();

            $perangkat = str_contains($ua, 'iPhone') ? 'iPhone • Safari'
                : (str_contains($ua, 'Android') ? 'Android • Chrome'
                : (str_contains($ua, 'Mac') ? 'MacBook • Browser' : 'Windows PC • Chrome'));

            // Mapping kategori & warna badge sesuai pilihan filter di view
            if (str_contains($module, 'hak_akses') || str_contains($module, 'role')) {
                $kategoriKey = 'hak_akses';
                $kategori    = 'Hak Akses';
                $theme       = 'purple';
            } elseif (str_contains($module, 'siswa') || str_contains($module, 'gtk') || str_contains($module, 'kelas')) {
                $kategoriKey = 'data_siswa';
                $kategori    = 'Data Akademik';
                $theme       = 'blue';
            } elseif (str_contains($action, 'export') || str_contains($action, 'download') || str_contains($action, 'backup')) {
                $kategoriKey = 'ekspor';
                $kategori    = 'Ekspor Berkas';
                $theme       = 'amber';
            } elseif (str_contains($action, 'fail') || str_contains($action, 'error') || str_contains($action, 'alert')) {
                $kategoriKey = 'keamanan';
                $kategori    = 'Alert Keamanan';
                $theme       = 'red';
            } elseif (str_contains($module, 'auth') || str_contains($action, 'login') || str_contains($action, 'logout')) {
                $kategoriKey = 'autentikasi';
                $kategori    = 'Autentikasi';
                $theme       = 'teal';
            } else {
                $kategoriKey = 'sistem';
                $kategori    = 'Sistem';
                $theme       = 'slate';
            }

            $judul = ucwords(str_replace('_', ' ', $action)) . ' — ' . ucwords(str_replace('_', ' ', $module));

            $beforeJson = !empty($row->old_values)
                ? (is_string($row->old_values) ? $row->old_values : json_encode($row->old_values, JSON_PRETTY_PRINT))
                : "{\n  \"status\": \"Data awal sebelum aksi {$action}\"\n}";

            $afterJson = !empty($row->new_values)
                ? (is_string($row->new_values) ? $row->new_values : json_encode($row->new_values, JSON_PRETTY_PRINT))
                : json_encode([
                    'actor'      => $aktorNama,
                    'module'     => $module,
                    'action'     => $action,
                    'status'     => 'Berhasil',
                    'ip_address' => $ip,
                ], JSON_PRETTY_PRINT);

            return [
                'id'           => $id,
                'waktu'        => $createdAt->format('H:i'),
                'tanggal'      => $createdAt->translatedFormat('l, d F Y • H:i:s') . ' WIB',
                'judul'        => $judul,
                'aktor_nama'   => $aktorNama,
                'aktor_user'   => $aktorUser,
                'deskripsi'    => $desc,
                'objek'        => '',
                'kategori_key' => $kategoriKey,
                'kategori'     => $kategori,
                'theme'        => $theme,
                'info_singkat' => "IP {$ip} • {$perangkat}",
                'ip'           => $ip,
                'perangkat'    => $perangkat,
                'diff_before'  => $beforeJson,
                'diff_after'   => $afterJson,
                'sha256'       => hash('sha256', "{$id}|{$action}|{$module}|{$createdAt->toIso8601String()}"),
            ];
        };

        $mappedItems = [];

        if (Schema::hasTable('activity_logs')) {
            $logColumns = Schema::getColumnListing('activity_logs');

            // Hitung 4 Kartu KPI Hari Ini
            $todayBase = DB::table('activity_logs')->where('created_at', '>=', now()->startOfDay());
            $kpi['hari_ini']       = (clone $todayBase)->count();
            $kpi['perubahan_data'] = (clone $todayBase)->whereIn('action', ['create', 'update', 'delete', 'store', 'destroy'])->count();
            $kpi['ekspor_berkas']  = (clone $todayBase)->whereIn('action', ['export', 'download', 'backup'])->count();
            $kpi['gagal_login']    = (clone $todayBase)->where(function ($q) {
                $q->where('action', 'like', '%fail%')
                  ->orWhere('action', 'like', '%alert%')
                  ->orWhere('description', 'like', '%gagal%');
            })->count();

            $selects = [
                'activity_logs.id',
                'activity_logs.action',
                'activity_logs.module',
                'activity_logs.description',
                'activity_logs.ip_address',
                'activity_logs.user_agent',
                'activity_logs.created_at',
                DB::raw("COALESCE(users.name, 'System') as user_name"),
                'users.email as user_email',
            ];

            if (in_array('old_values', $logColumns)) {
                $selects[] = 'activity_logs.old_values';
            }
            if (in_array('new_values', $logColumns)) {
                $selects[] = 'activity_logs.new_values';
            }

            $query = DB::table('activity_logs')
                ->leftJoin('users', 'activity_logs.user_id', '=', 'users.id')
                ->select($selects)
                ->where('activity_logs.created_at', '>=', $startDate)
                ->orderByDesc('activity_logs.created_at');

            if ($request->filled('search')) {
                $s = $request->search;
                $query->where(function ($q) use ($s) {
                    $q->where('activity_logs.description', 'like', "%{$s}%")
                      ->orWhere('activity_logs.module', 'like', "%{$s}%")
                      ->orWhere('activity_logs.ip_address', 'like', "%{$s}%")
                      ->orWhere('users.name', 'like', "%{$s}%");
                });
            }

            $rows = $query->get();
            foreach ($rows as $r) {
                $item = $formatItem($r);
                if ($request->filled('kategori') && $item['kategori_key'] !== $request->kategori) {
                    continue;
                }
                $mappedItems[] = $item;
            }
        } else {
            $logFile = storage_path('logs/laravel.log');
            if (File::exists($logFile)) {
                $lines = array_slice(file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), -50);
                foreach (array_reverse($lines) as $idx => $line) {
                    $mappedItems[] = $formatItem((object) [
                        'id'          => $idx + 1,
                        'action'      => 'system',
                        'module'      => 'sistem',
                        'description' => Str::limit($line, 140),
                        'user_name'   => auth()->user()->name ?? 'System',
                        'ip_address'  => $request->ip(),
                        'user_agent'  => $request->userAgent(),
                        'created_at'  => now(),
                    ]);
                }
            }
            $kpi['hari_ini'] = count($mappedItems);
        }

        $page    = max(1, (int) $request->input('page', 1));
        $perPage = 10;
        $logs    = new LengthAwarePaginator(
            array_slice($mappedItems, ($page - 1) * $perPage, $perPage),
            count($mappedItems),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('adminclaver.logs.index', compact('logs', 'kpi'));
    }
    public function logsExport()
    {
        if (Schema::hasTable('activity_logs')) {
            $rows = DB::table('activity_logs')
                ->leftJoin('users', 'activity_logs.user_id', '=', 'users.id')
                ->select(
                    'activity_logs.id',
                    'activity_logs.created_at',
                    DB::raw("COALESCE(users.name, 'System') as user_name"),
                    'activity_logs.module',
                    'activity_logs.action',
                    'activity_logs.description',
                    'activity_logs.ip_address'
                )
                ->orderByDesc('activity_logs.created_at')
                ->get();

            $filename = 'audit-log-claver-' . date('Y-m-d-His') . '.csv';

            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['ID', 'Waktu', 'Pengguna', 'Modul', 'Aksi', 'Deskripsi', 'IP Address']);
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->id,
                        $r->created_at,
                        $r->user_name,
                        $r->module,
                        $r->action,
                        $r->description,
                        $r->ip_address,
                    ]);
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv']);
        }

        $logFile = storage_path('logs/laravel.log');
        if (!File::exists($logFile)) {
            return back()->with('error', 'File log aktivitas belum tersedia.');
        }

        return response()->download($logFile, 'audit-log-claver-' . date('Y-m-d') . '.log');
    }

   public function pengaturanIndex()
    {
        $taAktif      = TahunAjaran::where('is_aktif', true)->first();
        $settingsPath = storage_path('app/sistem_settings.json');

        $defaults = [
            'logo_url'          => '',
            'nama_sekolah'      => 'SD Katolik St. Fransiskus Xaverius (Claver)',
            'npsn'              => '12345678',
            'jenjang'           => 'SD',
            'status_sekolah'    => 'Swasta',
            'akreditasi'        => 'A (Unggul)',
            'kepala_sekolah'    => '',
            'nip_kepsek'        => '',
            'email_instansi'    => 'info@claver.sch.id',
            'telepon_website'   => '(021) 1234567 • www.claver.sch.id',
            'alamat_lengkap'    => 'Jl. Pendidikan No. 1',
            'koordinat_gps'     => 'Koordinat: -6.200000, 106.816666',
            'auto_sync_dapodik' => true,
            'wa_gateway_ortu'   => false,
            'durasi_sesi'       => '120',
            'wajib_2fa_admin'   => false,
            'smtp_host'         => 'smtp.gmail.com',
            'smtp_port'         => '587',
            'dapodik_url'       => 'http://localhost:5774',
            'dapodik_token'     => 'claver_dpk_98a76f54c321',
            'maintenance_mode'  => false,
        ];

        $saved    = File::exists($settingsPath) ? (json_decode(File::get($settingsPath), true) ?? []) : [];
        $settings = array_merge($defaults, $saved);

        return view('adminclaver.pengaturan.index', compact('taAktif', 'settings'));
    }

   public function pengaturanUpdate(Request $request)
    {
        $settingsPath = storage_path('app/sistem_settings.json');

        if (!File::isDirectory(dirname($settingsPath))) {
            File::makeDirectory(dirname($settingsPath), 0755, true);
        }

        $existing = File::exists($settingsPath) ? (json_decode(File::get($settingsPath), true) ?? []) : [];

        // Ambil semua input teks kecuali token, method, dan file logo
        $inputData = $request->except(['_token', '_method', 'logo']);
        $updated   = array_merge($existing, $inputData);

        // Simpan nilai boolean checkbox switch
        $updated['auto_sync_dapodik'] = $request->boolean('auto_sync_dapodik');
        $updated['wa_gateway_ortu']   = $request->boolean('wa_gateway_ortu');
        $updated['wajib_2fa_admin']   = $request->boolean('wajib_2fa_admin');

        // Upload Logo Resmi Instansi jika dipilih
        if ($request->hasFile('logo')) {
            $request->validate([
                'logo' => 'image|mimes:png,jpg,jpeg,svg,webp|max:2048',
            ]);

            $uploadDir = public_path('storage/settings');
            if (!File::isDirectory($uploadDir)) {
                File::makeDirectory($uploadDir, 0755, true);
            }

            $file     = $request->file('logo');
            $filename = 'logo_instansi_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $updated['logo_url'] = asset('storage/settings/' . $filename);
        }

        File::put($settingsPath, json_encode($updated, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return redirect()->route('adminclaver.pengaturan.index')
            ->with('success', 'Pengaturan sistem & identitas sekolah berhasil disimpan.');
    }

    public function pengaturanBackup()
    {
        $backupData = [
            'exported_at'  => now()->toDateTimeString(),
            'tahun_ajaran' => TahunAjaran::all()->toArray(),
            'guru'         => Guru::all()->toArray(),
            'siswa'        => Siswa::all()->toArray(),
            'kelas'        => Kelas::all()->toArray(),
            'users'        => User::all()->toArray(),
        ];

        $filename = 'backup-claver-' . date('Y-m-d-His') . '.json';

        return response()->streamDownload(function () use ($backupData) {
            echo json_encode($backupData, JSON_PRETTY_PRINT);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    public function pengaturanMaintenance(Request $request)
    {
        $settingsPath = storage_path('app/sistem_settings.json');
        $existing     = File::exists($settingsPath) ? (json_decode(File::get($settingsPath), true) ?? []) : [];
        $nextState    = !($existing['maintenance_mode'] ?? false);

        $existing['maintenance_mode'] = $nextState;
        File::put($settingsPath, json_encode($existing, JSON_PRETTY_PRINT));

        return redirect()->route('adminclaver.pengaturan.index')
            ->with('success', 'Mode Pemeliharaan berhasil ' . ($nextState ? 'diaktifkan.' : 'dinonaktifkan.'));
    }
}