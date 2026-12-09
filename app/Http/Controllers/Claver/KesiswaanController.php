<?php

namespace App\Http\Controllers\Claver;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class KesiswaanController extends Controller
{
    private function getActiveTa(): ?TahunAjaran
    {
        return TahunAjaran::where('is_aktif', true)->first() ?? TahunAjaran::orderByDesc('id')->first();
    }

    private function resolveKelasSiswa($siswa, ?int $taId = null)
    {
        if (!$siswa->relationLoaded('riwayat_kelas')) {
            return null;
        }

        $riwayat = $siswa->riwayat_kelas->sortByDesc('id');

        if ($taId) {
            $matchTa = $riwayat->first(function ($rw) use ($taId) {
                $namaKls = trim((string) optional($rw->kelas)->nama_kelas);
                if ($namaKls === '' || is_numeric($namaKls)) {
                    return false;
                }
                return empty($rw->tahun_ajaran_id) || (int) $rw->tahun_ajaran_id === (int) $taId;
            });

            if ($matchTa && $matchTa->kelas) {
                return $matchTa->kelas;
            }
        }

        $latestValid = $riwayat->first(function ($rw) {
            $namaKls = trim((string) optional($rw->kelas)->nama_kelas);
            return $namaKls !== '' && !is_numeric($namaKls);
        });

        return $latestValid?->kelas;
    }

    private function cleanExcelText(string $val): string
    {
        $val = str_replace(
            ["\xC3\xA2\xE2\x82\xAC\xE2\x80\x9C", "\xC3\xA2\xE2\x82\xAC\xC2\x9D", "\xC3\xA2\xE2\x82\xAC\xE2\x80\x93", "\xC3\xA2\xE2\x82\xAC\xE2\x80\x94"],
            ['"', '"', '–', '—'],
            $val
        );
        $val = preg_replace('/\s+/', ' ', trim($val));
        return (string) $val;
    }

    private function sanitizeNoHp(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || $trimmed === '-' || stripos($trimmed, 'tidak') === 0) {
            return '';
        }

        $digits = preg_replace('/\D/', '', $trimmed);
        if (strlen($digits) < 6 && preg_match('/[a-zA-Z]{4,}/', $trimmed)) {
            return '';
        }

