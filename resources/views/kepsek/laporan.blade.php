@extends('layouts.kepsek')

@section('title', 'Laporan Kepegawaian & Pembagian Tugas (SKBM) — Claver')
@section('page_title', 'Laporan Kepegawaian & Pembagian Tugas (SKBM)')
@section('page_subtitle', 'Rekap dokumen resmi kepegawaian, Daftar Urut Kepangkatan (DUK), pembagian jam mengajar, dan berkala PTK di Claver')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepsek/kepsek_laporan.css') }}">
@endpush

@section('content')
@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Schema;

    $authUser = auth()->user();

    $checkLaporanRbac = function (string $action = 'read') use ($authUser): bool {
        if (!$authUser) {
            return false;
        }

        $roleSlug = strtolower(trim((string) (
            $authUser->role->slug ?? $authUser->role->nama ?? $authUser->role ?? $authUser->role_name ?? ''
        )));
        if (in_array($roleSlug, ['admin', 'admin_claver', 'super_admin', 'superadmin'], true)) {
            return true;
        }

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
                    $mods = ['kepsek_laporan', 'laporan_kepegawaian', 'laporan', 'gtk', 'ptk'];
                    $targetAct = strtolower(trim($action));

                    foreach ($rows as $row) {
                        $rowMod = strtolower(trim((string) ($row->{$modCol} ?? '')));
                        $matched = in_array($rowMod, $mods, true);
                        if (!$matched) {
                            foreach ($mods as $m) {
                                if ($rowMod === $m . '.' . $targetAct || $rowMod === $m . '_' . $targetAct) {
                                    $matched = true;
                                    break;
                                }
                            }
                        }
                        if (!$matched) {
                            continue;
                        }
                        if ($actCol) {
                            $rowAct = strtolower(trim((string) ($row->{$actCol} ?? '')));
                            if ($rowAct !== '' && $rowAct !== $targetAct && $rowAct !== '*') {
                                continue;
                            }
                        }
                        if ($valCol) {
                            return in_array($row->{$valCol}, [1, '1', true, 'true', 'allowed', 'izinkan', 'aktif'], true);
                        }
                        return true;
                    }
                    return false;
                }
            }
        }

        return in_array($roleSlug, ['kepsek', 'kepala_sekolah'], true);
    };

    $canExportLap    = $checkLaporanRbac('export');
    $fTa             = (string) ($fTa ?? request('ta', '2026/2027'));
    $fBulan          = (string) ($fBulan ?? request('bulan', 'Desember 2026'));
    $fJenis          = (string) ($fJenis ?? request('jenis', ''));
    $fDok            = strtolower((string) ($fDok ?? request('dokumen', '')));
    $taLabel         = (string) ($taLabel ?? $fTa);
    $semesterLabel   = (string) ($semesterLabel ?? 'Semester Ganjil');
    $totalJp         = (int) ($totalJp ?? 432);
    $guruTerisiJp    = (int) ($guruTerisiJp ?? 0);
    $pnsCount        = (int) ($pnsCount ?? 0);
    $pppkCount       = (int) ($pppkCount ?? 0);
    $honorerCount    = (int) ($honorerCount ?? 0);
    $totalRombel     = (int) ($totalRombel ?? (Schema::hasTable('kelas') ? DB::table('kelas')->count() : 0));
    $waliKelasCount  = (int) ($waliKelasCount ?? $totalRombel);
    $guruMapelCount  = (int) ($guruMapelCount ?? 0);
    $serdikCount     = (int) ($serdikCount ?? 0);
    $ppgCount        = (int) ($ppgCount ?? 0);
    $tendikCount     = (int) ($tendikCount ?? 0);
    $tuCount         = (int) ($tuCount ?? 0);
    $pustakaCount    = (int) ($pustakaCount ?? 0);
    $tendikLainCount = (int) ($tendikLainCount ?? max(0, $tendikCount - $tuCount - $pustakaCount));
    $isPdfView       = (bool) ($isPdfView ?? request()->boolean('pdf'));

    $exportXlsUrl = function (string $jenisLap) use ($fTa, $fBulan, $fJenis) {
        return route('kepsek.laporan', [
            'jenis_lap' => $jenisLap,
            'format'    => 'xls',
            'ta'        => $fTa,
            'bulan'     => $fBulan,
            'jenis'     => $fJenis,
        ]);
    };

    $pdfUrl = function (string $jenisLap) use ($fTa, $fBulan, $fJenis) {
        return route('kepsek.laporan', [
            'dokumen' => $jenisLap,
            'pdf'     => 1,
            'ta'      => $fTa,
            'bulan'   => $fBulan,
            'jenis'   => $fJenis,
        ]);
    };
