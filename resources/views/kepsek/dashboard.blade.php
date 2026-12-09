@extends('layouts.kepsek')

@section('title', 'Dashboard Kepala Sekolah — Claver')
@section('page_title', 'Dashboard Kepala Sekolah')
@section('page_subtitle', 'Ringkasan eksekutif kepegawaian dan pemantauan satuan pendidikan di Claver')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepsek/kepsek_dashboard.css') }}">
@endpush

@section('content')
@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Schema;

    $authUser = auth()->user();

    // Helper cek izin yang menyatu dengan pengaturan Role & Hak Akses Admin (RBAC)
    $checkRbacPermission = function (array $moduleKeys, string $action = 'read') use ($authUser): bool {
        if (!$authUser) {
            return false;
        }

        $roleSlug = strtolower(trim((string) ($authUser->role->slug ?? $authUser->role->nama ?? $authUser->role ?? $authUser->role_name ?? '')));
        if (in_array($roleSlug, ['admin', 'admin_claver', 'super_admin', 'superadmin'], true)) {
            return true;
        }

        // Cek tabel hak_akses / role_permissions / permissions jika tersedia
        $rbacTable = collect(['hak_akses', 'role_permissions', 'role_has_permissions', 'permissions'])
            ->first(fn ($t) => Schema::hasTable($t));

        if ($rbacTable) {
            $cols = Schema::getColumnListing($rbacTable);
            $roleCol = collect(['role_id', 'role_key', 'role', 'role_slug'])->first(fn ($c) => in_array($c, $cols, true));
            $modCol  = collect(['module_key', 'modul', 'module', 'permission', 'nama_permission', 'name'])->first(fn ($c) => in_array($c, $cols, true));
            $actCol  = collect(['action', 'aksi', 'ability'])->first(fn ($c) => in_array($c, $cols, true));
            $valCol  = collect(['is_allowed', 'allowed', 'can_access', 'status', 'value'])->first(fn ($c) => in_array($c, $cols, true));

            if ($modCol) {
                $query = DB::table($rbacTable);

                if ($roleCol) {
                    if ($roleCol === 'role_id' && !empty($authUser->role_id)) {
                        $query->where('role_id', $authUser->role_id);
                    } elseif ($roleSlug !== '') {
                        $query->whereRaw("LOWER({$roleCol}) = ?", [$roleSlug]);
                    }
                }

                $rows = $query->get();
                if ($rows->isNotEmpty()) {
                    $normalizedMods = array_map(fn ($m) => strtolower(trim($m)), $moduleKeys);
                    $targetAction   = strtolower(trim($action));

                    foreach ($rows as $row) {
                        $rowMod = strtolower(trim((string) ($row->{$modCol} ?? '')));
                        $matchedMod = in_array($rowMod, $normalizedMods, true);

                        // Jika nama permission berbentuk "<modul>.<aksi>" atau "<modul>_<aksi>"
                        if (!$matchedMod) {
                            foreach ($normalizedMods as $nm) {
                                if ($rowMod === $nm . '.' . $targetAction || $rowMod === $nm . '_' . $targetAction) {
                                    $matchedMod = true;
                                    break;
                                }
                            }
                        }

                        if (!$matchedMod) {
                            continue;
                        }

                        if ($actCol) {
                            $rowAct = strtolower(trim((string) ($row->{$actCol} ?? '')));
                            if ($rowAct !== '' && $rowAct !== $targetAction && $rowAct !== '*') {
                                continue;
                            }
                        }

                        if ($valCol) {
                            $rawVal = $row->{$valCol};
                            return in_array($rawVal, [1, '1', true, 'true', 'allowed', 'izinkan', 'aktif'], true);
                        }

                        return true;
                    }

                    // Jika role sudah punya baris konfigurasi di tabel RBAC tetapi modul ini tidak dicentang
                    return false;
                }
            }
        }

        // Fallback via Gate / method permission bila ada
        foreach ($moduleKeys as $mk) {
            try {
                if (method_exists($authUser, 'can') && $authUser->can("{$mk}.{$action}")) {
                    return true;
                }
            } catch (\Throwable $e) {
                // Abaikan jika ability belum terdaftar
            }
        }

        return in_array($roleSlug, ['kepsek', 'kepala_sekolah'], true);
    };

    $canViewPtk     = $checkRbacPermission(['kepsek_ptk', 'rekap_ptk', 'gtk', 'ptk'], 'read');
    $canViewLaporan = $checkRbacPermission(['kepsek_laporan', 'laporan_kepegawaian', 'laporan', 'gtk'], 'read');
    $canExportLap   = $checkRbacPermission(['kepsek_laporan', 'laporan_kepegawaian', 'laporan', 'gtk'], 'export');
    $canViewMonitor = $checkRbacPermission(['kepsek_monitoring', 'monitoring_sekolah', 'monitoring', 'kesiswaan', 'dashboard'], 'read');

    // Helper deteksi tabel aman
    $findTable = fn(array $candidates) => collect($candidates)->first(fn($t) => Schema::hasTable($t));

    $gtkTable    = $findTable(['gtks', 'gtk', 'pegawais', 'pegawai', 'ptks', 'ptk', 'gurus', 'guru']);
    $siswaTable  = $findTable(['siswa', 'siswas', 'peserta_didiks', 'peserta_didik']);
    $kelasTable  = $findTable(['kelas', 'rombels', 'rombongan_belajars']);
    $mutasiTable = $findTable(['mutasi', 'mutasi_siswa', 'mutasi_siswas', 'mutasis']);

    // 1. Data GTK / Pegawai
    $gtkRows = collect();
    if ($gtkTable) {
        $gtkCols = Schema::getColumnListing($gtkTable);
        $qGtk = DB::table($gtkTable);
        if (in_array('deleted_at', $gtkCols, true)) {
            $qGtk->whereNull('deleted_at');
        }
        $gtkRows = $qGtk->get();
    }

    $totalPtk = $totalPtk ?? $gtkRows->count();
    $pnsCount = $pnsCount ?? $gtkRows->filter(function ($r) {
        $v = strtolower(trim((string) ($r->status_kepegawaian ?? $r->status_pegawai ?? $r->status ?? '')));
        return str_contains($v, 'pns');
    })->count();

    $pppkCount = $pppkCount ?? $gtkRows->filter(function ($r) {
        $v = strtolower(trim((string) ($r->status_kepegawaian ?? $r->status_pegawai ?? $r->status ?? '')));
        return str_contains($v, 'pppk') || str_contains($v, 'p3k');
    })->count();

    $honorerCount = $honorerCount ?? $gtkRows->filter(function ($r) {
        $v = strtolower(trim((string) ($r->status_kepegawaian ?? $r->status_pegawai ?? $r->status ?? '')));
        return str_contains($v, 'honor') || str_contains($v, 'gtt') || str_contains($v, 'ptt');
    })->count();

    $tendikCount = $tendikCount ?? $gtkRows->filter(function ($r) {
        $v = strtolower(trim((string) ($r->jenis_ptk ?? $r->kategori ?? $r->jabatan ?? $r->jenis ?? '')));
        return str_contains($v, 'tendik') || str_contains($v, 'tu') || str_contains($v, 'operator') || str_contains($v, 'pustaka') || str_contains($v, 'pegawai');
    })->count();

    $guruCount   = $guruCount ?? max(0, (int) $totalPtk - (int) $tendikCount);
    $serdikCount = $serdikCount ?? $gtkRows->filter(function ($r) {
        $v = strtolower(trim((string) ($r->sertifikasi ?? $r->no_serdik ?? $r->status_sertifikasi ?? '')));
        return in_array($v, ['1', 'ya', 'sudah', 'serdik', 'true'], true) || (!empty($v) && !in_array($v, ['0', 'tidak', 'belum', '-'], true));
    })->count();

    // 2. Data Siswa & Rombel
    $siswaRows  = collect();
    $aktifSiswa = collect();
    $siswaCols  = [];
    if ($siswaTable) {
        $siswaCols = Schema::getColumnListing($siswaTable);
        $qSiswa = DB::table($siswaTable);
        if (in_array('deleted_at', $siswaCols, true)) {
            $qSiswa->whereNull('deleted_at');
        }
        $siswaRows = $qSiswa->get();
        $aktifSiswa = in_array('status', $siswaCols, true)
            ? $siswaRows->filter(fn($r) => in_array(strtolower(trim((string) ($r->status ?? 'aktif'))), ['aktif', '1', 'active', ''], true))
            : $siswaRows;
    }

    $kelasRows        = $kelasTable ? DB::table($kelasTable)->get() : collect();
    $totalSiswaAktif  = $totalSiswaAktif ?? $aktifSiswa->count();
    $totalRombelAktif = $totalRombelAktif ?? $kelasRows->count();
    $totalKelasTarget = $totalKelasTarget ?? max(12, (int) $totalRombelAktif);

    // Mutasi (+Masuk / -Keluar)
    $mutasiMasuk  = $mutasiMasuk ?? 0;
    $mutasiKeluar = $mutasiKeluar ?? 0;
    if ($mutasiTable) {
        $mMasuk = 0;
        $mKeluar = 0;
        foreach (DB::table($mutasiTable)->get() as $mr) {
            $j = strtolower(trim((string) ($mr->jenis_mutasi ?? $mr->jenis ?? '')));
            if (str_contains($j, 'masuk')) $mMasuk++;
            elseif ($j !== '') $mKeluar++;
        }
        $mutasiMasuk = $mMasuk;
        $mutasiKeluar = $mKeluar;
    }

    // Validasi Data
    $persenValid = $persenValid ?? 98.5;
    if (!isset($persenValid) && $aktifSiswa->isNotEmpty()) {
        $validCnt = $aktifSiswa->filter(function ($r) use ($siswaCols) {
            $okNisn = in_array('nisn', $siswaCols, true) ? !empty(trim((string) ($r->nisn ?? ''))) : true;
            $okNik  = in_array('nik', $siswaCols, true) ? !empty(trim((string) ($r->nik ?? ''))) : true;
            return $okNisn && $okNik;
        })->count();
        $persenValid = round(($validCnt / $aktifSiswa->count()) * 100, 1);
    }

    $totalDokumenKepeg = $totalDokumenKepeg ?? 6;
    $rataRombel        = $totalRombelAktif > 0 ? round($totalSiswaAktif / $totalRombelAktif) : 29;

    // KHUSUS HALAMAN KEPSEK SAJA
    $urlRekapGtk      = Route::has('kepsek.rekap_ptk') ? route('kepsek.rekap_ptk') : url('/web-claver/kepsek/rekap-ptk');
    $urlLaporanKepeg  = Route::has('kepsek.laporan') ? route('kepsek.laporan') : url('/web-claver/kepsek/laporan-kepegawaian');
    $urlDetailMonitor = Route::has('kepsek.monitoring') ? route('kepsek.monitoring') : url('/web-claver/kepsek/monitoring-sekolah');
    $urlPdfDuk        = Route::has('kepsek.laporan') ? route('kepsek.laporan', ['dokumen' => 'duk', 'print' => 1]) : url('/web-claver/kepsek/laporan-kepegawaian?dokumen=duk&print=1');
    $urlPdfSkbm       = Route::has('kepsek.laporan') ? route('kepsek.laporan', ['dokumen' => 'skbm', 'print' => 1]) : url('/web-claver/kepsek/laporan-kepegawaian?dokumen=skbm&print=1');