        $clean = preg_replace('/[^0-9+\-\s]/', '', $trimmed);
        $clean = preg_replace('/\s+/', '', (string) $clean);
        return mb_substr((string) $clean, 0, 20);
    }

    private function buildSiswaPayload(Request $request): array
    {
        $cols = Schema::getColumnListing('siswa');
        $map = [
            'nama_lengkap'      => $request->input('nama_lengkap'),
            'nis'               => $request->input('nis'),
            'nisn'              => $request->filled('nisn') ? trim((string) $request->input('nisn')) : null,
            'nik'               => $request->filled('nik') ? preg_replace('/\D/', '', (string) $request->input('nik')) : null,
            'id_jenis_kelamin'  => $request->input('id_jenis_kelamin'),
            'tempat_lahir'      => $request->input('tempat_lahir'),
            'tanggal_lahir'     => $request->input('tanggal_lahir'),
            'id_agama'          => $request->input('id_agama'),
            'agama'             => $request->input('agama'),
            'no_kk'             => $request->filled('no_kk') ? preg_replace('/\D/', '', (string) $request->input('no_kk')) : null,
            'no_reg_akta_lahir' => $request->input('no_reg_akta_lahir'),
            'no_hp'             => $this->sanitizeNoHp((string) $request->input('no_hp', '')),
            'no_hp_wali'        => $this->sanitizeNoHp((string) ($request->input('no_hp_wali') ?? $request->input('no_hp') ?? '')),
            'telepon_wali'      => $this->sanitizeNoHp((string) ($request->input('telepon_wali') ?? $request->input('no_hp') ?? '')),
            'nama_ayah'         => $request->input('nama_ayah'),
            'nama_ibu'          => $request->input('nama_ibu'),
            'nama_wali'         => $request->input('nama_wali'),
            'alamat'            => $request->input('alamat'),
            'sekolah_asal'      => $request->input('sekolah_asal'),
            'nomor_kip'         => $request->input('nomor_kip'),
            'layak_pip'         => $request->boolean('layak_pip'),
            'penerima_kip'      => $request->boolean('penerima_kip') || $request->filled('nomor_kip'),
        ];

        $payload = [];
        foreach ($map as $col => $val) {
            if (in_array($col, $cols, true) && $val !== null && $val !== '') {
                $payload[$col] = $val;
            }
        }

        return $payload;
    }

    private function syncRiwayatKelasSiswa(int $siswaId, int $kelasId): void
    {
        if (!Schema::hasTable('riwayat_kelas')) {
            return;
        }

        $taAktif = $this->getActiveTa();
        $cols    = Schema::getColumnListing('riwayat_kelas');

        $query = RiwayatKelas::where('siswa_id', $siswaId);
        if ($taAktif && in_array('tahun_ajaran_id', $cols, true)) {
            $query->where('tahun_ajaran_id', $taAktif->id);
        }

        $existing = $query->orderByDesc('id')->first();
        if ($existing) {
            $upd = ['kelas_id' => $kelasId];
            if (in_array('status', $cols, true)) {
                $upd['status'] = 'Aktif';
            }
            $existing->update($upd);
            return;
        }

        $create = [
            'siswa_id' => $siswaId,
            'kelas_id' => $kelasId,
        ];
        if ($taAktif && in_array('tahun_ajaran_id', $cols, true)) {
            $create['tahun_ajaran_id'] = $taAktif->id;
        }
        if (in_array('status', $cols, true)) {
            $create['status'] = 'Aktif';
        }
        RiwayatKelas::create($create);
    }

    private function appendKesiswaanLog(string $nama, string $jenis, string $badge, string $keterangan): void
    {
        $dir = storage_path('app');
        if (!File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $logPath = storage_path('app/kesiswaan_logs.json');
        $logs = [];
        if (File::exists($logPath)) {
            $decoded = json_decode(File::get($logPath), true);
            if (is_array($decoded)) {
                $logs = $decoded;
            }
        }

        array_unshift($logs, [
            'nama'       => $nama,
            'jenis'      => $jenis,
            'badge'      => $badge,
            'keterangan' => $keterangan,
            'waktu'      => now()->translatedFormat('d M Y, H:i'),
        ]);

        File::put($logPath, json_encode(array_slice($logs, 0, 20), JSON_PRETTY_PRINT));
    }

    // =========================================================================
    // 1. DASHBOARD KESISWAAN
    // =========================================================================
    public function index()
    {
        $taAktif = $this->getActiveTa();
        $taId    = $taAktif?->id;

        $jkMap = DB::table('jenis_kelamin')->pluck('nama_jenis_kelamin', 'id_jenis_kelamin')->toArray();
        $idLaki = [];
        $idPeremp = [];
        foreach ($jkMap as $id => $label) {
            if (stripos($label, 'laki') !== false || strtoupper(trim($label)) === 'L') {
                $idLaki[] = $id;
            } elseif (stripos($label, 'perempuan') !== false || strtoupper(trim($label)) === 'P') {
                $idPeremp[] = $id;
            }
        }

        $siswaAktifQuery = Siswa::where('status', 'Aktif');
        $totalSiswaAktif = (clone $siswaAktifQuery)->count();
        $totalLaki       = !empty($idLaki) ? (clone $siswaAktifQuery)->whereIn('id_jenis_kelamin', $idLaki)->count() : 0;
        $totalPerempuan  = !empty($idPeremp) ? (clone $siswaAktifQuery)->whereIn('id_jenis_kelamin', $idPeremp)->count() : 0;

        $totalRombel  = Kelas::count();
        $mutasiMasuk  = Siswa::where('status', 'Aktif')->whereNotNull('sekolah_asal')->where('sekolah_asal', '!=', '')->count();
        $mutasiKeluar = Siswa::whereIn('status', ['Pindah', 'Keluar'])->count();
        $totalMutasi  = $mutasiMasuk + $mutasiKeluar;
        $totalAlumni  = Siswa::where('status', 'Lulus')->count();

        $allSiswaAktif = Siswa::with('riwayat_kelas.kelas')->where('status', 'Aktif')->get();
        $allKelas      = Kelas::orderBy('nama_kelas')->get();

        $perTingkat = [];
        for ($t = 1; $t <= 6; $t++) {
            $siswaTingkat = $allSiswaAktif->filter(function ($s) use ($t, $taId) {
                $kelasObj = $this->resolveKelasSiswa($s, $taId);
                if (!$kelasObj) {
                    return false;
                }
                $tingkat = $kelasObj->tingkat ?? null;
                if ($tingkat !== null) {
                    return (int) $tingkat === $t;
                }
                return preg_match('/^(kelas\s*)?' . $t . '\b/i', trim($kelasObj->nama_kelas ?? '')) === 1;
            });

            $rombelTingkat = $allKelas->filter(function ($k) use ($t) {
                if (isset($k->tingkat)) {
                    return (int) $k->tingkat === $t;
                }
                return preg_match('/^(kelas\s*)?' . $t . '\b/i', trim($k->nama_kelas ?? '')) === 1;
            })->pluck('nama_kelas')->values()->all();

            $perTingkat[$t] = [
                'total'  => $siswaTingkat->count(),
                'laki'   => $siswaTingkat->whereIn('id_jenis_kelamin', $idLaki)->count(),
                'peremp' => $siswaTingkat->whereIn('id_jenis_kelamin', $idPeremp)->count(),
                'rombel' => $rombelTingkat,
            ];
        }

        $faseList = [
            [
                'kode'       => 'Kls 1–2',
                'fase'       => 'Fase A',
                'tema'       => 'teal',
                'judul'      => "Kelas 1 ({$perTingkat[1]['total']} Siswa) & Kelas 2 ({$perTingkat[2]['total']} Siswa)",
                'total'      => $perTingkat[1]['total'] + $perTingkat[2]['total'],
                'jmlRombel'  => count($perTingkat[1]['rombel']) + count($perTingkat[2]['rombel']),
                'listRombel' => implode(', ', array_merge($perTingkat[1]['rombel'], $perTingkat[2]['rombel'])) ?: 'Belum ada rombel',
                'laki'       => $perTingkat[1]['laki'] + $perTingkat[2]['laki'],
                'peremp'     => $perTingkat[1]['peremp'] + $perTingkat[2]['peremp'],
            ],
            [
                'kode'       => 'Kls 3–4',
                'fase'       => 'Fase B',
                'tema'       => 'blue',
                'judul'      => "Kelas 3 ({$perTingkat[3]['total']} Siswa) & Kelas 4 ({$perTingkat[4]['total']} Siswa)",
                'total'      => $perTingkat[3]['total'] + $perTingkat[4]['total'],
                'jmlRombel'  => count($perTingkat[3]['rombel']) + count($perTingkat[4]['rombel']),
                'listRombel' => implode(', ', array_merge($perTingkat[3]['rombel'], $perTingkat[4]['rombel'])) ?: 'Belum ada rombel',
                'laki'       => $perTingkat[3]['laki'] + $perTingkat[4]['laki'],
                'peremp'     => $perTingkat[3]['peremp'] + $perTingkat[4]['peremp'],
            ],
            [
                'kode'       => 'Kls 5–6',
                'fase'       => 'Fase C',
                'tema'       => 'indigo',
                'judul'      => "Kelas 5 ({$perTingkat[5]['total']} Siswa) & Kelas 6 ({$perTingkat[6]['total']} Siswa)",
                'total'      => $perTingkat[5]['total'] + $perTingkat[6]['total'],
                'jmlRombel'  => count($perTingkat[5]['rombel']) + count($perTingkat[6]['rombel']),
                'listRombel' => implode(', ', array_merge($perTingkat[5]['rombel'], $perTingkat[6]['rombel'])) ?: 'Belum ada rombel',
                'laki'       => $perTingkat[5]['laki'] + $perTingkat[6]['laki'],
                'peremp'     => $perTingkat[5]['peremp'] + $perTingkat[6]['peremp'],
            ],
        ];

        $tanpaNisn = (clone $siswaAktifQuery)->where(function ($q) {
            $q->whereNull('nisn')->orWhere('nisn', '');
        })->count();

        $nisnDuplikat = Siswa::whereNotNull('nisn')
            ->where('nisn', '!=', '')
            ->select('nisn')
            ->groupBy('nisn')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->count();

        $persenFpd = $totalSiswaAktif > 0
            ? round((($totalSiswaAktif - $tanpaNisn) / $totalSiswaAktif) * 100, 1)
            : 100.0;

        $logPath = storage_path('app/kesiswaan_logs.json');
        if (File::exists($logPath)) {
            $logAktivitas = json_decode(File::get($logPath), true) ?? [];
        } else {
            $logAktivitas = Siswa::with('riwayat_kelas.kelas')
                ->latest('updated_at')
                ->take(5)
                ->get()
                ->map(function ($s) use ($taId) {
                    $jenis     = in_array($s->status, ['Pindah', 'Keluar']) ? 'Mutasi Keluar' : 'Update F-PD';
                    $badge     = $jenis === 'Mutasi Keluar' ? 'keluar' : 'update';
                    $kelasObj  = $this->resolveKelasSiswa($s, $taId);
                    $namaKelas = $kelasObj ? $kelasObj->nama_kelas : 'Belum masuk rombel';
                    return [
                        'nama'       => "{$s->nama_lengkap} (NISN: " . ($s->nisn ?: 'Proses NISN') . ")",
                        'jenis'      => $jenis,
                        'badge'      => $badge,
                        'keterangan' => 'Terdaftar di ' . $namaKelas,
                        'waktu'      => $s->updated_at ? $s->updated_at->translatedFormat('d M Y, H:i') : '-',
                    ];
                })->toArray();
        }

        return view('kesiswaan.dashboard', compact(
            'taAktif',
            'totalSiswaAktif',
            'totalLaki',
            'totalPerempuan',
            'totalRombel',
            'totalMutasi',
            'mutasiMasuk',
            'mutasiKeluar',
            'totalAlumni',
            'faseList',
            'persenFpd',
            'nisnDuplikat',
            'tanpaNisn',
            'logAktivitas'
        ));
    }

    // =========================================================================
// 2. MENGELOLA DATA SISWA SD (FORMULIR F-PD)
// =========================================================================
public function siswaIndex(Request $request)
{
    $taAktif = $this->getActiveTa();
    $taId    = $taAktif?->id;

    $jkMap = DB::table('jenis_kelamin')->pluck('nama_jenis_kelamin', 'id_jenis_kelamin')->toArray();
    $idLaki = [];
    $idPeremp = [];
    foreach ($jkMap as $id => $label) {
        if (stripos($label, 'laki') !== false || strtoupper(trim($label)) === 'L') {
            $idLaki[] = $id;
        } elseif (stripos($label, 'perempuan') !== false || strtoupper(trim($label)) === 'P') {
            $idPeremp[] = $id;
        }
    }

    $baseAktif     = Siswa::where('status', 'Aktif');
    $totalAktif    = (clone $baseAktif)->count();
    $totalLaki     = !empty($idLaki) ? (clone $baseAktif)->whereIn('id_jenis_kelamin', $idLaki)->count() : 0;
    $totalPeremp   = !empty($idPeremp) ? (clone $baseAktif)->whereIn('id_jenis_kelamin', $idPeremp)->count() : 0;

    $perluNikCount = (clone $baseAktif)->where(function ($q) {
        $q->whereNull('nik')->orWhere('nik', '');
    })->count();

    $totalValidFpd = max(0, $totalAktif - $perluNikCount);

    $siswaCols = Schema::getColumnListing('siswa');
    $totalPip = (clone $baseAktif)->where(function ($q) use ($siswaCols) {
        $hasCond = false;
        if (in_array('layak_pip', $siswaCols, true)) {
            $q->where('layak_pip', true);
            $hasCond = true;
        }
        if (in_array('penerima_kip', $siswaCols, true)) {
            $hasCond ? $q->orWhere('penerima_kip', true) : $q->where('penerima_kip', true);
            $hasCond = true;
        }
        if (!$hasCond) {
            $q->whereRaw('1 = 0');
        }
    })->count();

    $query = Siswa::with(['riwayat_kelas.kelas'])->where('status', 'Aktif');

    if ($search = trim($request->input('q', ''))) {
        $query->where(function ($q) use ($search) {
            $q->where('nama_lengkap', 'like', "%{$search}%")
              ->orWhere('nis', 'like', "%{$search}%")
              ->orWhere('nisn', 'like', "%{$search}%")
              ->orWhere('nik', 'like', "%{$search}%");
        });
    }

    if ($kelasId = $request->input('kelas_id')) {
        $query->whereHas('riwayat_kelas', function ($q) use ($kelasId, $taId) {
            $q->where('kelas_id', $kelasId);
            if ($taId && Schema::hasColumn('riwayat_kelas', 'tahun_ajaran_id')) {
                $q->where(function ($sub) use ($taId) {
                    $sub->where('tahun_ajaran_id', $taId)->orWhereNull('tahun_ajaran_id');
                });
            }
            if (Schema::hasColumn('riwayat_kelas', 'status')) {
                $q->where('status', 'Aktif');
            }
        });
    }

    $statusFpd = $request->input('status_fpd');
    if ($statusFpd === 'lengkap') {
        $query->whereNotNull('nik')->where('nik', '!=', '');
    } elseif ($statusFpd === 'kurang_nik') {
        $query->where(function ($q) {
            $q->whereNull('nik')->orWhere('nik', '');
        });
    } elseif ($statusFpd === 'tanpa_nisn') {
        $query->where(function ($q) {
            $q->whereNull('nisn')->orWhere('nisn', '');
        });
    }

    switch ($request->input('sort', 'nama_asc')) {
        case 'nama_desc':
            $query->orderByDesc('nama_lengkap');
            break;
        case 'nis_asc':
            $query->orderBy('nis');
            break;
        case 'terbaru':
            $query->latest('id');
            break;
        default:
            $query->orderBy('nama_lengkap');
            break;
    }

    $siswaList = $query->paginate(10)->withQueryString();
    $kelasList = Kelas::orderBy('nama_kelas')->get()->filter(
        fn ($k) => $this->isValidNamaRombel((string) ($k->nama_kelas ?? ''))
    )->values();

    return view('kesiswaan.siswa.index', compact(
        'siswaList',
        'kelasList',
        'totalAktif',
        'totalLaki',
        'totalPeremp',
        'totalValidFpd',
        'perluNikCount',
        'totalPip',
        'jkMap',
        'taId'
    ));
}

public function siswaCreate()
{
    $kelasList = Kelas::orderBy('nama_kelas')->get()->filter(
        fn ($k) => $this->isValidNamaRombel((string) ($k->nama_kelas ?? ''))
    )->values();
    $jkList    = DB::table('jenis_kelamin')->get();
    $agamaList = Schema::hasTable('agama') ? DB::table('agama')->get() : collect();

    return view('kesiswaan.siswa.create', compact('kelasList', 'jkList', 'agamaList'));
}

public function siswaStore(Request $request)
{
    $request->validate([
        'nama_lengkap'      => 'required|string|max:150',
        'nis'               => 'required|string|max:20|unique:siswa,nis',
        'nisn'              => 'nullable|string|max:20|unique:siswa,nisn',
        'nik'               => 'nullable|digits:16|unique:siswa,nik',
        'id_jenis_kelamin'  => 'required|exists:jenis_kelamin,id_jenis_kelamin',
        'tempat_lahir'      => 'required|string|max:80',
        'tanggal_lahir'     => 'required|date',
        'kelas_id'          => 'nullable|exists:kelas,id',
        'no_kk'             => 'nullable|digits:16',
        'no_reg_akta_lahir' => 'nullable|string|max:50',
        'no_hp'             => 'nullable|string|max:20',
        'nama_ayah'         => 'nullable|string|max:120',
        'nama_ibu'          => 'nullable|string|max:120',
        'nama_wali'         => 'nullable|string|max:120',
        'alamat'            => 'nullable|string|max:500',
        'sekolah_asal'      => 'nullable|string|max:120',
        'nomor_kip'         => 'nullable|string|max:50',
    ]);

    $data = $this->buildSiswaPayload($request);
    $data['status'] = 'Aktif';

    $siswa = Siswa::create($data);

    if ($request->filled('kelas_id')) {
        $this->syncRiwayatKelasSiswa($siswa->id, (int) $request->kelas_id);
    }

    $this->appendKesiswaanLog(
        "{$request->nama_lengkap} (NISN: " . ($request->nisn ?: 'Proses NISN') . ")",
        'Tambah F-PD',
        'masuk',
        'Pendaftaran peserta didik baru (Formulir F-PD) ke sistem'
    );

    return redirect()->route('kesiswaan.siswa.index')
        ->with('success', "Data peserta didik {$request->nama_lengkap} berhasil disimpan ke Formulir F-PD.");
}

public function siswaShow($id)
{
    $taId       = $this->getActiveTa()?->id;
    $siswa      = Siswa::with('riwayat_kelas.kelas')->findOrFail($id);
    $kelasAktif = $this->resolveKelasSiswa($siswa, $taId);

    $jkMap = DB::table('jenis_kelamin')->pluck('nama_jenis_kelamin', 'id_jenis_kelamin')->toArray();
    $agamaMap = (Schema::hasTable('agama') && Schema::hasColumn('siswa', 'id_agama'))
        ? DB::table('agama')->pluck('nama_agama', 'id_agama')->toArray()
        : [];

    return view('kesiswaan.siswa.show', compact('siswa', 'kelasAktif', 'jkMap', 'agamaMap'));
}

public function siswaEdit($id)
{
    $taId         = $this->getActiveTa()?->id;
    $siswa        = Siswa::with('riwayat_kelas.kelas')->findOrFail($id);
    $kelasAktifId = $this->resolveKelasSiswa($siswa, $taId)?->id;

    $kelasList = Kelas::orderBy('nama_kelas')->get()->filter(
        fn ($k) => $this->isValidNamaRombel((string) ($k->nama_kelas ?? ''))
    )->values();
    $jkList    = DB::table('jenis_kelamin')->get();
    $agamaList = Schema::hasTable('agama') ? DB::table('agama')->get() : collect();

    return view('kesiswaan.siswa.edit', compact('siswa', 'kelasAktifId', 'kelasList', 'jkList', 'agamaList'));
}

public function siswaUpdate(Request $request, $id)
{
    $siswa = Siswa::findOrFail($id);

    $request->validate([
        'nama_lengkap'     => 'required|string|max:150',
        'nis'              => 'required|string|max:20|unique:siswa,nis,' . $siswa->id,
        'nisn'             => 'nullable|string|max:20|unique:siswa,nisn,' . $siswa->id,
        'nik'              => 'nullable|digits:16|unique:siswa,nik,' . $siswa->id,
        'id_jenis_kelamin' => 'required|exists:jenis_kelamin,id_jenis_kelamin',
        'tempat_lahir'     => 'required|string|max:80',
        'tanggal_lahir'    => 'required|date',
        'kelas_id'         => 'nullable|exists:kelas,id',
        'no_kk'            => 'nullable|digits:16',
    ]);

    $data = $this->buildSiswaPayload($request);
    if ($request->filled('status')) {
        $data['status'] = $request->status;
    }

    $siswa->update($data);

    if ($request->filled('kelas_id')) {
        $this->syncRiwayatKelasSiswa($siswa->id, (int) $request->kelas_id);
    }

    $this->appendKesiswaanLog(
        "{$request->nama_lengkap} (NISN: " . ($request->nisn ?: 'Proses NISN') . ")",
        'Update F-PD',
        'update',
        'Pembaruan biodata peserta didik, NIK/NISN, atau data orang tua/wali'
    );

    return redirect()->route('kesiswaan.siswa.index')
        ->with('success', "Formulir F-PD atas nama {$request->nama_lengkap} berhasil diperbarui.");
}

public function siswaDestroy($id)
{
    $siswa = Siswa::findOrFail($id);
    $nama  = $siswa->nama_lengkap;
    $siswa->delete();

    return redirect()->route('kesiswaan.siswa.index')
        ->with('success', "Data peserta didik {$nama} berhasil dihapus.");
}

// =========================================================================
// 3. MENGELOLA DATA KELAS & ROMBONGAN BELAJAR SD (TERINTEGRASI ADMIN & GTK)
// =========================================================================
private function getWaliKelasList()
{
    if (class_exists(Guru::class)) {
        $q = Guru::query();
        if (Schema::hasColumn('guru', 'is_aktif')) {
            $q->where('is_aktif', true);
        }
        return $q->orderBy('nama_lengkap')->get();
    }
    if (Schema::hasTable('guru')) {
        return DB::table('guru')->orderBy('nama_lengkap')->get();
    }
    return collect();
}

private function extractTingkatKelas($kelas): int
{
    if (isset($kelas->tingkat) && is_numeric($kelas->tingkat)) {
        return (int) $kelas->tingkat;
    }
    $nama = trim((string) ($kelas->nama_kelas ?? ''));
    if (!$this->isValidNamaRombel($nama)) {
        return 0;
    }
    if (preg_match('/^(?:kelas|kls|kl[s]?)\s*([1-6])\b/i', $nama, $m)) {
        return (int) $m[1];
    }
    return 0;
}

private function getFaseByTingkat(int $tingkat): array
{
    if (in_array($tingkat, [1, 2], true)) {
        return ['kode' => 'FASE A', 'key' => 'fase_a', 'tema' => 'teal'];
    }
    if (in_array($tingkat, [3, 4], true)) {
        return ['kode' => 'FASE B', 'key' => 'fase_b', 'tema' => 'blue'];
    }
    if (in_array($tingkat, [5, 6], true)) {
        return ['kode' => 'FASE C', 'key' => 'fase_c', 'tema' => 'indigo'];
    }
    return ['kode' => 'UMUM', 'key' => 'semua', 'tema' => 'teal'];
}
private function isValidNamaRombel(string $nama): bool
    {
        $clean = trim(method_exists($this, 'cleanExcelText') ? $this->cleanExcelText($nama) : $nama);
        if ($clean === '' || is_numeric($clean)) {
            return false;
        }
        if (preg_match('/^-?\d+(?:[.,]\d+)?$/', $clean)) {
            return false;
        }
        return true;
    }

public function kelasIndex(Request $request)
{
    $taAktif = $this->getActiveTa();
    $taId    = $taAktif?->id;

    $jkMap = DB::table('jenis_kelamin')->pluck('nama_jenis_kelamin', 'id_jenis_kelamin')->toArray();
    $idLaki = [];
    $idPeremp = [];
    foreach ($jkMap as $id => $label) {
        if (stripos($label, 'laki') !== false || strtoupper(trim($label)) === 'L') {
            $idLaki[] = $id;
        } elseif (stripos($label, 'perempuan') !== false || strtoupper(trim($label)) === 'P') {
            $idPeremp[] = $id;
        }
    }

    $kelasQuery = Kelas::query();
    if (method_exists(Kelas::class, 'wali_kelas')) {
        $kelasQuery->with('wali_kelas');
    } elseif (method_exists(Kelas::class, 'waliKelas')) {
        $kelasQuery->with('waliKelas');
    } elseif (method_exists(Kelas::class, 'guru')) {
        $kelasQuery->with('guru');
    }
    $allKelas = $kelasQuery->orderBy('nama_kelas')->get();

    $guruMap = Schema::hasTable('guru')
        ? DB::table('guru')->pluck('nama_lengkap', 'id')->toArray()
        : [];

    $riwayatQuery = RiwayatKelas::with('siswa');
    if ($taId && Schema::hasColumn('riwayat_kelas', 'tahun_ajaran_id')) {
        $riwayatQuery->where(function ($q) use ($taId) {
            $q->where('tahun_ajaran_id', $taId)->orWhereNull('tahun_ajaran_id');
        });
    }
    if (Schema::hasColumn('riwayat_kelas', 'status')) {
        $riwayatQuery->where('status', 'Aktif');
    }
    $riwayatAktif = $riwayatQuery->get()->filter(fn ($r) => $r->siswa && $r->siswa->status === 'Aktif');

    $rombelItems = $allKelas->map(function ($k) use ($riwayatAktif, $idLaki, $idPeremp, $guruMap) {
        $anggota   = $riwayatAktif->where('kelas_id', $k->id);
        $jmlSiswa  = $anggota->count();
        $jmlLaki   = $anggota->filter(fn ($r) => in_array($r->siswa->id_jenis_kelamin ?? null, $idLaki))->count();
        $jmlPeremp = $anggota->filter(fn ($r) => in_array($r->siswa->id_jenis_kelamin ?? null, $idPeremp))->count();

        $kapasitas = (int) ($k->kapasitas ?? 32);
        if ($kapasitas <= 0) {
            $kapasitas = 32;
        }

        $tingkat  = $this->extractTingkatKelas($k);
        $faseInfo = $this->getFaseByTingkat($tingkat);

        $waliObj  = $k->wali_kelas ?? $k->waliKelas ?? $k->guru ?? null;
        $waliFkId = $k->wali_kelas_id ?? $k->guru_id ?? $k->pegawai_id ?? null;
        $namaWali = $waliObj->nama_lengkap
            ?? ($waliFkId ? ($guruMap[$waliFkId] ?? null) : null)
            ?? $k->nama_wali_kelas
            ?? 'Belum Ditentukan';

        $kodeBadge = preg_replace('/^(?:kelas|kls)\s*/i', '', trim($k->nama_kelas ?? ''));
        $kodeBadge = strtoupper(substr($kodeBadge ?: 'KLS', 0, 4));

        $ruangLabel = $k->ruangan ?? $k->kode_ruang ?? 'Ruang ' . $k->nama_kelas;
        $subLabel   = $tingkat === 6
            ? "{$ruangLabel} • Calon Lulusan " . (date('Y') + 1)
            : "{$ruangLabel} • Kurikulum Merdeka";

        return (object) [
            'id'         => $k->id,
            'nama_kelas' => $k->nama_kelas,
            'kode_badge' => $kodeBadge,
            'tingkat'    => $tingkat,
            'fase_kode'  => $faseInfo['kode'],
            'fase_key'   => $faseInfo['key'],
            'tema'       => $faseInfo['tema'],
            'sub_label'  => $subLabel,
            'nama_wali'  => $namaWali,
            'jml_siswa'  => $jmlSiswa,
            'jml_laki'   => $jmlLaki,
            'jml_peremp' => $jmlPeremp,
            'kapasitas'  => $kapasitas,
            'persen'     => min(100, round(($jmlSiswa / $kapasitas) * 100)),
        ];
    });

    $faseFilter     = $request->input('fase', 'semua');
    $filteredRombel = $faseFilter === 'semua'
        ? $rombelItems
        : $rombelItems->where('fase_key', $faseFilter)->values();

    $primaryRombel   = $filteredRombel->take(6);
    $secondaryRombel = $filteredRombel->slice(6);

    $totalRombel     = $allKelas->count();
    $totalSiswaAktif = Siswa::where('status', 'Aktif')->count();
    $terpetakanIds   = $riwayatAktif->pluck('siswa_id')->unique();
    $totalTerpetakan = $terpetakanIds->count();
    $belumMasukCount = max(0, $totalSiswaAktif - $totalTerpetakan);
    $rataRataSiswa   = $totalRombel > 0 ? (int) round($totalTerpetakan / $totalRombel) : 0;

    $validKelas   = $allKelas->filter(fn ($k) => $this->isValidNamaRombel((string) ($k->nama_kelas ?? '')))->values();
    $firstKls     = $validKelas->first()?->nama_kelas;
    $lastKls      = $validKelas->last()?->nama_kelas;
    $rentangKelas = ($firstKls && $lastKls)
        ? "{$firstKls} – " . preg_replace('/^(?:Kelas|Kls)\s*/i', '', $lastKls)
        : 'Belum ada';

    return view('kesiswaan.kelas.index', compact(
        'totalRombel',
        'rentangKelas',
        'rataRataSiswa',
        'belumMasukCount',
        'totalTerpetakan',
        'totalSiswaAktif',
        'faseFilter',
        'primaryRombel',
        'secondaryRombel'
    ));
}

public function kelasCreate()
{
    $waliList = $this->getWaliKelasList();
    $taAktif  = $this->getActiveTa();

    return view('kesiswaan.kelas.create', compact('waliList', 'taAktif'));
}

public function kelasStore(Request $request)
{
    $request->validate([
        'nama_kelas' => 'required|string|max:60|unique:kelas,nama_kelas',
        'tingkat'    => 'required|integer|min:1|max:6',
        'kapasitas'  => 'nullable|integer|min:1|max:60',
        'ruangan'    => 'nullable|string|max:80',
        'wali_id'    => 'nullable|integer',
    ]);

    $cols    = Schema::getColumnListing('kelas');
    $payload = ['nama_kelas' => $request->nama_kelas];

    if (in_array('tingkat', $cols, true)) {
        $payload['tingkat'] = (int) $request->tingkat;
    }
    if (in_array('kapasitas', $cols, true)) {
        $payload['kapasitas'] = (int) ($request->kapasitas ?: 32);
    }
    if (in_array('ruangan', $cols, true)) {
        $payload['ruangan'] = $request->ruangan;
    } elseif (in_array('kode_ruang', $cols, true)) {
        $payload['kode_ruang'] = $request->ruangan;
    }

    foreach (['wali_kelas_id', 'guru_id', 'pegawai_id'] as $fkCol) {
        if (in_array($fkCol, $cols, true)) {
            $payload[$fkCol] = $request->wali_id ?: null;
        }
    }

    if (in_array('tahun_ajaran_id', $cols, true)) {
        $payload['tahun_ajaran_id'] = $this->getActiveTa()?->id;
    }

    Kelas::create($payload);

    $this->appendKesiswaanLog(
        "Rombel {$request->nama_kelas}",
        'Tambah Rombel',
        'masuk',
        'Penambahan rombongan belajar baru pada modul Kesiswaan'
    );

    return redirect()->route('kesiswaan.kelas.index')
        ->with('success', "Rombongan belajar {$request->nama_kelas} berhasil ditambahkan.");
}

public function kelasShow($id)
{
    $kelas   = Kelas::findOrFail($id);
    $taAktif = $this->getActiveTa();
    $taId    = $taAktif?->id;

    $jkMap = DB::table('jenis_kelamin')->pluck('nama_jenis_kelamin', 'id_jenis_kelamin')->toArray();

    $riwayatQuery = RiwayatKelas::with('siswa')->where('kelas_id', $kelas->id);
    if ($taId && Schema::hasColumn('riwayat_kelas', 'tahun_ajaran_id')) {
        $riwayatQuery->where(function ($q) use ($taId) {
            $q->where('tahun_ajaran_id', $taId)->orWhereNull('tahun_ajaran_id');
        });
    }
    if (Schema::hasColumn('riwayat_kelas', 'status')) {
        $riwayatQuery->where('status', 'Aktif');
    }
    $anggotaList = $riwayatQuery->get()->filter(fn ($r) => $r->siswa !== null);

    $sudahDiKelasIds = $anggotaList->pluck('siswa_id')->all();
    $kandidatSiswa   = Siswa::where('status', 'Aktif')
        ->whereNotIn('id', $sudahDiKelasIds)
        ->orderBy('nama_lengkap')
        ->get();

    return view('kesiswaan.kelas.show', compact('kelas', 'taAktif', 'anggotaList', 'kandidatSiswa', 'jkMap'));
}

public function kelasEdit($id)
{
    $kelas    = Kelas::findOrFail($id);
    $waliList = $this->getWaliKelasList();

    return view('kesiswaan.kelas.edit', compact('kelas', 'waliList'));
}

public function kelasUpdate(Request $request, $id)
{
    $kelas = Kelas::findOrFail($id);

    $request->validate([
        'nama_kelas' => 'required|string|max:60|unique:kelas,nama_kelas,' . $kelas->id,
        'tingkat'    => 'required|integer|min:1|max:6',
        'kapasitas'  => 'nullable|integer|min:1|max:60',
        'ruangan'    => 'nullable|string|max:80',
        'wali_id'    => 'nullable|integer',
    ]);

    $cols    = Schema::getColumnListing('kelas');
    $payload = ['nama_kelas' => $request->nama_kelas];

    if (in_array('tingkat', $cols, true)) {
        $payload['tingkat'] = (int) $request->tingkat;
    }
    if (in_array('kapasitas', $cols, true)) {
        $payload['kapasitas'] = (int) ($request->kapasitas ?: 32);
    }
    if (in_array('ruangan', $cols, true)) {
        $payload['ruangan'] = $request->ruangan;
    } elseif (in_array('kode_ruang', $cols, true)) {
        $payload['kode_ruang'] = $request->ruangan;
    }

    foreach (['wali_kelas_id', 'guru_id', 'pegawai_id'] as $fkCol) {
        if (in_array($fkCol, $cols, true)) {
            $payload[$fkCol] = $request->wali_id ?: null;
        }
    }

    $kelas->update($payload);

    $this->appendKesiswaanLog(
        "Rombel {$request->nama_kelas}",
        'Update Rombel',
        'update',
        'Pembaruan wali kelas, ruangan, atau kapasitas kursi rombel'
    );

    return redirect()->route('kesiswaan.kelas.index')
        ->with('success', "Data rombel {$request->nama_kelas} berhasil diperbarui.");
}

public function kelasDestroy($id)
{
    $kelas = Kelas::findOrFail($id);
    $nama  = $kelas->nama_kelas;

    if (RiwayatKelas::where('kelas_id', $kelas->id)->exists()) {
        return redirect()->route('kesiswaan.kelas.index')
            ->with('error', "Rombel {$nama} tidak dapat dihapus karena masih memiliki anggota siswa.");
    }

    $kelas->delete();

    return redirect()->route('kesiswaan.kelas.index')
        ->with('success', "Rombel {$nama} berhasil dihapus.");
}

public function kelasAnggotaStore(Request $request, $id)
{
    $kelas = Kelas::findOrFail($id);
    $request->validate([
        'siswa_id' => 'required|exists:siswa,id',
    ]);

    $this->syncRiwayatKelasSiswa((int) $request->siswa_id, (int) $kelas->id);

    return redirect()->route('kesiswaan.kelas.show', $kelas->id)
        ->with('success', "Peserta didik berhasil dimasukkan ke rombel {$kelas->nama_kelas}.");
}

public function kelasAnggotaDestroy($id, $riwayatId)
{
    $kelas   = Kelas::findOrFail($id);
    $riwayat = RiwayatKelas::where('kelas_id', $kelas->id)->findOrFail($riwayatId);
    $riwayat->delete();

    return redirect()->route('kesiswaan.kelas.show', $kelas->id)
        ->with('success', "Siswa berhasil dikeluarkan dari rombel {$kelas->nama_kelas}.");
}

// =========================================================================
// 4. MENGELOLA TAHUN AJARAN & SEMESTER SD (TERINTEGRASI ADMIN & KEPEGAWAIAN)
// =========================================================================
private function getTaPengaturanStore(): array
{
    $default = [
        'kunci_arsip_otomatis' => true,
        'sinkron_kepegawaian'  => true,
        'sinkron_admin'        => true,
        'catatan_kalender'     => 'Kalender Akademik SD Kurikulum Merdeka (Fase A, B, C)',
    ];

    $path = storage_path('app/kesiswaan_ta_pengaturan.json');
    if (File::exists($path)) {
        $decoded = json_decode(File::get($path), true);
        if (is_array($decoded)) {
            $default = array_merge($default, $decoded);
        }
    }

    $adminSemPath = storage_path('app/semester_config.json');
    if (File::exists($adminSemPath)) {
        $adminSem = json_decode(File::get($adminSemPath), true);
        if (is_array($adminSem) && !empty($adminSem['catatan_semester'])) {
            $default['catatan_kalender'] = $adminSem['catatan_semester'];
        }
    }

    return $default;
}

private function saveTaPengaturanStore(array $data): void
{
    $dir = storage_path('app');
    if (!File::exists($dir)) {
        File::makeDirectory($dir, 0755, true);
    }
    File::put(storage_path('app/kesiswaan_ta_pengaturan.json'), json_encode($data, JSON_PRETTY_PRINT));

    $adminSemPath = storage_path('app/semester_config.json');
    if (File::exists($adminSemPath)) {
        $adminSem = json_decode(File::get($adminSemPath), true);
        if (is_array($adminSem)) {
            $adminSem['catatan_semester'] = $data['catatan_kalender'] ?? ($adminSem['catatan_semester'] ?? '');
            File::put($adminSemPath, json_encode($adminSem, JSON_PRETTY_PRINT));
        }
    }
}

private function formatRentangTa($ta): string
{
    $mulaiCol   = $ta->tanggal_mulai ?? $ta->tgl_mulai ?? null;
    $selesaiCol = $ta->tanggal_selesai ?? $ta->tgl_selesai ?? null;

    if ($mulaiCol && $selesaiCol) {
        try {
            $m = Carbon::parse($mulaiCol)->translatedFormat('d M Y');
            $s = Carbon::parse($selesaiCol)->translatedFormat('d M Y');
            return "{$m} – {$s}";
        } catch (\Throwable $e) {
            // fallback
        }
    }

    $tahunStr = trim((string) ($ta->tahun ?? '2026/2027'));
    $parts    = explode('/', $tahunStr);
    $thAwal   = is_numeric($parts[0] ?? null) ? (int) $parts[0] : (int) date('Y');
    $thAkhir  = is_numeric($parts[1] ?? null) ? (int) $parts[1] : ($thAwal + 1);
    $sem      = strtolower(trim((string) ($ta->semester ?? 'ganjil')));

    if (str_contains($sem, 'genap') || $sem === '2') {
        return "Januari – Juni {$thAkhir}";
    }
    return "Juli – Desember {$thAwal}";
}

public function tahunAjaranIndex(Request $request)
{
    $taCols  = Schema::getColumnListing('tahun_ajaran');
    $taAktif = $this->getActiveTa();

    $settingsPath  = storage_path('app/sistem_settings.json');
    $sysSettings   = File::exists($settingsPath) ? (json_decode(File::get($settingsPath), true) ?? []) : [];
    $kepalaSekolah = !empty($sysSettings['kepala_sekolah']) ? $sysSettings['kepala_sekolah'] : 'Rani Noviawati';

    $agendaPath = storage_path('app/agenda_kalender.json');
    $agendaList = File::exists($agendaPath) ? (json_decode(File::get($agendaPath), true) ?? []) : [];

    $jmlRombelAktif = Kelas::when(
        $taAktif && Schema::hasColumn('kelas', 'tahun_ajaran_id'),
        fn ($q) => $q->where('tahun_ajaran_id', $taAktif->id)
    )->count();

    if ($jmlRombelAktif === 0) {
        $jmlRombelAktif = Kelas::count();
    }

    $jmlSiswaAktif = Siswa::where('status', 'Aktif')->count();

    $jmlGtkAktif = 0;
    if (class_exists(Guru::class)) {
        $jmlGtkAktif = Schema::hasColumn('guru', 'is_aktif')
            ? Guru::where('is_aktif', true)->count()
            : Guru::count();
    } elseif (Schema::hasTable('guru')) {
        $jmlGtkAktif = DB::table('guru')->count();
    }

    $bannerPeriode = $taAktif
        ? $this->formatRentangTa($taAktif)
        : 'Juli – Desember ' . date('Y');

    $query = TahunAjaran::query();
    if ($search = trim((string) $request->input('q', ''))) {
        $query->where(function ($q) use ($search) {
            $q->where('tahun', 'like', "%{$search}%")
              ->orWhere('semester', 'like', "%{$search}%");
        });
    }

    $paginated = $query->orderByDesc('id')->paginate(10)->withQueryString();

    $totalRombelAll = Kelas::count();
    $totalSiswaAll  = Siswa::where('status', 'Aktif')->count();
    $riwayatAll     = RiwayatKelas::all();

    $paginated->getCollection()->transform(function ($ta) use ($taCols, $taAktif, $totalRombelAll, $totalSiswaAll, $riwayatAll) {
        $isAktifCol = in_array('is_aktif', $taCols, true)
            ? (bool) $ta->is_aktif
            : ($taAktif && (int) $taAktif->id === (int) $ta->id);

        $statusRaw = in_array('status', $taCols, true) ? strtolower(trim((string) $ta->status)) : '';

        if ($isAktifCol || $statusRaw === 'aktif') {
            $statusKey = 'aktif';
        } elseif (in_array($statusRaw, ['terjadwal', 'draft', 'rencana', 'upcoming'], true) || ($taAktif && (int) $ta->id > (int) $taAktif->id)) {
            $statusKey = 'terjadwal';
        } else {
            $statusKey = 'arsip';
        }

        $jmlRw = $riwayatAll->where('tahun_ajaran_id', $ta->id)->count();
        $jmlSw = $jmlRw > 0
            ? $riwayatAll->where('tahun_ajaran_id', $ta->id)->pluck('siswa_id')->unique()->count()
            : (int) ($ta->jumlah_siswa ?: ($statusKey === 'aktif' ? $totalSiswaAll : 0));
        $jmlRb = Schema::hasColumn('kelas', 'tahun_ajaran_id')
            ? (Kelas::where('tahun_ajaran_id', $ta->id)->count() ?: (int) ($ta->jumlah_rombel ?: ($statusKey === 'aktif' ? $totalRombelAll : 0)))
            : (int) ($ta->jumlah_rombel ?: ($statusKey === 'aktif' ? $totalRombelAll : 0));

        $semText  = trim((string) ($ta->semester ?? 'Ganjil'));
        $semLower = strtolower($semText);
        if (str_contains($semLower, 'genap') || $semLower === '2') {
            $semDisplay = 'Genap (2)';
            $subTahun   = 'Semester Genap';
        } else {
            $semDisplay = 'Ganjil (1)';
            $subTahun   = 'Semester Ganjil';
        }

        return (object) [
            'id'           => $ta->id,
            'tahun'        => $ta->tahun,
            'sub_tahun'    => $subTahun,
            'semester'     => $semDisplay,
            'rentang'      => $this->formatRentangTa($ta),
            'data_terkait' => "{$jmlRb} Rombel • {$jmlSw} Siswa",
            'status_key'   => $statusKey,
        ];
    });

    $tahunList = $paginated;

    return view('kesiswaan.tahun_ajaran.index', compact(
        'taAktif',
        'bannerPeriode',
        'tahunList',
        'jmlRombelAktif',
        'jmlSiswaAktif',
        'jmlGtkAktif',
        'kepalaSekolah',
        'agendaList'
    ));
}

public function tahunAjaranCreate()
{
    return view('kesiswaan.tahun_ajaran.create');
}

public function tahunAjaranStore(Request $request)
{
    $request->validate([
        'tahun'           => 'required|string|max:30',
        'semester'        => 'required|string|max:30',
        'tanggal_mulai'   => 'nullable|date',
        'tanggal_selesai' => 'nullable|date',
    ]);

    $cols    = Schema::getColumnListing('tahun_ajaran');
    $aktif   = $request->boolean('is_aktif');
    $payload = [
        'tahun'    => trim((string) $request->tahun),
        'semester' => trim((string) $request->semester),
    ];

    if ($request->filled('tanggal_mulai')) {
        if (in_array('tanggal_mulai', $cols, true)) {
            $payload['tanggal_mulai'] = $request->tanggal_mulai;
        } elseif (in_array('tgl_mulai', $cols, true)) {
            $payload['tgl_mulai'] = $request->tanggal_mulai;
        }
    }

    if ($request->filled('tanggal_selesai')) {
        if (in_array('tanggal_selesai', $cols, true)) {
            $payload['tanggal_selesai'] = $request->tanggal_selesai;
        } elseif (in_array('tgl_selesai', $cols, true)) {
            $payload['tgl_selesai'] = $request->tanggal_selesai;
        }
    }

    if (in_array('jumlah_siswa', $cols, true)) {
        $payload['jumlah_siswa'] = $aktif ? Siswa::where('status', 'Aktif')->count() : 0;
    }
    if (in_array('jumlah_rombel', $cols, true)) {
        $payload['jumlah_rombel'] = $aktif ? Kelas::count() : 0;
    }

    if (in_array('is_aktif', $cols, true)) {
        $payload['is_aktif'] = $aktif;
    }
    if (in_array('status', $cols, true)) {
        $payload['status'] = $aktif ? 'Aktif' : 'Terjadwal';
    }

    if ($aktif) {
        $reset = [];
        if (in_array('is_aktif', $cols, true)) {
            $reset['is_aktif'] = false;
        }
        if (in_array('status', $cols, true)) {
            $reset['status'] = 'Selesai';
        }
        if (!empty($reset)) {
            TahunAjaran::query()->update($reset);
        }
    }

    TahunAjaran::create($payload);

    $this->appendKesiswaanLog(
        "TA {$payload['tahun']} — Semester {$payload['semester']}",
        'Tahun Ajaran',
        $aktif ? 'masuk' : 'update',
        $aktif ? 'Tahun ajaran baru dibuat & langsung diaktifkan' : 'Tahun ajaran baru dijadwalkan'
    );

    return redirect()->route('kesiswaan.tahun_ajaran.index')
        ->with('success', "Tahun ajaran {$payload['tahun']} ({$payload['semester']}) berhasil disimpan.");
}

public function tahunAjaranPengaturan()
{
    $taAktif    = $this->getActiveTa();
    $pengaturan = $this->getTaPengaturanStore();

    return view('kesiswaan.tahun_ajaran.pengaturan', compact('taAktif', 'pengaturan'));
}

public function tahunAjaranPengaturanUpdate(Request $request)
{
    $pengaturan = [
        'kunci_arsip_otomatis' => $request->boolean('kunci_arsip_otomatis'),
        'sinkron_kepegawaian'  => $request->boolean('sinkron_kepegawaian'),
        'sinkron_admin'        => $request->boolean('sinkron_admin'),
        'catatan_kalender'     => trim((string) $request->input('catatan_kalender', '')),
    ];

    $this->saveTaPengaturanStore($pengaturan);

    return redirect()->route('kesiswaan.tahun_ajaran.index')
        ->with('success', 'Pengaturan semester & sinkronisasi modul berhasil disimpan.');
}

public function tahunAjaranEdit($id)
{
    $ta = TahunAjaran::findOrFail($id);
    return view('kesiswaan.tahun_ajaran.edit', compact('ta'));
}

public function tahunAjaranUpdate(Request $request, $id)
{
    $ta = TahunAjaran::findOrFail($id);
    $request->validate([
        'tahun'           => 'required|string|max:30',
        'semester'        => 'required|string|max:30',
        'tanggal_mulai'   => 'nullable|date',
        'tanggal_selesai' => 'nullable|date',
    ]);

    $cols    = Schema::getColumnListing('tahun_ajaran');
    $payload = [
        'tahun'    => trim((string) $request->tahun),
        'semester' => trim((string) $request->semester),
    ];

    if ($request->filled('tanggal_mulai')) {
        if (in_array('tanggal_mulai', $cols, true)) {
            $payload['tanggal_mulai'] = $request->tanggal_mulai;
        } elseif (in_array('tgl_mulai', $cols, true)) {
            $payload['tgl_mulai'] = $request->tanggal_mulai;
        }
    }

    if ($request->filled('tanggal_selesai')) {
        if (in_array('tanggal_selesai', $cols, true)) {
            $payload['tanggal_selesai'] = $request->tanggal_selesai;
        } elseif (in_array('tgl_selesai', $cols, true)) {
            $payload['tgl_selesai'] = $request->tanggal_selesai;
        }
    }

    $ta->update($payload);

    return redirect()->route('kesiswaan.tahun_ajaran.index')
        ->with('success', "Data TA {$ta->tahun} ({$ta->semester}) berhasil diperbarui.");
}

public function tahunAjaranAktifkan($id)
{
    $ta   = TahunAjaran::findOrFail($id);
    $cols = Schema::getColumnListing('tahun_ajaran');

    $reset = [];
    if (in_array('is_aktif', $cols, true)) {
        $reset['is_aktif'] = false;
    }
    if (in_array('status', $cols, true)) {
        $reset['status'] = 'Selesai';
    }
    if (!empty($reset)) {
        TahunAjaran::query()->update($reset);
    }

    $aktifPayload = [];
    if (in_array('is_aktif', $cols, true)) {
        $aktifPayload['is_aktif'] = true;
    }
    if (in_array('status', $cols, true)) {
        $aktifPayload['status'] = 'Aktif';
    }
    if (!empty($aktifPayload)) {
        $ta->update($aktifPayload);
    }

    $this->appendKesiswaanLog(
        "TA {$ta->tahun} — Semester {$ta->semester}",
        'Aktivasi TA',
        'masuk',
        'Ditetapkan sebagai Tahun Ajaran & Semester aktif'
    );

    return redirect()->route('kesiswaan.tahun_ajaran.index')
        ->with('success', "Tahun ajaran {$ta->tahun} ({$ta->semester}) kini aktif.");
}

public function tahunAjaranArsip($id)
{
    $ta = TahunAjaran::findOrFail($id);

    $query = RiwayatKelas::with(['siswa', 'kelas']);
    if (Schema::hasColumn('riwayat_kelas', 'tahun_ajaran_id')) {
        $query->where('tahun_ajaran_id', $ta->id);
    }

    $riwayat = $query->orderByDesc('id')->paginate(15)->withQueryString();

    return view('kesiswaan.tahun_ajaran.arsip', compact('ta', 'riwayat'));
}

// =========================================================================
// 5. KENAIKAN KELAS (SD KELAS 1–5 -> TINGKAT BERIKUTNYA)
// =========================================================================
public function kenaikanKelasIndex(Request $request)
{
    $taAsal   = $this->getActiveTa();
    $taAsalId = $taAsal?->id;

    $taTujuan = null;
    if ($taAsal) {
        $taTujuan = TahunAjaran::where('id', '>', $taAsal->id)->orderBy('id')->first();
    }
    if (!$taTujuan) {
        $parts   = explode('/', (string) ($taAsal->tahun ?? date('Y') . '/' . (date('Y') + 1)));
        $thAwal  = is_numeric($parts[0] ?? null) ? ((int) $parts[0] + 1) : ((int) date('Y') + 1);
        $thAkhir = $thAwal + 1;
        $taTujuan = (object) [
            'id'    => '',
            'tahun' => "{$thAwal}/{$thAkhir}",
        ];
    }

    $allKelas = Kelas::orderBy('nama_kelas')->get();

    $kelasAsalList = $allKelas->filter(function ($k) {
        $t = $this->extractTingkatKelas($k);
        return $t >= 1 && $t <= 5;
    })->values();

    if ($kelasAsalList->isEmpty()) {
        $kelasAsalList = $allKelas;
    }

    $selectedAsalId = $request->filled('kelas_asal_id')
        ? (int) $request->input('kelas_asal_id')
        : (int) ($kelasAsalList->first()?->id ?? 0);

    $kelasAsal      = $kelasAsalList->firstWhere('id', $selectedAsalId) ?? $kelasAsalList->first();
    $selectedAsalId = (int) ($kelasAsal?->id ?? 0);

    $tingkatAsal   = $kelasAsal ? $this->extractTingkatKelas($kelasAsal) : 1;
    $tingkatTujuan = $tingkatAsal > 0 ? min(6, $tingkatAsal + 1) : 2;
    $faseTujuan    = $this->getFaseByTingkat($tingkatTujuan);

    $kelasTujuanList = $allKelas->filter(function ($k) use ($tingkatTujuan) {
        return $this->extractTingkatKelas($k) === $tingkatTujuan;
    })->values();

    if ($kelasTujuanList->isEmpty()) {
        $kelasTujuanList = $allKelas->where('id', '!=', $selectedAsalId)->values();
    }

    $suffixAsal = $kelasAsal
        ? trim((string) preg_replace('/^(?:kelas\s*)?[1-6]\s*/i', '', (string) $kelasAsal->nama_kelas))
        : '';
    $defaultTujuan = $suffixAsal !== ''
        ? $kelasTujuanList->first(fn ($k) => str_ends_with(strtolower(trim((string) $k->nama_kelas)), strtolower($suffixAsal)))
        : null;
    $defaultTujuan ??= $kelasTujuanList->first();
    $selectedTujuanId = (int) ($defaultTujuan?->id ?? 0);

    $riwayatQuery = RiwayatKelas::with('siswa');
    if ($taAsalId && Schema::hasColumn('riwayat_kelas', 'tahun_ajaran_id')) {
        $riwayatQuery->where(function ($q) use ($taAsalId) {
            $q->where('tahun_ajaran_id', $taAsalId)->orWhereNull('tahun_ajaran_id');
        });
    }
    if (Schema::hasColumn('riwayat_kelas', 'status')) {
        $riwayatQuery->where('status', 'Aktif');
    }
    $riwayatAktif  = $riwayatQuery->get()->filter(fn ($r) => $r->siswa && $r->siswa->status === 'Aktif');
    $countPerKelas = $riwayatAktif->groupBy('kelas_id')->map->count()->toArray();

    $siswaRombel = collect();
    if ($selectedAsalId > 0) {
        $siswaIds    = $riwayatAktif->where('kelas_id', $selectedAsalId)->pluck('siswa_id')->unique()->all();
        $siswaRombel = Siswa::whereIn('id', $siswaIds)
            ->where('status', 'Aktif')
            ->orderBy('nama_lengkap')
            ->get();
    }

    $jkMap = DB::table('jenis_kelamin')->pluck('nama_jenis_kelamin', 'id_jenis_kelamin')->toArray();

    $namaWaliAsal = 'Belum Ditentukan';
    if ($kelasAsal) {
        $guruMap  = Schema::hasTable('guru') ? DB::table('guru')->pluck('nama_lengkap', 'id')->toArray() : [];
        $waliFkId = $kelasAsal->wali_kelas_id ?? $kelasAsal->guru_id ?? $kelasAsal->pegawai_id ?? null;
        $namaWaliAsal = ($waliFkId ? ($guruMap[$waliFkId] ?? null) : null)
            ?? ($kelasAsal->nama_wali_kelas ?? 'Belum Ditentukan');
    }

    return view('kesiswaan.kenaikan_kelas.index', compact(
        'taAsal',
        'taTujuan',
        'kelasAsal',
        'kelasAsalList',
        'kelasTujuanList',
        'selectedAsalId',
        'selectedTujuanId',
        'countPerKelas',
        'faseTujuan',
        'siswaRombel',
        'jkMap',
        'namaWaliAsal'
    ));
}

public function kenaikanKelasProses(Request $request)
{
    $request->validate([
        'kelas_asal_id'    => 'required|exists:kelas,id',
        'kelas_tujuan_id'  => 'required|exists:kelas,id',
        'ta_tujuan_id'     => 'nullable',
        'siswa_ids'        => 'required|array|min:1',
        'siswa_ids.*'      => 'exists:siswa,id',
        'naik_ids'         => 'nullable|array',
        'naik_ids.*'       => 'exists:siswa,id',
        'tujuan_per_siswa' => 'nullable|array',
        'catatan_tinggal'  => 'nullable|array',
    ]);

    $kelasAsalId     = (int) $request->input('kelas_asal_id');
    $defaultTujuanId = (int) $request->input('kelas_tujuan_id');

    $taAktif    = $this->getActiveTa();
    $taTujuanId = $request->filled('ta_tujuan_id')
        ? (int) $request->input('ta_tujuan_id')
        : TahunAjaran::where('id', '>', $taAktif?->id ?? 0)->orderBy('id')->value('id') ?? $taAktif?->id;

    $naikIds        = array_map('intval', $request->input('naik_ids', []));
    $tujuanPerSiswa = $request->input('tujuan_per_siswa', []);

    $naikCount    = 0;
    $tinggalCount = 0;

    DB::transaction(function () use (
        $request,
        $kelasAsalId,
        $defaultTujuanId,
        $taTujuanId,
        $naikIds,
        $tujuanPerSiswa,
        &$naikCount,
        &$tinggalCount
    ) {
        $cols = Schema::hasTable('riwayat_kelas') ? Schema::getColumnListing('riwayat_kelas') : [];

        foreach ($request->siswa_ids as $sidRaw) {
            $sid   = (int) $sidRaw;
            $siswa = Siswa::find($sid);
            if (!$siswa) {
                continue;
            }

            $isNaik        = in_array($sid, $naikIds, true);
            $targetKelasId = $isNaik
                ? (int) ($tujuanPerSiswa[$sid] ?? $defaultTujuanId)
                : $kelasAsalId;

            if ($taTujuanId && in_array('tahun_ajaran_id', $cols, true)) {
                $existing = RiwayatKelas::where('siswa_id', $sid)
                    ->where('tahun_ajaran_id', $taTujuanId)
                    ->first();

                if ($existing) {
                    $upd = ['kelas_id' => $targetKelasId];
                    if (in_array('status', $cols, true)) {
                        $upd['status'] = 'Aktif';
                    }
                    $existing->update($upd);
                } else {
                    if (in_array('status', $cols, true)) {
                        RiwayatKelas::where('siswa_id', $sid)->update(['status' => 'Arsip']);
                    }

                    $create = [
                        'siswa_id'        => $sid,
                        'kelas_id'        => $targetKelasId,
                        'tahun_ajaran_id' => $taTujuanId,
                    ];
                    if (in_array('status', $cols, true)) {
                        $create['status'] = 'Aktif';
                    }
                    RiwayatKelas::create($create);
                }
            } else {
                $this->syncRiwayatKelasSiswa($sid, $targetKelasId);
            }

            if ($isNaik) {
                $naikCount++;
            } else {
                $tinggalCount++;
            }
        }
    });

    $kelasAsalObj = Kelas::find($kelasAsalId);
    $this->appendKesiswaanLog(
        'Kenaikan Kelas ' . ($kelasAsalObj?->nama_kelas ?? ''),
        'Kenaikan Kelas',
        'masuk',
        "{$naikCount} siswa naik kelas, {$tinggalCount} siswa tinggal kelas"
    );

    return redirect()->route('kesiswaan.kenaikan_kelas.index', ['kelas_asal_id' => $kelasAsalId])
        ->with('success', "Proses kenaikan kelas selesai: {$naikCount} siswa naik kelas ke tingkat berikutnya dan {$tinggalCount} siswa tinggal kelas.");
}

// =========================================================================
// 6. MUTASI SISWA (SESUAI INDEX, CREATE, SHOW, SURAT)
// =========================================================================
private function getMutasiRecords(): array
{
    $path = storage_path('app/kesiswaan_mutasi.json');
    if (File::exists($path)) {
        $decoded = json_decode(File::get($path), true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return [];
}

private function saveMutasiRecords(array $records): void
{
    $dir = storage_path('app');
    if (!File::exists($dir)) {
        File::makeDirectory($dir, 0755, true);
    }
    File::put(storage_path('app/kesiswaan_mutasi.json'), json_encode(array_values($records), JSON_PRETTY_PRINT));
}

private function resolveMutasiBadgeClass(string $jenis): string
{
    return match ($jenis) {
        'Mutasi Masuk', 'Masuk' => 'masuk',
        'Lulus (Tamat)'         => 'lulus',
        'Keluar (Pindah)', 'Pindah' => 'pindah',
        default                 => 'keluar',
    };
}

private function normalizeJenisMutasiFromDb(string $jenisMutasi): string
{
    return match (trim($jenisMutasi)) {
        'Masuk'     => 'Mutasi Masuk',
        'Pindah'    => 'Keluar (Pindah)',
        'Keluar'    => 'Dikeluarkan',
        'Meninggal' => 'Meninggal',
        default     => $jenisMutasi !== '' ? $jenisMutasi : 'Keluar (Pindah)',
    };
}

private function buildAutoMutasiRecords(): Collection
{
    $taAktif  = $this->getActiveTa();
    $taId     = $taAktif?->id;
    $semLabel = 'Smt ' . ($taAktif->semester ?? 'Ganjil');
    $jkMap    = DB::table('jenis_kelamin')->pluck('nama_jenis_kelamin', 'id_jenis_kelamin')->toArray();

    // 1. Ambil data utama dari tabel `mutasi` (join ke `siswa` dan `tahun_ajaran`)
    $mutasiRows = DB::table('mutasi')
        ->leftJoin('siswa', 'mutasi.siswa_id', '=', 'siswa.id')
        ->leftJoin('tahun_ajaran', 'mutasi.tahun_ajaran_id', '=', 'tahun_ajaran.id')
        ->select(
            'mutasi.*',
            'siswa.nama_lengkap as siswa_nama',
            'siswa.nisn as siswa_nisn',
            'siswa.id_jenis_kelamin as siswa_jk',
            'siswa.nama_ayah',
            'siswa.nama_ibu',
            'siswa.nama_wali',
            'tahun_ajaran.tahun as ta_tahun',
            'tahun_ajaran.semester as ta_semester'
        )
        ->orderByDesc('mutasi.tanggal_mutasi')
        ->orderByDesc('mutasi.id')
        ->get();

    $siswaIdsFromMutasi = $mutasiRows->pluck('siswa_id')->filter()->map(fn ($id) => (int) $id)->all();
    $siswaModels        = !empty($siswaIdsFromMutasi)
        ? Siswa::with('riwayat_kelas.kelas')->whereIn('id', $siswaIdsFromMutasi)->get()->keyBy('id')
        : collect();

    $dariTabelMutasi = $mutasiRows->map(function ($row) use ($siswaModels, $taId, $semLabel, $jkMap) {
        $siswaModel = $siswaModels->get((int) $row->siswa_id);
        $kls        = $siswaModel ? $this->resolveKelasSiswa($siswaModel, $row->tahun_ajaran_id ?: $taId) : null;

        $jenisLabel = $this->normalizeJenisMutasiFromDb((string) $row->jenis_mutasi);
        $isMasuk    = trim((string) $row->jenis_mutasi) === 'Masuk';

        $namaSiswa = $row->siswa_nama ?: ($siswaModel->nama_lengkap ?? 'Peserta Didik');
        $nisnSiswa = $row->siswa_nisn ?: ($siswaModel->nisn ?? '-');
        $jkId      = $row->siswa_jk ?? ($siswaModel->id_jenis_kelamin ?? null);
        $jkStr     = $jkMap[$jkId] ?? 'Peserta Didik';

        $wali = $row->nama_wali
            ?: ($row->nama_ayah
            ?: ($row->nama_ibu
            ?: ($siswaModel?->nama_ayah ?: ($siswaModel?->nama_ibu ?: ($siswaModel?->nama_wali ?: '-')))));

        $tglObj = $row->tanggal_mutasi ? Carbon::parse($row->tanggal_mutasi) : now();

        if ($isMasuk) {
            $judul = !empty($row->sekolah_asal)
                ? 'Pindahan dari ' . $row->sekolah_asal
                : "{$jenisLabel} • {$namaSiswa}";
            $subKet = !empty($row->keterangan)
                ? $row->keterangan
                : 'Ditempatkan ke ' . ($kls?->nama_kelas ?? 'Rombel');
            $rombelLabel = $kls?->nama_kelas ?? 'Belum Plotting';
        } else {
            $judul = !empty($row->sekolah_tujuan)
                ? "{$jenisLabel} ke {$row->sekolah_tujuan}"
                : "{$jenisLabel} • {$namaSiswa}";
            $subKet = !empty($row->keterangan)
                ? $row->keterangan
                : ('Jenis: ' . $row->jenis_mutasi);
            $rombelLabel = 'Eks ' . ($kls?->nama_kelas ?? 'Rombel');
        }

        $noSurat = trim((string) ($row->nomor_surat ?? ''));
        if ($noSurat === '') {
            $prefix  = $isMasuk ? 'MSK' : 'MTS';
            $noSurat = "421.2/{$prefix}-" . str_pad((string) $row->id, 3, '0', STR_PAD_LEFT) . '/' . $tglObj->year;
        }

        $rowSemLabel = !empty($row->ta_semester)
            ? 'Smt ' . $row->ta_semester
            : $semLabel;

        return [
            'id'              => 'mutasi-db-' . $row->id,
            'siswa_id'        => $row->siswa_id,
            'kelas_id'        => $kls?->id,
            'nama_lengkap'    => $namaSiswa,
            'jk_wali'         => "{$jkStr} • Wali: {$wali}",
            'nisn'            => $nisnSiswa ?: '-',
            'nama_kelas'      => $kls?->nama_kelas ?? ($isMasuk ? 'Belum Plotting' : 'Eks Rombel'),
            'rombel_label'    => $rombelLabel,
            'jenis'           => $jenisLabel,
            'badge_class'     => $this->resolveMutasiBadgeClass($jenisLabel),
            'judul_aktivitas' => $judul,
            'sub_keterangan'  => $subKet,
            'nomor_surat'     => $noSurat,
            'tanggal'         => $tglObj->format('Y-m-d'),
            'semester_label'  => $rowSemLabel,
            'aksi_label'      => 'Detail • Surat',
        ];
    });

    // 2. Fallback siswa berstatus Pindah / Keluar / Drop Out / Non-Aktif yang belum tercatat di tabel `mutasi`
    $keluarCol = Siswa::with('riwayat_kelas.kelas')
        ->whereIn('status', ['Pindah', 'Keluar', 'Drop Out', 'Non-Aktif'])
        ->when(!empty($siswaIdsFromMutasi), fn ($q) => $q->whereNotIn('id', $siswaIdsFromMutasi))
        ->latest('updated_at')
        ->get()
        ->map(function ($s) use ($taId, $semLabel, $jkMap) {
            $kls    = $this->resolveKelasSiswa($s, $taId);
            $tglObj = $s->updated_at ? Carbon::parse($s->updated_at) : now();
            $jenis  = $s->status === 'Keluar' ? 'Dikeluarkan' : 'Keluar (Pindah)';
            $wali   = $s->nama_ayah ?: ($s->nama_ibu ?: ($s->nama_wali ?: '-'));
            $jkStr  = $jkMap[$s->id_jenis_kelamin] ?? 'Peserta Didik';

            return [
                'id'              => 'db-out-' . $s->id,
                'siswa_id'        => $s->id,
                'kelas_id'        => $kls?->id,
                'nama_lengkap'    => $s->nama_lengkap,
                'jk_wali'         => "{$jkStr} • Wali: {$wali}",
                'nisn'            => $s->nisn ?: '-',
                'nama_kelas'      => $kls?->nama_kelas ?? 'Eks Rombel',
                'rombel_label'    => 'Eks ' . ($kls?->nama_kelas ?? 'Rombel'),
                'jenis'           => $jenis,
                'badge_class'     => $this->resolveMutasiBadgeClass($jenis),
                'judul_aktivitas' => "{$jenis} • {$s->nama_lengkap}",
                'sub_keterangan'  => 'Status tercatat: ' . $s->status,
                'nomor_surat'     => '421.2/MTS-' . str_pad((string) $s->id, 3, '0', STR_PAD_LEFT) . '/' . $tglObj->year,
                'tanggal'         => $tglObj->format('Y-m-d'),
                'semester_label'  => $semLabel,
                'aksi_label'      => 'Detail • Surat',
            ];
        });

    // 3. Fallback siswa aktif dengan sekolah_asal yang belum tercatat di tabel `mutasi`
    $masukCol = Siswa::with('riwayat_kelas.kelas')
        ->where('status', 'Aktif')
        ->whereNotNull('sekolah_asal')
        ->where('sekolah_asal', '!=', '')
        ->when(!empty($siswaIdsFromMutasi), fn ($q) => $q->whereNotIn('id', $siswaIdsFromMutasi))
        ->latest('created_at')
        ->get()
        ->map(function ($s) use ($taId, $semLabel, $jkMap) {
            $kls    = $this->resolveKelasSiswa($s, $taId);
            $tglObj = $s->created_at ? Carbon::parse($s->created_at) : now();
            $wali   = $s->nama_ayah ?: ($s->nama_ibu ?: ($s->nama_wali ?: '-'));
            $jkStr  = $jkMap[$s->id_jenis_kelamin] ?? 'Peserta Didik';

            return [
                'id'              => 'db-in-' . $s->id,
                'siswa_id'        => $s->id,
                'kelas_id'        => $kls?->id,
                'nama_lengkap'    => $s->nama_lengkap,
                'jk_wali'         => "{$jkStr} • Wali: {$wali}",
                'nisn'            => $s->nisn ?: '-',
                'nama_kelas'      => $kls?->nama_kelas ?? 'Belum Plotting',
                'rombel_label'    => $kls?->nama_kelas ?? 'Belum Plotting',
                'jenis'           => 'Mutasi Masuk',
                'badge_class'     => 'masuk',
                'judul_aktivitas' => 'Pindahan dari ' . $s->sekolah_asal,
                'sub_keterangan'  => 'Ditempatkan ke ' . ($kls?->nama_kelas ?? 'Rombel'),
                'nomor_surat'     => '421.2/MSK-' . str_pad((string) $s->id, 3, '0', STR_PAD_LEFT) . '/' . $tglObj->year,
                'tanggal'         => $tglObj->format('Y-m-d'),
                'semester_label'  => $semLabel,
                'aksi_label'      => 'Detail • Surat',
            ];
        });

    return $dariTabelMutasi->concat($keluarCol)->concat($masukCol)->values();
}

private function getCombinedMutasiCollection(): Collection
{
    $manual = collect($this->getMutasiRecords());
    $auto   = $this->buildAutoMutasiRecords();

    return $manual->concat($auto)->unique(function ($item) {
        $sid  = $item['siswa_id'] ?? '';
        $nama = strtolower(trim((string) ($item['nama_lengkap'] ?? '')));
        $jns  = strtolower(trim((string) ($item['jenis'] ?? '')));
        $tgl  = (string) ($item['tanggal'] ?? '');

        return ($sid !== '' && $sid !== null)
            ? "sid:{$sid}|{$jns}|{$tgl}"
            : "nama:{$nama}|{$jns}|{$tgl}";
    })->values();
}

public function mutasiIndex(Request $request)
{
    $taAktif = $this->getActiveTa();
    $all     = $this->getCombinedMutasiCollection();

    $totalMutasiMasuk  = $all->where('jenis', 'Mutasi Masuk')->count();
    $totalMutasiKeluar = $all->where('jenis', '!=', 'Mutasi Masuk')->count();
    $totalAktivitas    = $all->count();

    $search  = trim((string) $request->input('q', ''));
    $jenis   = (string) $request->input('jenis', '');
    $kelasId = $request->input('kelas_id');
    $sort    = (string) $request->input('sort', 'terbaru');

    $filtered = $all->filter(function ($item) use ($search, $jenis, $kelasId) {
        if ($search !== '') {
            $haystack = strtolower(
                ($item['nama_lengkap'] ?? '') . ' ' .
                ($item['nisn'] ?? '') . ' ' .
                ($item['nomor_surat'] ?? '') . ' ' .
                ($item['judul_aktivitas'] ?? '')
            );
            if (!str_contains($haystack, strtolower($search))) {
                return false;
            }
        }
        if ($jenis !== '' && ($item['jenis'] ?? '') !== $jenis) {
            return false;
        }
        if ($kelasId !== null && $kelasId !== '' && (string) ($item['kelas_id'] ?? '') !== (string) $kelasId) {
            return false;
        }
        return true;
    });

    $filtered = match ($sort) {
        'terlama'  => $filtered->sortBy('tanggal')->values(),
        'nama_asc' => $filtered->sortBy('nama_lengkap')->values(),
        default    => $filtered->sortByDesc('tanggal')->values(),
    };

    $perPage     = 10;
    $currentPage = LengthAwarePaginator::resolveCurrentPage();
    $itemsPage   = $filtered->slice(($currentPage - 1) * $perPage, $perPage)->values();

    $mutasiList = new LengthAwarePaginator(
        $itemsPage,
        $filtered->count(),
        $perPage,
        $currentPage,
        ['path' => $request->url(), 'query' => $request->query()]
    );

    $kelasList = Kelas::orderBy('nama_kelas')->get()->filter(
        fn ($k) => $this->isValidNamaRombel((string) ($k->nama_kelas ?? ''))
    )->values();

    return view('kesiswaan.mutasi.index', compact(
        'taAktif',
        'mutasiList',
        'kelasList',
        'totalMutasiMasuk',
        'totalMutasiKeluar',
        'totalAktivitas'
    ));
}

public function mutasiCreate()
{
    $taId      = $this->getActiveTa()?->id;
    $jkList    = DB::table('jenis_kelamin')->get();
    $kelasList = Kelas::orderBy('nama_kelas')->get()->filter(
        fn ($k) => $this->isValidNamaRombel((string) ($k->nama_kelas ?? ''))
    )->values();

    $siswaAktifList = Siswa::with('riwayat_kelas.kelas')
        ->where('status', 'Aktif')
        ->orderBy('nama_lengkap')
        ->get()
        ->map(function ($s) use ($taId) {
            $kls = $this->resolveKelasSiswa($s, $taId);
            $s->kelas_aktif_nama = $kls?->nama_kelas ?? 'Belum Plotting';
            return $s;
        });

    return view('kesiswaan.mutasi.create', compact('jkList', 'kelasList', 'siswaAktifList'));
}

public function mutasiStore(Request $request)
{
    $jenis = (string) $request->input('jenis');

    if ($jenis === 'Mutasi Masuk') {
        $request->validate([
            'jenis'            => 'required|string|max:50',
            'tanggal'          => 'required|date',
            'nomor_surat'      => 'nullable|string|max:80',
            'nama_lengkap'     => 'required|string|max:150',
            'nis'              => 'required|string|max:20|unique:siswa,nis',
            'nisn'             => 'nullable|string|max:20|unique:siswa,nisn',
            'nik'              => 'nullable|digits:16|unique:siswa,nik',
            'id_jenis_kelamin' => 'required|exists:jenis_kelamin,id_jenis_kelamin',
            'tempat_lahir'     => 'required|string|max:80',
            'tanggal_lahir'    => 'required|date',
            'kelas_id'         => 'required|exists:kelas,id',
            'sekolah_asal'     => 'nullable|string|max:150',
            'nama_wali'        => 'nullable|string|max:120',
            'judul_aktivitas'  => 'required|string|max:250',
            'sub_keterangan'   => 'nullable|string|max:250',
        ]);

        $payload = $this->buildSiswaPayload($request);
        $payload['status'] = 'Aktif';
        $siswa = Siswa::create($payload);
        $this->syncRiwayatKelasSiswa((int) $siswa->id, (int) $request->kelas_id);

        $kelasObj    = Kelas::find($request->kelas_id);
        $namaLengkap = $siswa->nama_lengkap;
        $nisn        = $siswa->nisn ?: '-';
        $kelasId     = $kelasObj?->id;
        $namaKelas   = $kelasObj?->nama_kelas ?? 'Rombel';
        $rombelLabel = $namaKelas;
        $jkMap       = DB::table('jenis_kelamin')->pluck('nama_jenis_kelamin', 'id_jenis_kelamin')->toArray();
        $jkWali      = ($jkMap[$siswa->id_jenis_kelamin] ?? 'Peserta Didik') . ' • Wali: ' . ($request->nama_wali ?: '-');
    } else {
        $request->validate([
            'jenis'           => 'required|string|max:50',
            'tanggal'         => 'required|date',
            'nomor_surat'     => 'nullable|string|max:80',
            'siswa_id'        => 'required|exists:siswa,id',
            'judul_aktivitas' => 'required|string|max:250',
            'sub_keterangan'  => 'nullable|string|max:250',
        ]);

        $taId     = $this->getActiveTa()?->id;
        $siswa    = Siswa::with('riwayat_kelas.kelas')->findOrFail($request->siswa_id);
        $kelasObj = $this->resolveKelasSiswa($siswa, $taId);

        $statusBaru = match ($jenis) {
            'Lulus (Tamat)' => 'Lulus',
            'Dikeluarkan'   => 'Keluar',
            'Meninggal'     => 'Non-Aktif',
            default         => 'Pindah',
        };
        $siswa->update(['status' => $statusBaru]);

        $namaLengkap = $siswa->nama_lengkap;
        $nisn        = $siswa->nisn ?: '-';
        $kelasId     = $kelasObj?->id;
        $namaKelas   = $kelasObj?->nama_kelas ?? 'Eks Rombel';
        $rombelLabel = 'Eks ' . $namaKelas;
        $jkMap       = DB::table('jenis_kelamin')->pluck('nama_jenis_kelamin', 'id_jenis_kelamin')->toArray();
        $wali        = $siswa->nama_ayah ?: ($siswa->nama_ibu ?: ($siswa->nama_wali ?: '-'));
        $jkWali      = ($jkMap[$siswa->id_jenis_kelamin] ?? 'Peserta Didik') . " • Wali: {$wali}";
    }

    $taAktif   = $this->getActiveTa();
    $tglCarbon = Carbon::parse($request->tanggal);
    $noSurat   = trim((string) $request->nomor_surat) ?: ('421.2/MUT-' . strtoupper(substr(uniqid(), -4)) . '/' . $tglCarbon->year);

    $jenisEnumDb = match ($jenis) {
        'Mutasi Masuk'  => 'Masuk',
        'Dikeluarkan'   => 'Keluar',
        'Meninggal'     => 'Meninggal',
        default         => 'Pindah',
    };

    DB::table('mutasi')->insert([
        'siswa_id'        => $siswa->id,
        'tahun_ajaran_id' => $taAktif?->id,
        'jenis_mutasi'    => $jenisEnumDb,
        'tanggal_mutasi'  => $tglCarbon->format('Y-m-d'),
        'nomor_surat'     => $noSurat,
        'sekolah_asal'    => $jenis === 'Mutasi Masuk' ? ($request->sekolah_asal ?: null) : null,
        'sekolah_tujuan'  => $jenis !== 'Mutasi Masuk' ? (trim((string) $request->judul_aktivitas) ?: null) : null,
        'keterangan'      => trim((string) ($request->sub_keterangan ?: $request->judul_aktivitas ?: '-')),
        'created_at'      => now(),
        'updated_at'      => now(),
    ]);

    $record = [
        'id'              => 'mut-' . uniqid(),
        'siswa_id'        => $siswa->id,
        'kelas_id'        => $kelasId,
        'nama_lengkap'    => $namaLengkap,
        'jk_wali'         => $jkWali,
        'nisn'            => $nisn,
        'nama_kelas'      => $namaKelas,
        'rombel_label'    => $rombelLabel,
        'jenis'           => $jenis,
        'badge_class'     => $this->resolveMutasiBadgeClass($jenis),
        'judul_aktivitas' => trim((string) $request->judul_aktivitas),
        'sub_keterangan'  => trim((string) ($request->sub_keterangan ?: '-')),
        'nomor_surat'     => $noSurat,
        'tanggal'         => $tglCarbon->format('Y-m-d'),
        'semester_label'  => 'Smt ' . ($taAktif->semester ?? 'Ganjil'),
        'aksi_label'      => 'Detail • Surat',
    ];

    $records = $this->getMutasiRecords();
    array_unshift($records, $record);
    $this->saveMutasiRecords($records);

    $this->appendKesiswaanLog(
        "{$namaLengkap} (NISN: {$nisn})",
        $jenis,
        $record['badge_class'],
        "No. Surat: {$noSurat}"
    );

    return redirect()->route('kesiswaan.mutasi.index')
        ->with('success', "Aktivitas {$jenis} atas nama {$namaLengkap} berhasil disimpan dan disinkronkan.");
}

public function mutasiShow($id)
{
    $record = $this->getCombinedMutasiCollection()->firstWhere('id', $id);
    abort_if(!$record, 404);

    return view('kesiswaan.mutasi.show', compact('record'));
}

public function mutasiSurat($id)
{
    $record = $this->getCombinedMutasiCollection()->firstWhere('id', $id);
    abort_if(!$record, 404);

    $kepsek  = $this->resolveKepalaSekolah();
    $taAktif = $this->getActiveTa();

    return view('kesiswaan.mutasi.surat', compact('record', 'kepsek', 'taAktif'));
}

// =========================================================================
// 7. KELULUSAN & ALUMNI (SESUAI INDEX, PROSES, SHOW, DOKUMEN)
// =========================================================================
private function getAlumniMetaStore(): array
{
    $path = storage_path('app/kesiswaan_alumni_meta.json');
    if (File::exists($path)) {
        $decoded = json_decode(File::get($path), true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return [];
}

private function saveAlumniMetaStore(array $meta): void
{
    $dir = storage_path('app');
    if (!File::exists($dir)) {
        File::makeDirectory($dir, 0755, true);
    }
    File::put(storage_path('app/kesiswaan_alumni_meta.json'), json_encode($meta, JSON_PRETTY_PRINT));
}

private function getAllKelulusanAlumniRecords(): Collection
{
    $taAktif = $this->getActiveTa();
    $taId    = $taAktif?->id;
    $meta    = $this->getAlumniMetaStore();
    $jkMap   = DB::table('jenis_kelamin')->pluck('nama_jenis_kelamin', 'id_jenis_kelamin')->toArray();

    $siswaCol = Siswa::with('riwayat_kelas.kelas')->orderBy('nama_lengkap')->get();

    return $siswaCol->map(function ($s) use ($taAktif, $taId, $meta, $jkMap) {
        $kls       = $this->resolveKelasSiswa($s, $taId);
        $tingkat   = $kls ? (int) $this->extractTingkatKelas($kls) : 0;
        $namaKelas = (string) ($kls?->nama_kelas ?? '');
        $statusLow = strtolower(trim((string) $s->status));

        $isLulus = in_array($statusLow, ['lulus', 'alumni', 'tamat'], true);
        $isCalon = !$isLulus
            && $statusLow === 'aktif'
            && (
                in_array($tingkat, [6, 12], true)
                || preg_match('/\b(6|VI|12|XII)\b/i', $namaKelas) === 1
            );

        if (!$isLulus && !$isCalon) {
            return null;
        }

        $m        = $meta[(string) $s->id] ?? [];
        $thnLulus = (string) ($m['tahun_lulus'] ?? ($s->tahun_lulus ?? date('Y')));
        $tglLulus = (string) ($m['tanggal_lulus'] ?? ($s->tanggal_lulus ?? "{$thnLulus}-06-15"));
        $noIjazah = trim((string) ($m['no_ijazah'] ?? ($s->no_seri_ijazah ?? ($s->no_ijazah ?? ''))));
        $lanjutan = trim((string) ($m['sekolah_lanjutan'] ?? ($s->sekolah_lanjutan ?? 'Belum Ditentukan')));

        $kelasTampil = $namaKelas !== '' ? $namaKelas : (in_array($tingkat, [12], true) ? 'Kelas XII' : 'Kelas VI');
        $wali        = $s->nama_ayah ?: ($s->nama_ibu ?: ($s->nama_wali ?: '-'));
        $jkStr       = $jkMap[$s->id_jenis_kelamin] ?? 'Peserta Didik';

        try {
            $tglLabel = Carbon::parse($tglLulus)->translatedFormat('d M Y');
        } catch (\Throwable $e) {
            $tglLabel = $tglLulus;
        }

        $thnInt   = max(2001, (int) $thnLulus);
        $taFormat = $taAktif->tahun ?? (($thnInt - 1) . '/' . $thnInt);

        return [
            'id'               => $s->id,
            'kelas_id'         => $kls?->id,
            'nama_lengkap'     => $s->nama_lengkap,
            'jk_wali'          => "{$jkStr} • Wali: {$wali}",
            'nisn'             => $s->nisn ?: '-',
            'nis'              => $s->nis ?: '-',
            'nama_kelas'       => $kelasTampil,
            'rombel_label'     => $isLulus ? "Eks {$kelasTampil} • Angkatan {$thnLulus}" : $kelasTampil,
            'tahun_lulus'      => $thnLulus,
            'tanggal_lulus'    => $tglLulus,
            'tgl_label'        => $isLulus ? $tglLabel : "Est. Juni {$thnLulus}",
            'ta_label'         => 'TA ' . $taFormat,
            'is_lulus'         => $isLulus,
            'badge_class'      => $isLulus ? 'lulus' : 'calon',
            'status_label'     => $isLulus ? 'Lulus ✓' : 'Calon Lulusan',
            'no_ijazah'        => $noIjazah,
            'sekolah_lanjutan' => $lanjutan,
            'judul_ijazah'     => $noIjazah !== '' ? "No. Ijazah: {$noIjazah}" : 'No. Ijazah: Belum Terbit (Proses)',
            'sub_ijazah'       => "Lanjut ke: {$lanjutan}",
            'aksi_1'           => 'Detail / Edit',
            'aksi_2'           => $isLulus ? 'Arsip Ijazah' : 'Cetak SKL',
        ];
    })->filter()->values();
}
public function kelulusanIndex(Request $request)
{
    $taAktif = $this->getActiveTa();
    $all     = $this->getAllKelulusanAlumniRecords();

    $calonCol         = $all->where('is_lulus', false);
    $alumniCol        = $all->where('is_lulus', true);
    $totalCalonLulus  = $calonCol->count();
    $totalAlumniArsip = $alumniCol->count();

    $rincianKelas6 = $calonCol->groupBy('nama_kelas')
        ->map(fn ($grp, $klsNama) => "{$klsNama}: {$grp->count()}")
        ->values()
        ->implode(' • ') ?: 'Belum ada calon';

    $angkatanList    = $all->pluck('tahun_lulus')->filter()->unique()->sortDesc()->values();
    $minAngk         = $alumniCol->pluck('tahun_lulus')->min();
    $maxAngk         = $alumniCol->pluck('tahun_lulus')->max();
    $rentangAngkatan = ($minAngk && $maxAngk)
        ? ($minAngk === $maxAngk ? "Angkatan {$minAngk}" : "Angkatan {$minAngk}–{$maxAngk}")
        : 'Belum ada arsip';

    $ijazahValidCount = $alumniCol->filter(fn ($r) => $r['no_ijazah'] !== '')->count();
    $persenValidIjazah = $totalAlumniArsip > 0
        ? round(($ijazahValidCount / $totalAlumniArsip) * 100)
        : 100;

    $kelas6List = Kelas::orderBy('nama_kelas')->get()->filter(function ($k) {
        return $this->extractTingkatKelas($k) === 6 || stripos((string) $k->nama_kelas, '6') !== false;
    })->values();

    $search   = trim((string) $request->input('q', ''));
    $angkatan = (string) $request->input('angkatan', '');
    $kelasId  = (string) $request->input('kelas_id', '');
    $sort     = (string) $request->input('sort', 'terbaru');

    $filtered = $all->filter(function ($r) use ($search, $angkatan, $kelasId) {
        if ($search !== '') {
            $hay = strtolower(
                ($r['nama_lengkap'] ?? '') . ' ' .
                ($r['nisn'] ?? '') . ' ' .
                ($r['no_ijazah'] ?? '') . ' ' .
                ($r['sekolah_lanjutan'] ?? '')
            );
            if (!str_contains($hay, strtolower($search))) {
                return false;
            }
        }
        if ($angkatan !== '' && (string) ($r['tahun_lulus'] ?? '') !== $angkatan) {
            return false;
        }
        if ($kelasId !== '' && (string) ($r['kelas_id'] ?? '') !== $kelasId) {
            return false;
        }
        return true;
    });

    $filtered = match ($sort) {
        'terlama'  => $filtered->sortBy('tahun_lulus')->values(),
        'nama_asc' => $filtered->sortBy('nama_lengkap')->values(),
        default    => $filtered->sortByDesc('id')->values(),
    };

    $perPage     = 10;
    $currentPage = LengthAwarePaginator::resolveCurrentPage();
    $itemsPage   = $filtered->slice(($currentPage - 1) * $perPage, $perPage)->values();

    $kelulusanList = new LengthAwarePaginator(
        $itemsPage,
        $filtered->count(),
        $perPage,
        $currentPage,
        ['path' => $request->url(), 'query' => $request->query()]
    );

    return view('kesiswaan.kelulusan.index', compact(
        'taAktif',
        'kelulusanList',
        'angkatanList',
        'kelas6List',
        'totalCalonLulus',
        'rincianKelas6',
        'totalAlumniArsip',
        'rentangAngkatan',
        'persenValidIjazah'
    ));
}

public function kelulusanProsesForm(Request $request)
{
    $selectedKelasId = (int) $request->input('kelas_id', 0);

    $kelas6List = Kelas::orderBy('nama_kelas')->get()->filter(function ($k) {
        return $this->extractTingkatKelas($k) === 6 || stripos((string) $k->nama_kelas, '6') !== false;
    })->values();

    $calonAll = $this->getAllKelulusanAlumniRecords()->where('is_lulus', false)->values();
    if ($selectedKelasId > 0) {
        $calonAll = $calonAll->where('kelas_id', $selectedKelasId)->values();
    }

    $calonList = $calonAll->map(fn ($r) => [
        'siswa_id'         => $r['id'],
        'nama_lengkap'     => $r['nama_lengkap'],
        'nisn'             => $r['nisn'],
        'nama_kelas'       => $r['nama_kelas'],
        'sekolah_lanjutan' => $r['sekolah_lanjutan'] === 'Belum Ditentukan' ? '' : $r['sekolah_lanjutan'],
    ])->values();

    return view('kesiswaan.kelulusan.proses', compact('kelas6List', 'selectedKelasId', 'calonList'));
}

public function kelulusanProsesStore(Request $request)
{
    $request->validate([
        'tanggal_lulus'    => 'required|date',
        'tahun_lulus'      => 'required|string|max:10',
        'lulus_ids'        => 'required|array|min:1',
        'lulus_ids.*'      => 'exists:siswa,id',
        'no_ijazah'        => 'nullable|array',
        'sekolah_lanjutan' => 'nullable|array',
    ]);

    $meta      = $this->getAlumniMetaStore();
    $tglLulus  = (string) $request->tanggal_lulus;
    $thnLulus  = trim((string) $request->tahun_lulus);
    $ijazahMap = $request->input('no_ijazah', []);
    $lanjutMap = $request->input('sekolah_lanjutan', []);
    $count     = 0;

    DB::transaction(function () use ($request, &$meta, $tglLulus, $thnLulus, $ijazahMap, $lanjutMap, &$count) {
        foreach ($request->lulus_ids as $sidRaw) {
            $sid   = (int) $sidRaw;
            $siswa = Siswa::find($sid);
            if (!$siswa) {
                continue;
            }

            $noIjazah = trim((string) ($ijazahMap[$sid] ?? ''));
            $lanjutan = trim((string) ($lanjutMap[$sid] ?? '')) ?: 'SMP Negeri Tujuan';

            $upd = ['status' => 'Lulus'];
            if (Schema::hasColumn('siswa', 'tahun_lulus')) {
                $upd['tahun_lulus'] = $thnLulus;
            }
            if (Schema::hasColumn('siswa', 'tanggal_lulus')) {
                $upd['tanggal_lulus'] = $tglLulus;
            }
            if ($noIjazah !== '' && Schema::hasColumn('siswa', 'no_seri_ijazah')) {
                $upd['no_seri_ijazah'] = $noIjazah;
            }
            if (Schema::hasColumn('siswa', 'sekolah_lanjutan')) {
                $upd['sekolah_lanjutan'] = $lanjutan;
            }
            $siswa->update($upd);

            $meta[(string) $sid] = [
                'tahun_lulus'      => $thnLulus,
                'tanggal_lulus'    => $tglLulus,
                'no_ijazah'        => $noIjazah,
                'sekolah_lanjutan' => $lanjutan,
            ];
            $count++;
        }
    });

    $this->saveAlumniMetaStore($meta);
    $this->appendKesiswaanLog(
        "Kelulusan Angkatan {$thnLulus}",
        'Kelulusan VI',
        'masuk',
        "{$count} peserta didik Kelas VI disahkan lulus & masuk arsip alumni"
    );

    return redirect()->route('kesiswaan.kelulusan.index')
        ->with('success', "Pengesahan kelulusan berhasil untuk {$count} peserta didik Kelas VI Angkatan {$thnLulus}.");
}

public function kelulusanShow($id)
{
    $record = $this->getAllKelulusanAlumniRecords()->firstWhere('id', (int) $id);
    abort_if(!$record, 404);

    return view('kesiswaan.kelulusan.show', compact('record'));
}

public function kelulusanUpdate(Request $request, $id)
{
    $siswa = Siswa::findOrFail($id);

    $request->validate([
        'status_kelulusan' => 'required|in:Aktif,Lulus',
        'tanggal_lulus'    => 'required|date',
        'no_ijazah'        => 'nullable|string|max:80',
        'sekolah_lanjutan' => 'required|string|max:150',
    ]);

    $tglLulus = (string) $request->tanggal_lulus;
    $thnLulus = (string) Carbon::parse($tglLulus)->year;
    $noIjazah = trim((string) $request->no_ijazah);
    $lanjutan = trim((string) $request->sekolah_lanjutan);

    $upd = ['status' => $request->status_kelulusan];
    if (Schema::hasColumn('siswa', 'tahun_lulus')) {
        $upd['tahun_lulus'] = $thnLulus;
    }
    if (Schema::hasColumn('siswa', 'tanggal_lulus')) {
        $upd['tanggal_lulus'] = $tglLulus;
    }
    if (Schema::hasColumn('siswa', 'no_seri_ijazah')) {
        $upd['no_seri_ijazah'] = $noIjazah !== '' ? $noIjazah : null;
    }
    if (Schema::hasColumn('siswa', 'sekolah_lanjutan')) {
        $upd['sekolah_lanjutan'] = $lanjutan;
    }
    $siswa->update($upd);

    $meta = $this->getAlumniMetaStore();
    $meta[(string) $siswa->id] = [
        'tahun_lulus'      => $thnLulus,
        'tanggal_lulus'    => $tglLulus,
        'no_ijazah'        => $noIjazah,
        'sekolah_lanjutan' => $lanjutan,
    ];
    $this->saveAlumniMetaStore($meta);

    return redirect()->route('kesiswaan.kelulusan.index')
        ->with('success', "Data kelulusan & ijazah atas nama {$siswa->nama_lengkap} berhasil diperbarui.");
}

public function kelulusanDokumen($id)
{
    $record = $this->getAllKelulusanAlumniRecords()->firstWhere('id', (int) $id);
    abort_if(!$record, 404);

    $siswa  = Siswa::findOrFail($id);
    $kepsek = $this->resolveKepalaSekolah();

    return view('kesiswaan.kelulusan.dokumen', compact('record', 'siswa', 'kepsek'));
}

// =========================================================================
// 8. ARSIP DAN RIWAYAT SISWA (RETENSI & AUTO-PURGE 5 TAHUN)
// =========================================================================
private function getRiwayatSettings(): array
{
    $default = [
        'masa_retensi_th' => 5,
        'auto_purge_aktif'=> true,
        'purged_years'    => [],
        'deleted_cards'   => [],
    ];

    $path = storage_path('app/kesiswaan_riwayat_settings.json');
    if (File::exists($path)) {
        $decoded = json_decode(File::get($path), true);
        if (is_array($decoded)) {
            return array_merge($default, $decoded);
        }
    }
    return $default;
}

private function saveRiwayatSettings(array $settings): void
{
    $dir = storage_path('app');
    if (!File::exists($dir)) {
        File::makeDirectory($dir, 0755, true);
    }
    File::put(storage_path('app/kesiswaan_riwayat_settings.json'), json_encode($settings, JSON_PRETTY_PRINT));
}

private function getSiswaTahunArsip($siswa): int
{
    if (!empty($siswa->tahun_lulus) && is_numeric($siswa->tahun_lulus)) {
        return (int) $siswa->tahun_lulus;
    }
    if (!empty($siswa->tanggal_lulus)) {
        return (int) Carbon::parse($siswa->tanggal_lulus)->year;
    }
    $refDate = $siswa->updated_at ?? $siswa->created_at ?? now();
    return (int) Carbon::parse($refDate)->year;
}

private function buildRiwayatCardsCollection(array $settings): Collection
{
    $retensiTh   = max(1, (int) ($settings['masa_retensi_th'] ?? 5));
    $autoPurgeOn = (bool) ($settings['auto_purge_aktif'] ?? true);
    $purgedYears = array_map('intval', $settings['purged_years'] ?? []);
    $deletedCard = array_map('intval', $settings['deleted_cards'] ?? []);
    $tahunIni    = (int) date('Y');

    $jkMap = DB::table('jenis_kelamin')->pluck('nama_jenis_kelamin', 'id_jenis_kelamin')->toArray();
    $idLaki = [];
    $idPeremp = [];
    foreach ($jkMap as $id => $label) {
        if (stripos($label, 'laki') !== false || strtoupper(trim($label)) === 'L') {
            $idLaki[] = $id;
        } elseif (stripos($label, 'perempuan') !== false || strtoupper(trim($label)) === 'P') {
            $idPeremp[] = $id;
        }
    }

    $nonAktifSiswa = Siswa::whereIn('status', ['Lulus', 'Pindah', 'Keluar', 'Non-Aktif', 'Alumni'])->get();
    $grouped       = $nonAktifSiswa->groupBy(fn ($s) => $this->getSiswaTahunArsip($s));

    $years = collect(range($tahunIni, $tahunIni - 6))
        ->merge($grouped->keys()->map(fn ($y) => (int) $y))
        ->unique()
        ->sortDesc()
        ->values();

    return $years->filter(fn ($thn) => !in_array((int) $thn, $deletedCard, true))
        ->map(function ($thn) use ($grouped, $idLaki, $idPeremp, $tahunIni, $retensiTh, $autoPurgeOn, $purgedYears) {
            $thnInt   = (int) $thn;
            $list     = $grouped->get($thnInt, collect());
            $usiaThn  = max(0, $tahunIni - $thnInt);
            $isPurged = in_array($thnInt, $purgedYears, true);

            if ($isPurged) {
                $statusKey  = 'terhapus';
                $badgeText  = 'Terhapus Otomatis';
                $badgeIcon  = 'fa-solid fa-trash-can';
                $purgeInfo  = 'Dibersihkan otomatis oleh sistem';
                $sisaSub    = 'Log & rekap ringkasan masih tersimpan';
            } elseif ($usiaThn > $retensiTh) {
                $statusKey  = 'lewat_5_th';
                $badgeText  = 'Lewat ' . $retensiTh . ' Tahun';
                $badgeIcon  = 'fa-solid fa-triangle-exclamation';
                $purgeInfo  = $autoPurgeOn ? 'Jadwal purge aktif (melewati batas)' : 'Melewati batas retensi (auto-purge off)';
                $sisaSub    = 'Disarankan backup sebelum dibersihkan';
            } elseif ($usiaThn === $retensiTh) {
                $statusKey  = 'warning';
                $badgeText  = 'Mendekati Batas';
                $badgeIcon  = 'fa-solid fa-clock';
                $purgeInfo  = 'Memasuki tahun ke-' . $retensiTh . ' masa retensi';
                $sisaSub    = 'Akhir tahun ajaran: evaluasi retensi';
            } else {
                $sisaThn    = max(1, $retensiTh - $usiaThn);
                $statusKey  = 'tersimpan';
                $badgeText  = 'Tersimpan (< ' . $retensiTh . ' Th)';
                $badgeIcon  = 'fa-solid fa-shield-check';
                $purgeInfo  = "Auto-purge dalam {$sisaThn} tahun lagi";
                $sisaSub    = "Usia arsip: {$usiaThn} tahun • Aman";
            }

            $jmlL  = $list->whereIn('id_jenis_kelamin', $idLaki)->count();
            $jmlP  = $list->whereIn('id_jenis_kelamin', $idPeremp)->count();
            $total = $list->count();

            $dihapusCount = $isPurged ? max($total, 1) : 0;
            $tersisaCount = $isPurged ? 0 : $total;

            return [
                'tahun'         => $thnInt,
                'short_badge'   => "'" . substr((string) $thnInt, -2),
                'status_key'    => $statusKey,
                'badge_text'    => $badgeText,
                'badge_icon'    => $badgeIcon,
                'judul'         => "Angkatan Lulus {$thnInt}",
                'sub_periode'   => 'Tahun Ajaran ' . ($thnInt - 1) . '/' . $thnInt,
                'total_siswa'   => $total,
                'jml_l'         => $jmlL,
                'jml_p'         => $jmlP,
                'tersisa_count' => $tersisaCount,
                'dihapus_count' => $dihapusCount,
                'purge_info'    => $purgeInfo,
                'sisa_purge_sub'=> $sisaSub,
                'usia_tahun'    => $usiaThn,
            ];
        })->values();
}

public function riwayatIndex(Request $request)
{
    $settings     = $this->getRiwayatSettings();
    $retensiTh    = max(1, (int) ($settings['masa_retensi_th'] ?? 5));
    $autoPurgeOn  = (bool) ($settings['auto_purge_aktif'] ?? true);
    $retensiLabel = "{$retensiTh} Tahun";

    $allCards = $this->buildRiwayatCardsCollection($settings);

    $aktifCards          = $allCards->whereIn('status_key', ['tersimpan', 'warning']);
    $jumlahAngkatanAktif = $aktifCards->count();
    $minThn              = $aktifCards->min('tahun');
    $maxThn              = $aktifCards->max('tahun');
    $rentangAktif        = ($minThn && $maxThn) ? "Angkatan {$minThn}–{$maxThn}" : 'Belum ada arsip';

    $lewatCards         = $allCards->where('status_key', 'lewat_5_th');
    $jumlahJadwalHapus  = (int) $lewatCards->sum('total_siswa');
    $labelAngkatanHapus = $lewatCards->isNotEmpty()
        ? 'Angkatan ' . $lewatCards->pluck('tahun')->implode(', ')
        : 'Tidak ada jadwal';

    $q      = trim((string) $request->input('q', ''));
    $status = (string) $request->input('status', '');
    $sort   = (string) $request->input('sort', 'terbaru');

    $filtered = $allCards->filter(function ($c) use ($q, $status) {
        if ($q !== '') {
            $hay = strtolower($c['judul'] . ' ' . $c['sub_periode'] . ' ' . $c['tahun']);
            if (!str_contains($hay, strtolower($q))) {
                return false;
            }
        }
        if ($status !== '' && $c['status_key'] !== $status) {
            return false;
        }
        return true;
    });

    $filtered = $sort === 'terlama'
        ? $filtered->sortBy('tahun')->values()
        : $filtered->sortByDesc('tahun')->values();

    $topRowCards    = $filtered->slice(0, 3)->values();
    $bottomRowCards = $filtered->slice(3)->values();

    return view('kesiswaan.riwayat.index', compact(
        'jumlahAngkatanAktif',
        'rentangAktif',
        'jumlahJadwalHapus',
        'labelAngkatanHapus',
        'retensiLabel',
        'retensiTh',
        'autoPurgeOn',
        'topRowCards',
        'bottomRowCards'
    ));
}

public function riwayatRetensiUpdate(Request $request)
{
    $request->validate([
        'masa_retensi_th' => 'required|integer|min:1|max:20',
    ]);

    $settings = $this->getRiwayatSettings();
    $settings['masa_retensi_th']  = (int) $request->masa_retensi_th;
    $settings['auto_purge_aktif'] = $request->boolean('auto_purge_aktif');
    $this->saveRiwayatSettings($settings);

    return redirect()->route('kesiswaan.riwayat.index')
        ->with('success', "Kebijakan retensi diperbarui menjadi {$settings['masa_retensi_th']} tahun.");
}

public function riwayatShow(Request $request, int $tahun)
{
    $settings  = $this->getRiwayatSettings();
    $card      = $this->buildRiwayatCardsCollection($settings)->firstWhere('tahun', $tahun);
    $siswaList = Siswa::whereIn('status', ['Lulus', 'Pindah', 'Keluar', 'Non-Aktif', 'Alumni'])
        ->get()
        ->filter(fn ($s) => $this->getSiswaTahunArsip($s) === $tahun)
        ->values();

    $jkMap = DB::table('jenis_kelamin')->pluck('nama_jenis_kelamin', 'id_jenis_kelamin')->toArray();

    return view('kesiswaan.riwayat.show', compact('tahun', 'card', 'siswaList', 'jkMap'));
}

public function riwayatExportExcel(int $tahun): Response
{
    $siswaList = Siswa::whereIn('status', ['Lulus', 'Pindah', 'Keluar', 'Non-Aktif', 'Alumni'])
        ->get()
        ->filter(fn ($s) => $this->getSiswaTahunArsip($s) === $tahun)
        ->values();

    $headers = [
        ['label' => 'No', 'width' => 45],
        ['label' => 'Nama Lengkap', 'width' => 220],
        ['label' => 'NISN', 'width' => 120],
        ['label' => 'NIK', 'width' => 150],
        ['label' => 'Status Akhir', 'width' => 110],
        ['label' => 'Tahun Arsip', 'width' => 95],
    ];

    $rows = [];
    $no = 1;
    foreach ($siswaList as $s) {
        $rows[] = [
            ['value' => $no++, 'type' => 'Number', 'style' => 'CellCenter'],
            ['value' => $s->nama_lengkap, 'type' => 'String', 'style' => 'CellText'],
            ['value' => $s->nisn ?: '-', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => $s->nik ?: '-', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => $s->status, 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => $tahun, 'type' => 'Number', 'style' => 'CellCenter'],
        ];
    }

    return $this->buildExcelXmlResponse(
        "Arsip_Riwayat_Siswa_{$tahun}.xls",
        "Arsip {$tahun}",
        "ARSIP & RIWAYAT PESERTA DIDIK ANGKATAN {$tahun}",
        'Diekspor pada: ' . now()->translatedFormat('d F Y, H:i'),
        $headers,
        $rows
    );
}

public function riwayatBackupTahun(int $tahun): Response
{
    $siswaList = Siswa::whereIn('status', ['Lulus', 'Pindah', 'Keluar', 'Non-Aktif', 'Alumni'])
        ->get()
        ->filter(fn ($s) => $this->getSiswaTahunArsip($s) === $tahun)
        ->values();

    $payload = [
        'backup_at' => now()->toIso8601String(),
        'tahun'     => $tahun,
        'total'     => $siswaList->count(),
        'data'      => $siswaList->toArray(),
    ];

    return response(json_encode($payload, JSON_PRETTY_PRINT), 200, [
        'Content-Type'        => 'application/json; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="backup_arsip_' . $tahun . '.json"',
    ]);
}

public function riwayatBackupSemua(): Response
{
    $siswaList = Siswa::whereIn('status', ['Lulus', 'Pindah', 'Keluar', 'Non-Aktif', 'Alumni'])->get();
    $payload = [
        'backup_at' => now()->toIso8601String(),
        'total'     => $siswaList->count(),
        'data'      => $siswaList->toArray(),
    ];

    return response(json_encode($payload, JSON_PRETTY_PRINT), 200, [
        'Content-Type'        => 'application/json; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="backup_semua_arsip_' . date('Y-m-d') . '.json"',
    ]);
}

public function riwayatHapusSekarang(int $tahun)
{
    $settings = $this->getRiwayatSettings();
    $purged = array_map('intval', $settings['purged_years'] ?? []);
    if (!in_array($tahun, $purged, true)) {
        $purged[] = $tahun;
    }
    $settings['purged_years'] = $purged;
    $this->saveRiwayatSettings($settings);

    return redirect()->route('kesiswaan.riwayat.index')
        ->with('success', "Arsip Angkatan {$tahun} telah ditandai sebagai dibersihkan/di-purge.");
}

public function riwayatHapusPermanen(int $tahun)
{
    $settings = $this->getRiwayatSettings();

    $deletedCards = array_map('intval', $settings['deleted_cards'] ?? []);
    if (!in_array($tahun, $deletedCards, true)) {
        $deletedCards[] = $tahun;
    }
    $settings['deleted_cards'] = $deletedCards;
    $settings['purged_years']  = array_values(array_filter(
        array_map('intval', $settings['purged_years'] ?? []),
        fn ($y) => $y !== $tahun
    ));
    $this->saveRiwayatSettings($settings);

    $siswaTarget = Siswa::whereIn('status', ['Lulus', 'Pindah', 'Keluar', 'Non-Aktif', 'Alumni'])
        ->get()
        ->filter(fn ($s) => $this->getSiswaTahunArsip($s) === $tahun);

    foreach ($siswaTarget as $s) {
        RiwayatKelas::where('siswa_id', $s->id)->delete();
        $s->delete();
    }

    return redirect()->route('kesiswaan.riwayat.index')
        ->with('success', "Kartu & data arsip Angkatan {$tahun} berhasil dihapus permanen.");
}

// =========================================================================
// 9. HELPER DOKUMEN RESMI (KEPALA SEKOLAH & EXCEL XML)
// =========================================================================
private function resolveKepalaSekolah(): array
{
    $nama = 'Kepala Sekolah SD Claver';
    $nip  = '-';

    if (Schema::hasTable('guru')) {
        $q = DB::table('guru');
        if (Schema::hasColumn('guru', 'jabatan')) {
            $kep = (clone $q)->where('jabatan', 'like', '%kepala%')->first();
            if ($kep) {
                $nama = $kep->nama_lengkap ?? $nama;
                $nip  = $kep->nip ?? $nip;
            }
        }
    }

    return ['nama' => $nama, 'nip' => $nip];
}

private function xmlEscape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

private function buildExcelXmlResponse(
    string $filename,
    string $sheetName,
    string $title,
    string $subtitle,
    array $headers,
    array $rows
): Response {
    $safeSheet = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $sheetName);
    $safeSheet = mb_substr(trim((string) $safeSheet) ?: 'Sheet1', 0, 31);
    $colCount  = max(1, count($headers));

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
    $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
        . ' xmlns:o="urn:schemas-microsoft-com:office:office"'
        . ' xmlns:x="urn:schemas-microsoft-com:office:excel"'
        . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"'
        . ' xmlns:html="[http://www.w3.org/TR/REC-html40](http://www.w3.org/TR/REC-html40)">' . "\n";

    $xml .= '<Styles>' . "\n";
    $xml .= '<Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="11" ss:Color="#1E293B"/></Style>' . "\n";
    $xml .= '<Style ss:ID="TitleStyle"><Alignment ss:Horizontal="Left" ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="14" ss:Bold="1" ss:Color="#0F172A"/></Style>' . "\n";
    $xml .= '<Style ss:ID="SubtitleStyle"><Alignment ss:Horizontal="Left" ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="10" ss:Italic="1" ss:Color="#475569"/></Style>' . "\n";
    $xml .= '<Style ss:ID="HeaderStyle"><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#0F766E"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders><Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#0F766E"/><Interior ss:Color="#F0FDFA" ss:Pattern="Solid"/></Style>' . "\n";
    $xml .= '<Style ss:ID="CellText"><Alignment ss:Horizontal="Left" ss:Vertical="Center" ss:WrapText="1"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders><Font ss:FontName="Calibri" ss:Size="11" ss:Color="#1E293B"/></Style>' . "\n";
    $xml .= '<Style ss:ID="CellCenter"><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders><Font ss:FontName="Calibri" ss:Size="11" ss:Color="#1E293B"/></Style>' . "\n";
    $xml .= '<Style ss:ID="CellNumber"><Alignment ss:Horizontal="Right" ss:Vertical="Center"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders><Font ss:FontName="Calibri" ss:Size="11" ss:Color="#1E293B"/><NumberFormat ss:Format="#,##0"/></Style>' . "\n";
    $xml .= '</Styles>' . "\n";

    $xml .= '<Worksheet ss:Name="' . $this->xmlEscape($safeSheet) . '">' . "\n";
    $xml .= '<Table>' . "\n";

    foreach ($headers as $h) {
        $w = (int) ($h['width'] ?? 130);
        $xml .= '<Column ss:AutoFitWidth="0" ss:Width="' . $w . '"/>' . "\n";
    }

    $mergeSpan = max(0, $colCount - 1);
    $xml .= '<Row ss:Height="24"><Cell ss:MergeAcross="' . $mergeSpan . '" ss:StyleID="TitleStyle"><Data ss:Type="String">' . $this->xmlEscape($title) . '</Data></Cell></Row>' . "\n";
    $xml .= '<Row ss:Height="18"><Cell ss:MergeAcross="' . $mergeSpan . '" ss:StyleID="SubtitleStyle"><Data ss:Type="String">' . $this->xmlEscape($subtitle) . '</Data></Cell></Row>' . "\n";
    $xml .= '<Row ss:Height="10"></Row>' . "\n";

    $xml .= '<Row ss:Height="26">' . "\n";
    foreach ($headers as $h) {
        $xml .= '<Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">' . $this->xmlEscape((string) ($h['label'] ?? '')) . '</Data></Cell>' . "\n";
    }
    $xml .= '</Row>' . "\n";

    foreach ($rows as $r) {
        $xml .= '<Row ss:Height="20">' . "\n";
        foreach ($r as $cell) {
            $type  = ($cell['type'] ?? 'String') === 'Number' ? 'Number' : 'String';
            $style = $cell['style'] ?? 'CellText';
            $val   = (string) ($cell['value'] ?? '');
            if ($type === 'Number' && !is_numeric($val)) {
                $type = 'String';
            }
            $xml .= '<Cell ss:StyleID="' . $this->xmlEscape($style) . '"><Data ss:Type="' . $type . '">' . $this->xmlEscape($val) . '</Data></Cell>' . "\n";
        }
        $xml .= '</Row>' . "\n";
    }

    $xml .= '</Table>' . "\n";
    $xml .= '</Worksheet>' . "\n";
    $xml .= '</Workbook>';

    return response($xml, 200, [
        'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="' . $filename . '"',
    ]);
}

// =========================================================================
// 10. LAPORAN KESISWAAN & STATISTIK SEKOLAH DASAR (PDF & EXCEL)
// =========================================================================
private function buildLaporanKesiswaanPayload(Request $request): array
{
    $taAktif  = $this->getActiveTa();
    $taId     = $taAktif?->id;
    $bulanReq = (string) $request->input('bulan', now()->format('Y-m'));
    $kategori = (string) $request->input('kategori', 'semua');

    try {
        $bulanCarbon = Carbon::createFromFormat('Y-m', $bulanReq)->startOfMonth();
    } catch (\Throwable $e) {
        $bulanCarbon = now()->startOfMonth();
    }

    $labelBulan = $bulanCarbon->translatedFormat('F Y');
    $periodeStr = (string) ($taAktif->tahun ?? (date('Y') . '/' . (date('Y') + 1)));
    $partsThn   = explode('/', $periodeStr);
    $tahunAngk  = $partsThn[0] ?? date('Y');
    $semRaw     = strtoupper(trim($taAktif->semester ?? 'GANJIL'));
    $semLabel   = (str_contains($semRaw, 'GENAP') || $semRaw === '2')
        ? "Smt Genap {$tahunAngk}/" . ($tahunAngk + 1)
        : "Smt Ganjil {$tahunAngk}/" . ($tahunAngk + 1);

    $jkMap = DB::table('jenis_kelamin')->pluck('nama_jenis_kelamin', 'id_jenis_kelamin')->toArray();
    $idLaki = [];
    $idPeremp = [];
    foreach ($jkMap as $id => $label) {
        if (stripos($label, 'laki') !== false || strtoupper(trim($label)) === 'L') {
            $idLaki[] = $id;
        } elseif (stripos($label, 'perempuan') !== false || strtoupper(trim($label)) === 'P') {
            $idPeremp[] = $id;
        }
    }

    $siswaAktifCol = Siswa::with('riwayat_kelas.kelas')
        ->where('status', 'Aktif')
        ->orderBy('nama_lengkap')
        ->get();

    $totalSiswa = $siswaAktifCol->count();
    $jmlL       = $siswaAktifCol->whereIn('id_jenis_kelamin', $idLaki)->count();
    $jmlP       = $siswaAktifCol->whereIn('id_jenis_kelamin', $idPeremp)->count();

    $kelasCol   = Kelas::orderBy('nama_kelas')->get();
    $jmlRombel  = $kelasCol->count();
    $rataRombel = $jmlRombel > 0 ? round($totalSiswa / $jmlRombel, 1) : 0;

    $riwayatAktif = RiwayatKelas::when(
        $taId && Schema::hasColumn('riwayat_kelas', 'tahun_ajaran_id'),
        fn ($q) => $q->where(function ($sub) use ($taId) {
            $sub->where('tahun_ajaran_id', $taId)->orWhereNull('tahun_ajaran_id');
        })
    )->when(
        Schema::hasColumn('riwayat_kelas', 'status'),
        fn ($q) => $q->where('status', 'Aktif')
    )->get();

    $countPerKelas = $riwayatAktif->groupBy('kelas_id')->map->count()->toArray();
    $guruMap       = Schema::hasTable('guru') ? DB::table('guru')->pluck('nama_lengkap', 'id')->toArray() : [];

    $rombelRows = $kelasCol->map(function ($k) use ($countPerKelas, $guruMap) {
        $waliFk   = $k->wali_kelas_id ?? $k->guru_id ?? $k->pegawai_id ?? null;
        $waliNama = ($waliFk ? ($guruMap[$waliFk] ?? null) : null) ?: ($k->nama_wali_kelas ?? '-');
        $jml      = (int) ($countPerKelas[$k->id] ?? 0);

        return [
            'id'         => $k->id,
            'nama_kelas' => $k->nama_kelas,
            'tingkat'    => $this->extractTingkatKelas($k),
            'wali_kelas' => $waliNama,
            'jumlah'     => $jml,
        ];
    })->values();

    $mutasiJson = collect($this->getMutasiRecords());
    if ($mutasiJson->isNotEmpty()) {
        $mutasiMasukCount  = $mutasiJson->where('jenis', 'Mutasi Masuk')->count();
        $mutasiKeluarCount = $mutasiJson->where('jenis', '!=', 'Mutasi Masuk')->count();
        $mutasiTotalCount  = $mutasiJson->count();
    } else {
        $autoMut           = $this->buildAutoMutasiRecords();
        $mutasiMasukCount  = $autoMut->where('jenis', 'Mutasi Masuk')->count();
        $mutasiKeluarCount = $autoMut->where('jenis', '!=', 'Mutasi Masuk')->count();
        $mutasiTotalCount  = $autoMut->count();
    }

    $nikValidCount  = $siswaAktifCol->filter(function ($s) {
        $nik = preg_replace('/\D/', '', (string) ($s->nik ?? ''));
        return strlen($nik) === 16;
    })->count();
    $nikKurangCount = max(0, $totalSiswa - $nikValidCount);

    $siswaCols = Schema::getColumnListing('siswa');
    $pipCol    = collect($siswaAktifCol)->filter(function ($s) use ($siswaCols) {
        $hasLayak = in_array('layak_pip', $siswaCols, true) && !empty($s->layak_pip);
        $hasKip   = in_array('penerima_kip', $siswaCols, true) && !empty($s->penerima_kip);
        $hasNoKip = in_array('nomor_kip', $siswaCols, true) && trim((string) $s->nomor_kip) !== '';
        return $hasLayak || $hasKip || $hasNoKip;
    });
    $penerimaPipCount = $pipCol->count();
    $persenPip        = $totalSiswa > 0 ? number_format(($penerimaPipCount / $totalSiswa) * 100, 1, ',', '.') : '0,0';

    $alumniAll     = $this->getAllKelulusanAlumniRecords();
    $lulusResmiCol = $alumniAll->where('is_lulus', true);
    $alumniCount   = $lulusResmiCol->count();
    $angkatanUnik  = max(1, $lulusResmiCol->pluck('tahun_lulus')->filter()->unique()->count());

    $cards = collect([
        [
            'key'         => 'lpb',
            'kategori'    => 'bulanan',
            'code'        => 'LPB',
            'code_style'  => 'teal',
            'pill'        => 'Wajib Bulanan',
            'pill_style'  => 'teal',
            'title'       => 'Laporan Bulanan (LPB)',
            'subtitle'    => 'Rekap keadaan siswa awal & akhir bulan',
            'box_style'   => 'teal',
            'box_caption' => "Ringkasan Keadaan {$labelBulan}",
            'box_value'   => "{$totalSiswa} Siswa ({$jmlL} L + {$jmlP} P)",
            'meta_title'  => 'Format: Format Dinas Pendidikan Kab/Kota',
            'meta_sub'    => 'Rekapitulasi mutasi & rombel bulanan',
            'meta_style'  => 'teal',
        ],
        [
            'key'         => 'rombel',
            'kategori'    => 'akademik',
            'code'        => '1-6',
            'code_style'  => 'blue',
            'pill'        => "{$jmlRombel} Rombel Aktif",
            'pill_style'  => 'blue',
            'title'       => 'Rekap Siswa per Rombel',
            'subtitle'    => 'Rincian gender & wali kelas Kelas 1A – 6B',
            'box_style'   => 'blue',
            'box_caption' => 'Rata-rata Kapasitas Rombel',
            'box_value'   => "{$rataRombel} Siswa / Kelas (Ideal)",
            'meta_title'  => 'Termasuk: Daftar Hadir & Nominatif Kelas',
            'meta_sub'    => 'Sinkron dengan master Data Kelas',
            'meta_style'  => 'blue',
        ],
        [
            'key'         => 'mutasi',
            'kategori'    => 'mutasi',
            'code'        => 'mutasi',
            'code_style'  => 'amber',
            'pill'        => "{$mutasiTotalCount} Aktivitas",
            'pill_style'  => 'amber',
            'title'       => 'Laporan Mutasi Siswa',
            'subtitle'    => 'Rekap masuk, pindah, lulus, & keluar lainnya',
            'box_style'   => 'amber',
            'box_caption' => "Pergerakan TA {$periodeStr}",
            'box_value'   => "+{$mutasiMasukCount} Masuk • -{$mutasiKeluarCount} Keluar/Non-Aktif",
            'meta_title'  => 'Dilengkapi: Nomor Surat & Tanggal Mutasi',
            'meta_sub'    => 'Lampiran resmi untuk arsip sekolah',
            'meta_style'  => 'amber',
        ],
        [
            'key'         => 'buku_induk',
            'kategori'    => 'akademik',
            'code'        => 'F-PD',
            'code_style'  => 'purple',
            'pill'        => 'Dapodik Ready',
            'pill_style'  => 'purple',
            'title'       => 'Buku Induk & Biodata F-PD',
            'subtitle'    => 'Cetak lembar buku induk lengkap per siswa',
            'box_style'   => 'purple',
            'box_caption' => 'Status Validasi NIK & NISN',
            'box_value'   => "{$nikValidCount} Valid • {$nikKurangCount} Melengkapi NIK",
            'meta_title'  => 'Mencakup: Biodata, Wali, & No. Registrasi',
            'meta_sub'    => 'Format standar Buku Induk Register SD',
            'meta_style'  => 'purple',
        ],
        [
            'key'         => 'pip',
            'kategori'    => 'bantuan',
            'code'        => 'PIP',
            'code_style'  => 'cyan',
            'pill'        => "{$penerimaPipCount} Penerima",
            'pill_style'  => 'cyan',
            'title'       => 'Laporan Penerima PIP',
            'subtitle'    => 'Daftar siswa penerima KIP / DTKS terverifikasi',
            'box_style'   => 'cyan',
            'box_caption' => 'Sebaran Penerima Bantuan',
            'box_value'   => "{$penerimaPipCount} Siswa ({$persenPip}% dari Total)",
            'meta_title'  => 'Dilengkapi: Nomor KIP, KKS, & Status DTKS',
            'meta_sub'    => 'Siap dilampirkan untuk usulan bantuan',
            'meta_style'  => 'cyan',
        ],
        [
            'key'         => 'kelulusan',
            'kategori'    => 'mutasi',
            'code'        => 'alumni',
            'code_style'  => 'emerald',
            'pill'        => "{$angkatanUnik} Angkatan",
            'pill_style'  => 'emerald',
            'title'       => 'Laporan Kelulusan & Alumni',
            'subtitle'    => 'Rekap nomor ijazah & sebaran sekolah lanjutan',
            'box_style'   => 'emerald',
            'box_caption' => 'Arsip Kelulusan & Alumni Tercatat',
            'box_value'   => "{$alumniCount} Lulusan Terarsip",
            'meta_title'  => 'Mencakup: Retensi Arsip Aktif & Alumni',
            'meta_sub'    => 'Rekap serah terima ijazah & SKL',
            'meta_style'  => 'emerald',
        ],
    ]);

    if ($kategori !== '' && $kategori !== 'semua') {
        $cards = $cards->where('kategori', $kategori)->values();
    }

    return compact(
        'taAktif',
        'bulanReq',
        'labelBulan',
        'periodeStr',
        'semLabel',
        'kategori',
        'totalSiswa',
        'jmlL',
        'jmlP',
        'jmlRombel',
        'rataRombel',
        'rombelRows',
        'siswaAktifCol',
        'jkMap',
        'taId',
        'mutasiMasukCount',
        'mutasiKeluarCount',
        'nikValidCount',
        'nikKurangCount',
        'penerimaPipCount',
        'persenPip',
        'alumniCount',
        'lulusResmiCol',
        'cards'
    );
}

public function laporanIndex(Request $request)
{
    $data = $this->buildLaporanKesiswaanPayload($request);
    return view('kesiswaan.laporan.index', $data);
}

public function laporanPaketLpb(Request $request)
{
    $data     = $this->buildLaporanKesiswaanPayload($request);
    $kepsek   = $this->resolveKepalaSekolah();
    $isPaket  = true;
    $jenis    = 'paket_lpb';
    $judulDoc = 'PAKET LAPORAN BULANAN (LPB) & STATISTIK KESISWAAN SD';

    return view('kesiswaan.laporan.cetak', array_merge($data, compact('kepsek', 'isPaket', 'jenis', 'judulDoc')));
}

public function laporanPdf(Request $request, string $jenis)
{
    $allowed = ['lpb', 'rombel', 'mutasi', 'buku_induk', 'pip', 'kelulusan'];
    abort_unless(in_array($jenis, $allowed, true), 404);

    $data     = $this->buildLaporanKesiswaanPayload($request);
    $kepsek   = $this->resolveKepalaSekolah();
    $isPaket  = false;
    $judulDoc = match ($jenis) {
        'lpb'        => 'LAPORAN BULANAN PESERTA DIDIK (LPB)',
        'rombel'     => 'REKAPITULASI PESERTA DIDIK PER ROMBEL',
        'mutasi'     => 'LAPORAN MUTASI PESERTA DIDIK',
        'buku_induk' => 'BUKU INDUK & BIODATA PESERTA DIDIK (F-PD)',
        'pip'        => 'LAPORAN PENERIMA BANTUAN PIP / KIP',
        'kelulusan'  => 'LAPORAN KELULUSAN & DATA ALUMNI',
    };

    return view('kesiswaan.laporan.cetak', array_merge($data, compact('kepsek', 'isPaket', 'jenis', 'judulDoc')));
}

public function laporanExcel(Request $request, string $jenis): Response
{
    $allowed = ['lpb', 'rombel', 'mutasi', 'buku_induk', 'pip', 'kelulusan'];
    abort_unless(in_array($jenis, $allowed, true), 404);

    $data     = $this->buildLaporanKesiswaanPayload($request);
    $bulanTag = $data['bulanReq'];
    $periode  = $data['periodeStr'];
    $jkMap    = $data['jkMap'];
    $taId     = $data['taId'];

    if ($jenis === 'rombel') {
        $headers = [
            ['label' => 'No', 'width' => 45],
            ['label' => 'Nama Rombel', 'width' => 130],
            ['label' => 'Tingkat', 'width' => 80],
            ['label' => 'Wali Kelas', 'width' => 210],
            ['label' => 'Jumlah Siswa', 'width' => 110],
        ];
        $rows = [];
        $no = 1;
        foreach ($data['rombelRows'] as $r) {
            $rows[] = [
                ['value' => $no++, 'type' => 'Number', 'style' => 'CellCenter'],
                ['value' => $r['nama_kelas'], 'type' => 'String', 'style' => 'CellCenter'],
                ['value' => "Kelas {$r['tingkat']}", 'type' => 'String', 'style' => 'CellCenter'],
                ['value' => $r['wali_kelas'], 'type' => 'String', 'style' => 'CellText'],
                ['value' => (int) $r['jumlah'], 'type' => 'Number', 'style' => 'CellNumber'],
            ];
        }
        return $this->buildExcelXmlResponse(
            "rekap_rombel_{$bulanTag}.xls",
            'Rekap Rombel',
            'REKAPITULASI PESERTA DIDIK PER ROMBEL',
            "Periode TA {$periode} | Bulan {$data['labelBulan']}",
            $headers,
            $rows
        );
    }

    if ($jenis === 'mutasi') {
        $mutCols = collect($this->getMutasiRecords());
        if ($mutCols->isEmpty()) {
            $mutCols = $this->buildAutoMutasiRecords();
        }
        $headers = [
            ['label' => 'No', 'width' => 45],
            ['label' => 'Tanggal', 'width' => 105],
            ['label' => 'Nama Peserta Didik', 'width' => 210],
            ['label' => 'NISN', 'width' => 115],
            ['label' => 'Rombel', 'width' => 115],
            ['label' => 'Jenis Mutasi', 'width' => 135],
            ['label' => 'Keterangan', 'width' => 240],
        ];
        $rows = [];
        $no = 1;
        foreach ($mutCols as $m) {
            $rows[] = [
                ['value' => $no++, 'type' => 'Number', 'style' => 'CellCenter'],
                ['value' => $m['tanggal'] ?? '-', 'type' => 'String', 'style' => 'CellCenter'],
                ['value' => $m['nama_lengkap'] ?? '-', 'type' => 'String', 'style' => 'CellText'],
                ['value' => $m['nisn'] ?? '-', 'type' => 'String', 'style' => 'CellCenter'],
                ['value' => $m['nama_kelas'] ?? '-', 'type' => 'String', 'style' => 'CellCenter'],
                ['value' => $m['jenis'] ?? '-', 'type' => 'String', 'style' => 'CellCenter'],
                ['value' => ($m['judul_aktivitas'] ?? '') . ' - ' . ($m['sub_keterangan'] ?? ''), 'type' => 'String', 'style' => 'CellText'],
            ];
        }
        return $this->buildExcelXmlResponse(
            "laporan_mutasi_{$bulanTag}.xls",
            'Mutasi Siswa',
            'LAPORAN MUTASI PESERTA DIDIK',
            "Periode TA {$periode} | Dicetak: " . now()->translatedFormat('d M Y'),
            $headers,
            $rows
        );
    }

    if ($jenis === 'kelulusan') {
        $headers = [
            ['label' => 'No', 'width' => 45],
            ['label' => 'Nama Alumni', 'width' => 210],
            ['label' => 'NISN', 'width' => 115],
            ['label' => 'Tahun Lulus', 'width' => 100],
            ['label' => 'No. Ijazah', 'width' => 185],
            ['label' => 'Sekolah Lanjutan', 'width' => 210],
        ];
        $rows = [];
        $no = 1;
        foreach ($data['lulusResmiCol'] as $al) {
            $rows[] = [
                ['value' => $no++, 'type' => 'Number', 'style' => 'CellCenter'],
                ['value' => $al['nama_lengkap'], 'type' => 'String', 'style' => 'CellText'],
                ['value' => $al['nisn'], 'type' => 'String', 'style' => 'CellCenter'],
                ['value' => $al['tahun_lulus'], 'type' => 'String', 'style' => 'CellCenter'],
                ['value' => $al['no_ijazah'] ?: '-', 'type' => 'String', 'style' => 'CellCenter'],
                ['value' => $al['sekolah_lanjutan'] ?: '-', 'type' => 'String', 'style' => 'CellText'],
            ];
        }
        return $this->buildExcelXmlResponse(
            "laporan_kelulusan_alumni_{$bulanTag}.xls",
            'Kelulusan Alumni',
            'LAPORAN KELULUSAN & DATA ALUMNI',
            "Periode TA {$periode} | Dicetak: " . now()->translatedFormat('d M Y'),
            $headers,
            $rows
        );
    }

    $headers = [
        ['label' => 'No', 'width' => 45],
        ['label' => 'Nama Lengkap', 'width' => 215],
        ['label' => 'NIS', 'width' => 105],
        ['label' => 'NISN', 'width' => 115],
        ['label' => 'NIK', 'width' => 145],
        ['label' => 'JK', 'width' => 85],
        ['label' => 'Rombel', 'width' => 105],
        ['label' => 'No. KIP / PIP', 'width' => 135],
    ];
    $rows = [];
    $no = 1;
    foreach ($data['siswaAktifCol'] as $s) {
        $kls = $this->resolveKelasSiswa($s, $taId);
        $rows[] = [
            ['value' => $no++, 'type' => 'Number', 'style' => 'CellCenter'],
            ['value' => $s->nama_lengkap, 'type' => 'String', 'style' => 'CellText'],
            ['value' => $s->nis ?? '-', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => $s->nisn ?? '-', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => $s->nik ?? '-', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => $jkMap[$s->id_jenis_kelamin] ?? '-', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => $kls?->nama_kelas ?? '-', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => $s->nomor_kip ?? (!empty($s->layak_pip) ? 'Layak PIP' : '-'), 'type' => 'String', 'style' => 'CellCenter'],
        ];
    }

    return $this->buildExcelXmlResponse(
        "laporan_{$jenis}_{$bulanTag}.xls",
        strtoupper($jenis),
        $data['cards']->firstWhere('key', $jenis)['title'] ?? 'LAPORAN KESISWAAN',
        "Periode TA {$periode} | Bulan {$data['labelBulan']}",
        $headers,
        $rows
    );
}

// =========================================================================
// 11. IMPORT & EXPORT DATA SISWA VIA TEMPLATE EXCEL (FORMULIR F-PD LENGKAP)
// =========================================================================
private function getExcelImportLogs(): array
{
    $path = storage_path('app/kesiswaan_excel_logs.json');
    if (File::exists($path)) {
        $decoded = json_decode(File::get($path), true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return [];
}

private function saveExcelImportLogs(array $logs): void
{
    $dir = storage_path('app');
    if (!File::exists($dir)) {
        File::makeDirectory($dir, 0755, true);
    }
    File::put(
        storage_path('app/kesiswaan_excel_logs.json'),
        json_encode(array_slice($logs, 0, 25), JSON_PRETTY_PRINT)
    );
}

private function formatBytesSize(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024) . ' KB';
    }
    return $bytes . ' B';
}

private function normalizeHeaderName(string $h): string
{
    $h = strtolower(trim($this->cleanExcelText($h)));
    $h = preg_replace('/\*+$/', '', $h);
    $h = preg_replace('/\s+/', ' ', $h);
    return (string) $h;
}

private function parseXlsxSheetRows(string $filePath): ?array
{
    if (!class_exists(\ZipArchive::class)) {
        return null;
    }

    $zip = new \ZipArchive();
    if ($zip->open($filePath) !== true) {
        return null;
    }

    $sharedStrings = [];
    $ssXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($ssXml !== false) {
        $sx = @simplexml_load_string($ssXml);
        if ($sx !== false) {
            foreach ($sx->si as $si) {
                $texts = [];
                if (isset($si->t)) {
                    $texts[] = (string) $si->t;
                }
                if (isset($si->r)) {
                    foreach ($si->r as $run) {
                        $texts[] = (string) $run->t;
                    }
                }
                $sharedStrings[] = implode('', $texts);
            }
        }
    }

    $sheetPath = 'xl/worksheets/sheet1.xml';
    $wbXml = $zip->getFromName('xl/workbook.xml');
    $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
    if ($wbXml !== false && $relsXml !== false) {
        $wb = @simplexml_load_string($wbXml);
        $rels = @simplexml_load_string($relsXml);
        if ($wb !== false && $rels !== false && isset($wb->sheets->sheet[0])) {
            $rAttr = $wb->sheets->sheet[0]->attributes('[http://schemas.openxmlformats.org/officeDocument/2006/relationships](http://schemas.openxmlformats.org/officeDocument/2006/relationships)');
            $rid = (string) ($rAttr['id'] ?? '');
            foreach ($rels->Relationship as $rel) {
                if ((string) $rel['Id'] === $rid) {
                    $target = ltrim((string) $rel['Target'], '/');
                    $sheetPath = str_starts_with($target, 'xl/') ? $target : ('xl/' . $target);
                    break;
                }
            }
        }
    }

    $sheetXml = $zip->getFromName($sheetPath);
    $zip->close();

    if ($sheetXml === false) {
        return null;
    }

    $colLettersToIndex = function (string $ref): int {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($ref));
        $idx = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $idx = ($idx * 26) + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $idx - 1);
    };

    $sh = @simplexml_load_string($sheetXml);
    $rows = [];
    if ($sh !== false && isset($sh->sheetData->row)) {
        foreach ($sh->sheetData->row as $row) {
            $line = [];
            foreach ($row->c as $c) {
                $cellRef = (string) ($c['r'] ?? '');
                $colIdx = $cellRef !== '' ? $colLettersToIndex($cellRef) : count($line);
                while (count($line) < $colIdx) {
                    $line[] = '';
                }

                $t = (string) ($c['t'] ?? '');
                $v = isset($c->v) ? (string) $c->v : '';
                if ($t === 's' && is_numeric($v)) {
                    $v = $sharedStrings[(int) $v] ?? '';
                } elseif ($t === 'inlineStr' && isset($c->is->t)) {
                    $v = (string) $c->is->t;
                }
                $line[$colIdx] = $this->cleanExcelText($v);
            }
            if (collect($line)->filter(fn ($val) => $val !== '')->isNotEmpty()) {
                $rows[] = $line;
            }
        }
    }

    return $rows;
}

private function parseUploadedSpreadsheetRows(UploadedFile $file): array
{
    $ext = strtolower($file->getClientOriginalExtension());
    $raw = File::get($file->getRealPath());

    if (str_contains($raw, '<Workbook') || str_contains($raw, '<ss:Workbook')) {
        $rows = [];
        $xml  = @simplexml_load_string($raw);
        if ($xml !== false) {
            $xml->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
            $xmlRows = $xml->xpath('//ss:Worksheet[1]//ss:Table//ss:Row');
            if ($xmlRows) {
                foreach ($xmlRows as $r) {
                    $line = [];
                    $colPointer = 0;
                    foreach ($r->xpath('ss:Cell') as $cell) {
                        $ssIndex = (string) ($cell['Index'] ?? '');
                        if ($ssIndex === '') {
                            $attrs = $cell->attributes('urn:schemas-microsoft-com:office:spreadsheet');
                            $ssIndex = (string) ($attrs['Index'] ?? '');
                        }
                        if ($ssIndex !== '' && is_numeric($ssIndex)) {
                            $targetIdx = ((int) $ssIndex) - 1;
                            while ($colPointer < $targetIdx) {
                                $line[] = '';
                                $colPointer++;
                            }
                        }
                        $dataNodes = $cell->xpath('ss:Data');
                        $line[] = isset($dataNodes[0]) ? $this->cleanExcelText((string) $dataNodes[0]) : '';
                        $colPointer++;
                    }
                    if (collect($line)->filter(fn ($v) => $v !== '')->isNotEmpty()) {
                        $rows[] = $line;
                    }
                }
            }
        }
        return $rows;
    }

    if ($ext === 'xlsx' || str_starts_with($raw, "PK\x03\x04")) {
        $xlsxRows = $this->parseXlsxSheetRows($file->getRealPath());
        if ($xlsxRows !== null) {
            return $xlsxRows;
        }
    }

    $rows = [];
    if (($handle = fopen($file->getRealPath(), 'r')) !== false) {
        $firstLine = fgets($handle);
        rewind($handle);
        $delimiter = (substr_count((string) $firstLine, ';') > substr_count((string) $firstLine, ',')) ? ';' : ',';
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            $line = array_map(fn ($v) => $this->cleanExcelText((string) $v), $data);
            if (collect($line)->filter(fn ($v) => $v !== '')->isNotEmpty()) {
                $rows[] = $line;
            }
        }
        fclose($handle);
    }

    return $rows;
}

private function mapSpreadsheetRowsToRecords(array $rawRows): array
{
    if (empty($rawRows)) {
        return [];
    }

    $headerRowIdx = null;
    foreach ($rawRows as $idx => $row) {
        $joined = strtolower(implode(' ', array_map(fn ($v) => (string) $v, $row)));
        if ((str_contains($joined, 'nama') || str_contains($joined, 'nama_lengkap') || str_contains($joined, 'nama lengkap')) &&
            (str_contains($joined, 'nik') || str_contains($joined, 'nisn') || str_contains($joined, 'nis') || str_contains($joined, 'nipd'))) {
            $headerRowIdx = $idx;
            break;
        }
    }

    if ($headerRowIdx === null) {
        $headerRowIdx = isset($rawRows[4]) ? 4 : 0;
    }

    $mainHdr = $rawRows[$headerRowIdx] ?? [];
    $subHdr  = $rawRows[$headerRowIdx + 1] ?? [];
    $hasSubHdr = str_contains(strtolower(implode(' ', $subHdr)), 'tahun lahir')
        || str_contains(strtolower(implode(' ', $subHdr)), 'pekerjaan')
        || str_contains(strtolower(implode(' ', $subHdr)), 'jenjang pendidikan');

    $idxMap = [];
    foreach ($mainHdr as $c => $hRaw) {
        $hNorm = $this->normalizeHeaderName((string) $hRaw);
        if ($hNorm === '') continue;

        if (in_array($hNorm, ['nama', 'nama lengkap', 'nama_lengkap'], true)) {
            $idxMap['nama'] ??= $c;
        } elseif (in_array($hNorm, ['nis', 'nipd'], true)) {
            $idxMap['nis'] ??= $c;
        } elseif (in_array($hNorm, ['nisn'], true)) {
            $idxMap['nisn'] ??= $c;
        } elseif (in_array($hNorm, ['nik', 'nik_16_digit', 'nik siswa'], true)) {
            $idxMap['nik'] ??= $c;
        } elseif (in_array($hNorm, ['no_kk', 'no kk', 'nomor kartu keluarga'], true)) {
            $idxMap['no_kk'] ??= $c;
        } elseif (in_array($hNorm, ['no_reg_akta_lahir', 'no registrasi akta lahir', 'akta lahir'], true)) {
            $idxMap['no_reg_akta_lahir'] ??= $c;
        } elseif (in_array($hNorm, ['jk', 'jenis kelamin', 'jenis_kelamin'], true)) {
            $idxMap['jk'] ??= $c;
        } elseif (in_array($hNorm, ['tempat_lahir', 'tempat lahir'], true)) {
            $idxMap['tempat_lahir'] ??= $c;
        } elseif (in_array($hNorm, ['tgl_lahir', 'tanggal_lahir', 'tanggal lahir'], true)) {
            $idxMap['tanggal_lahir'] ??= $c;
        } elseif (in_array($hNorm, ['rombel', 'rombel saat ini', 'rombel_saat_ini', 'nama rombel'], true)) {
            $idxMap['rombel'] ??= $c;
        } elseif (in_array($hNorm, ['sekolah_asal', 'sekolah asal', 'sekolah / tk asal'], true)) {
            $idxMap['sekolah_asal'] ??= $c;
        } elseif (in_array($hNorm, ['no_hp', 'no hp', 'hp', 'no_hp_wali', 'telepon', 'no_telepon', 'no telepon'], true)) {
            $idxMap['no_hp'] ??= $c;
        } elseif (in_array($hNorm, ['alamat', 'alamat lengkap'], true)) {
            $idxMap['alamat'] ??= $c;
        } elseif (in_array($hNorm, ['nama_ayah', 'nama ayah', 'nama ayah kandung'], true)) {
            $idxMap['nama_ayah'] ??= $c;
        } elseif (in_array($hNorm, ['nik_ayah', 'nik ayah'], true)) {
            $idxMap['nik_ayah'] ??= $c;
        } elseif (in_array($hNorm, ['pekerjaan_ayah', 'pekerjaan ayah'], true)) {
            $idxMap['pekerjaan_ayah'] ??= $c;
        } elseif (in_array($hNorm, ['nama_ibu', 'nama ibu', 'nama ibu kandung'], true)) {
            $idxMap['nama_ibu'] ??= $c;
        } elseif (in_array($hNorm, ['nik_ibu', 'nik ibu'], true)) {
            $idxMap['nik_ibu'] ??= $c;
        } elseif (in_array($hNorm, ['pekerjaan_ibu', 'pekerjaan ibu'], true)) {
            $idxMap['pekerjaan_ibu'] ??= $c;
        } elseif (in_array($hNorm, ['nama_wali', 'nama wali'], true)) {
            $idxMap['nama_wali'] ??= $c;
        } elseif (in_array($hNorm, ['nomor_kip', 'nomor kip', 'no kip'], true)) {
            $idxMap['nomor_kip'] ??= $c;
        } elseif (in_array($hNorm, ['alasan_layak_pip', 'alasan layak pip'], true)) {
            $idxMap['alasan_layak_pip'] ??= $c;
        } elseif (in_array($hNorm, ['layak_pip', 'layak pip', 'layak pip (usulan dari sekolah)'], true)) {
            $idxMap['layak_pip'] ??= $c;
        } elseif (in_array($hNorm, ['penerima_kip', 'penerima kip'], true)) {
            $idxMap['penerima_kip'] ??= $c;
        }
    }

    if ($hasSubHdr) {
        $section = '';
        $maxCols = max(count($mainHdr), count($subHdr));
        for ($c = 0; $c < $maxCols; $c++) {
            $topVal = strtolower(trim((string) ($mainHdr[$c] ?? '')));
            if (str_contains($topVal, 'ayah')) {
                $section = 'ayah';
            } elseif (str_contains($topVal, 'ibu')) {
                $section = 'ibu';
            } elseif (str_contains($topVal, 'wali')) {
                $section = 'wali';
            } elseif ($topVal !== '') {
                $section = '';
            }

            $sNorm = $this->normalizeHeaderName((string) ($subHdr[$c] ?? ''));
            if ($section === 'ayah') {
                if ($sNorm === 'nama') $idxMap['nama_ayah'] = $c;
                if ($sNorm === 'pekerjaan') $idxMap['pekerjaan_ayah'] = $c;
                if ($sNorm === 'nik') $idxMap['nik_ayah'] = $c;
            } elseif ($section === 'ibu') {
                if ($sNorm === 'nama') $idxMap['nama_ibu'] = $c;
                if ($sNorm === 'pekerjaan') $idxMap['pekerjaan_ibu'] = $c;
                if ($sNorm === 'nik') $idxMap['nik_ibu'] = $c;
            } elseif ($section === 'wali') {
                if ($sNorm === 'nama') $idxMap['nama_wali'] = $c;
            }
        }
    }

    $dataStartIdx = $hasSubHdr ? ($headerRowIdx + 2) : ($headerRowIdx + 1);
    $records = [];

    for ($r = $dataStartIdx; $r < count($rawRows); $r++) {
        $row = $rawRows[$r];
        if (!collect($row)->filter(fn ($v) => trim((string) $v) !== '')->isNotEmpty()) {
            continue;
        }

        $getCol = function (string $key) use ($row, $idxMap): string {
            if (!isset($idxMap[$key])) return '';
            return $this->cleanExcelText((string) ($row[$idxMap[$key]] ?? ''));
        };

        $nama = $getCol('nama');
        if ($nama === '' || is_numeric($nama)) {
            continue;
        }

        $namaAyah = $getCol('nama_ayah');
        $namaIbu  = $getCol('nama_ibu');
        $namaWali = $getCol('nama_wali') ?: ($namaAyah ?: ($namaIbu ?: 'Wali Murid'));

        $records[] = [
            'nama'              => $nama,
            'nis'               => $getCol('nis'),
            'nisn'              => $getCol('nisn'),
            'nik'               => $getCol('nik'),
            'no_kk'             => $getCol('no_kk'),
            'no_reg_akta_lahir' => $getCol('no_reg_akta_lahir'),
            'jk'                => $getCol('jk'),
            'tempat_lahir'      => $getCol('tempat_lahir'),
            'tanggal_lahir'     => $getCol('tanggal_lahir'),
            'rombel'            => $getCol('rombel'),
            'sekolah_asal'      => $getCol('sekolah_asal'),
            'no_hp'             => $getCol('no_hp'),
            'alamat'            => $getCol('alamat'),
            'nama_ayah'         => $namaAyah,
            'nik_ayah'          => $getCol('nik_ayah'),
            'pekerjaan_ayah'    => $getCol('pekerjaan_ayah'),
            'nama_ibu'          => $namaIbu,
            'nik_ibu'           => $getCol('nik_ibu'),
            'pekerjaan_ibu'     => $getCol('pekerjaan_ibu'),
            'nama_wali'         => $namaWali,
            'nomor_kip'         => $getCol('nomor_kip'),
            'alasan_layak_pip'  => $getCol('alasan_layak_pip'),
            'layak_pip'         => $getCol('layak_pip'),
            'penerima_kip'      => $getCol('penerima_kip'),
        ];
    }

    return $records;
}

private function resolveExistingKelasUntukTingkat(string $rombelRaw, ?int $tingkatEfektif): ?int
{
    $rombelClean = trim($this->cleanExcelText($rombelRaw));
    $allKelas    = Kelas::orderBy('id')->get()->filter(
        fn ($k) => $this->isValidNamaRombel((string) ($k->nama_kelas ?? ''))
    );

    if ($allKelas->isEmpty()) {
        return null;
    }

    if ($this->isValidNamaRombel($rombelClean)) {
        $exact = $allKelas->first(
            fn ($k) => strtolower(trim((string) $k->nama_kelas)) === strtolower($rombelClean)
        );
        if ($exact) {
            return (int) $exact->id;
        }
    }

    $tingkat = $tingkatEfektif;
    if ($tingkat === null && $this->isValidNamaRombel($rombelClean)) {
        if (preg_match('/^(?:kelas|kls|kl[s]?)\s*([1-6])\b/i', $rombelClean, $m)) {
            $tingkat = (int) $m[1];
        } elseif (preg_match('/\b([1-6])[a-z]?\b/i', $rombelClean, $m2)) {
            $tingkat = (int) $m2[1];
        }
    }

    if ($tingkat !== null && $tingkat >= 1 && $tingkat <= 6) {
        $matchTingkat = $allKelas->first(function ($k) use ($tingkat) {
            $kTingkat = $this->extractTingkatKelas($k);
            if ($kTingkat === $tingkat) {
                return true;
            }
            return preg_match('/^(?:kelas|kls|kl[s]?)\s*' . $tingkat . '(?:\b|[^0-9])/i', trim((string) $k->nama_kelas)) === 1;
        });

        if ($matchTingkat) {
            return (int) $matchTingkat->id;
        }
    }

    return (int) $allKelas->first()->id;
}

private function getFpdTemplateHeaders(): array
{
    return [
        ['label' => 'NAMA_LENGKAP*',     'width' => 210],
        ['label' => 'NIS*',              'width' => 115],
        ['label' => 'NISN',              'width' => 120],
        ['label' => 'NIK',               'width' => 155],
        ['label' => 'NO_KK',             'width' => 155],
        ['label' => 'NO_REG_AKTA_LAHIR', 'width' => 165],
        ['label' => 'JK*',               'width' => 60],
        ['label' => 'TEMPAT_LAHIR*',     'width' => 135],
        ['label' => 'TGL_LAHIR*',        'width' => 115],
        ['label' => 'ROMBEL',            'width' => 110],
        ['label' => 'SEKOLAH_ASAL',      'width' => 170],
        ['label' => 'NO_HP',             'width' => 130],
        ['label' => 'ALAMAT',            'width' => 230],
        ['label' => 'NAMA_AYAH',         'width' => 175],
        ['label' => 'NIK_AYAH',          'width' => 155],
        ['label' => 'PEKERJAAN_AYAH',    'width' => 145],
        ['label' => 'NAMA_IBU',          'width' => 175],
        ['label' => 'NIK_IBU',           'width' => 155],
        ['label' => 'PEKERJAAN_IBU',     'width' => 145],
        ['label' => 'NOMOR_KIP',         'width' => 125],
        ['label' => 'ALASAN_LAYAK_PIP',  'width' => 185],
        ['label' => 'LAYAK_PIP',         'width' => 95],
        ['label' => 'PENERIMA_KIP',      'width' => 105],
    ];
}

public function excelIndex(Request $request)
{
    $logs = collect($this->getExcelImportLogs());

    $totalBerhasil = (int) $logs->sum('berhasil');
    $totalGagal    = (int) $logs->sum('gagal');
    $totalDiproses = $totalBerhasil + $totalGagal;

    $sampleRows = [
        [
            'nama'              => 'Zayn Malik Al-Fatih',
            'nis'               => '262701001',
            'nisn'              => '3194021188',
            'nik'               => '3207181205190001',
            'no_kk'             => '3207181002150004',
            'no_reg_akta_lahir' => '3207-LT-12052019-0011',
            'jk'                => 'L',
            'jk_style'          => 'l',
            'tempat_lahir'      => 'Ciamis',
            'tgl_lahir'         => '2019-05-12',
            'rombel'            => 'Kls 1',
            'sekolah_asal'      => 'TK IT Al-Mujahidin',
            'no_hp'             => '081234567890',
            'alamat'            => 'Dusun Banjarwaru RT 02 RW 01, Panjalu',
            'nama_ayah'         => 'Ahmad Fauzi',
            'nik_ayah'          => '3207181503880001',
            'pekerjaan_ayah'    => 'Wiraswasta',
            'nama_ibu'          => 'Siti Aminah',
            'nik_ibu'           => '3207185207900002',
            'pekerjaan_ibu'     => 'Ibu Rumah Tangga',
            'nomor_kip'         => '',
            'alasan_layak_pip'  => '',
            'layak_pip'         => 'Tidak',
            'penerima_kip'      => 'Tidak',
        ],
        [
            'nama'              => 'Keyla Putri Azzahra',
            'nis'               => '262701002',
            'nisn'              => '(Kosongkan)',
            'nik'               => '3207185408190002',
            'no_kk'             => '3207182204160009',
            'no_reg_akta_lahir' => '3207-LT-14082019-0024',
            'jk'                => 'P',
            'jk_style'          => 'p',
            'tempat_lahir'      => 'Tasikmalaya',
            'tgl_lahir'         => '2019-08-14',
            'rombel'            => 'Kls 2',
            'sekolah_asal'      => 'TK Katolik St. Yosef',
            'no_hp'             => '085299881122',
            'alamat'            => 'Jl. Raya Panjalu No. 14',
            'nama_ayah'         => 'Budi Santoso',
            'nik_ayah'          => '3207181001870003',
            'pekerjaan_ayah'    => 'Petani',
            'nama_ibu'          => 'Rina Marlina',
            'nik_ibu'           => '3207184509890001',
            'pekerjaan_ibu'     => 'Pedagang',
            'nomor_kip'         => 'KIP-320719001',
            'alasan_layak_pip'  => 'Pemegang PKH / KKS',
            'layak_pip'         => 'Ya',
            'penerima_kip'      => 'Ya',
        ],
    ];

    return view('kesiswaan.excel.index', compact(
        'logs',
        'totalBerhasil',
        'totalGagal',
        'totalDiproses',
        'sampleRows'
    ));
}

public function excelTemplate(): Response
{
    $headers = $this->getFpdTemplateHeaders();

    $rows = [
        [
            ['value' => 'Zayn Malik Al-Fatih', 'type' => 'String', 'style' => 'CellText'],
            ['value' => '262701001', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => '3194021188', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => '3207181205190001', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => '3207181002150004', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => '3207-LT-12052019-0011', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'L', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'Ciamis', 'type' => 'String', 'style' => 'CellText'],
            ['value' => '2019-05-12', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'Kls 1', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'TK IT Al-Mujahidin', 'type' => 'String', 'style' => 'CellText'],
            ['value' => '081234567890', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'Dusun Banjarwaru RT 02 RW 01, Panjalu', 'type' => 'String', 'style' => 'CellText'],
            ['value' => 'Ahmad Fauzi', 'type' => 'String', 'style' => 'CellText'],
            ['value' => '3207181503880001', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'Wiraswasta', 'type' => 'String', 'style' => 'CellText'],
            ['value' => 'Siti Aminah', 'type' => 'String', 'style' => 'CellText'],
            ['value' => '3207185207900002', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'Ibu Rumah Tangga', 'type' => 'String', 'style' => 'CellText'],
            ['value' => '', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => '', 'type' => 'String', 'style' => 'CellText'],
            ['value' => 'Tidak', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'Tidak', 'type' => 'String', 'style' => 'CellCenter'],
        ],
        [
            ['value' => 'Keyla Putri Azzahra', 'type' => 'String', 'style' => 'CellText'],
            ['value' => '262701002', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => '', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => '3207185408190002', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => '3207182204160009', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => '3207-LT-14082019-0024', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'P', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'Tasikmalaya', 'type' => 'String', 'style' => 'CellText'],
            ['value' => '2019-08-14', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'Kls 2', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'TK Katolik St. Yosef', 'type' => 'String', 'style' => 'CellText'],
            ['value' => '085299881122', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'Jl. Raya Panjalu No. 14', 'type' => 'String', 'style' => 'CellText'],
            ['value' => 'Budi Santoso', 'type' => 'String', 'style' => 'CellText'],
            ['value' => '3207181001870003', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'Petani', 'type' => 'String', 'style' => 'CellText'],
            ['value' => 'Rina Marlina', 'type' => 'String', 'style' => 'CellText'],
            ['value' => '3207184509890001', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'Pedagang', 'type' => 'String', 'style' => 'CellText'],
            ['value' => 'KIP-320719001', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'Pemegang PKH / KKS', 'type' => 'String', 'style' => 'CellText'],
            ['value' => 'Ya', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => 'Ya', 'type' => 'String', 'style' => 'CellCenter'],
        ],
    ];

    return $this->buildExcelXmlResponse(
        'Template_Data_Siswa_SD_FPD_' . date('Y') . '.xls',
        'Template F-PD',
        'TEMPLATE IMPORT DATA SISWA LENGKAP FORMULIR F-PD (23 FIELD)',
        'Kolom bertanda (*) wajib diisi • Format tanggal YYYY-MM-DD • JK: L/P • PIP/KIP: Ya/Tidak',
        $headers,
        $rows
    );
}

public function excelExport(): Response
{
    $taAktif   = $this->getActiveTa();
    $taId      = $taAktif?->id;
    $jkMap     = DB::table('jenis_kelamin')->pluck('nama_jenis_kelamin', 'id_jenis_kelamin')->toArray();
    $siswaList = Siswa::with('riwayat_kelas.kelas')->orderBy('nama_lengkap')->get();

    $headers = $this->getFpdTemplateHeaders();

    $rows = [];
    foreach ($siswaList as $s) {
        $kls     = $this->resolveKelasSiswa($s, $taId);
        $jkLabel = strtoupper(trim((string) ($jkMap[$s->id_jenis_kelamin] ?? 'L')));
        $jkShort = str_contains($jkLabel, 'PEREMPUAN') || $jkLabel === 'P' ? 'P' : 'L';

        $rows[] = [
            ['value' => (string) $s->nama_lengkap, 'type' => 'String', 'style' => 'CellText'],
            ['value' => (string) ($s->nis ?? ''), 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => (string) ($s->nisn ?? ''), 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => (string) ($s->nik ?? ''), 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => (string) ($s->no_kk ?? ''), 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => (string) ($s->no_reg_akta_lahir ?? ''), 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => $jkShort, 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => (string) ($s->tempat_lahir ?? ''), 'type' => 'String', 'style' => 'CellText'],
            ['value' => $s->tanggal_lahir ? Carbon::parse($s->tanggal_lahir)->format('Y-m-d') : '', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => (string) ($kls?->nama_kelas ?? ''), 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => (string) ($s->sekolah_asal ?? ''), 'type' => 'String', 'style' => 'CellText'],
            ['value' => (string) ($s->no_hp ?? ''), 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => (string) ($s->alamat ?? ''), 'type' => 'String', 'style' => 'CellText'],
            ['value' => (string) ($s->nama_ayah ?? ''), 'type' => 'String', 'style' => 'CellText'],
            ['value' => (string) ($s->nik_ayah ?? ''), 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => (string) ($s->pekerjaan_ayah ?? ''), 'type' => 'String', 'style' => 'CellText'],
            ['value' => (string) ($s->nama_ibu ?? ''), 'type' => 'String', 'style' => 'CellText'],
            ['value' => (string) ($s->nik_ibu ?? ''), 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => (string) ($s->pekerjaan_ibu ?? ''), 'type' => 'String', 'style' => 'CellText'],
            ['value' => (string) ($s->nomor_kip ?? ''), 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => (string) ($s->alasan_layak_pip ?? ''), 'type' => 'String', 'style' => 'CellText'],
            ['value' => !empty($s->layak_pip) ? 'Ya' : 'Tidak', 'type' => 'String', 'style' => 'CellCenter'],
            ['value' => !empty($s->penerima_kip) ? 'Ya' : 'Tidak', 'type' => 'String', 'style' => 'CellCenter'],
        ];
    }

    return $this->buildExcelXmlResponse(
        'Data_Siswa_SD_FPD_Lengkap_' . date('Y-m-d') . '.xls',
        'Data Siswa F-PD',
        'EKSPOR DATA PESERTA DIDIK LENGKAP FORMULIR F-PD (23 FIELD)',
        'Diekspor pada: ' . now()->translatedFormat('d F Y, H:i') . ' WIB',
        $headers,
        $rows
    );
}

public function excelImport(Request $request)
{
    $request->validate([
        'file_excel'     => 'required|file|max:10240',
        'target_tingkat' => 'nullable|integer|min:1|max:6',
    ]);

    $file       = $request->file('file_excel');
    $ext        = strtolower($file->getClientOriginalExtension());
    $allowedExt = ['xlsx', 'xls', 'csv', 'txt', 'xml'];
    if (!in_array($ext, $allowedExt, true)) {
        return back()->with('error', 'Format file tidak didukung. Gunakan template .xlsx, .xls, atau .csv.');
    }

    $parsedRows = $this->parseUploadedSpreadsheetRows($file);
    $records    = $this->mapSpreadsheetRowsToRecords($parsedRows);

    if (empty($records)) {
        return back()->with('error', 'Tidak ada baris data siswa yang terbaca dari file yang diunggah.');
    }

    if (count($records) > 500) {
        return back()->with('error', 'Maksimal 500 baris siswa per unggahan. File memiliki ' . count($records) . ' baris.');
    }

    $targetTingkat = null;
    $reqTingkat = $request->input('target_tingkat');
    if ($reqTingkat !== null && $reqTingkat !== '' && in_array((int) $reqTingkat, [1, 2, 3, 4, 5, 6], true)) {
        $targetTingkat = (int) $reqTingkat;
    } elseif (preg_match('/\b(?:kelas|kls|kl[s]?)\s*([1-6])\b/i', $file->getClientOriginalName(), $mFile)) {
        $targetTingkat = (int) $mFile[1];
    }

    $jkRows    = DB::table('jenis_kelamin')->get();
    $idJkL     = $jkRows->first(fn ($r) => stripos($r->nama_jenis_kelamin, 'laki') !== false || strtoupper(trim($r->nama_jenis_kelamin)) === 'L')?->id_jenis_kelamin ?? ($jkRows->first()?->id_jenis_kelamin ?? 1);
    $idJkP     = $jkRows->first(fn ($r) => stripos($r->nama_jenis_kelamin, 'perempuan') !== false || strtoupper(trim($r->nama_jenis_kelamin)) === 'P')?->id_jenis_kelamin ?? $idJkL;
    $siswaCols = Schema::getColumnListing('siswa');

    $berhasil = 0;
    $gagal    = 0;
    $errors   = [];

    DB::transaction(function () use (
        $records,
        $targetTingkat,
        $idJkL,
        $idJkP,
        $siswaCols,
        &$berhasil,
        &$gagal,
        &$errors
    ) {
        foreach ($records as $idx => $rec) {
            $barisKe  = $idx + 1;
            $nama     = $this->cleanExcelText((string) ($rec['nama'] ?? ''));
            $nisRaw   = trim((string) ($rec['nis'] ?? ''));
            $nisnRaw  = trim((string) ($rec['nisn'] ?? ''));
            $nikRaw   = preg_replace('/\D/', '', (string) ($rec['nik'] ?? ''));
            $kkRaw    = preg_replace('/\D/', '', (string) ($rec['no_kk'] ?? ''));
            $aktaRaw  = $this->cleanExcelText((string) ($rec['no_reg_akta_lahir'] ?? ''));
            $jkRaw    = strtoupper(trim((string) ($rec['jk'] ?? '')));
            $tmpLahir = $this->cleanExcelText((string) ($rec['tempat_lahir'] ?? ''));
            $tglRaw   = trim((string) ($rec['tanggal_lahir'] ?? ''));
            $rombel   = $this->cleanExcelText((string) ($rec['rombel'] ?? ''));
            $asalSkl  = $this->cleanExcelText((string) ($rec['sekolah_asal'] ?? ''));
            $noHp     = $this->sanitizeNoHp((string) ($rec['no_hp'] ?? ''));
            $alamat   = $this->cleanExcelText((string) ($rec['alamat'] ?? ''));

            $namaAyah = $this->cleanExcelText((string) ($rec['nama_ayah'] ?? ''));
            $nikAyah  = preg_replace('/\D/', '', (string) ($rec['nik_ayah'] ?? ''));
            $pekAyah  = $this->cleanExcelText((string) ($rec['pekerjaan_ayah'] ?? ''));
            $namaIbu  = $this->cleanExcelText((string) ($rec['nama_ibu'] ?? ''));
            $nikIbu   = preg_replace('/\D/', '', (string) ($rec['nik_ibu'] ?? ''));
            $pekIbu   = $this->cleanExcelText((string) ($rec['pekerjaan_ibu'] ?? ''));

            $noKip     = $this->cleanExcelText((string) ($rec['nomor_kip'] ?? ''));
            $alasanPip = $this->cleanExcelText((string) ($rec['alasan_layak_pip'] ?? ''));
            $layakPip  = in_array(strtolower(trim((string) ($rec['layak_pip'] ?? ''))), ['ya', '1', 'true', 'y'], true);
            $terimaKip = in_array(strtolower(trim((string) ($rec['penerima_kip'] ?? ''))), ['ya', '1', 'true', 'y'], true) || $noKip !== '';

            $tingkatBaris = null;
            if ($this->isValidNamaRombel($rombel)) {
                if (preg_match('/^(?:kelas|kls|kl[s]?)\s*([1-6])\b/i', $rombel, $mRombel)) {
                    $tingkatBaris = (int) $mRombel[1];
                } elseif (preg_match('/\b([1-6])[a-z]?\b/i', $rombel, $mRombel2)) {
                    $tingkatBaris = (int) $mRombel2[1];
                }
            }

            if ($targetTingkat !== null && $tingkatBaris !== null && $tingkatBaris !== $targetTingkat) {
                $gagal++;
                $errors[] = "Data ke-{$barisKe} ({$nama}): Dilewati karena rombel '{$rombel}' bukan Kelas {$targetTingkat}.";
                continue;
            }

            if ($nama === '') {
                $gagal++;
                $errors[] = "Data ke-{$barisKe}: Nama Lengkap wajib diisi.";
                continue;
            }

            if ($nikRaw !== '' && strlen($nikRaw) !== 16) {
                $gagal++;
                $errors[] = "Data ke-{$barisKe} ({$nama}): NIK harus 16 digit (atau kosongkan jika belum ada).";
                continue;
            }

            if ($nikRaw !== '' && Siswa::where('nik', $nikRaw)->exists()) {
                $gagal++;
                $errors[] = "Data ke-{$barisKe} ({$nama}): NIK {$nikRaw} sudah terdaftar (duplikat).";
                continue;
            }

            if ($nisRaw !== '' && Siswa::where('nis', $nisRaw)->exists()) {
                $gagal++;
                $errors[] = "Data ke-{$barisKe} ({$nama}): NIS {$nisRaw} sudah terdaftar (duplikat).";
                continue;
            }

            if ($nisnRaw !== '' && Siswa::where('nisn', $nisnRaw)->exists()) {
                $gagal++;
                $errors[] = "Data ke-{$barisKe} ({$nama}): NISN {$nisnRaw} sudah terdaftar (duplikat).";
                continue;
            }

            if (!in_array($jkRaw, ['L', 'P', 'LAKI-LAKI', 'PEREMPUAN'], true)) {
                $gagal++;
                $errors[] = "Data ke-{$barisKe} ({$nama}): JK harus diisi L atau P.";
                continue;
            }

            if ($tglRaw === '') {
                $gagal++;
                $errors[] = "Data ke-{$barisKe} ({$nama}): Tanggal lahir wajib diisi.";
                continue;
            }

            try {
                $tglLahir = Carbon::parse($tglRaw)->format('Y-m-d');
            } catch (\Throwable $e) {
                $gagal++;
                $errors[] = "Data ke-{$barisKe} ({$nama}): Format tanggal lahir '{$tglRaw}' tidak valid.";
                continue;
            }

            $idJk = str_starts_with($jkRaw, 'P') ? $idJkP : $idJkL;

            $payload = [
                'nama_lengkap'     => $nama,
                'nis'              => $nisRaw !== '' ? $nisRaw : null,
                'nisn'             => $nisnRaw !== '' ? $nisnRaw : null,
                'nik'              => $nikRaw !== '' ? $nikRaw : null,
                'id_jenis_kelamin' => $idJk,
                'tempat_lahir'     => $tmpLahir !== '' ? $tmpLahir : null,
                'tanggal_lahir'    => $tglLahir,
                'status'           => 'Aktif',
            ];

            $optionalMap = [
                'no_kk'             => $kkRaw,
                'no_reg_akta_lahir' => $aktaRaw,
                'sekolah_asal'      => $asalSkl,
                'no_hp'             => $noHp,
                'alamat'            => $alamat,
                'nama_ayah'         => $namaAyah,
                'nik_ayah'          => $nikAyah,
                'pekerjaan_ayah'    => $pekAyah,
                'nama_ibu'          => $namaIbu,
                'nik_ibu'           => $nikIbu,
                'pekerjaan_ibu'     => $pekIbu,
                'nama_wali'         => $namaAyah !== '' ? $namaAyah : $namaIbu,
                'nomor_kip'         => $noKip,
                'alasan_layak_pip'  => $alasanPip,
            ];

            foreach ($optionalMap as $col => $val) {
                if ($val !== '' && in_array($col, $siswaCols, true)) {
                    $payload[$col] = $val;
                }
            }

            if (in_array('layak_pip', $siswaCols, true)) {
                $payload['layak_pip'] = $layakPip;
            }
            if (in_array('penerima_kip', $siswaCols, true)) {
                $payload['penerima_kip'] = $terimaKip;
            }

            $siswaBaru = Siswa::create($payload);

            $tingkatEfektif = $tingkatBaris ?? $targetTingkat;
            $kelasId = $this->resolveExistingKelasUntukTingkat($rombel, $tingkatEfektif);

            if ($kelasId) {
                $this->syncRiwayatKelasSiswa((int) $siswaBaru->id, $kelasId);
            }

            $berhasil++;
        }
    });

    $logId      = uniqid('imp_');
    $status     = $gagal === 0 ? 'Selesai' : ($berhasil > 0 ? 'Sebagian' : 'Gagal');
    $labelKelas = $targetTingkat ? " (Target Kelas {$targetTingkat})" : '';

    $logs = $this->getExcelImportLogs();
    array_unshift($logs, [
        'id'           => $logId,
        'nama_file'    => $file->getClientOriginalName(),
        'pengunggah'   => auth()->user()->name ?? 'Staff Kesiswaan',
        'ukuran'       => $this->formatBytesSize((int) $file->getSize()),
        'tanggal_text' => now()->translatedFormat('d M Y, H:i'),
        'berhasil'     => $berhasil,
        'gagal'        => $gagal,
        'status'       => $status,
        'errors'       => $errors,
    ]);
    $this->saveExcelImportLogs($logs);

    $this->appendKesiswaanLog(
        $file->getClientOriginalName() . $labelKelas,
        'Import Excel Siswa',
        'masuk',
        "Import selesai: {$berhasil} berhasil, {$gagal} gagal/dilewati/duplikat"
    );

    if ($berhasil > 0) {
        return redirect()->route('kesiswaan.siswa.index')
            ->with('success', "Import selesai{$labelKelas}: {$berhasil} data siswa berhasil masuk ke rombel yang sudah ada" . ($gagal > 0 ? " ({$gagal} dilewati/gagal/duplikat)." : "."));
    }

    return redirect()->route('kesiswaan.excel.index')
        ->with('error', "Tidak ada data yang berhasil diimpor{$labelKelas} ({$gagal} baris dilewati/gagal/duplikat). Cek log unggahan untuk detailnya.");
}

public function excelLogDownload(string $id): Response
{
    $log = collect($this->getExcelImportLogs())->firstWhere('id', $id);
    abort_if(!$log, 404);

    $lines = [
        'LOG IMPORT DATA SISWA VIA EXCEL',
        '==============================',
        'Nama File  : ' . ($log['nama_file'] ?? '-'),
        'Tanggal    : ' . ($log['tanggal_text'] ?? '-'),
        'Pengunggah : ' . ($log['pengunggah'] ?? '-'),
        'Hasil      : ' . ($log['berhasil'] ?? 0) . ' Berhasil • ' . ($log['gagal'] ?? 0) . ' Gagal/Dilewati',
        'Status     : ' . ($log['status'] ?? '-'),
        '',
        'Detail Catatan / Dilewati / Error:',
    ];

    if (!empty($log['errors'])) {
        foreach ($log['errors'] as $err) {
            $lines[] = '- ' . $err;
        }
    } else {
        $lines[] = '- Semua baris valid dan berhasil disimpan ke database.';
    }

    return response(implode("\n", $lines), 200, [
        'Content-Type'        => 'text/plain; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="log_import_' . $id . '.txt"',
    ]);
}
public function kirimBantuan(Request $request)
{
    $request->validate([
        'subjek'      => 'required|string|max:150',
        'pesan'       => 'required|string|max:3000',
        'halaman_url' => 'nullable|string|max:500',
    ]);

    $user = auth()->user();
    $body = implode("\n", [
        'Halo Tim Support Claver,',
        '',
        'Ada pesan bantuan baru dari Modul Kesiswaan:',
        '- Nama Akun : ' . ($user->name ?? 'Staff Kesiswaan'),
        '- Email     : ' . ($user->email ?? '-'),
        '- Halaman   : ' . ($request->input('halaman_url') ?: url()->previous()),
        '- Waktu     : ' . now('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB',
        '',
        'Isi Pesan / Kendala:',
        $request->input('pesan'),
    ]);

    try {
        \Illuminate\Support\Facades\Mail::raw($body, function ($message) use ($request, $user) {
            $message->to('Lymelll30@gmail.com')
                ->subject($request->input('subjek'));

            if (!empty($user?->email)) {
                $message->replyTo($user->email, $user->name ?? null);
            }
        });

        return back()->with('success', 'Pesan bantuan berhasil dikirim langsung ke Lymelll30@gmail.com.');
    } catch (\Throwable $e) {
        return back()->with('error', 'Gagal mengirim email otomatis. Pastikan konfigurasi MAIL_* di .env sudah aktif (' . $e->getMessage() . ').');
    }
}
}