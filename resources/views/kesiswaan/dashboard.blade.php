@extends('layouts.kesiswaan')

@section('title', 'Dashboard Kesiswaan & Peserta Didik SD')
@section('page_title', 'Dashboard Kesiswaan & Peserta Didik SD')
@section('page_subtitle', 'Ringkasan statistik siswa aktif (F-PD), sebaran rombel Kelas 1–6, mutasi siswa, dan kelulusan.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_dashboard.css') }}">
@endpush

@section('content')

    @php
        use Carbon\Carbon;
        use Illuminate\Support\Facades\DB;
        use Illuminate\Support\Facades\Schema;

        $canCreateSiswa  = \App\Support\RbacHelper::currentUserAllows('siswa', 'create');
        $canExportSiswa  = \App\Support\RbacHelper::currentUserAllows('siswa', 'export');
        $canUpdateKenaik = \App\Support\RbacHelper::currentUserAllows('kenaikan', 'update');
        $canReadKelas    = \App\Support\RbacHelper::currentUserAllows('kelas', 'read');

        // 1. Tahun Ajaran Aktif
        $taAktifObj = $taAktif ?? null;
        if (! $taAktifObj) {
            $taTable = collect(['tahun_ajarans', 'tahun_ajaran'])->first(fn ($t) => Schema::hasTable($t));
            if ($taTable) {
                $taCols = Schema::getColumnListing($taTable);
                $qTa = DB::table($taTable);
                if (in_array('is_aktif', $taCols, true)) {
                    $taAktifObj = (clone $qTa)->where('is_aktif', 1)->first();
                } elseif (in_array('is_active', $taCols, true)) {
                    $taAktifObj = (clone $qTa)->where('is_active', 1)->first();
                }
                if (! $taAktifObj) {
                    $taAktifObj = $qTa->orderByDesc('id')->first();
                }
            }
        }
        $taIdAktif  = $taAktifObj->id ?? null;
        $tahunLabel = $tahunLabel ?? ($taAktifObj->tahun ?? $taAktifObj->nama ?? Carbon::now('Asia/Jakarta')->format('Y'));

        // 2. Deteksi Tabel Siswa, Kelas, & Riwayat Kelas
        $siswaTable = collect(['siswas', 'siswa', 'peserta_didiks', 'peserta_didik'])
            ->first(fn ($t) => Schema::hasTable($t));
        $kelasTable = collect(['kelas', 'rombels', 'rombongan_belajars'])
            ->first(fn ($t) => Schema::hasTable($t));
        $riwayatTable = collect(['riwayat_kelas', 'riwayat_kelas_siswas', 'kelas_siswa', 'anggota_kelas'])
            ->first(fn ($t) => Schema::hasTable($t));

        $allSiswa   = collect();
        $aktifSiswa = collect();
        $siswaCols  = [];

        if ($siswaTable) {
            $siswaCols = Schema::getColumnListing($siswaTable);
            $qSiswa    = DB::table($siswaTable);
            if (in_array('deleted_at', $siswaCols, true)) {
                $qSiswa->whereNull('deleted_at');
            }
            $allSiswa = $qSiswa->get();

            if (in_array('status', $siswaCols, true)) {
                $aktifSiswa = $allSiswa->filter(function ($row) {
                    $st = strtolower(trim((string) ($row->status ?? 'aktif')));
                    return in_array($st, ['aktif', '1', 'active', ''], true);
                });
            } else {
                $aktifSiswa = $allSiswa;
            }
        }

        $detectJk = function ($row): string {
            $raw = strtolower(trim((string) (
                $row->jenis_kelamin ?? $row->jk ?? $row->gender ?? $row->id_jenis_kelamin ?? ''
            )));
            if (in_array($raw, ['l', 'laki-laki', 'laki laki', 'male', '1'], true)) {
                return 'L';
            }
            if (in_array($raw, ['p', 'perempuan', 'female', '2'], true)) {
                return 'P';
            }
            return '';
        };

        // 3. Statistik KPI Utama
        $dbTotalAktif  = $totalAktif ?? $aktifSiswa->count();
        $dbTotalLaki   = $totalLaki ?? $aktifSiswa->filter(fn ($s) => $detectJk($s) === 'L')->count();
        $dbTotalPeremp = $totalPeremp ?? $aktifSiswa->filter(fn ($s) => $detectJk($s) === 'P')->count();

        $allKelas      = $kelasTable ? DB::table($kelasTable)->get() : collect();
        $dbTotalRombel = $totalRombel ?? $allKelas->count();

        // Hitung Alumni / Lulusan (dari tabel siswa berstatus lulus/alumni/tamat + tabel alumni/kelulusan jika ada)
        $alumniFromSiswa = ($siswaTable && in_array('status', $siswaCols, true))
            ? $allSiswa->filter(function ($r) {
                $st = strtolower(trim((string) ($r->status ?? '')));
                return in_array($st, ['lulus', 'alumni', 'tamat'], true);
            })->count()
            : 0;

        $alumniTable = collect(['alumni', 'kelulusan', 'data_alumni'])->first(fn ($t) => Schema::hasTable($t));
        $alumniFromTable = $alumniTable ? DB::table($alumniTable)->count() : 0;

        $dbTotalAlumni = (isset($totalAlumni) && (int) $totalAlumni > 0)
            ? (int) $totalAlumni
            : max($alumniFromSiswa, $alumniFromTable);

        // Hitung Mutasi Masuk & Keluar langsung dari tabel mutasi + fallback siswa
        $mutasiTable = collect(['mutasi', 'mutasi_siswa', 'mutasi_siswas', 'mutasis'])
            ->first(fn ($t) => Schema::hasTable($t));

        $mutasiRows = collect();
        $mMasuk     = 0;
        $mKeluar    = 0;

        if ($mutasiTable) {
            $mCols = Schema::getColumnListing($mutasiTable);
            $qMut  = DB::table($mutasiTable);
            if (in_array('deleted_at', $mCols, true)) {
                $qMut->whereNull('deleted_at');
            }
            $mutasiRows = $qMut->orderByDesc('id')->get();

            foreach ($mutasiRows as $mr) {
                $j = strtolower(trim((string) ($mr->jenis_mutasi ?? $mr->jenis ?? $mr->tipe ?? $mr->status ?? '')));
                if (str_contains($j, 'masuk') || str_contains($j, 'pindahan')) {
                    $mMasuk++;
                } elseif ($j !== '') {
                    $mKeluar++;
                }
            }
        }

        // Fallback jika tabel mutasi kosong tapi ada siswa berstatus Pindah/Keluar atau sekolah_asal
        if ($mutasiRows->isEmpty() && $siswaTable && in_array('status', $siswaCols, true)) {
            $mKeluar += $allSiswa->filter(function ($r) {
                $st = strtolower(trim((string) ($r->status ?? '')));
                return in_array($st, ['pindah', 'keluar', 'drop out', 'do', 'non-aktif'], true);
            })->count();

            if (in_array('sekolah_asal', $siswaCols, true)) {
                $mMasuk += $aktifSiswa->filter(fn ($r) => trim((string) ($r->sekolah_asal ?? '')) !== '')->count();
            }
        }

        $dbMutasiMasuk  = (isset($totalMutasiMasuk) && (int) $totalMutasiMasuk > 0) ? (int) $totalMutasiMasuk : $mMasuk;
        $dbMutasiKeluar = (isset($totalMutasiKeluar) && (int) $totalMutasiKeluar > 0) ? (int) $totalMutasiKeluar : $mKeluar;

        // 4. Validasi F-PD & NISN
        $dbPersenValid = $persenValidFpd ?? null;
        if ($dbPersenValid === null) {
            if ($aktifSiswa->isEmpty()) {
                $dbPersenValid = 100.0;
            } else {
                $validCnt = $aktifSiswa->filter(function ($row) use ($siswaCols) {
                    $okNisn = in_array('nisn', $siswaCols, true) ? ! empty(trim((string) ($row->nisn ?? ''))) : true;
                    $okNik  = in_array('nik', $siswaCols, true) ? ! empty(trim((string) ($row->nik ?? ''))) : true;
                    $okNama = in_array('nama_lengkap', $siswaCols, true)
                        ? ! empty(trim((string) ($row->nama_lengkap ?? '')))
                        : ! empty(trim((string) ($row->nama ?? '')));
                    return $okNisn && $okNik && $okNama;
                })->count();
                $dbPersenValid = round(($validCnt / $aktifSiswa->count()) * 100, 1);
            }
        }

        $dbBelumNisn = $belumPunyaNisnCount ?? ($siswaTable && in_array('nisn', $siswaCols, true)
            ? $aktifSiswa->filter(function ($r) {
                $v = strtolower(trim((string) ($r->nisn ?? '')));
                return $v === '' || $v === '-' || str_contains($v, 'proses');
            })->count()
            : 0);

        $dbDuplikatNisn = $nisnDuplikatCount ?? 0;
        if (! isset($nisnDuplikatCount) && $siswaTable && in_array('nisn', $siswaCols, true)) {
            $nisnValues     = $aktifSiswa->map(fn ($r) => trim((string) ($r->nisn ?? '')))->filter(fn ($v) => $v !== '' && $v !== '-');
            $dbDuplikatNisn = max(0, $nisnValues->count() - $nisnValues->unique()->count());
        }

        // 5. Sebaran Peserta Didik per Fase
        $dbFaseStats = $faseStats ?? null;
        if (empty($dbFaseStats)) {
            $siswaByKelas = [];
            $aktifById    = $aktifSiswa->keyBy('id');

            if ($riwayatTable && Schema::hasTable($riwayatTable)) {
                $rCols = Schema::getColumnListing($riwayatTable);
                $qRiw  = DB::table($riwayatTable);
                if ($taIdAktif && in_array('tahun_ajaran_id', $rCols, true)) {
                    $qRiw->where('tahun_ajaran_id', $taIdAktif);
                }
                $riwRows = $qRiw->get();
                if ($riwRows->isEmpty() && $taIdAktif && in_array('tahun_ajaran_id', $rCols, true)) {
                    $riwRows = DB::table($riwayatTable)->get();
                }

                $latestPerSiswa = [];
                foreach ($riwRows as $rr) {
                    $sid = $rr->siswa_id ?? $rr->peserta_didik_id ?? null;
                    $kid = $rr->kelas_id ?? $rr->rombel_id ?? null;
                    if ($sid && $kid && $aktifById->has($sid)) {
                        $latestPerSiswa[$sid] = $kid;
                    }
                }
                foreach ($latestPerSiswa as $sid => $kid) {
                    $siswaByKelas[$kid][] = $aktifById->get($sid);
                }
            } elseif ($siswaTable && in_array('kelas_id', $siswaCols, true)) {
                foreach ($aktifSiswa as $sRow) {
                    if (! empty($sRow->kelas_id)) {
                        $siswaByKelas[$sRow->kelas_id][] = $sRow;
                    }
                }
            }

            $kelasByTingkat = [1 => [], 2 => [], 3 => [], 4 => [], 5 => [], 6 => []];
            foreach ($allKelas as $kObj) {
                $namaK   = trim((string) ($kObj->nama_kelas ?? $kObj->nama ?? ''));
                $tingRaw = strtolower(trim((string) ($kObj->tingkat ?? $kObj->level ?? $namaK)));

                $lvl = null;
                if (preg_match('/\b(1|i)\b/i', $tingRaw) || str_starts_with($tingRaw, '1')) {
                    $lvl = 1;
                } elseif (preg_match('/\b(2|ii)\b/i', $tingRaw) || str_starts_with($tingRaw, '2')) {
                    $lvl = 2;
                } elseif (preg_match('/\b(3|iii)\b/i', $tingRaw) || str_starts_with($tingRaw, '3')) {
                    $lvl = 3;
                } elseif (preg_match('/\b(4|iv)\b/i', $tingRaw) || str_starts_with($tingRaw, '4')) {
                    $lvl = 4;
                } elseif (preg_match('/\b(5|v)\b/i', $tingRaw) || str_starts_with($tingRaw, '5')) {
                    $lvl = 5;
                } elseif (preg_match('/\b(6|vi)\b/i', $tingRaw) || str_starts_with($tingRaw, '6')) {
                    $lvl = 6;
                }

                if ($lvl !== null) {
                    $kelasByTingkat[$lvl][] = $kObj;
                }
            }

            $totalSemuaAktif = max(1, (int) $dbTotalAktif);
            $faseConfigs = [
                ['tingkat' => 'Kls 1–2', 'kode' => 'Fase A', 'theme' => 'teal',   't1' => 1, 't2' => 2],
                ['tingkat' => 'Kls 3–4', 'kode' => 'Fase B', 'theme' => 'blue',   't1' => 3, 't2' => 4],
                ['tingkat' => 'Kls 5–6', 'kode' => 'Fase C', 'theme' => 'indigo', 't1' => 5, 't2' => 6],
            ];

            $dbFaseStats = [];
            foreach ($faseConfigs as $fc) {
                $kList1 = $kelasByTingkat[$fc['t1']] ?? [];
                $kList2 = $kelasByTingkat[$fc['t2']] ?? [];

                $countT1 = 0;
                $countT2 = 0;
                $lakiF   = 0;
                $perempF = 0;
                $names   = [];

                foreach ($kList1 as $ko) {
                    $names[] = trim((string) ($ko->nama_kelas ?? $ko->nama ?? ''));
                    $members = $siswaByKelas[$ko->id] ?? [];
                    $countT1 += count($members);
                    foreach ($members as $m) {
                        if ($detectJk($m) === 'L') $lakiF++;
                        elseif ($detectJk($m) === 'P') $perempF++;
                    }
                }
                foreach ($kList2 as $ko) {
                    $names[] = trim((string) ($ko->nama_kelas ?? $ko->nama ?? ''));
                    $members = $siswaByKelas[$ko->id] ?? [];
                    $countT2 += count($members);
                    foreach ($members as $m) {
                        if ($detectJk($m) === 'L') $lakiF++;
                        elseif ($detectJk($m) === 'P') $perempF++;
                    }
                }

                $names       = array_values(array_filter($names));
                $totalFase   = $countT1 + $countT2;
                $rombelCount = count($kList1) + count($kList2);
                $rombelStr   = ! empty($names) ? ' (' . implode(', ', $names) . ')' : '';

                $dbFaseStats[] = [
                    'tingkat' => $fc['tingkat'],
                    'kode'    => $fc['kode'],
                    'theme'   => $fc['theme'],
                    'judul'   => "Kelas {$fc['t1']} ({$countT1} Siswa) & Kelas {$fc['t2']} ({$countT2} Siswa)",
                    'sub'     => "{$rombelCount} Rombel{$rombelStr} • {$lakiF} Laki-laki, {$perempF} Perempuan",
                    'jumlah'  => $totalFase,
                    'persen'  => $totalFase > 0 ? min(100, max(6, round(($totalFase / $totalSemuaAktif) * 100))) : 0,
                ];
            }
        }

        // 6. Log Mutasi Siswa & Riwayat Import Terbaru
        $dbLogs = [];
        $siswaMap = $allSiswa->keyBy('id');

        foreach ($mutasiRows->take(5) as $mr) {
            $sid     = $mr->siswa_id ?? $mr->peserta_didik_id ?? null;
            $sObj    = $sid ? ($siswaMap->get($sid) ?? null) : null;
            $sNama   = $mr->nama_siswa ?? $mr->nama_lengkap ?? ($sObj->nama_lengkap ?? $sObj->nama ?? 'Peserta Didik');
            $sNisn   = $mr->nisn ?? ($sObj->nisn ?? null);
            $labelNm = $sNisn ? "{$sNama} (NISN: {$sNisn})" : $sNama;

            $jenisM  = $mr->jenis_mutasi ?? $mr->jenis ?? 'Mutasi Siswa';
            $ketM    = $mr->keterangan
                ?? $mr->alasan
                ?? ($mr->sekolah_asal ? 'Dari: ' . $mr->sekolah_asal : null)
                ?? ($mr->sekolah_tujuan ? 'Tujuan: ' . $mr->sekolah_tujuan : null)
                ?? $mr->rombel
                ?? ($mr->nomor_surat ? 'No. Surat: ' . $mr->nomor_surat : 'Perubahan status mutasi siswa');

            $tglRaw  = $mr->tanggal_mutasi ?? $mr->tanggal ?? $mr->created_at ?? null;
            $waktuM  = $tglRaw
                ? Carbon::parse($tglRaw)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y • H:i') . ' WIB'
                : '-';

            $dbLogs[] = [
                'nama'       => $labelNm,
                'jenis'      => $jenisM,
                'keterangan' => $ketM,
                'waktu'      => $waktuM,
            ];
        }

        if (empty($dbLogs) && ! empty($logTerbaru)) {
            $dbLogs = $logTerbaru;
        }
    @endphp

    @if(session('success'))
        <div style="background:#F0FDFA; border:1px solid #99F6E4; color:#0F766E; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:10px;">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:10px;">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- 1. 4 KARTU STATISTIK ATAS --}}
    <section class="ks-kpi-grid">
        <div class="ks-kpi-card">
            <div class="ks-kpi-icon teal">
                <i class="fa-regular fa-user"></i>
            </div>
            <div class="ks-kpi-body">
                <span class="label">Total Siswa SD Aktif</span>
                <strong class="value">{{ number_format((int) $dbTotalAktif, 0, ',', '.') }} Siswa</strong>
                <small class="teal">{{ (int) $dbTotalLaki }} Laki-laki • {{ (int) $dbTotalPeremp }} Perempuan</small>
            </div>
        </div>

        <div class="ks-kpi-card">
            <div class="ks-kpi-icon blue">
                <i class="fa-solid fa-list-ul"></i>
            </div>
            <div class="ks-kpi-body">
                <span class="label">Rombongan Belajar</span>
                <strong class="value">{{ (int) $dbTotalRombel }} Rombel</strong>
                <small class="blue">Kelas 1 – 6 (Sebaran Tingkat Aktif)</small>
            </div>
        </div>

        <div class="ks-kpi-card">
            <div class="ks-kpi-icon amber">
                <i class="fa-solid fa-arrow-right-arrow-left"></i>
            </div>
            <div class="ks-kpi-body">
                <span class="label">Mutasi Siswa ({{ $tahunLabel }})</span>
                <strong class="value">{{ $dbMutasiMasuk + $dbMutasiKeluar }} Siswa</strong>
                <small class="amber">{{ $dbMutasiMasuk }} Mutasi Masuk • {{ $dbMutasiKeluar }} Mutasi Keluar</small>
            </div>
        </div>

        <div class="ks-kpi-card">
            <div class="ks-kpi-icon indigo">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <div class="ks-kpi-body">
                <span class="label">Arsip Lulusan / Alumni</span>
                <strong class="value">{{ number_format((int) $dbTotalAlumni, 0, ',', '.') }} Alumni</strong>
                <small class="indigo">Lulusan Kelas VI TA {{ $tahunLabel }}</small>
            </div>
        </div>
    </section>

    {{-- 2. WORKSPACE 2 KOLOM (SEBARAN FASE & STATUS VALIDASI F-PD) --}}
    <section class="ks-mid-grid">
        <div class="ks-panel">
            <div class="ks-panel-head">
                <div>
                    <h2>Sebaran Peserta Didik per Fase &amp; Tingkat (Kelas 1–6)</h2>
                    <p>Rekap jumlah siswa aktif SD berdasarkan Fase Kurikulum Merdeka dan rombongan belajar</p>
                </div>
                @if($canReadKelas)
                    <a href="{{ route('kesiswaan.kelas.index') }}" class="ks-btn-pill-outline">Kelola Kelas ›</a>
                @else
                    <a href="{{ route('kesiswaan.kelas.index') }}" class="ks-btn-pill-outline" style="opacity:0.65;">Kelola Kelas ›</a>
                @endif
            </div>

            <div class="ks-fase-list">
                @foreach($dbFaseStats as $idx => $fase)
                    @php
                        $theme   = $fase['theme'] ?? ($idx === 0 ? 'teal' : ($idx === 1 ? 'blue' : 'indigo'));
                        $tingkat = $fase['tingkat'] ?? ($idx === 0 ? 'Kls 1–2' : ($idx === 1 ? 'Kls 3–4' : 'Kls 5–6'));
                        $kode    = $fase['kode'] ?? ($idx === 0 ? 'Fase A' : ($idx === 1 ? 'Fase B' : 'Fase C'));
                    @endphp
                    <div class="ks-fase-item">
                        <div class="ks-fase-badge {{ $theme }}">
                            <strong>{{ $tingkat }}</strong>
                            <span>{{ $kode }}</span>
                        </div>

                        <div class="ks-fase-info">
                            <div class="ks-fase-top">
                                <h3>{{ $fase['judul'] }}</h3>
                                <span class="ks-fase-count {{ $theme }}">{{ (int) ($fase['jumlah'] ?? 0) }} Siswa</span>
                            </div>
                            <p>{{ $fase['sub'] }}</p>
                            <div class="ks-progress-track">
                                <div class="ks-progress-fill {{ $theme }}" style="width: {{ (int) ($fase['persen'] ?? 0) }}%;"></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="ks-panel">
            <div class="ks-panel-head">
                <div>
                    <h2>Status Validasi F-PD &amp; NISN</h2>
                    <p>Integritas data pokok peserta didik SD (Dapodik)</p>
                </div>
            </div>

            <div class="ks-validasi-box">
                <div>
                    <span>Kelengkapan Formulir F-PD</span>
                    <strong>{{ number_format((float) $dbPersenValid, 1) }}%</strong>
                </div>
                <a href="{{ route('kesiswaan.siswa.index', ['status_fpd' => 'lengkap']) }}"
                   style="background:#DCFCE7; color:#065F46; border:1px solid #86EFAC; padding:6px 12px; border-radius:9px; font-size:12px; font-weight:700; text-decoration:none; white-space:nowrap;">
                    {{ (int) $dbDuplikatNisn }} NISN Duplikat ✓
                </a>
            </div>

            <div class="ks-alert-nisn">
                <div>
                    <strong>{{ (int) $dbBelumNisn }} Siswa Belum Punya NISN / Akta</strong>
                    <span>Menunggu verifikasi berkas PPDB / TK</span>
                </div>
                <a href="{{ route('kesiswaan.siswa.index', ['status_fpd' => 'tanpa_nisn']) }}">Filter ›</a>
            </div>

            <div class="ks-quick-title">Aksi Cepat Kesiswaan</div>

            <div class="ks-quick-grid">
                @if($canCreateSiswa)
                    <a href="{{ route('kesiswaan.siswa.create') }}" class="ks-quick-btn primary">
                        + Tambah Siswa (F-PD)
                    </a>
                    <a href="{{ route('kesiswaan.excel.index') }}" class="ks-quick-btn">
                        Import Excel Siswa
                    </a>
                @else
                    <a href="{{ route('kesiswaan.siswa.create') }}" class="ks-quick-btn primary" style="opacity:0.65;">
                        + Tambah Siswa (F-PD)
                    </a>
                    <a href="{{ route('kesiswaan.excel.index') }}" class="ks-quick-btn" style="opacity:0.65;">
                        Import Excel Siswa
                    </a>
                @endif

                @if($canUpdateKenaik)
                    <a href="{{ route('kesiswaan.kenaikan_kelas.index') }}" class="ks-quick-btn">
                        Proses Kenaikan Kelas
                    </a>
                @else
                    <a href="{{ route('kesiswaan.kenaikan_kelas.index') }}" class="ks-quick-btn" style="opacity:0.65;">
                        Proses Kenaikan Kelas
                    </a>
                @endif

                @if($canExportSiswa)
                    <a href="{{ route('kesiswaan.excel.export') }}" class="ks-quick-btn">
                        Export Data Excel
                    </a>
                @else
                    <a href="{{ route('kesiswaan.excel.export') }}" class="ks-quick-btn" style="opacity:0.65;">
                        Export Data Excel
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- 3. TABEL LOG MUTASI & RIWAYAT IMPORT TERBARU --}}
    <section class="ks-panel">
        <div class="ks-panel-head">
            <div>
                <h2>Log Mutasi Siswa &amp; Riwayat Import Terbaru</h2>
                <p>Catatan perpindahan siswa SD masuk/keluar, perpindahan rombel, serta sinkronisasi file Excel</p>
            </div>
        </div>

        <div class="ks-table-wrap">
            <table class="ks-table">
                <thead>
                    <tr>
                        <th>NAMA SISWA / FILE</th>
                        <th>JENIS AKTIVITAS</th>
                        <th>KETERANGAN &amp; ROMBEL</th>
                        <th>WAKTU</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dbLogs as $log)
                        @php
                            $jLow = strtolower($log['jenis'] ?? '');
                            $badgeCls = str_contains($jLow, 'keluar') || str_contains($jLow, 'pindah') || str_contains($jLow, 'meninggal') ? 'keluar'
                                : (str_contains($jLow, 'import') || str_contains($jLow, 'excel') ? 'excel'
                                : (str_contains($jLow, 'update') ? 'update' : 'masuk'));
                        @endphp
                        <tr>
                            <td class="name-col">{{ $log['nama'] ?? '-' }}</td>
                            <td>
                                <span class="ks-act-badge {{ $badgeCls }}">{{ $log['jenis'] ?? '-' }}</span>
                            </td>
                            <td>{{ $log['keterangan'] ?? '-' }}</td>
                            <td>{{ $log['waktu'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align:center; padding:24px; color:#94A3B8;">
                                Belum ada catatan aktivitas mutasi atau import terbaru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

@endsection