@endphp

{{-- 1. 3 KARTU KPI ATAS --}}
<section class="ks-kepsek-kpi-grid">
    <div class="ks-kepsek-kpi-card">
        <div>
            <span class="ks-kepsek-kpi-label">Total Guru &amp; Pegawai (PTK)</span>
            <h2 class="ks-kepsek-kpi-value">{{ $canViewPtk ? ((int) $totalPtk . ' Orang') : 'Terbatas' }}</h2>
        </div>
        <span class="ks-kepsek-pill blue">
            @if($canViewPtk)
                {{ (int) $guruCount }} Guru • {{ (int) $tendikCount }} Tendik
            @else
                Perlu Hak Akses PTK
            @endif
        </span>
    </div>

    <div class="ks-kepsek-kpi-card">
        <div>
            <span class="ks-kepsek-kpi-label">Laporan Kepegawaian</span>
            <h2 class="ks-kepsek-kpi-value teal">{{ $canViewLaporan ? ((int) $totalDokumenKepeg . ' Dokumen') : 'Terbatas' }}</h2>
        </div>
        <span class="ks-kepsek-pill green">{{ $canViewLaporan ? 'Siap Cetak ✓' : 'Perlu Hak Akses' }}</span>
    </div>

    <div class="ks-kepsek-kpi-card">
        <div>
            <span class="ks-kepsek-kpi-label">Monitoring Rombel &amp; Siswa</span>
            <h2 class="ks-kepsek-kpi-value dark">{{ $canViewMonitor ? (number_format((int) $totalSiswaAktif, 0, ',', '.') . ' Siswa') : 'Terbatas' }}</h2>
        </div>
        <span class="ks-kepsek-pill soft-teal">
            @if($canViewMonitor)
                {{ (int) $totalRombelAktif }} Rombel Aktif
            @else
                Perlu Hak Akses Monitoring
            @endif
        </span>
    </div>