@endphp

{{-- 1. 3 KARTU RINGKASAN ATAS --}}
<section class="kp-lap-top-grid">
    <div class="kp-lap-top-card">
        <span class="kp-lap-top-label">Periode Laporan Kepegawaian</span>
        <div class="kp-lap-top-row">
            <h2 class="kp-lap-top-value">{{ $taLabel }}</h2>
            <span class="kp-lap-chip teal">{{ $semesterLabel }}</span>
        </div>
    </div>

    <div class="kp-lap-top-card">
        <span class="kp-lap-top-label">Total Beban Mengajar (SKBM)</span>
        <div class="kp-lap-top-row">
            <h2 class="kp-lap-top-value blue">{{ number_format($totalJp, 0, ',', '.') }} JP / Mgg</h2>
            <span class="kp-lap-chip indigo">{{ $guruTerisiJp }} Guru Terisi</span>
        </div>
    </div>

    <div class="kp-lap-top-card">
        <span class="kp-lap-top-label">Status Pengesahan Dokumen</span>
        <div class="kp-lap-top-row">
            <h2 class="kp-lap-top-value green">6 Laporan Siap</h2>
            <span class="kp-lap-chip mint">PDF &amp; Excel &check;</span>
        </div>
    </div>
</section>

{{-- 2. PANEL UTAMA: FILTER + GRID 6 KARTU DOKUMEN --}}
<section class="kp-lap-main-card">
    <form method="GET" action="{{ route('kepsek.laporan') }}" class="kp-lap-toolbar" id="kpLapFilterForm" novalidate>
        <div class="kp-lap-filters">
            <select name="ta" id="kpLapTa" class="kp-lap-select">
                <option value="2026/2027" {{ $fTa === '2026/2027' ? 'selected' : '' }}>Tahun Ajaran: 2026/2027</option>
                <option value="2025/2026" {{ $fTa === '2025/2026' ? 'selected' : '' }}>Tahun Ajaran: 2025/2026</option>
            </select>

            <select name="bulan" id="kpLapBulan" class="kp-lap-select">
                <option value="Desember 2026" {{ $fBulan === 'Desember 2026' ? 'selected' : '' }}>Bulan: Desember 2026</option>
                <option value="November 2026" {{ $fBulan === 'November 2026' ? 'selected' : '' }}>Bulan: November 2026</option>
                <option value="Oktober 2026" {{ $fBulan === 'Oktober 2026' ? 'selected' : '' }}>Bulan: Oktober 2026</option>
            </select>

            <select name="jenis" id="kpLapJenis" class="kp-lap-select">
                <option value="" {{ $fJenis === '' ? 'selected' : '' }}>Jenis: Semua PTK</option>
                <option value="Guru" {{ $fJenis === 'Guru' ? 'selected' : '' }}>Jenis: Guru</option>
                <option value="Tendik" {{ $fJenis === 'Tendik' ? 'selected' : '' }}>Jenis: Tendik</option>
            </select>
        </div>

        @if($canExportLap)
            <button type="button" onclick="kpTriggerPdfPrint('semua')" class="kp-lap-btn-paket">
                Cetak Paket Laporan PTK
            </button>
        @else
            <span class="kp-lap-btn-paket" style="opacity:.55; pointer-events:none;">
                Cetak Terkunci
            </span>
        @endif
    </form>

    {{-- GRID 6 KARTU LAPORAN --}}
    <div class="kp-lap-cards-grid">
        {{-- Kartu 1: DUK --}}
        <article class="kp-lap-doc-card {{ $fDok === 'duk' ? 'is-selected' : '' }}">
            <div class="kp-lap-doc-head">
                <span class="kp-lap-tag teal">DUK</span>
                <span class="kp-lap-status-pill teal">Terverifikasi</span>
            </div>
            <h3>Daftar Urut Kepangkatan</h3>
            <p class="kp-lap-doc-sub">Rekap NIP, pangkat/golongan, &amp; masa kerja</p>

            <div class="kp-lap-info-box">
                <small>Cakupan Data PTK</small>
                <strong>{{ $pnsCount }} PNS &bull; {{ $pppkCount }} PPPK &bull; {{ $honorerCount }} Honorer</strong>
            </div>

            <div class="kp-lap-note-green">
                <strong>Format: Standar Dinas Pendidikan</strong>
                <span>Siap ditandatangani Kepala Sekolah</span>
            </div>

            <div class="kp-lap-actions">
                @if($canExportLap)
                    <a href="{{ $pdfUrl('duk') }}" onclick="event.preventDefault(); kpTriggerPdfPrint('duk');" class="kp-lap-btn-pdf">Unduh PDF</a>
                    <a href="{{ $exportXlsUrl('duk') }}" class="kp-lap-btn-excel">Export Excel</a>
                @else
                    <span class="kp-lap-btn-pdf" style="opacity:.55; pointer-events:none;">Unduh PDF</span>
                    <span class="kp-lap-btn-excel" style="opacity:.55; pointer-events:none;">Export Excel</span>
                @endif
            </div>
        </article>

        {{-- Kartu 2: SKBM --}}
        <article class="kp-lap-doc-card {{ $fDok === 'skbm' ? 'is-selected' : '' }}">
            <div class="kp-lap-doc-head">
                <span class="kp-lap-tag blue">SKBM</span>
                <span class="kp-lap-status-pill blue">{{ $totalRombel }} Rombel</span>
            </div>
            <h3>Pembagian Tugas Mengajar</h3>
            <p class="kp-lap-doc-sub">Lampiran SK wali kelas &amp; jam mapel per guru</p>

            <div class="kp-lap-info-box">
                <small>Distribusi Beban Kerja</small>
                <strong>{{ $waliKelasCount }} Wali Kelas &bull; {{ $guruMapelCount }} Guru Mapel</strong>
            </div>

            <div class="kp-lap-note-green">
                <strong>Memenuhi Syarat Linieritas 24 JP</strong>
                <span>Sinkron dengan penugasan rombel</span>
            </div>

            <div class="kp-lap-actions">
                @if($canExportLap)
                    <a href="{{ $pdfUrl('skbm') }}" onclick="event.preventDefault(); kpTriggerPdfPrint('skbm');" class="kp-lap-btn-pdf">Unduh PDF</a>
                    <a href="{{ $exportXlsUrl('skbm') }}" class="kp-lap-btn-excel">Export Excel</a>
                @else
                    <span class="kp-lap-btn-pdf" style="opacity:.55; pointer-events:none;">Unduh PDF</span>
                    <span class="kp-lap-btn-excel" style="opacity:.55; pointer-events:none;">Export Excel</span>
                @endif
            </div>
        </article>

        {{-- Kartu 3: KGB --}}
        <article class="kp-lap-doc-card {{ $fDok === 'kgb' ? 'is-selected' : '' }}">
            <div class="kp-lap-doc-head">
                <span class="kp-lap-tag amber">KGB</span>
                <span class="kp-lap-status-pill amber">2 Usulan Aktif</span>
            </div>
            <h3>Kenaikan Pangkat &amp; KGB</h3>
            <p class="kp-lap-doc-sub">Jadwal gaji berkala &amp; usulan pangkat ASN</p>

            <div class="kp-lap-info-box">
                <small>Jatuh Tempo Periode Terdekat</small>
                <strong>2 Guru (Januari &ndash; Maret 2027)</strong>
            </div>

            <div class="kp-lap-note-amber">
                <strong>Dilengkapi TMT Terakhir &amp; TMT Berikutnya</strong>
                <span>Pengingat otomatis berkas administrasi</span>
            </div>

            <div class="kp-lap-actions">
                @if($canExportLap)
                    <a href="{{ $pdfUrl('kgb') }}" onclick="event.preventDefault(); kpTriggerPdfPrint('kgb');" class="kp-lap-btn-pdf">Unduh PDF</a>
                    <a href="{{ $exportXlsUrl('kgb') }}" class="kp-lap-btn-excel">Export Excel</a>
                @else
                    <span class="kp-lap-btn-pdf" style="opacity:.55; pointer-events:none;">Unduh PDF</span>
                    <span class="kp-lap-btn-excel" style="opacity:.55; pointer-events:none;">Export Excel</span>
                @endif
            </div>
        </article>

        {{-- Kartu 4: NRG --}}
        <article class="kp-lap-doc-card {{ $fDok === 'nrg' ? 'is-selected' : '' }}">
            <div class="kp-lap-doc-head">
                <span class="kp-lap-tag green">NRG</span>
                <span class="kp-lap-status-pill green">{{ $serdikCount }} Serdik</span>
            </div>
            <h3>Sertifikasi &amp; Kualifikasi PTK</h3>
            <p class="kp-lap-doc-sub">Rekap ijazah S1/D-IV, NRG, &amp; peserta PPG</p>

            <div class="kp-lap-info-box">
                <small>Status Sertifikat Pendidik</small>
                <strong>{{ $serdikCount }} Lulus Serdik &bull; {{ $ppgCount }} Proses PPG</strong>
            </div>

            <div class="kp-lap-note-green">
                <strong>Mencakup: Nomor Peserta &amp; Bidang Studi</strong>
                <span>Lampiran verifikasi tunjangan profesi</span>
            </div>

            <div class="kp-lap-actions">
                @if($canExportLap)
                    <a href="{{ $pdfUrl('nrg') }}" onclick="event.preventDefault(); kpTriggerPdfPrint('nrg');" class="kp-lap-btn-pdf">Unduh PDF</a>
                    <a href="{{ $exportXlsUrl('nrg') }}" class="kp-lap-btn-excel">Export Excel</a>
                @else
                    <span class="kp-lap-btn-pdf" style="opacity:.55; pointer-events:none;">Unduh PDF</span>
                    <span class="kp-lap-btn-excel" style="opacity:.55; pointer-events:none;">Export Excel</span>
                @endif
            </div>
        </article>

        {{-- Kartu 5: TU --}}
        <article class="kp-lap-doc-card {{ $fDok === 'tendik' ? 'is-selected' : '' }}">
            <div class="kp-lap-doc-head">
                <span class="kp-lap-tag purple">TU</span>
                <span class="kp-lap-status-pill purple">{{ $tendikCount }} Pegawai</span>
            </div>
            <h3>Rekap Tenaga Kependidikan</h3>
            <p class="kp-lap-doc-sub">Daftar staf TU, operator, pustakawan, &amp; penjaga</p>

            <div class="kp-lap-info-box">
                <small>Rincian Unit Kerja Tendik</small>
                <strong>{{ $tuCount }} Staf TU &bull; {{ $pustakaCount }} Pustakawan &bull; {{ $tendikLainCount }} Lain</strong>
            </div>

            <div class="kp-lap-note-green">
                <strong>Dilengkapi: SK Pengangkatan &amp; Uraian Tugas</strong>
                <span>Terdata pada master kepegawaian Claver</span>
            </div>

            <div class="kp-lap-actions">
                @if($canExportLap)
                    <a href="{{ $pdfUrl('tendik') }}" onclick="event.preventDefault(); kpTriggerPdfPrint('tendik');" class="kp-lap-btn-pdf">Unduh PDF</a>
                    <a href="{{ $exportXlsUrl('tendik') }}" class="kp-lap-btn-excel">Export Excel</a>
                @else
                    <span class="kp-lap-btn-pdf" style="opacity:.55; pointer-events:none;">Unduh PDF</span>
                    <span class="kp-lap-btn-excel" style="opacity:.55; pointer-events:none;">Export Excel</span>
                @endif
            </div>
        </article>

        {{-- Kartu 6: BUP --}}
        <article class="kp-lap-doc-card {{ $fDok === 'bup' ? 'is-selected' : '' }}">
            <div class="kp-lap-doc-head">
                <span class="kp-lap-tag rose">BUP</span>
                <span class="kp-lap-status-pill rose">Proyeksi 5 Th</span>
            </div>
            <h3>Analisis Kebutuhan &amp; Pensiun</h3>
            <p class="kp-lap-doc-sub">Rasio guru-rombel &amp; proyeksi batas usia pensiun</p>

            <div class="kp-lap-info-box">
                <small>Kondisi Formasi Saat Ini</small>
                <strong>Formasi Ideal &bull; 1 Pensiun 2028</strong>
            </div>

            <div class="kp-lap-note-green">
                <strong>Rasio Guru Kelas : Rombel = 1 : 1</strong>
                <span>Bahan perencanaan formasi GTK sekolah</span>
            </div>

            <div class="kp-lap-actions">
                @if($canExportLap)
                    <a href="{{ $pdfUrl('bup') }}" onclick="event.preventDefault(); kpTriggerPdfPrint('bup');" class="kp-lap-btn-pdf">Unduh PDF</a>
                    <a href="{{ $exportXlsUrl('bup') }}" class="kp-lap-btn-excel">Export Excel</a>
                @else
                    <span class="kp-lap-btn-pdf" style="opacity:.55; pointer-events:none;">Unduh PDF</span>
                    <span class="kp-lap-btn-excel" style="opacity:.55; pointer-events:none;">Export Excel</span>
                @endif
            </div>
        </article>
    </div>

    <p class="kp-lap-footer-note">
        Seluruh dokumen laporan kepegawaian otomatis mencantumkan kop satuan pendidikan dan blok tanda tangan Kepala Sekolah saat diunduh.
    </p>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const filterForm = document.getElementById('kpLapFilterForm');
    if (filterForm) {
        filterForm.querySelectorAll('select.kp-lap-select').forEach(function (selectEl) {
            selectEl.addEventListener('change', function () {
                if (typeof filterForm.requestSubmit === 'function') {
                    filterForm.requestSubmit();
                } else {
                    filterForm.submit();
                }
            });
        });
    }
});

function kpTriggerPdfPrint(docKey) {
    const prevTitle = document.title;
    const labelMap = {
        duk: 'DUK - Daftar Urut Kepangkatan',
        skbm: 'SKBM - Pembagian Tugas Mengajar',
        kgb: 'KGB - Kenaikan Pangkat & Berkala',
        nrg: 'NRG - Sertifikasi & Kualifikasi PTK',
        tendik: 'TU - Rekap Tenaga Kependidikan',
        bup: 'BUP - Analisis Kebutuhan & Pensiun',
        semua: 'Paket Laporan Kepegawaian PTK'
    };
    document.title = (labelMap[docKey] || 'Laporan Kepegawaian') + ' — Claver';
    window.print();
    setTimeout(() => {
        document.title = prevTitle;
    }, 500);
}

@if($isPdfView)
document.addEventListener('DOMContentLoaded', function () {
    setTimeout(() => window.print(), 250);
});
@endif
</script>
@endsection