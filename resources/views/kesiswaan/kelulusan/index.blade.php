@extends('layouts.kesiswaan')

@section('title', 'Memproses Kelulusan & Data Alumni SD')
@section('page_title', 'Memproses Kelulusan & Data Alumni SD')
@section('page_subtitle', 'Penetapan kelulusan siswa Kelas VI, pencatatan nomor seri ijazah, tanggal kelulusan, dan sekolah lanjutan (SMP/MTs)')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_kelulusan.css') }}">
@endpush

@section('content')

@if(session('success'))
    <div style="background:#F0FDFA; border:1px solid #99F6E4; color:#0F766E; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:10px;">
        <i class="fa-solid fa-circle-check"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

{{-- 1. 3 KARTU KPI KELULUSAN & ALUMNI --}}
<section class="kl-kpi-grid">
    <div class="kl-kpi-card">
        <div>
            <span class="kl-kpi-label">Calon Lulusan Kelas VI (TA {{ $taAktif->tahun ?? '2026/2027' }})</span>
            <h2 class="kl-kpi-value dark">{{ $totalCalonLulus }} Siswa</h2>
        </div>
        <span class="kl-kpi-pill teal">{{ $rincianKelas6 }}</span>
    </div>

    <div class="kl-kpi-card">
        <div>
            <span class="kl-kpi-label">Total Alumni SD Terarsip</span>
            <h2 class="kl-kpi-value indigo">{{ $totalAlumniArsip }} Alumni</h2>
        </div>
        <span class="kl-kpi-pill indigo">{{ $rentangAngkatan }}</span>
    </div>

    <div class="kl-kpi-card">
        <div>
            <span class="kl-kpi-label">Kelengkapan Nomor Seri Ijazah</span>
            <h2 class="kl-kpi-value green">{{ $persenValidIjazah }}% Valid</h2>
        </div>
        <span class="kl-kpi-pill green">Sinkron Buku Induk</span>
    </div>
</section>

{{-- 2. PANEL TABEL KELULUSAN & DATA ALUMNI --}}
<section class="kl-main-card">
    <div class="kl-toolbar">
        <form method="GET" action="{{ route('kesiswaan.kelulusan.index') }}" class="kl-filter-group">
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Cari nama alumni, NISN, atau No. Ijazah..." class="kl-search-input">

            <select name="angkatan" class="kl-select" onchange="this.form.submit()">
                <option value="">Semua Angkatan</option>
                @foreach($angkatanList as $thn)
                    <option value="{{ $thn }}" {{ (string) request('angkatan') === (string) $thn ? 'selected' : '' }}>
                        Angkatan {{ $thn }}
                    </option>
                @endforeach
            </select>

            <select name="kelas_id" class="kl-select" onchange="this.form.submit()">
                <option value="">Semua Kelas VI</option>
                @foreach($kelas6List as $kls)
                    <option value="{{ $kls->id }}" {{ (string) request('kelas_id') === (string) $kls->id ? 'selected' : '' }}>
                        {{ $kls->nama_kelas }}
                    </option>
                @endforeach
            </select>

            <select name="sort" class="kl-select" onchange="this.form.submit()">
                <option value="terbaru" {{ request('sort', 'terbaru') === 'terbaru' ? 'selected' : '' }}>Urut: Terbaru</option>
                <option value="terlama" {{ request('sort') === 'terlama' ? 'selected' : '' }}>Urut: Terlama</option>
                <option value="nama_asc" {{ request('sort') === 'nama_asc' ? 'selected' : '' }}>Urut: Nama A–Z</option>
            </select>
        </form>

        <a href="{{ route('kesiswaan.kelulusan.proses') }}" class="kl-btn-primary">
            <span>Proses Kelulusan VI &check;</span>
        </a>
    </div>

    <div class="kl-table-wrap">
        <table class="kl-table">
            <thead>
                <tr>
                    <th>NAMA ALUMNI / SISWA</th>
                    <th>NISN / ROMBEL</th>
                    <th>STATUS LULUS</th>
                    <th>KETERANGAN IJAZAH &amp; SEKOLAH LANJUTAN</th>
                    <th>TGL KELULUSAN</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                @forelse($kelulusanList as $item)
                    @php
                        $words    = explode(' ', trim($item['nama_lengkap'] ?? 'PD'));
                        $initials = strtoupper(substr($words[0] ?? 'P', 0, 1) . substr($words[1] ?? ($words[0] ?? 'D'), 0, 1));
                        $badge    = $item['badge_class'] ?? 'calon';
                    @endphp
                    <tr>
                        <td>
                            <div class="kl-student-cell">
                                <div class="kl-avatar {{ $badge }}">{{ $initials }}</div>
                                <div class="kl-student-meta">
                                    <strong>{{ $item['nama_lengkap'] }}</strong>
                                    <span>{{ $item['jk_wali'] }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="kl-nisn-cell">
                            <strong>{{ $item['nisn'] }}</strong>
                            <span class="{{ $item['is_lulus'] ? 'eks' : '' }}">
                                {{ $item['rombel_label'] }}
                            </span>
                        </td>
                        <td>
                            <span class="kl-status-badge {{ $badge }}">{{ $item['status_label'] }}</span>
                        </td>
                        <td class="kl-ijazah-cell">
                            <strong>{{ $item['judul_ijazah'] }}</strong>
                            <span>{{ $item['sub_ijazah'] }}</span>
                        </td>
                        <td class="kl-date-cell">
                            <strong>{{ $item['tgl_label'] }}</strong>
                            <span>{{ $item['ta_label'] }}</span>
                        </td>
                        <td>
                            <div class="kl-action-links">
                                <a href="{{ route('kesiswaan.kelulusan.show', $item['id']) }}">{{ $item['aksi_1'] }}</a>
                                <span class="sep">•</span>
                                <a href="{{ route('kesiswaan.kelulusan.dokumen', $item['id']) }}">{{ $item['aksi_2'] }}</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center; padding:34px; color:#94A3B8;">
                            Belum ada data calon lulusan Kelas VI maupun arsip alumni SD.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="kl-pagination-bar">
        <span class="kl-pagination-info">
            Menampilkan {{ $kelulusanList->firstItem() ?? 0 }} – {{ $kelulusanList->lastItem() ?? 0 }} dari {{ $totalCalonLulus }} calon lulusan Kelas VI &amp; {{ $totalAlumniArsip }} data alumni SD
        </span>

        @if ($kelulusanList->hasPages())
            <div class="kl-pagination-links">
                @if ($kelulusanList->onFirstPage())
                    <span class="kl-page-btn disabled">&lsaquo; Sebelumnya</span>
                @else
                    <a href="{{ $kelulusanList->previousPageUrl() }}" class="kl-page-btn">&lsaquo; Sebelumnya</a>
                @endif

                @foreach ($kelulusanList->getUrlRange(max(1, $kelulusanList->currentPage() - 2), min($kelulusanList->lastPage(), $kelulusanList->currentPage() + 2)) as $page => $url)
                    @if ($page == $kelulusanList->currentPage())
                        <span class="kl-page-btn active">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="kl-page-btn">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($kelulusanList->hasMorePages())
                    <a href="{{ $kelulusanList->nextPageUrl() }}" class="kl-page-btn">Berikutnya &rsaquo;</a>
                @else
                    <span class="kl-page-btn disabled">Berikutnya &rsaquo;</span>
                @endif
            </div>
        @endif
    </div>
</section>
@endsection