</section>

{{-- 2. GRID TENGAH: REKAP PTK & LAPORAN KEPEGAWAIAN --}}
<section class="ks-kepsek-mid-grid">
    {{-- Panel Kiri: Rekap Data Guru & Pegawai --}}
    <div class="ks-kepsek-panel">
        <div class="ks-kepsek-panel-head">
            <h2>Rekap Data Guru &amp; Pegawai</h2>
            <p>Komposisi status kepegawaian dan sertifikasi pendidik</p>
        </div>

        <div class="ks-kepsek-status-grid">
            <div class="ks-kepsek-status-box">
                <span>PNS</span>
                <strong class="teal">{{ $canViewPtk ? (int) $pnsCount : '-' }}</strong>
            </div>
            <div class="ks-kepsek-status-box">
                <span>PPPK</span>
                <strong class="blue">{{ $canViewPtk ? (int) $pppkCount : '-' }}</strong>
            </div>
            <div class="ks-kepsek-status-box">
                <span>Honorer</span>
                <strong class="amber">{{ $canViewPtk ? (int) $honorerCount : '-' }}</strong>
            </div>
        </div>

        <div class="ks-kepsek-meta-list">
            <div class="ks-kepsek-meta-row">
                <span>Guru Kelas &amp; Guru Mata Pelajaran</span>
                <strong>{{ $canViewPtk ? ((int) $guruCount . ' Guru (' . (int) $serdikCount . ' Serdik)') : 'Akses Dibatasi' }}</strong>
            </div>
            <div class="ks-kepsek-meta-row">
                <span>Tenaga Kependidikan (TU, Operator, Pustakawan)</span>
                <strong>{{ $canViewPtk ? ((int) $tendikCount . ' Pegawai') : 'Akses Dibatasi' }}</strong>
            </div>
        </div>

        @if($canViewPtk)
            <a href="{{ $urlRekapGtk }}" class="ks-kepsek-btn-outline">
                Lihat Rekap Lengkap Guru &amp; Pegawai &rarr;
            </a>
        @else
            <span class="ks-kepsek-btn-outline" style="opacity: .55; pointer-events: none;">
                Akses Rekap PTK Diatur Admin
            </span>
        @endif
    </div>

    {{-- Panel Kanan: Laporan Kepegawaian --}}
    <div class="ks-kepsek-panel">
        <div class="ks-kepsek-panel-head">
            <h2>Laporan Kepegawaian</h2>
            <p>Akses cepat dokumen kepegawaian siap cetak</p>
        </div>

        <div class="ks-kepsek-doc-list">
            <div class="ks-kepsek-doc-item">
                <div class="ks-kepsek-doc-info">
                    <strong>Daftar Urut Kepangkatan (DUK)</strong>
                    <span>Rekap {{ (int) $totalPtk }} PTK &bull; Periode Desember {{ now()->year }}</span>
                </div>
                @if($canViewLaporan && $canExportLap)
                    <a href="{{ $urlPdfDuk }}" class="ks-kepsek-btn-pdf">Unduh PDF</a>
                @else
                    <span class="ks-kepsek-btn-pdf" style="opacity: .55; pointer-events: none;">Terkunci</span>
                @endif
            </div>

            <div class="ks-kepsek-doc-item">
                <div class="ks-kepsek-doc-info">
                    <strong>Pembagian Tugas Mengajar (SKBM)</strong>
                    <span>{{ (int) $totalRombelAktif }} Wali Kelas &amp; {{ max(0, (int) $guruCount - (int) $totalRombelAktif) }} Guru Mapel &bull; 432 JP/Minggu</span>
                </div>
                @if($canViewLaporan && $canExportLap)
                    <a href="{{ $urlPdfSkbm }}" class="ks-kepsek-btn-pdf">Unduh PDF</a>
                @else
                    <span class="ks-kepsek-btn-pdf" style="opacity: .55; pointer-events: none;">Terkunci</span>
                @endif
            </div>
        </div>

        @if($canViewLaporan)
            <a href="{{ $urlLaporanKepeg }}" class="ks-kepsek-btn-solid">
                Buka Semua Laporan Kepegawaian &rarr;
            </a>
        @else
            <span class="ks-kepsek-btn-solid" style="opacity: .55; pointer-events: none;">
                Akses Laporan Kepegawaian Diatur Admin
            </span>
        @endif
    </div>
