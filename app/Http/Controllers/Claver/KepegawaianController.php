<?php

namespace App\Http\Controllers\Claver;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\JenisKelamin;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class KepegawaianController extends Controller
{
public function index()
    {
        $taAktif     = TahunAjaran::where('is_aktif', true)->first();
        $periodeText = $taAktif
            ? 'TA ' . $taAktif->tahun . ' ' . $taAktif->semester
            : 'TA 2026/2027 Ganjil';

        $guruAll = Schema::hasTable('guru')
            ? Guru::query()->get()
            : collect();

        $aktifGuru = $guruAll->filter(function ($g) {
            return (int) ($g->is_aktif ?? 1) === 1;
        });

        $guruList = $aktifGuru->filter(function ($g) {
            $jenis = strtolower((string) ($g->jenis_ptk ?? ''));
            return str_contains($jenis, 'guru') || str_contains($jenis, 'kepala sekolah') || $jenis === '';
        });

        $tendikFromGuru = $aktifGuru->reject(function ($g) use ($guruList) {
            return $guruList->contains('id', $g->id);
        });

        $tendikExtra = Schema::hasTable('tenaga_kependidikan')
            ? DB::table('tenaga_kependidikan')->get()
            : collect();

        $totalGuru   = $guruList->count();
        $totalTendik = $tendikFromGuru->count() + $tendikExtra->count();
        $totalPtk    = $totalGuru + $totalTendik;

        $ptkBaruCount = $guruAll->filter(function ($g) {
            return !empty($g->created_at) && \Carbon\Carbon::parse($g->created_at)->gte(now()->subMonths(6));
        })->count();
        $ptkBaruNote = $ptkBaruCount > 0 ? "+{$ptkBaruCount} PTK baru semester ini" : "{$totalPtk} PTK aktif terdata";

        $sertifikasi = $guruList->filter(function ($g) {
            $tunjangan = trim((string) ($g->tunjangan ?? ''));
            $serdik    = trim((string) ($g->tunjangan_serdik ?? ''));
            $cek       = $tunjangan !== '' ? $tunjangan : $serdik;
            return $cek !== '' && $cek !== '-' && strtolower($cek) !== 'tidak';
        })->count();

        $pns = $aktifGuru->filter(function ($g) {
            return str_contains(strtoupper((string) ($g->status_kepegawaian ?? '')), 'PNS');
        })->count();

        $pppk = $aktifGuru->filter(function ($g) {
            return str_contains(strtoupper((string) ($g->status_kepegawaian ?? '')), 'PPPK');
        })->count();

        $honorer = max(0, $totalPtk - $pns - $pppk);

        $persenPns     = $totalPtk > 0 ? round(($pns / $totalPtk) * 100, 1) : 0;
        $persenPppk    = $totalPtk > 0 ? round(($pppk / $totalPtk) * 100, 1) : 0;
        $persenHonorer = $totalPtk > 0 ? round(($honorer / $totalPtk) * 100, 1) : 0;

        $kgbCount = 0;
        $bupCount = 0;

        foreach ($aktifGuru as $g) {
            if (!empty($g->tanggal_lahir)) {
                try {
                    $lahir   = \Carbon\Carbon::parse($g->tanggal_lahir);
                    $bupDate = $lahir->copy()->addYears(60);
                    if ($bupDate->between(now()->subDays(1), now()->addDays(60))) {
                        $bupCount++;
                        continue;
                    }
                } catch (\Throwable $e) {
                }
            }

            if (!empty($g->tmt_pengangkatan) || !empty($g->tmt_pns)) {
                try {
                    $tmtBase      = \Carbon\Carbon::parse($g->tmt_pns ?: $g->tmt_pengangkatan);
                    $masaKerjaThn = (int) $tmtBase->diffInYears(now());
                    $nextKgb      = $tmtBase->copy()->addYears(max(2, (int) (ceil(max(1, $masaKerjaThn) / 2) * 2)));
                    if ($nextKgb->between(now()->subDays(1), now()->addDays(60))) {
                        $kgbCount++;
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        $jatuhTempoCount = $kgbCount + $bupCount;
        $partsRingkasan  = [];
        if ($kgbCount > 0) {
            $partsRingkasan[] = "{$kgbCount} KGB";
        }
        if ($bupCount > 0) {
            $partsRingkasan[] = "{$bupCount} BUP Pensiun";
        }
        $jatuhTempoRingkasan = !empty($partsRingkasan)
            ? implode(' • ', $partsRingkasan)
            : 'Tidak ada jatuh tempo 60 hari';

        // Isi bagian pengingat/panel dengan data guru
        $reminders  = [];
        $themes     = ['teal', 'blue', 'amber', 'red'];
        $tIdx       = 0;
        $sumberGuru = $guruList->isNotEmpty() ? $guruList : $aktifGuru;

        foreach ($sumberGuru->take(4) as $g) {
            $nama = trim((string) ($g->nama_lengkap ?? '-'));
            $inisial = collect(preg_split('/\s+/', $nama))
                ->filter()
                ->take(2)
                ->map(fn ($part) => mb_strtoupper(mb_substr(preg_replace('/[^A-Za-z]/', '', $part), 0, 1)))
                ->implode('') ?: 'GR';

            $mapelOrJenis = $g->mapel ?: ($g->jenis_ptk ?: 'Guru');
            $statusPeg    = $g->status_kepegawaian ?: '-';
            $gol          = $g->pangkat_golongan ?: ($g->golongan ?? '');
            $nipOrNuptk   = $g->nip ?: ($g->nuptk ?: 'Tanpa NIP/NUPTK');

            $detailParts = array_filter([
                $mapelOrJenis,
                trim("{$statusPeg} {$gol}"),
                $nipOrNuptk,
            ]);

            $reminders[] = [
                'inisial' => $inisial,
                'nama'    => $nama,
                'detail'  => implode(' • ', $detailParts),
                'badge'   => $gol ?: ($statusPeg ?: 'Aktif'),
                'aksi'    => 'Detail ›',
                'theme'   => $themes[$tIdx++ % count($themes)],
                'url'     => \Illuminate\Support\Facades\Route::has('adminclaver.gtk.show')
                    ? route('adminclaver.gtk.show', $g->id)
                    : (\Illuminate\Support\Facades\Route::has('adminclaver.gtk.index') ? route('adminclaver.gtk.index') : '#'),
            ];
        }

        $aktivitas = [];

        foreach (['riwayat_mutasi', 'mutasi_ptk', 'riwayat_kepegawaian', 'penugasan_guru'] as $tabelRiwayat) {
            if (!Schema::hasTable($tabelRiwayat)) {
                continue;
            }

            $q = DB::table($tabelRiwayat);
            if (Schema::hasColumn($tabelRiwayat, 'id')) {
                $q->orderByDesc('id');
            }

            foreach ($q->limit(5)->get() as $item) {
                $idGuruItem = $item->guru_id ?? ($item->id_guru ?? null);
                $namaItem   = $item->nama_lengkap
                    ?? $item->nama
                    ?? ($idGuruItem ? optional($guruAll->firstWhere('id', $idGuruItem))->nama_lengkap : null)
                    ?? 'Data PTK';

                $jenisItem = $item->jenis_mutasi
                    ?? $item->jenis_riwayat
                    ?? $item->jenis_penugasan
                    ?? 'Riwayat Kepegawaian';

                $ketItem = $item->no_sk
                    ?? $item->keterangan
                    ?? $item->catatan
                    ?? '-';

                $tglRaw = $item->created_at ?? ($item->tanggal_sk ?? ($item->tmt ?? null));
                $waktu  = $tglRaw ? \Carbon\Carbon::parse($tglRaw)->translatedFormat('d M Y') : 'Terbaru';

                $aktivitas[] = [
                    'nama'       => $namaItem,
                    'jenis'      => $jenisItem,
                    'theme'      => 'green',
                    'keterangan' => $ketItem,
                    'waktu'      => $waktu,
                ];
            }

            if (!empty($aktivitas)) {
                break;
            }
        }

        $sessionLogs = session('kepegawaian_riwayat_import', []);
        if (is_array($sessionLogs)) {
            foreach (array_slice($sessionLogs, 0, 5) as $log) {
                $aktivitas[] = [
                    'nama'       => $log['nama_file'] ?? 'Import Excel',
                    'jenis'      => 'Import Excel',
                    'theme'      => 'teal',
                    'keterangan' => ($log['kategori'] ?? '-') . ' • ' . ($log['hasil'] ?? '-'),
                    'waktu'      => $log['waktu'] ?? 'Baru saja',
                ];
            }
        }

        foreach ($guruAll->sortByDesc('updated_at')->take(5) as $g) {
            $aktivitas[] = [
                'nama'       => $g->nama_lengkap ?? '-',
                'jenis'      => 'Pembaruan PTK',
                'theme'      => 'blue',
                'keterangan' => ($g->jenis_ptk ?? 'PTK') . ' • ' . ($g->status_kepegawaian ?? '-'),
                'waktu'      => !empty($g->updated_at)
                    ? \Carbon\Carbon::parse($g->updated_at)->translatedFormat('d M Y')
                    : 'Terbaru',
            ];
        }

        $aktivitas = array_slice($aktivitas, 0, 8);

        return view('kepegawaian.dashboard', compact(
            'periodeText',
            'totalPtk',
            'ptkBaruNote',
            'totalGuru',
            'totalTendik',
            'sertifikasi',
            'jatuhTempoCount',
            'jatuhTempoRingkasan',
            'pns',
            'pppk',
            'honorer',
            'persenPns',
            'persenPppk',
            'persenHonorer',
            'reminders',
            'aktivitas'
        ));
    }
    public function guruIndex(Request $request)
    {
        $search   = trim((string) $request->get('search', ''));
        $golongan = trim((string) $request->get('golongan', ''));
        $serdik   = trim((string) $request->get('serdik', ''));

        if (!Schema::hasTable('guru')) {
            $guru = new \Illuminate\Pagination\LengthAwarePaginator(collect(), 0, 9, 1, [
                'path'  => $request->url(),
                'query' => $request->query(),
            ]);

            return view('kepegawaian.guru.index', compact('guru', 'search', 'golongan', 'serdik'));
        }

        $query = DB::table('guru');

        if (Schema::hasColumn('guru', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                foreach (['nama_lengkap', 'nip', 'nuptk', 'nik', 'jabatan', 'mapel', 'pangkat_golongan'] as $col) {
                    if (Schema::hasColumn('guru', $col)) {
                        $q->orWhere($col, 'like', "%{$search}%");
                    }
                }
            });
        }

        if ($golongan !== '' && Schema::hasColumn('guru', 'status_kepegawaian')) {
            if ($golongan === 'HONORER') {
                $query->where(function ($q) {
                    $q->where('status_kepegawaian', 'not like', '%PNS%')
                      ->where('status_kepegawaian', 'not like', '%PPPK%');
                });
            } else {
                $query->where('status_kepegawaian', 'like', "%{$golongan}%");
            }
        }

        if ($serdik !== '' && Schema::hasColumn('guru', 'tunjangan')) {
            if ($serdik === 'sudah') {
                $query->whereNotNull('tunjangan')->where('tunjangan', '!=', '');
            } elseif ($serdik === 'belum') {
                $query->where(function ($q) {
                    $q->whereNull('tunjangan')->orWhere('tunjangan', '');
                });
            }
        }

        if (Schema::hasColumn('guru', 'nama_lengkap')) {
            $query->orderBy('nama_lengkap');
        }

        $guru = $query->paginate(9)->withQueryString();

        return view('kepegawaian.guru.index', compact('guru', 'search', 'golongan', 'serdik'));
    }

    public function guruCreate()
    {
        $jenisKelamin = Schema::hasTable('jenis_kelamin') ? DB::table('jenis_kelamin')->get() : collect();
        $agamaList    = Schema::hasTable('agama') ? DB::table('agama')->get() : collect();
        $periodeList  = $this->ambilDaftarPeriodeSemester();

        return view('kepegawaian.guru.create', compact('jenisKelamin', 'agamaList', 'periodeList'));
    }

    public function guruStore(Request $request)
    {
        abort_unless(Schema::hasTable('guru'), 404);

        $validated = $request->validate([
            'nama_lengkap'          => 'required|string|max:255',
            'periode_id'            => 'nullable|string|max:100',
            'nuptk'                 => 'nullable|string|max:30',
            'nip'                   => 'nullable|string|max:30',
            'nik'                   => 'nullable|string|max:20',
            'no_kk'                 => 'nullable|string|max:20',
            'id_jenis_kelamin'      => 'nullable|integer',
            'id_agama'              => 'nullable|integer',
            'tempat_lahir'          => 'nullable|string|max:255',
            'tanggal_lahir'         => 'nullable|date',
            'kewarganegaraan'       => 'nullable|string|max:10',
            'nama_ibu_kandung'      => 'nullable|string|max:255',
            'alamat'                => 'nullable|string',
            'rt'                    => 'nullable|string|max:5',
            'rw'                    => 'nullable|string|max:5',
            'dusun'                 => 'nullable|string|max:255',
            'kelurahan'             => 'nullable|string|max:255',
            'kecamatan'             => 'nullable|string|max:255',
            'kode_pos'              => 'nullable|string|max:10',
            'lintang'               => 'nullable|string|max:30',
            'bujur'                 => 'nullable|string|max:30',
            'telepon'               => 'nullable|string|max:20',
            'no_hp'                 => 'nullable|string|max:20',
            'email'                 => 'nullable|email|max:255',
            'status_kepegawaian'    => 'nullable|string|max:50',
            'jenis_ptk'             => 'nullable|string|max:50',
            'tugas_tambahan'        => 'nullable|string|max:255',
            'sk_cpns'               => 'nullable|string|max:100',
            'tanggal_cpns'          => 'nullable|date',
            'sk_pengangkatan'       => 'nullable|string|max:100',
            'tmt_pengangkatan'      => 'nullable|date',
            'lembaga_pengangkatan'  => 'nullable|string|max:100',
            'pangkat_golongan'      => 'nullable|string|max:30',
            'tmt_pns'               => 'nullable|date',
            'sumber_gaji'           => 'nullable|string|max:100',
            'karpeg'                => 'nullable|string|max:50',
            'karis_karsu'           => 'nullable|string|max:50',
            'sudah_lisensi_kepsek'  => 'nullable|boolean',
            'nuks'                  => 'nullable|string|max:50',
            'pernah_diklat_kepengawasan' => 'nullable|boolean',
            'keahlian_braille'      => 'nullable|boolean',
            'keahlian_bahasa_isyarat' => 'nullable|boolean',
            'status_perkawinan'     => 'nullable|string|max:30',
            'nama_suami_istri'      => 'nullable|string|max:255',
            'nip_suami_istri'       => 'nullable|string|max:30',
            'pekerjaan_suami_istri' => 'nullable|string|max:100',
            'npwp'                  => 'nullable|string|max:30',
            'nama_wajib_pajak'      => 'nullable|string|max:255',
            'bank'                  => 'nullable|string|max:50',
            'nomor_rekening_bank'   => 'nullable|string|max:50',
            'rekening_atas_nama'    => 'nullable|string|max:255',
            'riwayat_pendidikan'    => 'nullable|string',
            'diklat'                => 'nullable|string',
            'penghargaan'           => 'nullable|string',
            'beasiswa'              => 'nullable|string',
            'tunjangan'             => 'nullable|string',
            'jabatan'               => 'nullable|string|max:255',
            'mapel'                 => 'nullable|string|max:255',
            'foto'                  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'is_aktif'              => 'nullable|boolean',
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('guru-foto', 'public');
        }

        foreach (['sudah_lisensi_kepsek', 'pernah_diklat_kepengawasan', 'keahlian_braille', 'keahlian_bahasa_isyarat', 'is_aktif'] as $boolCol) {
            $validated[$boolCol] = $request->boolean($boolCol, $boolCol === 'is_aktif');
        }

        $validated['kewarganegaraan']    = $validated['kewarganegaraan'] ?? 'ID';
        $validated['status_kepegawaian'] = $validated['status_kepegawaian'] ?? 'PNS';
        $validated['jenis_ptk']          = $validated['jenis_ptk'] ?? 'Guru';
        $validated['created_at']         = now();
        $validated['updated_at']         = now();

        if (empty($validated['id_jenis_kelamin']) && Schema::hasTable('jenis_kelamin')) {
            $firstJk = DB::table('jenis_kelamin')->first();
            if ($firstJk) {
                $validated['id_jenis_kelamin'] = $firstJk->id_jenis_kelamin ?? ($firstJk->id ?? 1);
            }
        }

        $periodeRaw = $validated['periode_id'] ?? null;

        $payload = [];
        foreach ($validated as $kolom => $nilai) {
            if ($kolom !== 'periode_id' && Schema::hasColumn('guru', $kolom)) {
                $payload[$kolom] = $nilai;
            }
        }

        $guruId = DB::table('guru')->insertGetId($payload);
        $this->simpanRelasiPeriodeGuru($guruId, $periodeRaw);

        return redirect()
            ->route('kepegawaian.guru.index')
            ->with('success', 'Data guru berhasil ditambahkan.');
    }

    public function guruShow($id)
    {
        abort_unless(Schema::hasTable('guru'), 404);

        $guru = DB::table('guru')->where('id', $id)->first();
        abort_if(!$guru, 404);

        return view('kepegawaian.guru.show', compact('guru'));
    }

    public function guruEdit($id)
    {
        abort_unless(Schema::hasTable('guru'), 404);

        $guru = DB::table('guru')->where('id', $id)->first();
        abort_if(!$guru, 404);

        $jenisKelamin = Schema::hasTable('jenis_kelamin') ? DB::table('jenis_kelamin')->get() : collect();
        $agamaList    = Schema::hasTable('agama') ? DB::table('agama')->get() : collect();
        $periodeList  = $this->ambilDaftarPeriodeSemester();

        return view('kepegawaian.guru.edit', compact('guru', 'jenisKelamin', 'agamaList', 'periodeList'));
    }

    public function guruUpdate(Request $request, $id)
    {
        abort_unless(Schema::hasTable('guru'), 404);

        $guru = DB::table('guru')->where('id', $id)->first();
        abort_if(!$guru, 404);

        $validated = $request->validate([
            'nama_lengkap'          => 'required|string|max:255',
            'periode_id'            => 'nullable|string|max:100',
            'nuptk'                 => 'nullable|string|max:30',
            'nip'                   => 'nullable|string|max:30',
            'nik'                   => 'nullable|string|max:20',
            'no_kk'                 => 'nullable|string|max:20',
            'id_jenis_kelamin'      => 'nullable|integer',
            'id_agama'              => 'nullable|integer',
            'tempat_lahir'          => 'nullable|string|max:255',
            'tanggal_lahir'         => 'nullable|date',
            'kewarganegaraan'       => 'nullable|string|max:10',
            'nama_ibu_kandung'      => 'nullable|string|max:255',
            'alamat'                => 'nullable|string',
            'rt'                    => 'nullable|string|max:5',
            'rw'                    => 'nullable|string|max:5',
            'dusun'                 => 'nullable|string|max:255',
            'kelurahan'             => 'nullable|string|max:255',
            'kecamatan'             => 'nullable|string|max:255',
            'kode_pos'              => 'nullable|string|max:10',
            'lintang'               => 'nullable|string|max:30',
            'bujur'                 => 'nullable|string|max:30',
            'telepon'               => 'nullable|string|max:20',
            'no_hp'                 => 'nullable|string|max:20',
            'email'                 => 'nullable|email|max:255',
            'status_kepegawaian'    => 'nullable|string|max:50',
            'jenis_ptk'             => 'nullable|string|max:50',
            'tugas_tambahan'        => 'nullable|string|max:255',
            'sk_cpns'               => 'nullable|string|max:100',
            'tanggal_cpns'          => 'nullable|date',
            'sk_pengangkatan'       => 'nullable|string|max:100',
            'tmt_pengangkatan'      => 'nullable|date',
            'lembaga_pengangkatan'  => 'nullable|string|max:100',
            'pangkat_golongan'      => 'nullable|string|max:30',
            'tmt_pns'               => 'nullable|date',
            'sumber_gaji'           => 'nullable|string|max:100',
            'karpeg'                => 'nullable|string|max:50',
            'karis_karsu'           => 'nullable|string|max:50',
            'sudah_lisensi_kepsek'  => 'nullable|boolean',
            'nuks'                  => 'nullable|string|max:50',
            'pernah_diklat_kepengawasan' => 'nullable|boolean',
            'keahlian_braille'      => 'nullable|boolean',
            'keahlian_bahasa_isyarat' => 'nullable|boolean',
            'status_perkawinan'     => 'nullable|string|max:30',
            'nama_suami_istri'      => 'nullable|string|max:255',
            'nip_suami_istri'       => 'nullable|string|max:30',
            'pekerjaan_suami_istri' => 'nullable|string|max:100',
            'npwp'                  => 'nullable|string|max:30',
            'nama_wajib_pajak'      => 'nullable|string|max:255',
            'bank'                  => 'nullable|string|max:50',
            'nomor_rekening_bank'   => 'nullable|string|max:50',
            'rekening_atas_nama'    => 'nullable|string|max:255',
            'riwayat_pendidikan'    => 'nullable|string',
            'diklat'                => 'nullable|string',
            'penghargaan'           => 'nullable|string',
            'beasiswa'              => 'nullable|string',
            'tunjangan'             => 'nullable|string',
            'jabatan'               => 'nullable|string|max:255',
            'mapel'                 => 'nullable|string|max:255',
            'foto'                  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'is_aktif'              => 'nullable|boolean',
        ]);

        if ($request->hasFile('foto')) {
            if (!empty($guru->foto) && Storage::disk('public')->exists($guru->foto)) {
                Storage::disk('public')->delete($guru->foto);
            }
            $validated['foto'] = $request->file('foto')->store('guru-foto', 'public');
        }

        foreach (['sudah_lisensi_kepsek', 'pernah_diklat_kepengawasan', 'keahlian_braille', 'keahlian_bahasa_isyarat', 'is_aktif'] as $boolCol) {
            $validated[$boolCol] = $request->boolean($boolCol, false);
        }

        $validated['updated_at'] = now();
        $periodeRaw = $validated['periode_id'] ?? null;

        $payload = [];
        foreach ($validated as $kolom => $nilai) {
            if ($kolom !== 'periode_id' && Schema::hasColumn('guru', $kolom)) {
                $payload[$kolom] = $nilai;
            }
        }

        DB::table('guru')->where('id', $id)->update($payload);
        $this->simpanRelasiPeriodeGuru((int) $id, $periodeRaw);

        return redirect()
            ->route('kepegawaian.guru.show', $id)
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    public function guruDestroy($id)
    {
        abort_unless(Schema::hasTable('guru'), 404);

        $guru = DB::table('guru')->where('id', $id)->first();
        abort_if(!$guru, 404);

        if (Schema::hasColumn('guru', 'deleted_at')) {
            DB::table('guru')->where('id', $id)->update([
                'deleted_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            if (!empty($guru->foto) && Storage::disk('public')->exists($guru->foto)) {
                Storage::disk('public')->delete($guru->foto);
            }
            DB::table('guru')->where('id', $id)->delete();
        }

        return redirect()
            ->route('kepegawaian.guru.index')
            ->with('success', 'Data guru berhasil dihapus.');
    }

    public function tendikIndex(Request $request)
    {
        $query = Guru::with(['jenis_kelamin', 'agama'])
            ->whereNotIn('jenis_ptk', ['Guru', 'Kepala Sekolah']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%")
                  ->orWhere('nuptk', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('jenis_ptk', 'like', "%{$search}%")
                  ->orWhere('tugas_tambahan', 'like', "%{$search}%");
            });
        }

        if ($request->filled('unit_kerja')) {
            $unit = $request->unit_kerja;
            $query->where(function ($q) use ($unit) {
                $q->where('jenis_ptk', 'like', "%{$unit}%")
                  ->orWhere('tugas_tambahan', 'like', "%{$unit}%");
            });
        }

        if ($request->filled('status_pegawai')) {
            $status = $request->status_pegawai;
            if ($status === 'PNS') {
                $query->where('status_kepegawaian', 'PNS');
            } elseif ($status === 'PPPK') {
                $query->where('status_kepegawaian', 'PPPK');
            } elseif ($status === 'HONORER') {
                $query->whereNotIn('status_kepegawaian', ['PNS', 'PPPK']);
            }
        }

        $tendik = $query->orderBy('nama_lengkap', 'asc')->paginate(6)->withQueryString();

        return view('kepegawaian.tendik.index', compact('tendik'));
    }

    public function tendikCreate()
    {
        $jenisKelamin = JenisKelamin::all();
        return view('kepegawaian.tendik.create', compact('jenisKelamin'));
    }

    public function tendikStore(Request $request)
    {
        $request->validate([
            'nama_lengkap'       => 'required|string|max:150',
            'id_jenis_kelamin'   => 'required|exists:jenis_kelamin,id_jenis_kelamin',
            'jenis_ptk'          => 'required|string|max:80',
            'status_kepegawaian' => 'required|string|max:50',
            'nip'                => 'nullable|string|max:30|unique:guru,nip',
            'nuptk'              => 'nullable|string|max:30|unique:guru,nuptk',
            'file_sk'            => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'nip.unique'         => 'NIP tersebut sudah terdaftar pada pegawai lain.',
            'nuptk.unique'       => 'NUPTK tersebut sudah terdaftar pada pegawai lain.',
            'file_sk.max'        => 'Ukuran file foto/SK maksimal 5 MB.',
            'file_sk.mimes'      => 'Format file harus berupa PDF, JPG, JPEG, atau PNG.',
        ]);

        $taAktif = TahunAjaran::aktif()->first() ?? TahunAjaran::orderByDesc('id')->first();

        $data = [
            'nama_lengkap'       => $request->nama_lengkap,
            'id_jenis_kelamin'   => $request->id_jenis_kelamin,
            'jenis_ptk'          => $request->jenis_ptk,
            'mapel'              => null,
            'nip'                => $request->nip,
            'nuptk'              => $request->nuptk,
            'status_kepegawaian' => $request->status_kepegawaian,
            'pangkat_golongan'   => $request->pangkat_golongan,
            'tugas_tambahan'     => $request->tugas_tambahan,
            'tmt_pengangkatan'   => $request->tmt_pengangkatan,
            'sk_pengangkatan'    => $request->sk_pengangkatan,
            'is_aktif'           => true,
        ];

        if (Schema::hasColumn('guru', 'id_tahun_ajaran') && $taAktif) {
            $data['id_tahun_ajaran'] = $taAktif->id;
        }

        if ($request->hasFile('file_sk')) {
            $data['foto'] = $request->file('file_sk')->store('sk-guru', 'public');
        }

        Guru::create($data);

        return redirect()->route('kepegawaian.tendik.index')
            ->with('success', 'Data Tenaga Kependidikan baru berhasil ditambahkan.');
    }

    public function tendikShow($id)
    {
        $tendik = Guru::with(['jenis_kelamin', 'agama'])->findOrFail($id);
        return view('kepegawaian.tendik.show', compact('tendik'));
    }

    public function tendikEdit($id)
    {
        $tendik       = Guru::findOrFail($id);
        $jenisKelamin = JenisKelamin::all();
        return view('kepegawaian.tendik.edit', compact('tendik', 'jenisKelamin'));
    }

    public function tendikUpdate(Request $request, $id)
    {
        $tendik = Guru::findOrFail($id);

        $request->validate([
            'nama_lengkap'       => 'required|string|max:150',
            'id_jenis_kelamin'   => 'required|exists:jenis_kelamin,id_jenis_kelamin',
            'jenis_ptk'          => 'required|string|max:80',
            'status_kepegawaian' => 'required|string|max:50',
            'nip'                => 'nullable|string|max:30|unique:guru,nip,' . $tendik->id,
            'nuptk'              => 'nullable|string|max:30|unique:guru,nuptk,' . $tendik->id,
            'file_sk'            => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'nip.unique'         => 'NIP tersebut sudah terdaftar pada pegawai lain.',
            'nuptk.unique'       => 'NUPTK tersebut sudah terdaftar pada pegawai lain.',
            'file_sk.max'        => 'Ukuran file foto/SK maksimal 5 MB.',
            'file_sk.mimes'      => 'Format file harus berupa PDF, JPG, JPEG, atau PNG.',
        ]);

        $data = [
            'nama_lengkap'       => $request->nama_lengkap,
            'id_jenis_kelamin'   => $request->id_jenis_kelamin,
            'jenis_ptk'          => $request->jenis_ptk,
            'nip'                => $request->nip,
            'nuptk'              => $request->nuptk,
            'status_kepegawaian' => $request->status_kepegawaian,
            'pangkat_golongan'   => $request->pangkat_golongan,
            'tugas_tambahan'     => $request->tugas_tambahan,
            'tmt_pengangkatan'   => $request->tmt_pengangkatan,
            'sk_pengangkatan'    => $request->sk_pengangkatan,
        ];

        if ($request->hasFile('file_sk')) {
            $data['foto'] = $request->file('file_sk')->store('sk-guru', 'public');
        }

        $tendik->update($data);

        return redirect()->route('kepegawaian.tendik.index')
            ->with('success', "Data Tendik {$tendik->nama_lengkap} berhasil diperbarui.");
    }

    public function tendikDestroy($id)
    {
        $tendik = Guru::findOrFail($id);
        $nama   = $tendik->nama_lengkap;
        $tendik->delete();

        return redirect()->route('kepegawaian.tendik.index')
            ->with('success', "Data Tendik {$nama} berhasil dihapus.");
    }

    public function periodeIndex(Request $request)
    {
        $hasColumn = Schema::hasColumn('guru', 'id_tahun_ajaran');

        $query = TahunAjaran::query();

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('tahun', 'like', "%{$search}%")
                  ->orWhere('semester', 'like', "%{$search}%");
            });
        }

        $listTa  = $query->orderByDesc('is_aktif')->orderByDesc('tahun')->orderByDesc('id')->get();
        $taAktif = TahunAjaran::aktif()->first() ?? $listTa->first();

        $totalGuruAktif   = 0;
        $totalTendikAktif = 0;

        if ($taAktif) {
            $guruQuery = Guru::where('is_aktif', true);
            if ($hasColumn) {
                $extraIds = method_exists($this, 'getGuruIdsByPeriode')
                    ? $this->getGuruIdsByPeriode('tahun_ajaran', $taAktif->id)
                    : [];

                $guruQuery->where(function ($q) use ($taAktif, $extraIds) {
                    $q->where('id_tahun_ajaran', $taAktif->id);
                    if (!empty($extraIds)) {
                        $q->orWhereIn('id', $extraIds);
                    }
                });
            }

            $totalGuruAktif = (clone $guruQuery)
                ->whereIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])
                ->count();

            $totalTendikAktif = (clone $guruQuery)
                ->whereNotIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])
                ->count();
        }

        $totalPtkAktif = $totalGuruAktif + $totalTendikAktif;

        $masaBerlaku = ($taAktif?->tanggal_mulai && $taAktif?->tanggal_selesai)
            ? $taAktif->tanggal_mulai->translatedFormat('d F Y') . ' s.d. ' . $taAktif->tanggal_selesai->translatedFormat('d F Y')
            : (($taAktif?->semester ?? 'Ganjil') === 'Ganjil' ? 'Semester Ganjil (Juli – Desember)' : 'Semester Genap (Januari – Juni)');

        $periodeAktif = [
            'id'            => $taAktif?->id ?? 1,
            'judul'         => 'Tahun Ajaran ' . ($taAktif?->tahun ?? '-') . ' — Semester ' . ($taAktif?->semester ?? '-'),
            'no_sk'         => $taAktif?->no_sk ?? '421.3/118-SMAN1/VII/2026',
            'masa_berlaku'  => $masaBerlaku,
            'ringkasan_ptk' => "{$totalPtkAktif} PTK Terdaftar ({$totalGuruAktif} Guru, {$totalTendikAktif} Tendik)",
        ];

        $daftarPeriode = $listTa->map(function ($ta) use ($taAktif, $hasColumn) {
            if ($ta->is_aktif) {
                $status = 'aktif';
            } elseif ($taAktif && $ta->id > $taAktif->id) {
                $status = 'terjadwal';
            } else {
                $status = 'arsip';
            }

            $extraIds = method_exists($this, 'getGuruIdsByPeriode')
                ? $this->getGuruIdsByPeriode('tahun_ajaran', $ta->id)
                : [];

            $ptkQuery = Guru::where('is_aktif', true);
            if ($hasColumn) {
                $ptkQuery->where(function ($q) use ($ta, $extraIds) {
                    $q->where('id_tahun_ajaran', $ta->id);
                    if (!empty($extraIds)) {
                        $q->orWhereIn('id', $extraIds);
                    }
                });
            } elseif (!empty($extraIds)) {
                $ptkQuery->whereIn('id', $extraIds);
            }

            $jumlahPtk = $ptkQuery->count();

            $rentang = ($ta->tanggal_mulai && $ta->tanggal_selesai)
                ? $ta->tanggal_mulai->translatedFormat('d M') . ' – ' . $ta->tanggal_selesai->translatedFormat('d M')
                : ($ta->semester === 'Ganjil' ? '14 Jul – 19 Des' : '04 Jan – 18 Jun');

            return [
                'id'       => $ta->id,
                'judul'    => "TA {$ta->tahun} — Semester {$ta->semester}",
                'sub_info' => "{$jumlahPtk} PTK Terdaftar • " . ($status === 'aktif' ? 'Periode Acuan Aktif' : ($status === 'terjadwal' ? 'Terjadwal dari Admin Claver' : 'Arsip Tahun Ajaran')),
                'no_sk'    => $ta->no_sk ?? ($status === 'terjadwal' ? 'Belum Diterbitkan' : '421.3/118-SMAN1/VII/2026'),
                'rentang'  => $rentang,
                'status'   => $status,
            ];
        })->toArray();

        return view('kepegawaian.periode.index', compact('periodeAktif', 'daftarPeriode'));
    }

    public function periodeShow($id)
    {
        $ta = TahunAjaran::find($id);

        if ($ta) {
            $statusLabel = $ta->is_aktif
                ? 'Aktif'
                : (TahunAjaran::aktif()->first() && $ta->id > TahunAjaran::aktif()->first()->id ? 'Terjadwal' : 'Selesai / Arsip');

            $periode = [
                'id'     => $ta->id,
                'tabel'  => 'tahun_ajaran',
                'label'  => "Tahun Ajaran {$ta->tahun} — Semester {$ta->semester}",
                'status' => $statusLabel,
            ];
        } else {
            $periode = [
                'id'     => $id,
                'tabel'  => 'tahun_ajaran',
                'label'  => "Periode #{$id}",
                'status' => '',
            ];
        }

        $guruIds = method_exists($this, 'getGuruIdsByPeriode')
            ? $this->getGuruIdsByPeriode('tahun_ajaran', $id)
            : [];

        $daftarGuru   = collect();
        $guruTersedia = collect();

        if (Schema::hasTable('guru')) {
            $query = DB::table('guru');
            if (Schema::hasColumn('guru', 'deleted_at')) {
                $query->whereNull('deleted_at');
            }

            $query->where(function ($q) use ($id, $guruIds) {
                $hasCondition = false;
                if (is_numeric($id)) {
                    $pid = (int) $id;
                    foreach (['id_tahun_ajaran', 'tahun_ajaran_id', 'periode_id', 'id_periode', 'semester_id', 'id_semester'] as $col) {
                        if (Schema::hasColumn('guru', $col)) {
                            if (!$hasCondition) {
                                $q->where($col, $pid);
                                $hasCondition = true;
                            } else {
                                $q->orWhere($col, $pid);
                            }
                        }
                    }
                }

                if (!empty($guruIds)) {
                    if (!$hasCondition) {
                        $q->whereIn('id', $guruIds);
                        $hasCondition = true;
                    } else {
                        $q->orWhereIn('id', $guruIds);
                    }
                }

                if (!$hasCondition) {
                    $q->whereRaw('1 = 0');
                }
            });

            if (Schema::hasColumn('guru', 'nama_lengkap')) {
                $query->orderBy('nama_lengkap', 'asc');
            } elseif (Schema::hasColumn('guru', 'id')) {
                $query->orderBy('id', 'asc');
            }

            $daftarGuru     = $query->get();
            $sudahTerdaftar = $daftarGuru->pluck('id')->map(fn ($v) => (int) $v)->all();

            $availQuery = DB::table('guru');
            if (Schema::hasColumn('guru', 'deleted_at')) {
                $availQuery->whereNull('deleted_at');
            }
            if (!empty($sudahTerdaftar)) {
                $availQuery->whereNotIn('id', $sudahTerdaftar);
            }
            if (Schema::hasColumn('guru', 'nama_lengkap')) {
                $availQuery->orderBy('nama_lengkap', 'asc');
            } elseif (Schema::hasColumn('guru', 'id')) {
                $availQuery->orderBy('id', 'asc');
            }
            $guruTersedia = $availQuery->get();
        }

        $periodeObj = (object) $periode;

        return view('kepegawaian.periode.show', compact('periodeObj', 'periode', 'daftarGuru', 'guruTersedia'));
    }

    public function periodeTambahGuru(Request $request, $id)
    {
        abort_unless(Schema::hasTable('guru'), 404);

        $request->validate([
            'guru_id' => 'required|integer',
        ]);

        $guruId = (int) $request->guru_id;
        $guru   = DB::table('guru')->where('id', $guruId)->first();
        abort_if(!$guru, 404);

        $existingIds = method_exists($this, 'getGuruIdsByPeriode')
            ? $this->getGuruIdsByPeriode('tahun_ajaran', $id)
            : [];

        if (is_numeric($id)) {
            $pid = (int) $id;
            foreach (['id_tahun_ajaran', 'tahun_ajaran_id', 'periode_id', 'id_periode', 'semester_id', 'id_semester'] as $col) {
                if (Schema::hasColumn('guru', $col)) {
                    $adaDiKolom = DB::table('guru')
                        ->where('id', $guruId)
                        ->where($col, $pid)
                        ->exists();
                    if ($adaDiKolom) {
                        $existingIds[] = $guruId;
                    }
                }
            }
        }

        if (in_array($guruId, array_map('intval', $existingIds), true)) {
            return redirect()
                ->route('kepegawaian.periode.show', $id)
                ->with('error', ($guru->nama_lengkap ?? 'Guru') . ' sudah terdaftar di periode ini.');
        }

        if (method_exists($this, 'kaitkanGuruKePeriode')) {
            try {
                $this->kaitkanGuruKePeriode($guruId, 'tahun_ajaran', $id);
            } catch (\ArgumentCountError $e) {
                $this->kaitkanGuruKePeriode($guruId, 'tahun_ajaran:' . $id);
            }
        }

        if (is_numeric($id)) {
            $pid = (int) $id;
            $updateCols = [];
            foreach (['tahun_ajaran_id', 'id_tahun_ajaran', 'periode_id', 'id_periode', 'semester_id', 'id_semester'] as $col) {
                if (Schema::hasColumn('guru', $col) && is_null($guru->{$col} ?? null)) {
                    $updateCols[$col] = $pid;
                }
            }
            if (!empty($updateCols)) {
                DB::table('guru')->where('id', $guruId)->update($updateCols);
            }
        }

        return redirect()
            ->route('kepegawaian.periode.show', $id)
            ->with('success', ($guru->nama_lengkap ?? 'Guru') . ' berhasil ditambahkan ke periode ini.');
    }

    public function mutasiIndex(Request $request)
    {
        $kategori = $request->get('kategori', 'semua');
        $search   = trim((string) $request->get('search', ''));

        $rows = collect();
        $kpi  = [
            'masuk'     => 0,
            'keluar'    => 0,
            'penugasan' => 0,
            'draft'     => 0,
        ];

        if (Schema::hasTable('mutasi_ptk')) {
            $hasJenis  = Schema::hasColumn('mutasi_ptk', 'jenis');
            $hasStatus = Schema::hasColumn('mutasi_ptk', 'status');
            $hasNoSk   = Schema::hasColumn('mutasi_ptk', 'no_sk');
            $hasTmt    = Schema::hasColumn('mutasi_ptk', 'tmt');

            $allRows = DB::table('mutasi_ptk')->get();

            if ($hasJenis) {
                $kpi['masuk'] = $allRows->filter(
                    fn ($r) => str_contains(strtoupper((string) ($r->jenis ?? '')), 'MASUK')
                )->count();

                $kpi['keluar'] = $allRows->filter(
                    fn ($r) => str_contains(strtoupper((string) ($r->jenis ?? '')), 'KELUAR')
                )->count();

                $kpi['penugasan'] = $allRows->filter(function ($r) {
                    $j = strtoupper((string) ($r->jenis ?? ''));
                    return str_contains($j, 'PENUGASAN')
                        || str_contains($j, 'PROMOSI')
                        || str_contains($j, 'ROTASI');
                })->count();
            }

            $kpi['draft'] = $allRows->filter(function ($r) use ($hasStatus, $hasNoSk) {
                $statusDraft = $hasStatus ? (($r->status ?? '') === 'draft') : false;
                $noSkKosong  = $hasNoSk ? empty($r->no_sk) : false;
                return $statusDraft || $noSkKosong;
            })->count();

            $query = DB::table('mutasi_ptk');

            if ($hasTmt) {
                $query->orderByDesc('tmt');
            }
            if (Schema::hasColumn('mutasi_ptk', 'id')) {
                $query->orderByDesc('id');
            }

            if ($hasJenis) {
                if ($kategori === 'masuk') {
                    $query->where('jenis', 'like', '%MASUK%');
                } elseif ($kategori === 'keluar') {
                    $query->where('jenis', 'like', '%KELUAR%');
                } elseif ($kategori === 'penugasan') {
                    $query->where(function ($q) {
                        $q->where('jenis', 'like', '%PENUGASAN%')
                          ->orWhere('jenis', 'like', '%PROMOSI%')
                          ->orWhere('jenis', 'like', '%ROTASI%');
                    });
                }
            }

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    foreach (['nama_ptk', 'asal_unit', 'tujuan_unit', 'no_sk'] as $col) {
                        if (Schema::hasColumn('mutasi_ptk', $col)) {
                            $q->orWhere($col, 'like', "%{$search}%");
                        }
                    }
                });
            }

            $rows = $query->get();
        }

        $records = $rows->map(function ($row) {
            $jenisUpper = strtoupper((string) ($row->jenis ?? 'MUTASI MASUK'));
            $isDraft    = (($row->status ?? '') === 'draft') || empty($row->no_sk);

            if (str_contains($jenisUpper, 'KELUAR')) {
                $theme      = 'red';
                $badgeJenis = 'MUTASI KELUAR';
                $dariLabel  = 'UNIT ASAL';
                $keLabel    = 'INSTANSI TUJUAN';
                $keSub      = $row->keterangan ?? 'Arsip PTK';
                $keSubColor = 'text-red';
            } elseif (str_contains($jenisUpper, 'PROMOSI')) {
                $theme      = 'blue';
                $badgeJenis = 'PROMOSI JABATAN';
                $dariLabel  = 'JABATAN LAMA';
                $keLabel    = 'JABATAN BARU';
                $keSub      = $row->keterangan ?? 'Koordinator SDM & Dapodik';
                $keSubColor = '';
            } elseif (str_contains($jenisUpper, 'PENUGASAN') || str_contains($jenisUpper, 'ROTASI')) {
                $theme      = 'amber';
                $badgeJenis = 'PENUGASAN TAMBAHAN';
                $dariLabel  = 'BEBAN SEBELUMNYA';
                $keLabel    = 'PENUGASAN BARU';
                $keSub      = $row->keterangan ?? 'Total Menjadi 24 JTM ✓';
                $keSubColor = 'text-green';
            } else {
                $theme      = 'green';
                $badgeJenis = 'MUTASI MASUK';
                $dariLabel  = 'INSTANSI ASAL';
                $keLabel    = 'PENEMPATAN BARU';
                $keSub      = $row->keterangan ?? '26 JTM / Minggu (Aktif)';
                $keSubColor = 'text-green';
            }

            $nama    = $row->nama_ptk ?? 'PTK';
            $parts   = preg_split('/\s+/', trim($nama));
            $inisial = strtoupper(
                substr($parts[0] ?? 'P', 0, 1) .
                (isset($parts[1]) ? substr($parts[1], 0, 1) : substr($parts[0] ?? 'T', 1, 1))
            );

            $tmtFormatted = !empty($row->tmt)
                ? \Carbon\Carbon::parse($row->tmt)->translatedFormat('d M Y')
                : '-';

            return [
                'id'           => $row->id ?? 0,
                'theme'        => $theme,
                'badge_jenis'  => $badgeJenis,
                'tmt'          => $tmtFormatted,
                'tmt_raw'      => $row->tmt ?? '',
                'status_style' => $isDraft ? 'amber' : (str_contains($jenisUpper, 'KELUAR') ? 'slate' : 'green'),
                'status_label' => $isDraft ? 'Menunggu TTD' : (str_contains($jenisUpper, 'KELUAR') ? 'Arsip PTK' : 'Disahkan ✓'),
                'inisial'      => $inisial,
                'nama'         => $nama,
                'identitas'    => $row->identitas ?? 'PTK Terdaftar • Aktif',
                'dari_label'   => $dariLabel,
                'dari_val'     => $row->asal_unit ?? '-',
                'no_sk'        => $row->no_sk ?? 'Draft SK Belum Diterbitkan',
                'no_sk_raw'    => $row->no_sk ?? '',
                'ke_label'     => $keLabel,
                'ke_val'       => $row->tujuan_unit ?? '-',
                'ke_sub'       => $keSub,
                'ke_sub_color' => $keSubColor,
                'is_draft'     => $isDraft,
            ];
        })->toArray();

        $queryGuru = Guru::query();
        if (Schema::hasColumn('guru', 'is_aktif')) {
            $queryGuru->where('is_aktif', true);
        }
        $daftarPtk = $queryGuru->orderBy('nama_lengkap', 'asc')->get();

        return view('kepegawaian.mutasi.index', compact('records', 'kategori', 'daftarPtk', 'kpi'));
    }

    public function mutasiCreate()
    {
        $queryGuru = Guru::query();
        if (Schema::hasColumn('guru', 'is_aktif')) {
            $queryGuru->where('is_aktif', true);
        }
        $daftarPtk = $queryGuru->orderBy('nama_lengkap', 'asc')->get();

        return view('kepegawaian.mutasi.create', compact('daftarPtk'));
    }

    public function mutasiStore(Request $request)
    {
        if (!Schema::hasTable('mutasi_ptk')) {
            return back()->withErrors(['db' => 'Tabel mutasi_ptk belum ada di database.'])->withInput();
        }

        $validated = $request->validate([
            'nama_ptk'    => 'required|string|max:150',
            'jenis'       => 'required|string|max:100',
            'tmt'         => 'required|date',
            'asal_unit'   => 'required|string|max:150',
            'tujuan_unit' => 'required|string|max:150',
            'no_sk'       => 'nullable|string|max:120',
            'keterangan'  => 'nullable|string|max:255',
        ]);

        $guru    = Guru::where('nama_lengkap', $validated['nama_ptk'])->first();
        $taAktif = TahunAjaran::aktif()->first() ?? TahunAjaran::orderByDesc('id')->first();

        $calonData = [
            'guru_id'         => $guru?->id,
            'nama_ptk'        => $validated['nama_ptk'],
            'identitas'       => $guru
                ? (($guru->nip ? 'NIP. ' . $guru->nip : ($guru->nuptk ? 'NUPTK. ' . $guru->nuptk : '-')) . ' • ' . ($guru->status_kepegawaian ?? 'Aktif'))
                : 'PTK Terdaftar',
            'jenis'           => strtoupper($validated['jenis']),
            'jenis_aksi'      => $validated['jenis'],
            'tmt'             => $validated['tmt'],
            'asal_unit'       => $validated['asal_unit'],
            'instansi_asal'   => $validated['asal_unit'],
            'tujuan_unit'     => $validated['tujuan_unit'],
            'penempatan_baru' => $validated['tujuan_unit'],
            'no_sk'           => $validated['no_sk'] ?: null,
            'keterangan'      => $validated['keterangan'] ?? null,
            'status'          => !empty($validated['no_sk']) ? 'disahkan' : 'draft',
            'id_tahun_ajaran' => $taAktif?->id,
            'created_at'      => now(),
            'updated_at'      => now(),
        ];

        $payload = [];
        foreach ($calonData as $kolom => $nilai) {
            if (Schema::hasColumn('mutasi_ptk', $kolom)) {
                $payload[$kolom] = $nilai;
            }
        }

        DB::table('mutasi_ptk')->insert($payload);

        return redirect()
            ->route('kepegawaian.mutasi.index')
            ->with('success', 'Catatan mutasi / penugasan PTK berhasil disimpan.');
    }

    public function mutasiShow($id)
    {
        abort_unless(Schema::hasTable('mutasi_ptk'), 404);

        $mutasi = DB::table('mutasi_ptk')->where('id', $id)->first();
        abort_if(!$mutasi, 404);

        $guru = !empty($mutasi->guru_id) ? Guru::find($mutasi->guru_id) : null;

        $kepalaSekolah = null;
        if (Schema::hasTable('guru')) {
            $ksQuery = DB::table('guru');

            if (Schema::hasColumn('guru', 'deleted_at')) {
                $ksQuery->whereNull('deleted_at');
            }

            if (Schema::hasColumn('guru', 'is_aktif')) {
                $ksQuery->orderByDesc('is_aktif');
            }

            $ksQuery->where(function ($q) {
                $hasFilter = false;
                foreach (['jabatan', 'jenis_ptk', 'peran', 'role', 'tugas_tambahan', 'status_jabatan'] as $col) {
                    if (Schema::hasColumn('guru', $col)) {
                        if (!$hasFilter) {
                            $q->whereRaw("LOWER({$col}) LIKE ?", ['%kepala sekolah%']);
                            $hasFilter = true;
                        } else {
                            $q->orWhereRaw("LOWER({$col}) LIKE ?", ['%kepala sekolah%']);
                        }
                    }
                }

                if (!$hasFilter) {
                    $q->whereRaw('1 = 0');
                }
            });

            if (Schema::hasColumn('guru', 'id')) {
                $ksQuery->orderByDesc('id');
            }

            $kepalaSekolah = $ksQuery->first();
        }

        $namaKepalaSekolah = $kepalaSekolah->nama_lengkap
            ?? ($kepalaSekolah->nama ?? 'Kepala Sekolah');

        $nipKepalaSekolah = $kepalaSekolah->nip
            ?? ($kepalaSekolah->nuptk ?? null);

        return view('kepegawaian.mutasi.show', compact(
            'mutasi',
            'guru',
            'kepalaSekolah',
            'namaKepalaSekolah',
            'nipKepalaSekolah'
        ));
    }

    public function mutasiEdit($id)
    {
        abort_unless(Schema::hasTable('mutasi_ptk'), 404);

        $mutasi = DB::table('mutasi_ptk')->where('id', $id)->first();
        abort_if(!$mutasi, 404);

        $queryGuru = Guru::query();
        if (Schema::hasColumn('guru', 'is_aktif')) {
            $queryGuru->where('is_aktif', true);
        }
        $daftarPtk = $queryGuru->orderBy('nama_lengkap', 'asc')->get();

        return view('kepegawaian.mutasi.edit', compact('mutasi', 'daftarPtk'));
    }

    public function mutasiUpdate(Request $request, $id)
    {
        abort_unless(Schema::hasTable('mutasi_ptk'), 404);

        $mutasi = DB::table('mutasi_ptk')->where('id', $id)->first();
        abort_if(!$mutasi, 404);

        $validated = $request->validate([
            'nama_ptk'    => 'required|string|max:150',
            'jenis'       => 'required|string|max:100',
            'tmt'         => 'required|date',
            'asal_unit'   => 'required|string|max:150',
            'tujuan_unit' => 'required|string|max:150',
            'no_sk'       => 'nullable|string|max:120',
            'keterangan'  => 'nullable|string|max:255',
            'file_sk'     => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $guru     = Guru::where('nama_lengkap', $validated['nama_ptk'])->first();
        $noSkBaru = $validated['no_sk'] ?: ($mutasi->no_sk ?? null);

        $calonUpdate = [
            'guru_id'         => $guru?->id ?? ($mutasi->guru_id ?? null),
            'nama_ptk'        => $validated['nama_ptk'],
            'identitas'       => $guru
                ? (($guru->nip ? 'NIP. ' . $guru->nip : ($guru->nuptk ? 'NUPTK. ' . $guru->nuptk : '-')) . ' • ' . ($guru->status_kepegawaian ?? 'Aktif'))
                : ($mutasi->identitas ?? 'PTK Terdaftar'),
            'jenis'           => strtoupper($validated['jenis']),
            'jenis_aksi'      => $validated['jenis'],
            'tmt'             => $validated['tmt'],
            'asal_unit'       => $validated['asal_unit'],
            'instansi_asal'   => $validated['asal_unit'],
            'tujuan_unit'     => $validated['tujuan_unit'],
            'penempatan_baru' => $validated['tujuan_unit'],
            'no_sk'           => $noSkBaru,
            'keterangan'      => $validated['keterangan'] ?? ($mutasi->keterangan ?? null),
            'status'          => !empty($noSkBaru) ? 'disahkan' : 'draft',
            'updated_at'      => now(),
        ];

        if ($request->hasFile('file_sk')) {
            $calonUpdate['file_sk'] = $request->file('file_sk')->store('sk-mutasi', 'public');
        }

        $payload = [];
        foreach ($calonUpdate as $kolom => $nilai) {
            if (Schema::hasColumn('mutasi_ptk', $kolom)) {
                $payload[$kolom] = $nilai;
            }
        }

        DB::table('mutasi_ptk')->where('id', $id)->update($payload);

        return redirect()->route('kepegawaian.mutasi.index')
            ->with('success', 'Data mutasi / penugasan berhasil diperbarui.');
    }

    public function mutasiSahkan($id)
    {
        abort_unless(Schema::hasTable('mutasi_ptk'), 404);

        $mutasi = DB::table('mutasi_ptk')->where('id', $id)->first();
        abort_if(!$mutasi, 404);

        $nomorSk = $mutasi->no_sk ?? null;
        if (empty($nomorSk)) {
            $nomorSk = '421.3/' . str_pad((string) $mutasi->id, 3, '0', STR_PAD_LEFT) . '-SMAN1/' . date('m/Y');
        }

        $calonSahkan = [
            'no_sk'      => $nomorSk,
            'status'     => 'disahkan',
            'updated_at' => now(),
        ];

        $payload = [];
        foreach ($calonSahkan as $kolom => $nilai) {
            if (Schema::hasColumn('mutasi_ptk', $kolom)) {
                $payload[$kolom] = $nilai;
            }
        }

        DB::table('mutasi_ptk')->where('id', $id)->update($payload);

        $jenisTeks = strtoupper((string) ($mutasi->jenis ?? $mutasi->jenis_aksi ?? ''));
        $tujuan    = $mutasi->tujuan_unit ?? $mutasi->penempatan_baru ?? null;
        $guru      = !empty($mutasi->guru_id)
            ? Guru::find($mutasi->guru_id)
            : (!empty($mutasi->nama_ptk) ? Guru::where('nama_lengkap', $mutasi->nama_ptk)->first() : null);

        if ($guru) {
            if (str_contains($jenisTeks, 'KELUAR') && Schema::hasColumn('guru', 'is_aktif')) {
                $guru->update(['is_aktif' => false]);
            } elseif (!empty($tujuan) && Schema::hasColumn('guru', 'tugas_tambahan')) {
                $guru->update(['tugas_tambahan' => $tujuan]);
            }
        }

        $namaPtk = $mutasi->nama_ptk ?? ($guru?->nama_lengkap ?? 'PTK');

        return redirect()->route('kepegawaian.mutasi.index')
            ->with('success', "SK {$nomorSk} untuk {$namaPtk} berhasil disahkan dan diterbitkan.");
    }

    public function mutasiDestroy($id)
    {
        abort_unless(Schema::hasTable('mutasi_ptk'), 404);

        $mutasi = DB::table('mutasi_ptk')->where('id', $id)->first();
        abort_if(!$mutasi, 404);

        DB::table('mutasi_ptk')->where('id', $id)->delete();

        return redirect()->route('kepegawaian.mutasi.index')
            ->with('success', 'Data mutasi / penugasan berhasil dihapus.');
    }

    public function riwayatIndex(Request $request)
    {
        $tipePtk    = $request->get('tipe', 'semua');
        $searchPtk  = trim((string) $request->get('search', ''));
        $tabRiwayat = $request->get('tab', 'semua');
        $showAllPtk = $request->boolean('semua_ptk', false);

        $allGuruItems = collect();
        if (Schema::hasTable('guru')) {
            $qGuru = Guru::query();
            if (Schema::hasColumn('guru', 'is_aktif')) {
                $qGuru->where('is_aktif', true);
            }
            if (Schema::hasColumn('guru', 'nama_lengkap')) {
                $qGuru->orderBy('nama_lengkap');
            }

            foreach ($qGuru->get() as $g) {
                $nama    = $g->nama_lengkap ?? 'PTK';
                $parts   = preg_split('/\s+/', trim($nama));
                $inisial = strtoupper(
                    substr($parts[0] ?? 'P', 0, 1) .
                    (isset($parts[1]) ? substr($parts[1], 0, 1) : substr($parts[0] ?? 'T', 1, 1))
                );

                $allGuruItems->push([
                    'key'        => 'guru-' . $g->id,
                    'type'       => 'guru',
                    'id'         => $g->id,
                    'inisial'    => $inisial,
                    'nama'       => $nama,
                    'jabatan'    => $g->jabatan ?? 'Guru',
                    'status_peg' => $g->status_kepegawaian ?? 'Aktif',
                    'nip'        => $g->nip ?? ($g->nuptk ?? '-'),
                    'golongan'   => $g->golongan ?? null,
                    'jenjang'    => $g->pendidikan_terakhir ?? null,
                    'masa_kerja' => $g->masa_kerja ?? null,
                ]);
            }
        }

        $allTendikItems = collect();
        if (Schema::hasTable('tenaga_kependidikan')) {
            $qTendik = DB::table('tenaga_kependidikan');
            if (Schema::hasColumn('tenaga_kependidikan', 'nama_lengkap')) {
                $qTendik->orderBy('nama_lengkap');
            }

            foreach ($qTendik->get() as $t) {
                $nama    = $t->nama_lengkap ?? ($t->nama ?? 'Tenaga Kependidikan');
                $parts   = preg_split('/\s+/', trim($nama));
                $inisial = strtoupper(
                    substr($parts[0] ?? 'T', 0, 1) .
                    (isset($parts[1]) ? substr($parts[1], 0, 1) : substr($parts[0] ?? 'K', 1, 1))
                );

                $allTendikItems->push([
                    'key'        => 'tendik-' . $t->id,
                    'type'       => 'tendik',
                    'id'         => $t->id,
                    'inisial'    => $inisial,
                    'nama'       => $nama,
                    'jabatan'    => $t->jabatan ?? 'Tenaga Kependidikan',
                    'status_peg' => $t->status_kepegawaian ?? 'Tendik',
                    'nip'        => $t->nip ?? ($t->nuptk ?? '-'),
                    'golongan'   => $t->golongan ?? null,
                    'jenjang'    => $t->pendidikan_terakhir ?? null,
                    'masa_kerja' => $t->masa_kerja ?? null,
                ]);
            }
        }

        $ptkCounts = [
            'semua'  => $allGuruItems->count() + $allTendikItems->count(),
            'guru'   => $allGuruItems->count(),
            'tendik' => $allTendikItems->count(),
        ];

        $combinedPtk = match ($tipePtk) {
            'guru'   => $allGuruItems,
            'tendik' => $allTendikItems,
            default  => $allGuruItems->concat($allTendikItems),
        };

        if ($searchPtk !== '') {
            $needle = mb_strtolower($searchPtk);
            $combinedPtk = $combinedPtk->filter(function ($item) use ($needle) {
                return str_contains(mb_strtolower((string) $item['nama']), $needle)
                    || str_contains(mb_strtolower((string) $item['nip']), $needle)
                    || str_contains(mb_strtolower((string) $item['jabatan']), $needle);
            })->values();
        }

        $requestedKey = $request->get('ptk') ?: session('riwayat_ptk_terakhir');
        $selectedPtk  = $combinedPtk->firstWhere('key', $requestedKey)
            ?? $allGuruItems->concat($allTendikItems)->firstWhere('key', $requestedKey)
            ?? $combinedPtk->first();

        if ($selectedPtk) {
            session(['riwayat_ptk_terakhir' => $selectedPtk['key']]);
        }

        $totalFilteredPtk = $combinedPtk->count();
        $visiblePtk = ($showAllPtk || $searchPtk !== '') ? $combinedPtk : $combinedPtk->take(6)->values();

        $riwayatList = collect();
        $totalRiwayatPtk = 0;
        $counts = [
            'semua'       => 0,
            'kepangkatan' => 0,
            'kgb'         => 0,
            'sertifikasi' => 0,
        ];

        if ($selectedPtk && Schema::hasTable('riwayat_kepegawaian')) {
            $queryRiwayat = DB::table('riwayat_kepegawaian');

            if (Schema::hasColumn('riwayat_kepegawaian', 'ptk_type') && Schema::hasColumn('riwayat_kepegawaian', 'ptk_id')) {
                $queryRiwayat->where('ptk_type', $selectedPtk['type'])
                             ->where('ptk_id', $selectedPtk['id']);
            } elseif (Schema::hasColumn('riwayat_kepegawaian', 'nama_ptk')) {
                $queryRiwayat->where('nama_ptk', $selectedPtk['nama']);
            }

            if (Schema::hasColumn('riwayat_kepegawaian', 'tanggal_kejadian')) {
                $queryRiwayat->orderByDesc('tanggal_kejadian');
            }
            if (Schema::hasColumn('riwayat_kepegawaian', 'id')) {
                $queryRiwayat->orderByDesc('id');
            }

            $allRiwayat = $queryRiwayat->get();
            $totalRiwayatPtk = $allRiwayat->count();

            $counts['semua']       = $totalRiwayatPtk;
            $counts['kepangkatan'] = $allRiwayat->where('kategori', 'kepangkatan')->count();
            $counts['kgb']         = $allRiwayat->where('kategori', 'kgb')->count();
            $counts['sertifikasi'] = $allRiwayat->whereIn('kategori', ['sertifikasi', 'diklat'])->count();

            $riwayatList = match ($tabRiwayat) {
                'kepangkatan' => $allRiwayat->where('kategori', 'kepangkatan')->values(),
                'kgb'         => $allRiwayat->where('kategori', 'kgb')->values(),
                'sertifikasi' => $allRiwayat->whereIn('kategori', ['sertifikasi', 'diklat'])->values(),
                default       => $allRiwayat->values(),
            };
        }

        return view('kepegawaian.riwayat.index', compact(
            'visiblePtk',
            'totalFilteredPtk',
            'ptkCounts',
            'showAllPtk',
            'selectedPtk',
            'tipePtk',
            'searchPtk',
            'tabRiwayat',
            'riwayatList',
            'totalRiwayatPtk',
            'counts'
        ));
    }

    public function riwayatCreate(Request $request)
    {
        $selectedKey = $request->get('ptk') ?: session('riwayat_ptk_terakhir', '');

        $opsiPtk = collect();
        if (Schema::hasTable('guru')) {
            $qGuru = Guru::query();
            if (Schema::hasColumn('guru', 'nama_lengkap')) {
                $qGuru->orderBy('nama_lengkap');
            }
            foreach ($qGuru->get() as $g) {
                $opsiPtk->push([
                    'key'   => 'guru-' . $g->id,
                    'label' => ($g->nama_lengkap ?? 'Guru #' . $g->id) . ' (Guru)',
                ]);
            }
        }
        if (Schema::hasTable('tenaga_kependidikan')) {
            foreach (DB::table('tenaga_kependidikan')->get() as $t) {
                $nama = $t->nama_lengkap ?? ($t->nama ?? 'Tendik');
                $opsiPtk->push([
                    'key'   => 'tendik-' . $t->id,
                    'label' => $nama . ' (Tendik)',
                ]);
            }
        }

        return view('kepegawaian.riwayat.create', compact('opsiPtk', 'selectedKey'));
    }

    public function riwayatStore(Request $request)
    {
        if (!Schema::hasTable('riwayat_kepegawaian')) {
            return back()->withErrors(['db' => 'Tabel riwayat_kepegawaian belum ada di database.'])->withInput();
        }

        $validated = $request->validate([
            'ptk_key'          => 'required|string|max:50',
            'kategori'         => 'required|string|max:50',
            'badge_label'      => 'required|string|max:100',
            'judul'            => 'required|string|max:200',
            'subjudul'         => 'nullable|string|max:255',
            'periode_label'    => 'nullable|string|max:100',
            'tanggal_kejadian' => 'nullable|date',
            'link_label'       => 'nullable|string|max:80',
            'file_dokumen'     => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        [$type, $id] = array_pad(explode('-', $validated['ptk_key'], 2), 2, null);
        $namaPtk   = 'PTK';
        $identitas = '-';

        if ($type === 'guru' && $id && Schema::hasTable('guru')) {
            $guru = Guru::find($id);
            if ($guru) {
                $namaPtk   = $guru->nama_lengkap ?? 'Guru';
                $identitas = 'NIP. ' . ($guru->nip ?? ($guru->nuptk ?? '-'));
            }
        } elseif ($type === 'tendik' && $id && Schema::hasTable('tenaga_kependidikan')) {
            $tendik = DB::table('tenaga_kependidikan')->where('id', $id)->first();
            if ($tendik) {
                $namaPtk   = $tendik->nama_lengkap ?? ($tendik->nama ?? 'Tendik');
                $identitas = 'NIP. ' . ($tendik->nip ?? ($tendik->nuptk ?? '-'));
            }
        }

        $filePath = null;
        if ($request->hasFile('file_dokumen')) {
            $filePath = $request->file('file_dokumen')->store('riwayat-sk', 'public');
        }

        $calonData = [
            'ptk_type'         => $type ?: 'guru',
            'ptk_id'           => $id ? (int) $id : null,
            'nama_ptk'         => $namaPtk,
            'identitas'        => $identitas,
            'kategori'         => strtolower($validated['kategori']),
            'badge_label'      => $validated['badge_label'],
            'judul'            => $validated['judul'],
            'subjudul'         => $validated['subjudul'] ?? null,
            'periode_label'    => $validated['periode_label'] ?? (!empty($validated['tanggal_kejadian'])
                ? 'TMT: ' . \Carbon\Carbon::parse($validated['tanggal_kejadian'])->translatedFormat('d F Y')
                : null),
            'tanggal_kejadian' => $validated['tanggal_kejadian'] ?? now()->toDateString(),
            'file_dokumen'     => $filePath,
            'link_label'       => $validated['link_label'] ?: ($validated['kategori'] === 'sertifikasi' ? 'Lihat Sertifikat' : 'Unduh SK (PDF) ↗'),
            'created_at'       => now(),
            'updated_at'       => now(),
        ];

        $payload = [];
        foreach ($calonData as $kolom => $nilai) {
            if (Schema::hasColumn('riwayat_kepegawaian', $kolom)) {
                $payload[$kolom] = $nilai;
            }
        }

        DB::table('riwayat_kepegawaian')->insert($payload);
        session(['riwayat_ptk_terakhir' => $validated['ptk_key']]);

        return redirect()
            ->route('kepegawaian.riwayat.index', ['ptk' => $validated['ptk_key']])
            ->with('success', 'Riwayat kepegawaian / SK berhasil ditambahkan.');
    }

    public function riwayatDokumen($id)
    {
        abort_unless(Schema::hasTable('riwayat_kepegawaian'), 404);

        $item = DB::table('riwayat_kepegawaian')->where('id', $id)->first();
        abort_if(!$item, 404);

        if (!empty($item->file_dokumen) && Storage::disk('public')->exists($item->file_dokumen)) {
            return response()->file(storage_path('app/public/' . $item->file_dokumen));
        }

        return view('kepegawaian.riwayat.dokumen', compact('item'));
    }

    public function riwayatDrh(Request $request)
    {
        $key = $request->get('ptk') ?: session('riwayat_ptk_terakhir', '');
        [$type, $id] = array_pad(explode('-', $key, 2), 2, null);

        $profil = null;
        if ($type === 'guru' && $id && Schema::hasTable('guru')) {
            $g = Guru::find($id);
            if ($g) {
                $profil = [
                    'nama'       => $g->nama_lengkap ?? '-',
                    'nip'        => $g->nip ?? ($g->nuptk ?? '-'),
                    'jabatan'    => $g->jabatan ?? 'Guru',
                    'status_peg' => $g->status_kepegawaian ?? '-',
                    'golongan'   => $g->golongan ?? '-',
                    'jenjang'    => $g->pendidikan_terakhir ?? '-',
                ];
            }
        } elseif ($type === 'tendik' && $id && Schema::hasTable('tenaga_kependidikan')) {
            $t = DB::table('tenaga_kependidikan')->where('id', $id)->first();
            if ($t) {
                $profil = [
                    'nama'       => $t->nama_lengkap ?? ($t->nama ?? '-'),
                    'nip'        => $t->nip ?? ($t->nuptk ?? '-'),
                    'jabatan'    => $t->jabatan ?? 'Tenaga Kependidikan',
                    'status_peg' => $t->status_kepegawaian ?? '-',
                    'golongan'   => $t->golongan ?? '-',
                    'jenjang'    => $t->pendidikan_terakhir ?? '-',
                ];
            }
        }

        $riwayat = collect();
        if ($type && $id && Schema::hasTable('riwayat_kepegawaian')) {
            $q = DB::table('riwayat_kepegawaian')
                ->where('ptk_type', $type)
                ->where('ptk_id', $id);
            if (Schema::hasColumn('riwayat_kepegawaian', 'tanggal_kejadian')) {
                $q->orderByDesc('tanggal_kejadian');
            }
            if (Schema::hasColumn('riwayat_kepegawaian', 'id')) {
                $q->orderByDesc('id');
            }
            $riwayat = $q->get();
        }

        return view('kepegawaian.riwayat.drh', compact('profil', 'riwayat', 'key'));
    }

    public function riwayatDestroy($id)
    {
        abort_unless(Schema::hasTable('riwayat_kepegawaian'), 404);

        $item = DB::table('riwayat_kepegawaian')->where('id', $id)->first();
        abort_if(!$item, 404);

        if (!empty($item->file_dokumen) && Storage::disk('public')->exists($item->file_dokumen)) {
            Storage::disk('public')->delete($item->file_dokumen);
        }

        DB::table('riwayat_kepegawaian')->where('id', $id)->delete();

        return back()->with('success', 'Catatan riwayat kepegawaian berhasil dihapus.');
    }

    public function laporanIndex(Request $request)
    {
        $totalDb     = Guru::count();
        $totalPtk    = $totalDb > 0 ? Guru::where('is_aktif', true)->count() : 85;
        $totalGuru   = $totalDb > 0 ? Guru::where('is_aktif', true)->whereIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])->count() : 64;
        $totalTendik = $totalDb > 0 ? Guru::where('is_aktif', true)->whereNotIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])->count() : 21;

        $pnsCount  = $totalDb > 0 ? Guru::where('is_aktif', true)->where('status_kepegawaian', 'PNS')->count() : 38;
        $pppkCount = $totalDb > 0 ? Guru::where('is_aktif', true)->where('status_kepegawaian', 'PPPK')->count() : 22;

        $jtmCol = Schema::hasColumn('guru', 'beban_jp')
            ? 'beban_jp'
            : (Schema::hasColumn('guru', 'jtm') ? 'jtm' : null);

        if ($totalDb > 0 && $jtmCol) {
            $guruValidJtm = Guru::where('is_aktif', true)
                ->whereIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])
                ->where($jtmCol, '>=', 24)
                ->count();
            $guruKurangJtm = max(0, $totalGuru - $guruValidJtm);
        } else {
            $guruValidJtm  = 61;
            $guruKurangJtm = 3;
        }

        $periode  = $request->get('periode', 'TA 2026/2027 — Ganjil');
        $kategori = $request->get('kategori', 'semua');
        $status   = $request->get('status', 'semua');

        $daftarLaporan = [
            [
                'slug'         => 'duk',
                'judul'        => 'Daftar Urut Kepangkatan (DUK)',
                'deskripsi'    => 'Rekapitulasi urutan pangkat, golongan ruang, masa kerja, dan TMT ASN',
                'badge'        => 'FORMAT RESMI',
                'theme'        => 'teal',
                'icon'         => 'fa-regular fa-file-lines',
                'info_label'   => 'Cakupan Data:',
                'info_val'     => "{$pnsCount} PNS & {$pppkCount} PPPK Aktif",
                'status_text'  => 'Siap Cetak ✓',
                'status_theme' => 'teal',
            ],
            [
                'slug'         => 'jtm',
                'judul'        => 'Rekap Beban Mengajar (JTM)',
                'deskripsi'    => 'Distribusi jam tatap muka per mata pelajaran & ekuivalensi tugas tambahan',
                'badge'        => 'VALIDASI TPG',
                'theme'        => 'blue',
                'icon'         => 'fa-solid fa-square-poll-vertical',
                'info_label'   => 'Status Validasi:',
                'info_val'     => "{$guruValidJtm} Guru Valid (≥24 JTM)",
                'info_val_cls' => 'text-green',
                'status_text'  => "{$guruKurangJtm} Kurang Jam",
                'status_theme' => 'amber',
            ],
            [
                'slug'         => 'mutasi',
                'judul'        => 'Laporan Mutasi & Keadaan PTK',
                'deskripsi'    => 'Catatan PTK masuk, keluar, pensiun, dan kebutuhan formasi guru',
                'badge'        => 'BERKALA / DINAS',
                'theme'        => 'amber',
                'icon'         => 'fa-solid fa-right-left',
                'info_label'   => 'Periode 2026:',
                'info_val'     => '3 Mutasi Masuk • 1 Mutasi Keluar',
                'status_text'  => 'Terverifikasi ✓',
                'status_theme' => 'teal',
            ],
            [
                'slug'         => 'proyeksi',
                'judul'        => 'Proyeksi KGB & Kenaikan Pangkat',
                'deskripsi'    => 'Daftar PTK yang jatuh tempo Kenaikan Gaji Berkala & pangkat berikutnya',
                'badge'        => 'PROYEKSI 2027',
                'theme'        => 'indigo',
                'icon'         => 'fa-regular fa-calendar',
                'info_label'   => 'Jadwal Terdekat:',
                'info_val'     => '5 PTK Jatuh Tempo Jan–Mar 2027',
                'status_text'  => 'Otomatis',
                'status_theme' => 'indigo',
            ],
        ];

        $riwayatDokumen = [
            [
                'nama'    => 'DUK_SMAN1_Panjalu_Desember_2026.pdf',
                'periode' => 'TA 2026/2027 Ganjil',
                'waktu'   => '04 Des 2026, 09:40 WIB',
                'format'  => 'PDF',
                'theme'   => 'red',
                'slug'    => 'duk',
            ],
            [
                'nama'    => 'Rekap_Beban_Mengajar_JTM_2026.xlsx',
                'periode' => 'TA 2026/2027 Ganjil',
                'waktu'   => '02 Des 2026, 14:15 WIB',
                'format'  => 'XLSX',
                'theme'   => 'green',
                'slug'    => 'jtm',
            ],
            [
                'nama'    => 'Laporan_Mutasi_PTK_Triwulan_IV_2026.pdf',
                'periode' => 'Okt – Des 2026',
                'waktu'   => '28 Nov 2026, 11:05 WIB',
                'format'  => 'PDF',
                'theme'   => 'red',
                'slug'    => 'mutasi',
            ],
        ];

        return view('kepegawaian.laporan.index', compact(
            'totalPtk',
            'periode',
            'kategori',
            'status',
            'daftarLaporan',
            'riwayatDokumen'
        ));
    }

    public function laporanPratinjau(Request $request, $jenis)
    {
        $periode  = $request->get('periode', 'TA 2026/2027 — Ganjil');
        $kategori = $request->get('kategori', 'semua');
        $status   = $request->get('status', 'semua');

        $petaJudul = [
            'duk'          => 'Daftar Urut Kepangkatan (DUK)',
            'jtm'          => 'Rekap Beban Mengajar (JTM)',
            'mutasi'       => 'Laporan Mutasi & Keadaan PTK',
            'proyeksi-kgb' => 'Proyeksi KGB & Kenaikan Pangkat',
        ];

        $judulLaporan = $petaJudul[$jenis] ?? ucwords(str_replace('-', ' ', $jenis));
        $cakupanText  = "Kategori: {$kategori} • Status: {$status}";
        $barisLaporan = collect();

        if ($jenis === 'mutasi' && Schema::hasTable('mutasi_ptk')) {
            $qMutasi = DB::table('mutasi_ptk');
            if (Schema::hasColumn('mutasi_ptk', 'tmt')) {
                $qMutasi->orderByDesc('tmt');
            }
            if (Schema::hasColumn('mutasi_ptk', 'id')) {
                $qMutasi->orderByDesc('id');
            }

            foreach ($qMutasi->limit(25)->get() as $m) {
                $jenisMutasi = strtoupper((string) ($m->jenis ?? ($m->jenis_aksi ?? ($m->jenis_mutasi ?? 'MUTASI'))));
                $asalUnit    = $m->asal_unit ?? ($m->instansi_asal ?? null);
                $tujuanUnit  = $m->tujuan_unit ?? ($m->penempatan_baru ?? ($m->unit_tujuan ?? null));
                $tmtRaw      = $m->tmt ?? ($m->tmt_tanggal ?? null);
                $tmtFmt      = !empty($tmtRaw)
                    ? \Carbon\Carbon::parse($tmtRaw)->translatedFormat('d M Y')
                    : null;

                $parts = [];
                if (!empty($m->keterangan)) {
                    $parts[] = $m->keterangan;
                }
                if ($asalUnit || $tujuanUnit) {
                    $parts[] = ($asalUnit ?: '-') . ' → ' . ($tujuanUnit ?: '-');
                }
                if (!empty($m->no_sk)) {
                    $parts[] = 'SK: ' . $m->no_sk;
                }
                if ($tmtFmt) {
                    $parts[] = 'TMT: ' . $tmtFmt;
                }

                $barisLaporan->push([
                    'nama'       => $m->nama_ptk ?? '-',
                    'identitas'  => $m->identitas ?? ($m->nip ?? '-'),
                    'status_gol' => $jenisMutasi,
                    'keterangan' => !empty($parts) ? implode(' • ', $parts) : '-',
                ]);
            }
        } else {
            if (Schema::hasTable('guru') && in_array($kategori, ['semua', 'guru'])) {
                $qGuru = Guru::query();
                if ($status !== 'semua' && Schema::hasColumn('guru', 'status_kepegawaian')) {
                    $qGuru->where('status_kepegawaian', 'like', "%{$status}%");
                }
                foreach ($qGuru->limit(25)->get() as $g) {
                    $barisLaporan->push([
                        'nama'       => $g->nama_lengkap ?? '-',
                        'identitas'  => $g->nip ?? ($g->nuptk ?? '-'),
                        'status_gol' => trim(($g->status_kepegawaian ?? 'Guru') . (!empty($g->golongan) ? ' • ' . $g->golongan : '')),
                        'keterangan' => $g->jabatan ?? 'Guru',
                    ]);
                }
            }

            if (Schema::hasTable('tenaga_kependidikan') && in_array($kategori, ['semua', 'tendik'])) {
                $qTendik = DB::table('tenaga_kependidikan');
                if ($status !== 'semua' && Schema::hasColumn('tenaga_kependidikan', 'status_kepegawaian')) {
                    $qTendik->where('status_kepegawaian', 'like', "%{$status}%");
                }
                foreach ($qTendik->limit(25)->get() as $t) {
                    $barisLaporan->push([
                        'nama'       => $t->nama_lengkap ?? ($t->nama ?? '-'),
                        'identitas'  => $t->nip ?? ($t->nuptk ?? '-'),
                        'status_gol' => trim(($t->status_kepegawaian ?? 'Tendik') . (!empty($t->golongan) ? ' • ' . $t->golongan : '')),
                        'keterangan' => $t->jabatan ?? 'Tenaga Kependidikan',
                    ]);
                }
            }
        }

        return view('kepegawaian.laporan.pratinjau', compact(
            'jenis',
            'judulLaporan',
            'periode',
            'kategori',
            'status',
            'cakupanText',
            'barisLaporan'
        ));
    }

    protected function susunBarisLaporan(Request $request, string $jenis): array
    {
        $periode  = $request->get('periode', 'TA 2026/2027 — Ganjil');
        $kategori = $request->get('kategori', 'semua');
        $status   = $request->get('status', 'semua');

        $petaJudul = [
            'duk'          => 'Daftar Urut Kepangkatan (DUK)',
            'jtm'          => 'Rekap Beban Mengajar (JTM)',
            'mutasi'       => 'Laporan Mutasi & Keadaan PTK',
            'proyeksi-kgb' => 'Proyeksi KGB & Kenaikan Pangkat',
            'proyeksi'     => 'Proyeksi KGB & Kenaikan Pangkat',
        ];

        $judulLaporan = $petaJudul[$jenis] ?? ucwords(str_replace('-', ' ', $jenis));
        $cakupanText  = "Kategori: {$kategori} • Status: {$status}";
        $barisLaporan = collect();

        if ($jenis === 'mutasi' && Schema::hasTable('mutasi_ptk')) {
            $qMutasi = DB::table('mutasi_ptk');
            if (Schema::hasColumn('mutasi_ptk', 'tmt')) {
                $qMutasi->orderByDesc('tmt');
            }
            if (Schema::hasColumn('mutasi_ptk', 'id')) {
                $qMutasi->orderByDesc('id');
            }

            foreach ($qMutasi->limit(50)->get() as $m) {
                $jenisMutasi = strtoupper((string) ($m->jenis ?? ($m->jenis_aksi ?? ($m->jenis_mutasi ?? 'MUTASI'))));
                $asalUnit    = $m->asal_unit ?? ($m->instansi_asal ?? null);
                $tujuanUnit  = $m->tujuan_unit ?? ($m->penempatan_baru ?? ($m->unit_tujuan ?? null));
                $tmtRaw      = $m->tmt ?? ($m->tmt_tanggal ?? null);
                $tmtFmt      = !empty($tmtRaw)
                    ? \Carbon\Carbon::parse($tmtRaw)->translatedFormat('d M Y')
                    : null;

                $parts = [];
                if (!empty($m->keterangan)) {
                    $parts[] = $m->keterangan;
                }
                if ($asalUnit || $tujuanUnit) {
                    $parts[] = ($asalUnit ?: '-') . ' → ' . ($tujuanUnit ?: '-');
                }
                if (!empty($m->no_sk)) {
                    $parts[] = 'SK: ' . $m->no_sk;
                }
                if ($tmtFmt) {
                    $parts[] = 'TMT: ' . $tmtFmt;
                }

                $barisLaporan->push([
                    'nama'       => $m->nama_ptk ?? '-',
                    'identitas'  => $m->identitas ?? ($m->nip ?? '-'),
                    'status_gol' => $jenisMutasi,
                    'keterangan' => !empty($parts) ? implode(' • ', $parts) : '-',
                ]);
            }
        } else {
            if (Schema::hasTable('guru') && in_array($kategori, ['semua', 'guru'])) {
                $qGuru = Guru::query();
                if ($status !== 'semua' && Schema::hasColumn('guru', 'status_kepegawaian')) {
                    $qGuru->where('status_kepegawaian', 'like', "%{$status}%");
                }
                foreach ($qGuru->limit(50)->get() as $g) {
                    $barisLaporan->push([
                        'nama'       => $g->nama_lengkap ?? '-',
                        'identitas'  => $g->nip ?? ($g->nuptk ?? '-'),
                        'status_gol' => trim(($g->status_kepegawaian ?? 'Guru') . (!empty($g->golongan) ? ' • ' . $g->golongan : '')),
                        'keterangan' => $g->jabatan ?? 'Guru',
                    ]);
                }
            }

            if (Schema::hasTable('tenaga_kependidikan') && in_array($kategori, ['semua', 'tendik'])) {
                $qTendik = DB::table('tenaga_kependidikan');
                if ($status !== 'semua' && Schema::hasColumn('tenaga_kependidikan', 'status_kepegawaian')) {
                    $qTendik->where('status_kepegawaian', 'like', "%{$status}%");
                }
                foreach ($qTendik->limit(50)->get() as $t) {
                    $barisLaporan->push([
                        'nama'       => $t->nama_lengkap ?? ($t->nama ?? '-'),
                        'identitas'  => $t->nip ?? ($t->nuptk ?? '-'),
                        'status_gol' => trim(($t->status_kepegawaian ?? 'Tendik') . (!empty($t->golongan) ? ' • ' . $t->golongan : '')),
                        'keterangan' => $t->jabatan ?? 'Tenaga Kependidikan',
                    ]);
                }
            }
        }

        return compact('judulLaporan', 'periode', 'kategori', 'status', 'cakupanText', 'barisLaporan');
    }

    public function laporanExcel(Request $request, string $jenis)
    {
        $data     = $this->susunBarisLaporan($request, $jenis);
        $filename = 'Laporan_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $jenis) . '_' . date('Y_m_d') . '.xls';

        $html = view('kepegawaian.laporan.excel', $data)->render();

        return response($html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }

    public function laporanExport(Request $request, string $jenis)
    {
        $filename = match ($jenis) {
            'duk'      => 'DUK_PTK_' . date('Y_m_d') . '.csv',
            'jtm'      => 'Rekap_Beban_Mengajar_JTM_' . date('Y_m_d') . '.csv',
            'mutasi'   => 'Laporan_Mutasi_PTK_' . date('Y_m_d') . '.csv',
            'proyeksi' => 'Proyeksi_KGB_Kenaikan_Pangkat_' . date('Y_m_d') . '.csv',
            default    => 'Paket_Laporan_Kepegawaian_' . date('Y_m_d') . '.csv',
        };

        $rows = Guru::orderBy('nama_lengkap', 'asc')->get();

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, ['No', 'Nama Lengkap', 'NIP / NUPTK', 'Jenis PTK', 'Status Kepegawaian', 'Golongan', 'Mapel / Unit', 'Beban JTM']);

            if ($rows->count() > 0) {
                foreach ($rows as $i => $g) {
                    $jtmValue = $g->beban_jp ?? $g->jtm ?? 24;
                    fputcsv($handle, [
                        $i + 1,
                        $g->nama_lengkap,
                        $g->nip ?: ($g->nuptk ?: '-'),
                        $g->jenis_ptk,
                        $g->status_kepegawaian,
                        $g->pangkat_golongan ?: '-',
                        $g->mapel ?: '-',
                        $jtmValue . ' JTM',
                    ]);
                }
            } else {
                fputcsv($handle, [1, 'Drs. Slamet Widodo, M.Pd', '19780412 200501 1 008', 'Guru', 'PNS', 'IV/a', 'Matematika', '28 JTM']);
                fputcsv($handle, [2, 'Rina Nurhayati, S.Kom', '19890821 201903 2 011', 'Tenaga Administrasi', 'PPPK', 'IX', 'Kepala Tata Usaha', '37.5 Jam']);
                fputcsv($handle, [3, 'Siti Rahmawati, S.Si', '19910315 202012 2 019', 'Guru', 'PNS', 'III/b', 'Kimia', '26 JTM']);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

public function excelIndex()
    {
        $totalDb     = Guru::count();
        $totalPtk    = $totalDb > 0 ? Guru::where('is_aktif', true)->count() : 85;
        $totalGuru   = $totalDb > 0 ? Guru::where('is_aktif', true)->whereIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])->count() : 64;
        $totalTendik = $totalDb > 0 ? Guru::where('is_aktif', true)->whereNotIn('jenis_ptk', ['Guru', 'Kepala Sekolah'])->count() : 21;

        $riwayatImport = [
            [
                'nama_file'  => 'Template_Data_Guru_Ganjil_2026.xlsx',
                'waktu'      => 'Diunggah 01 Des 2026 • 08:45 WIB',
                'kategori'   => 'Data Guru (64 Baris)',
                'hasil'      => '64 Berhasil • 0 Gagal',
                'hasil_cls'  => 'green',
                'status'     => 'Selesai ✓',
                'status_cls' => 'green',
                'aksi'       => 'Lihat Log',
                'aksi_cls'   => 'teal',
                'detail_log' => 'Seluruh 64 baris data pendidik tervalidasi tanpa duplikasi NIP/NUPTK dan berhasil disinkronkan ke master PTK.',
            ],
            [
                'nama_file'  => 'Template_Tendik_Update_Nov2026.xlsx',
                'waktu'      => 'Diunggah 25 Nov 2026 • 13:20 WIB',
                'kategori'   => 'Tenaga Kependidikan',
                'hasil'      => '20 Berhasil • 1 NUPTK Ganda',
                'hasil_cls'  => 'amber',
                'status'     => 'Sebagian',
                'status_cls' => 'amber',
                'aksi'       => 'Unduh Error',
                'aksi_cls'   => 'amber',
                'detail_log' => 'Baris ke-14 (NUPTK 8842765666200013) terdeteksi duplikat dengan data PTK aktif. 20 baris lainnya sukses tersimpan.',
            ],
            [
                'nama_file'  => 'Bundel_SK_Pembagian_Tugas_2026.pdf',
                'waktu'      => 'Diunggah 15 Jul 2026 • 10:12 WIB',
                'kategori'   => 'Arsip Dokumen SK',
                'hasil'      => 'Terlampir pada 85 PTK',
                'hasil_cls'  => 'green',
                'status'     => 'Terarsip ✓',
                'status_cls' => 'green',
                'aksi'       => 'Pratinjau',
                'aksi_cls'   => 'teal',
                'detail_log' => 'Dokumen SK Kolektif No. 421.3/118-SMAN1/VII/2026 berhasil ditautkan ke 85 arsip profil PTK.',
            ],
        ];

        $sessionLogs = session('kepegawaian_riwayat_import', []);
        if (!is_array($sessionLogs)) {
            $sessionLogs = [];
        }
        $riwayatImport = array_merge($sessionLogs, $riwayatImport);

        return view('kepegawaian.excel.index', compact(
            'totalPtk',
            'totalGuru',
            'totalTendik',
            'riwayatImport'
        ));
    }

    public function excelTemplate(string $jenis)
    {
        $filename = $jenis === 'tendik'
            ? 'Template_Import_Tendik_Claver.csv'
            : 'Template_Import_Guru_Claver.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($jenis) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            if ($jenis === 'tendik') {
                fputcsv($handle, ['Nama Lengkap', 'NIP', 'NUPTK', 'NIK', 'Jabatan Tendik', 'Status Kepegawaian', 'Golongan', 'Unit Kerja']);
                fputcsv($handle, ['Rina Nurhayati, S.Kom', '198908212019032011', '', '3207016108890001', 'Kepala Tata Usaha', 'PPPK', 'IX', 'Administrasi & Umum']);
            } else {
                fputcsv($handle, ['Nama Lengkap', 'NIP', 'NUPTK', 'NIK', 'Jenis PTK', 'Status Kepegawaian', 'Golongan', 'Mata Pelajaran', 'Tunjangan Serdik']);
                fputcsv($handle, ['Drs. Slamet Widodo, M.Pd', '197804122005011008', '', '3207011204780002', 'Guru', 'PNS', 'IV/a', 'Matematika', 'TPG']);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function excelExport(string $jenis)
    {
        $judul = match ($jenis) {
            'guru'   => 'Export Data Guru',
            'tendik' => 'Export Data Tendik',
            default  => 'Backup Lengkap PTK Claver',
        };

        $query = Guru::orderBy('nama_lengkap', 'asc');
        if ($jenis === 'guru') {
            $query->whereIn('jenis_ptk', ['Guru', 'Kepala Sekolah']);
        } elseif ($jenis === 'tendik') {
            $query->whereNotIn('jenis_ptk', ['Guru', 'Kepala Sekolah']);
        }
        $rowsDb = $query->get();

        $headers = ['No', 'Nama Lengkap', 'NIP', 'NUPTK', 'Jenis PTK', 'Status Kepegawaian', 'Golongan', 'Mapel / Tugas'];
        $rows = [];

        if ($rowsDb->count() > 0) {
            foreach ($rowsDb as $i => $g) {
                $rows[] = [
                    $i + 1,
                    $g->nama_lengkap ?? '-',
                    $g->nip ?: '-',
                    $g->nuptk ?: '-',
                    $g->jenis_ptk ?? '-',
                    $g->status_kepegawaian ?? '-',
                    $g->pangkat_golongan ?: '-',
                    $g->mapel ?: ($g->tugas_tambahan ?: '-'),
                ];
            }
        } else {
            $rows[] = [1, 'Drs. Slamet Widodo, M.Pd', '19780412 200501 1 008', '-', 'Guru', 'PNS', 'IV/a', 'Matematika'];
            $rows[] = [2, 'Rina Nurhayati, S.Kom', '19890821 201903 2 011', '-', 'Tenaga Administrasi', 'PPPK', 'IX', 'Kepala Tata Usaha'];
        }

        $fileName = match ($jenis) {
            'guru'   => 'Export_Data_Guru_' . date('Y_m_d') . '.xml',
            'tendik' => 'Export_Data_Tendik_' . date('Y_m_d') . '.xml',
            default  => 'Backup_Lengkap_PTK_Claver_' . date('Y_m_d') . '.xml',
        };

        $xml = $this->renderXmlSpreadsheetExcel(
            $judul,
            date('Y-m-d'),
            ucfirst($jenis ?: 'Semua PTK'),
            'Aktif',
            $headers,
            $rows
        );

        return response($xml, 200, [
            'Content-Type'        => 'application/xml; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }
    public function excelImport(Request $request)
    {
        $request->validate([
            'file_import' => 'required|file|max:15360',
        ]);

        $file     = $request->file('file_import');
        $fileName = $file->getClientOriginalName();
        $ext      = strtolower($file->getClientOriginalExtension());

        if (!in_array($ext, ['xlsx', 'xls', 'csv', 'txt', 'pdf'], true)) {
            return back()->with('error', 'Format file harus .xlsx, .xls, .csv, atau .pdf.');
        }

        if ($ext === 'pdf') {
            $logEntry = [
                'nama_file'  => $fileName,
                'waktu'      => 'Diunggah ' . now()->translatedFormat('d M Y • H:i') . ' WIB',
                'kategori'   => 'Arsip Dokumen SK',
                'hasil'      => 'Arsip PDF Diterima',
                'hasil_cls'  => 'green',
                'status'     => 'Terarsip ✓',
                'status_cls' => 'green',
                'aksi'       => 'Lihat Log',
                'aksi_cls'   => 'teal',
                'detail_log' => "Berkas arsip PDF \"{$fileName}\" berhasil diunggah.",
            ];
            $this->simpanLogImportSession($logEntry);

            return back()->with('success', "File arsip \"{$fileName}\" berhasil diunggah.");
        }

        $rawTarget = strtolower((string) ($request->input('kategori') ?? $request->input('target') ?? $request->input('jenis') ?? ''));
        $target    = str_contains($rawTarget, 'tendik')
            ? 'tendik'
            : (str_contains($rawTarget, 'guru')
                ? 'guru'
                : (str_contains(strtolower($fileName), 'tendik') ? 'tendik' : 'guru'));

        $rows = $this->bacaBarisFileImport($file->getRealPath(), $ext);

        if (empty($rows)) {
            $zipReady = class_exists(\ZipArchive::class) ? 'ZIP:ON' : 'ZIP:OFF';
            $zipOpen  = 'NO';
            if (class_exists(\ZipArchive::class)) {
                $z = new \ZipArchive();
                $zipOpen = ($z->open($file->getRealPath()) === true) ? 'OK' : 'FAIL';
                @$z->close();
            }

            return back()->with(
                'error',
                "File \"{$fileName}\" kosong atau tidak memiliki baris data yang dapat dibaca. ({$zipReady}, ZipOpen:{$zipOpen}, Ext:{$ext})"
            );
        }

        $periodeId = $this->normalisasiPeriodeId($request->input('periode_id'));

        $berhasil  = 0;
        $gagal     = 0;
        $logErrors = [];

        foreach ($rows as $idx => $assoc) {
            $barisKe = $idx + 2;

            $nama = trim((string) (
                $assoc['nama_lengkap']
                ?? $assoc['nama_guru']
                ?? $assoc['nama_pegawai']
                ?? $assoc['nama_ptk']
                ?? $assoc['nama']
                ?? $assoc['full_name']
                ?? ''
            ));

            if ($nama === '') {
                $gagal++;
                $logErrors[] = "Baris {$barisKe}: Nama lengkap kosong.";
                continue;
            }

            $nip             = $this->bersihkanNilaiKosong($assoc['nip'] ?? $assoc['nip_nuptk'] ?? '');
            $nuptk           = $this->bersihkanNilaiKosong($assoc['nuptk'] ?? '');
            $nik             = $this->bersihkanNilaiKosong($assoc['nik'] ?? '');
            $noKk            = $this->bersihkanNilaiKosong($assoc['no_kk'] ?? '');
            $jkId            = $this->mapJenisKelaminKeId((string) ($assoc['jk'] ?? $assoc['jenis_kelamin'] ?? $assoc['id_jenis_kelamin'] ?? ''));
            $agamaId         = $this->mapAgamaKeId((string) ($assoc['agama'] ?? $assoc['id_agama'] ?? ''));
            $tempatLahir     = $this->bersihkanNilaiKosong($assoc['tempat_lahir'] ?? '');
            $tanggalLahir    = $this->normalisasiTanggal($assoc['tanggal_lahir'] ?? '');
            $kewarganegaraan = $this->bersihkanNilaiKosong($assoc['kewarganegaraan'] ?? '') ?? 'ID';
            $namaIbuKandung  = $this->bersihkanNilaiKosong($assoc['nama_ibu_kandung'] ?? '');

            $alamat    = $this->bersihkanNilaiKosong($assoc['alamat_jalan'] ?? $assoc['alamat'] ?? '');
            $rt        = $this->bersihkanNilaiKosong($assoc['rt'] ?? '');
            $rw        = $this->bersihkanNilaiKosong($assoc['rw'] ?? '');
            $dusun     = $this->bersihkanNilaiKosong($assoc['nama_dusun'] ?? $assoc['dusun'] ?? '');
            $kelurahan = $this->bersihkanNilaiKosong($assoc['desa_kelurahan'] ?? $assoc['kelurahan'] ?? $assoc['desa'] ?? '');
            $kecamatan = $this->bersihkanNilaiKosong($assoc['kecamatan'] ?? '');
            $kodePos   = $this->bersihkanNilaiKosong($assoc['kode_pos'] ?? '');
            $lintang   = $this->bersihkanNilaiKosong($assoc['lintang'] ?? '');
            $bujur     = $this->bersihkanNilaiKosong($assoc['bujur'] ?? '');
            $telepon   = $this->bersihkanNilaiKosong($assoc['telepon'] ?? '');
            $noHp      = $this->bersihkanNilaiKosong($assoc['hp'] ?? $assoc['no_hp'] ?? '');
            $email     = $this->bersihkanNilaiKosong($assoc['email'] ?? '');

            $gol                = $this->bersihkanNilaiKosong($assoc['pangkat_golongan'] ?? $assoc['golongan'] ?? $assoc['pangkat_gol'] ?? $assoc['gol'] ?? '');
            $status             = $this->bersihkanNilaiKosong($assoc['status_kepegawaian'] ?? $assoc['status_pegawai'] ?? $assoc['status'] ?? '')
                ?? ($target === 'tendik' ? 'PPPK' : 'PNS');
            $tugasTambahan      = $this->bersihkanNilaiKosong($assoc['tugas_tambahan'] ?? '');
            $skCpns             = $this->bersihkanNilaiKosong($assoc['sk_cpns'] ?? '');
            $tanggalCpns        = $this->normalisasiTanggal($assoc['tanggal_cpns'] ?? '');
            $skPengangkatan     = $this->bersihkanNilaiKosong($assoc['sk_pengangkatan'] ?? '');
            $tmtPengangkatan    = $this->normalisasiTanggal($assoc['tmt_pengangkatan'] ?? '');
            $lembagaPengangkatan = $this->bersihkanNilaiKosong($assoc['lembaga_pengangkatan'] ?? '');
            $tmtPns             = $this->normalisasiTanggal($assoc['tmt_pns'] ?? '');
            $sumberGaji         = $this->bersihkanNilaiKosong($assoc['sumber_gaji'] ?? '');
            $karpeg             = $this->bersihkanNilaiKosong($assoc['karpeg'] ?? '');
            $karisKarsu         = $this->bersihkanNilaiKosong($assoc['karis_karsu'] ?? $assoc['karis'] ?? '');

            $nuks             = $this->bersihkanNilaiKosong($assoc['nuks'] ?? '');
            $lisensiKepsek    = $this->parseYaTidakKeBoolInt($assoc['sudah_lisensi_kepala_sekolah'] ?? $assoc['sudah_lisensi_kepsek'] ?? 0, 0);
            $diklatKepengawas = $this->parseYaTidakKeBoolInt($assoc['pernah_diklat_kepengawasan'] ?? 0, 0);
            $ahliBraille      = $this->parseYaTidakKeBoolInt($assoc['keahlian_braille'] ?? 0, 0);
            $ahliIsyarat      = $this->parseYaTidakKeBoolInt($assoc['keahlian_bahasa_isyarat'] ?? 0, 0);

            $statusKawin   = $this->bersihkanNilaiKosong($assoc['status_perkawinan'] ?? '');
            $namaPasangan  = $this->bersihkanNilaiKosong($assoc['nama_suami_istri'] ?? $assoc['nama_suami_istr'] ?? '');
            $nipPasangan   = $this->bersihkanNilaiKosong($assoc['nip_suami_istri'] ?? '');
            $kerjaPasangan = $this->bersihkanNilaiKosong($assoc['pekerjaan_suami_istri'] ?? '');

            $npwp       = $this->bersihkanNilaiKosong($assoc['npwp'] ?? '');
            $namaWp     = $this->bersihkanNilaiKosong($assoc['nama_wajib_pajak'] ?? '');
            $bank       = $this->bersihkanNilaiKosong($assoc['bank'] ?? '');
            $noRekening = $this->bersihkanNilaiKosong($assoc['nomor_rekening_bank'] ?? $assoc['no_rekening'] ?? '');
            $rekeningAn = $this->bersihkanNilaiKosong($assoc['rekening_atas_nama'] ?? '');

            $riwayatPendidikan = $this->bersihkanNilaiKosong($assoc['riwayat_pendidikan'] ?? '');
            $diklat            = $this->bersihkanNilaiKosong($assoc['diklat'] ?? '');
            $penghargaan       = $this->bersihkanNilaiKosong($assoc['penghargaan'] ?? '');
            $beasiswa          = $this->bersihkanNilaiKosong($assoc['beasiswa'] ?? '');
            $tunjangan         = $this->bersihkanNilaiKosong($assoc['tunjangan'] ?? '');
            $mapel             = $this->bersihkanNilaiKosong($assoc['mata_pelajaran'] ?? $assoc['mapel'] ?? $assoc['tugas_mengajar'] ?? '');
            $serdik            = $this->bersihkanNilaiKosong($assoc['tunjangan_serdik'] ?? $assoc['serdik'] ?? '');
            $isAktif           = $this->parseYaTidakKeBoolInt($assoc['is_aktif'] ?? 1, 1);

            $barisJenis = strtolower(trim((string) ($assoc['jenis_ptk'] ?? $assoc['kategori'] ?? $assoc['jabatan'] ?? '')));
            $rowTarget  = $target;
            if ($rawTarget === '' && !str_contains(strtolower($fileName), 'guru') && !str_contains(strtolower($fileName), 'tendik')) {
                if (str_contains($barisJenis, 'tendik') || str_contains($barisJenis, 'administrasi') || str_contains($barisJenis, 'tu') || str_contains($barisJenis, 'laboran') || str_contains($barisJenis, 'pustakawan')) {
                    $rowTarget = 'tendik';
                } elseif (str_contains($barisJenis, 'guru') || str_contains($barisJenis, 'kepala sekolah')) {
                    $rowTarget = 'guru';
                }
            }

            try {
                if ($rowTarget === 'tendik') {
                    $jabatan   = $this->bersihkanNilaiKosong($assoc['jabatan_tendik'] ?? $assoc['jabatan'] ?? $assoc['tugas_tambahan'] ?? '') ?? 'Tenaga Kependidikan';
                    $unitKerja = $this->bersihkanNilaiKosong($assoc['unit_kerja'] ?? $assoc['unit'] ?? $assoc['mapel'] ?? '') ?? 'Tata Usaha';

                    if (Schema::hasTable('tenaga_kependidikan')) {
                        $payload = $this->petakanKolomTabel('tenaga_kependidikan', [
                            'periode_id'         => $periodeId,
                            'nama_lengkap'       => $nama,
                            'nama'               => $nama,
                            'nip'                => $nip,
                            'nuptk'              => $nuptk,
                            'nik'                => $nik,
                            'no_kk'              => $noKk,
                            'id_jenis_kelamin'   => $jkId,
                            'id_agama'           => $agamaId,
                            'tempat_lahir'       => $tempatLahir,
                            'tanggal_lahir'      => $tanggalLahir,
                            'kewarganegaraan'    => $kewarganegaraan,
                            'nama_ibu_kandung'   => $namaIbuKandung,
                            'alamat'             => $alamat,
                            'rt'                 => $rt,
                            'rw'                 => $rw,
                            'dusun'              => $dusun,
                            'kelurahan'          => $kelurahan,
                            'kecamatan'          => $kecamatan,
                            'kode_pos'           => $kodePos,
                            'lintang'            => $lintang,
                            'bujur'              => $bujur,
                            'telepon'            => $telepon,
                            'no_hp'              => $noHp,
                            'email'              => $email,
                            'jabatan'            => $jabatan,
                            'jabatan_tendik'     => $jabatan,
                            'status_kepegawaian' => $status,
                            'golongan'           => $gol,
                            'pangkat_golongan'   => $gol,
                            'unit_kerja'         => $unitKerja,
                            'is_aktif'           => $isAktif,
                        ]);

                        $this->upsertByIdentitas('tenaga_kependidikan', $payload, (string) ($nip ?? ''), (string) ($nuptk ?? ''), $nama);
                    } elseif (Schema::hasTable('guru')) {
                        $payload = $this->petakanKolomTabel('guru', [
                            'periode_id'         => $periodeId,
                            'nama_lengkap'       => $nama,
                            'nip'                => $nip,
                            'nuptk'              => $nuptk,
                            'nik'                => $nik,
                            'no_kk'              => $noKk,
                            'id_jenis_kelamin'   => $jkId,
                            'id_agama'           => $agamaId,
                            'tempat_lahir'       => $tempatLahir,
                            'tanggal_lahir'      => $tanggalLahir,
                            'kewarganegaraan'    => $kewarganegaraan,
                            'nama_ibu_kandung'   => $namaIbuKandung,
                            'alamat'             => $alamat,
                            'rt'                 => $rt,
                            'rw'                 => $rw,
                            'dusun'              => $dusun,
                            'kelurahan'          => $kelurahan,
                            'kecamatan'          => $kecamatan,
                            'kode_pos'           => $kodePos,
                            'lintang'            => $lintang,
                            'bujur'              => $bujur,
                            'telepon'            => $telepon,
                            'no_hp'              => $noHp,
                            'email'              => $email,
                            'jenis_ptk'          => $jabatan,
                            'jabatan'            => $jabatan,
                            'status_kepegawaian' => $status,
                            'golongan'           => $gol,
                            'pangkat_golongan'   => $gol,
                            'mapel'              => $unitKerja,
                            'tugas_tambahan'     => $jabatan,
                            'is_aktif'           => $isAktif,
                        ]);

                        $this->upsertByIdentitas('guru', $payload, (string) ($nip ?? ''), (string) ($nuptk ?? ''), $nama);
                    }
                } else {
                    $jenisPtk = $this->bersihkanNilaiKosong($assoc['jenis_ptk'] ?? '') ?? 'Guru';
                    $jabatan  = $this->bersihkanNilaiKosong($assoc['jabatan'] ?? '') ?? $jenisPtk;

                    if (Schema::hasTable('guru')) {
                        $payload = $this->petakanKolomTabel('guru', [
                            'periode_id'                   => $periodeId,
                            'nama_lengkap'                 => $nama,
                            'nip'                          => $nip,
                            'nuptk'                        => $nuptk,
                            'nik'                          => $nik,
                            'no_kk'                        => $noKk,
                            'id_jenis_kelamin'             => $jkId,
                            'id_agama'                     => $agamaId,
                            'tempat_lahir'                 => $tempatLahir,
                            'tanggal_lahir'                => $tanggalLahir,
                            'kewarganegaraan'              => $kewarganegaraan,
                            'nama_ibu_kandung'             => $namaIbuKandung,
                            'alamat'                       => $alamat,
                            'rt'                           => $rt,
                            'rw'                           => $rw,
                            'dusun'                        => $dusun,
                            'kelurahan'                    => $kelurahan,
                            'kecamatan'                    => $kecamatan,
                            'kode_pos'                     => $kodePos,
                            'lintang'                      => $lintang,
                            'bujur'                        => $bujur,
                            'telepon'                      => $telepon,
                            'no_hp'                        => $noHp,
                            'email'                        => $email,
                            'status_kepegawaian'           => $status,
                            'jenis_ptk'                    => $jenisPtk,
                            'tugas_tambahan'               => $tugasTambahan,
                            'sk_cpns'                      => $skCpns,
                            'tanggal_cpns'                 => $tanggalCpns,
                            'sk_pengangkatan'              => $skPengangkatan,
                            'tmt_pengangkatan'             => $tmtPengangkatan,
                            'lembaga_pengangkatan'         => $lembagaPengangkatan,
                            'golongan'                     => $gol,
                            'pangkat_golongan'             => $gol,
                            'tmt_pns'                      => $tmtPns,
                            'sumber_gaji'                  => $sumberGaji,
                            'karpeg'                       => $karpeg,
                            'karis_karsu'                  => $karisKarsu,
                            'nuks'                         => $nuks,
                            'sudah_lisensi_kepsek'         => $lisensiKepsek,
                            'pernah_diklat_kepengawasan' => $diklatKepengawas,
                            'keahlian_braille'             => $ahliBraille,
                            'keahlian_bahasa_isyarat'      => $ahliIsyarat,
                            'status_perkawinan'            => $statusKawin,
                            'nama_suami_istri'             => $namaPasangan,
                            'nip_suami_istri'              => $nipPasangan,
                            'pekerjaan_suami_istri'        => $kerjaPasangan,
                            'npwp'                         => $npwp,
                            'nama_wajib_pajak'             => $namaWp,
                            'bank'                         => $bank,
                            'nomor_rekening_bank'          => $noRekening,
                            'rekening_atas_nama'           => $rekeningAn,
                            'riwayat_pendidikan'           => $riwayatPendidikan,
                            'diklat'                       => $diklat,
                            'penghargaan'                  => $penghargaan,
                            'beasiswa'                     => $beasiswa,
                            'tunjangan'                    => $tunjangan,
                            'jabatan'                      => $jabatan,
                            'mapel'                        => $mapel,
                            'tunjangan_serdik'             => $serdik,
                            'is_aktif'                     => $isAktif,
                        ]);

                        $this->upsertByIdentitas('guru', $payload, (string) ($nip ?? ''), (string) ($nuptk ?? ''), $nama);
                    }
                }

                $berhasil++;
            } catch (\Throwable $e) {
                $gagal++;
                $logErrors[] = "Baris {$barisKe} ({$nama}): " . $e->getMessage();
            }
        }

        $kategoriLabel = $target === 'tendik' ? 'Tenaga Kependidikan' : 'Data Guru';
        $statusLabel   = $gagal === 0 ? 'Selesai ✓' : ($berhasil > 0 ? 'Sebagian' : 'Gagal');
        $badgeCls      = $gagal === 0 ? 'green' : 'amber';

        $logEntry = [
            'nama_file'  => $fileName,
            'waktu'      => 'Diunggah ' . now()->translatedFormat('d M Y • H:i') . ' WIB',
            'kategori'   => "{$kategoriLabel} (" . count($rows) . " Baris)",
            'hasil'      => "{$berhasil} Berhasil • {$gagal} Gagal",
            'hasil_cls'  => $badgeCls,
            'status'     => $statusLabel,
            'status_cls' => $badgeCls,
            'aksi'       => 'Lihat Log',
            'aksi_cls'   => $badgeCls,
            'detail_log' => "Import {$kategoriLabel} dari \"{$fileName}\": {$berhasil} berhasil, {$gagal} gagal."
                . (!empty($logErrors) ? ' Detail: ' . implode(' | ', array_slice($logErrors, 0, 5)) : ''),
        ];
        $this->simpanLogImportSession($logEntry);

        $pesan = "Import {$kategoriLabel} selesai: {$berhasil} berhasil" . ($gagal > 0 ? ", {$gagal} gagal." : ".");
        if (!empty($logErrors)) {
            $pesan .= ' --> ' . $logErrors[0];
        }

        return back()->with($berhasil > 0 ? 'success' : 'error', $pesan);
    }

    protected function petakanKolomTabel(string $table, array $data): array
    {
        $filtered = [];
        foreach ($data as $col => $val) {
            if ($val !== null && Schema::hasColumn($table, $col)) {
                $filtered[$col] = $val;
            }
        }

        if (Schema::hasColumn($table, 'updated_at') && !isset($filtered['updated_at'])) {
            $filtered['updated_at'] = now();
        }

        return $filtered;
    }

    protected function simpanLogImportSession(array $entry): void
    {
        $history = session()->get('claver_import_logs', []);
        if (!is_array($history)) {
            $history = [];
        }

        $normalized = array_merge([
            'nama_file'  => '-',
            'waktu'      => 'Diunggah ' . now()->translatedFormat('d M Y • H:i') . ' WIB',
            'kategori'   => 'Data PTK',
            'hasil'      => '0 Berhasil • 0 Gagal',
            'hasil_cls'  => 'amber',
            'status'     => 'Selesai',
            'status_cls' => 'amber',
            'aksi'       => 'Lihat Log',
            'aksi_cls'   => 'teal',
            'detail_log' => '',
        ], $entry);

        array_unshift($history, $normalized);
        $history = array_slice($history, 0, 20);

        session()->put('claver_import_logs', $history);
    }

    protected function upsertByIdentitas(string $table, array $payload, string $nip, string $nuptk, string $nama): void
    {
        if (empty($payload)) {
            throw new \RuntimeException("Tidak ada kolom yang cocok dipetakan ke tabel {$table}.");
        }

        $existing = null;

        if ($nip !== '' && Schema::hasColumn($table, 'nip')) {
            $existing = DB::table($table)->where('nip', $nip)->first();
        }
        if (!$existing && $nuptk !== '' && Schema::hasColumn($table, 'nuptk')) {
            $existing = DB::table($table)->where('nuptk', $nuptk)->first();
        }
        if (!$existing && Schema::hasColumn($table, 'nama_lengkap')) {
            $existing = DB::table($table)->where('nama_lengkap', $nama)->first();
        }

        if ($existing) {
            DB::table($table)->where('id', $existing->id)->update($payload);
        } else {
            if (Schema::hasColumn($table, 'created_at') && !isset($payload['created_at'])) {
                $payload['created_at'] = now();
            }
            DB::table($table)->insert($payload);
        }
    }

    protected function bersihkanNilaiKosong(mixed $val): ?string
    {
        if ($val === null) {
            return null;
        }
        $str = trim((string) $val);
        if ($str === '' || $str === '-' || strtolower($str) === 'null' || strtolower($str) === 'nan') {
            return null;
        }
        return $str;
    }

    protected function normalisasiTanggal(mixed $val): ?string
    {
        $str = $this->bersihkanNilaiKosong($val);
        if ($str === null) {
            return null;
        }
        if (is_numeric($str) && (float) $str > 20000 && (float) $str < 80000) {
            $ts = ((float) $str - 25569) * 86400;
            return gmdate('Y-m-d', (int) round($ts));
        }
        $ts = strtotime($str);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    protected function normalisasiPeriodeId(mixed $raw): mixed
    {
        $str = $this->bersihkanNilaiKosong($raw);
        if ($str === null) {
            return null;
        }
        if (str_contains($str, ':')) {
            [, $idPart] = explode(':', $str, 2);
            return is_numeric($idPart) ? (int) $idPart : $idPart;
        }
        return is_numeric($str) ? (int) $str : $str;
    }

    protected function mapJenisKelaminKeId(string $jkRaw): ?int
    {
        $v = strtolower(trim($jkRaw));
        if ($v === '' || $v === '-') {
            return null;
        }
        if (in_array($v, ['l', 'laki-laki', 'laki laki', 'pria', '1', 'm'], true)) {
            return 1;
        }
        if (in_array($v, ['p', 'perempuan', 'wanita', '2', 'f'], true)) {
            return 2;
        }
        return is_numeric($v) ? (int) $v : null;
    }

    protected function mapAgamaKeId(string $agamaRaw): ?int
    {
        $v = strtolower(trim($agamaRaw));
        if ($v === '' || $v === '-') {
            return null;
        }
        if (is_numeric($v)) {
            return (int) $v;
        }

        $map = [
            'islam'     => 1,
            'kristen'   => 2,
            'katholik'  => 3,
            'katolik'   => 3,
            'hindu'     => 4,
            'buddha'    => 5,
            'budha'     => 5,
            'khonghucu' => 6,
            'konghucu'  => 6,
        ];

        return $map[$v] ?? null;
    }

    protected function parseYaTidakKeBoolInt(mixed $val, int $default = 0): int
    {
        if (is_bool($val)) {
            return $val ? 1 : 0;
        }
        $v = strtolower(trim((string) $val));
        if ($v === '') {
            return $default;
        }
        if (in_array($v, ['1', 'ya', 'y', 'true', 'aktif', 'ada'], true)) {
            return 1;
        }
        if (in_array($v, ['0', 'tidak', 't', 'false', 'nonaktif', 'tidak ada'], true)) {
            return 0;
        }
        return $default;
    }
protected function bacaBarisFileImport(string $path, string $ext): array
    {
        if (!is_file($path) || !is_readable($path)) {
            return [];
        }

        $ext = strtolower(trim($ext));

        if ($ext === 'xlsx') {
            $matrix = $this->bacaXlsxKeMatrix($path);
            return !empty($matrix) ? $this->matrixKeAssociative($matrix) : [];
        }

        if (in_array($ext, ['csv', 'txt'], true)) {
            $raw = @file_get_contents($path);
            if ($raw === false || trim($raw) === '') {
                return [];
            }

            $lines = preg_split('/\r\n|\r|\n/', trim($raw));
            $matrix = [];
            foreach ($lines as $line) {
                if (trim($line) === '') {
                    continue;
                }
                $delimiter = str_contains($line, ';') ? ';' : (str_contains($line, "\t") ? "\t" : ',');
                $matrix[] = array_map('trim', str_getcsv($line, $delimiter));
            }

            return !empty($matrix) ? $this->matrixKeAssociative($matrix) : [];
        }

        // Fallback untuk format lain (.xls atau file yang terbaca sebagai matriks/XML)
        $matrix = $this->bacaFallbackTeksAtauXml($path);
        return !empty($matrix) ? $this->matrixKeAssociative($matrix) : [];
    }
    protected function bacaXlsxKeMatrix(string $path): array
    {
        if (!class_exists(\ZipArchive::class)) {
            return $this->bacaFallbackTeksAtauXml($path);
        }

        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return $this->bacaFallbackTeksAtauXml($path);
        }

        $sharedStrings = [];
        $sharedXml     = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sx = @simplexml_load_string($sharedXml);
            if ($sx && isset($sx->si)) {
                foreach ($sx->si as $si) {
                    $text = '';
                    if (isset($si->t)) {
                        $text .= (string) $si->t;
                    }
                    if (isset($si->r)) {
                        foreach ($si->r as $r) {
                            $text .= (string) $r->t;
                        }
                    }
                    $sharedStrings[] = $text;
                }
            }
        }

        $sheetEntryName = $this->cariTargetSheetPertama($zip);
        $sheetXml       = $sheetEntryName ? $zip->getFromName($sheetEntryName) : false;
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $ws = @simplexml_load_string($sheetXml);
        if (!$ws || !isset($ws->sheetData->row)) {
            return [];
        }

        $matrix = [];
        foreach ($ws->sheetData->row as $row) {
            $cells       = [];
            $fallbackCol = 0;

            foreach ($row->c as $c) {
                $ref         = (string) $c['r'];
                $colLetters  = preg_replace('/[^A-Z]/i', '', strtoupper($ref));
                $colIndex    = $colLetters !== '' ? $this->kolomHurufKeIndex($colLetters) : $fallbackCol;
                $fallbackCol = $colIndex + 1;

                $type = (string) $c['t'];
                $val  = '';

                if ($type === 's') {
                    $idx = isset($c->v) ? (int) $c->v : -1;
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($c->is->t)) {
                        $val = (string) $c->is->t;
                    } elseif (isset($c->is->r)) {
                        foreach ($c->is->r as $r) {
                            $val .= (string) $r->t;
                        }
                    }
                } else {
                    if (isset($c->v)) {
                        $val = (string) $c->v;
                    } elseif (isset($c->is->t)) {
                        $val = (string) $c->is->t;
                    }
                }

                $cells[$colIndex] = trim(html_entity_decode($val, ENT_QUOTES | ENT_XML1, 'UTF-8'));
            }

            if (!empty($cells)) {
                ksort($cells);
                $maxIdx = max(array_keys($cells));
                $dense  = [];
                for ($i = 0; $i <= $maxIdx; $i++) {
                    $dense[] = $cells[$i] ?? '';
                }
                if (!empty(array_filter($dense, fn ($v) => $v !== ''))) {
                    $matrix[] = $dense;
                }
            }
        }

        return $matrix;
    }

    protected function kolomHurufKeIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $num     = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $num = $num * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $num - 1);
    }

    protected function matrixKeAssociative(array $matrix): array
    {
        if (count($matrix) < 2) {
            return [];
        }

        $headerRowIndex = null;
        foreach ($matrix as $idx => $row) {
            $normalizedCells = array_map(fn ($cell) => strtolower(trim((string) $cell)), $row);
            $hasNama = false;
            $matchCount = 0;

            foreach ($normalizedCells as $cell) {
                if ($cell === '') {
                    continue;
                }
                if ($cell === 'nama' || str_contains($cell, 'nama')) {
                    $hasNama = true;
                    $matchCount++;
                }
                if (
                    str_contains($cell, 'nip')
                    || str_contains($cell, 'nuptk')
                    || str_contains($cell, 'nik')
                    || $cell === 'jk'
                    || str_contains($cell, 'jenis kelamin')
                    || str_contains($cell, 'status')
                    || str_contains($cell, 'jenis ptk')
                    || str_contains($cell, 'jabatan')
                ) {
                    $matchCount++;
                }
            }

            if ($hasNama && $matchCount >= 2) {
                $headerRowIndex = $idx;
                break;
            }
        }

        if ($headerRowIndex === null) {
            $headerRowIndex = 0;
        }

        $headers = array_map(function ($h) {
            $h = preg_replace('/^\xEF\xBB\xBF/', '', (string) $h);
            $h = strtolower(trim($h));
            $h = preg_replace('/[^a-z0-9]+/', '_', $h);
            return trim($h, '_');
        }, $matrix[$headerRowIndex]);

        $result = [];
        for ($r = $headerRowIndex + 1; $r < count($matrix); $r++) {
            $row  = $matrix[$r];
            $item = [];
            foreach ($headers as $cIdx => $key) {
                if ($key !== '') {
                    $item[$key] = $row[$cIdx] ?? '';
                }
            }

            $calonNama = trim((string) (
                $item['nama_lengkap']
                ?? $item['nama_guru']
                ?? $item['nama_pegawai']
                ?? $item['nama_ptk']
                ?? $item['nama']
                ?? $item['full_name']
                ?? ''
            ));

            if ($calonNama !== '' && !is_numeric($calonNama)) {
                $result[] = $item;
            }
        }

        return $result;
    }

    protected function cariTargetSheetPertama(\ZipArchive $zip): ?string
    {
        $wbXml   = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($wbXml !== false && $relsXml !== false) {
            $wb   = @simplexml_load_string($wbXml);
            $rels = @simplexml_load_string($relsXml);

            if ($wb && $rels && isset($wb->sheets->sheet[0])) {
                $rIdAttr = $wb->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rId     = (string) ($rIdAttr['id'] ?? '');

                if ($rId !== '' && isset($rels->Relationship)) {
                    foreach ($rels->Relationship as $rel) {
                        if ((string) $rel['Id'] === $rId) {
                            $target = ltrim((string) $rel['Target'], '/');
                            if (!str_starts_with($target, 'xl/')) {
                                $target = 'xl/' . $target;
                            }
                            if ($zip->locateName($target) !== false) {
                                return $target;
                            }
                        }
                    }
                }
            }
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $name)) {
                return $name;
            }
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (stripos($name, 'worksheets/') !== false && str_ends_with(strtolower($name), '.xml')) {
                return $name;
            }
        }

        return null;
    }

    protected function bacaFallbackTeksAtauXml(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            return [];
        }

        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($path) === true) {
                $sharedStrings = [];
                $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
                if ($sharedXml !== false) {
                    $sx = @simplexml_load_string($sharedXml);
                    if ($sx !== false) {
                        foreach ($sx->si as $si) {
                            $text = '';
                            if (isset($si->t)) {
                                $text .= (string) $si->t;
                            }
                            if (isset($si->r)) {
                                foreach ($si->r as $r) {
                                    $text .= (string) ($r->t ?? '');
                                }
                            }
                            $sharedStrings[] = $text;
                        }
                    }
                }

                $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
                $zip->close();

                if ($sheetXml !== false) {
                    $sheet = @simplexml_load_string($sheetXml);
                    if ($sheet !== false && isset($sheet->sheetData->row)) {
                        $matrix = [];
                        foreach ($sheet->sheetData->row as $row) {
                            $rowData = [];
                            foreach ($row->c as $c) {
                                $ref = (string) ($c['r'] ?? '');
                                $colLetters = preg_replace('/[^A-Z]/i', '', $ref);
                                $colIdx = $colLetters !== '' ? $this->kolomHurufKeIndex($colLetters) : count($rowData);

                                $type = (string) ($c['t'] ?? '');
                                $val = isset($c->v) ? (string) $c->v : '';

                                if ($type === 's') {
                                    $idx = (int) $val;
                                    $val = $sharedStrings[$idx] ?? '';
                                } elseif ($type === 'inlineStr' && isset($c->is->t)) {
                                    $val = (string) $c->is->t;
                                }

                                $rowData[$colIdx] = trim($val);
                            }
                            if (!empty($rowData)) {
                                ksort($rowData);
                                $matrix[] = array_values($rowData);
                            }
                        }
                        if (!empty($matrix)) {
                            return $matrix;
                        }
                    }
                }
            }
        }

        $raw = @file_get_contents($path);
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($raw));
        $matrix = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $delimiter = str_contains($line, ';') ? ';' : (str_contains($line, "\t") ? "\t" : ',');
            $matrix[] = array_map('trim', str_getcsv($line, $delimiter));
        }

        return $matrix;
    }
}