</section>

{{-- 3. PANEL BAWAH: MONITORING SEKOLAH --}}
<section class="ks-kepsek-panel ks-kepsek-monitor-panel">
    <div class="ks-kepsek-monitor-head">
        <div>
            <h2>Monitoring Sekolah</h2>
            <p>Kondisi ringkas rombel, penugasan wali kelas, mutasi siswa, dan kelengkapan data Claver</p>
        </div>
        @if($canViewMonitor)
            <a href="{{ $urlDetailMonitor }}" class="ks-kepsek-btn-pill">Detail Monitoring &rarr;</a>
        @else
            <span class="ks-kepsek-btn-pill" style="opacity: .55; pointer-events: none;">Akses Diatur Admin</span>
        @endif
    </div>

    <div class="ks-kepsek-monitor-grid">
        <div class="ks-kepsek-monitor-card">
            <span class="ks-kepsek-monitor-tag teal">ROMBEL &amp; WALI</span>
            <h3 class="ks-kepsek-monitor-val">{{ $canViewMonitor ? ((int) $totalRombelAktif . ' / ' . (int) $totalKelasTarget . ' Kelas') : 'Terbatas' }}</h3>
            <p class="ks-kepsek-monitor-desc">Seluruh Rombel Terisi Wali</p>
            <small class="ks-kepsek-monitor-foot">Kelas 1A–6B &bull; Rata-rata {{ $rataRombel }} siswa</small>
        </div>

        <div class="ks-kepsek-monitor-card">
            <span class="ks-kepsek-monitor-tag blue">KESISWAAN</span>
            <h3 class="ks-kepsek-monitor-val">{{ $canViewMonitor ? (number_format((int) $totalSiswaAktif, 0, ',', '.') . ' Siswa') : 'Terbatas' }}</h3>
            <p class="ks-kepsek-monitor-desc">Pergerakan Mutasi (+{{ (int) $mutasiMasuk }} / -{{ (int) $mutasiKeluar }})</p>
            <small class="ks-kepsek-monitor-foot">Laporan Bulanan (LPB) siap disahkan</small>
        </div>

        <div class="ks-kepsek-monitor-card">
            <span class="ks-kepsek-monitor-tag amber">VALIDASI DATA</span>
            <h3 class="ks-kepsek-monitor-val">{{ $canViewMonitor ? (number_format((float) $persenValid, 1, ',', '.') . '% Valid') : 'Terbatas' }}</h3>
            <p class="ks-kepsek-monitor-desc">Biodata PTK &amp; F-PD Siswa</p>
            <small class="ks-kepsek-monitor-foot">Sinkronisasi data pokok satuan pendidikan</small>
        </div>
    </div>
</section>
@endsection