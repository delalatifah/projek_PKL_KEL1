@extends('layouts.kesiswaan')

@section('title', 'Mengelola Mutasi Siswa SD')
@section('page_title', 'Mengelola Mutasi Siswa SD')
@section('page_subtitle', 'Pencatatan aktivitas mutasi masuk, pindah sekolah, lulus, dikeluarkan, mengundurkan diri, hingga meninggal dunia beserta surat terkait')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_mutasi.css') }}">
@endpush

@section('content')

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

@php
    $canCreateMutasi = \App\Support\RbacHelper::currentUserAllows('siswa', 'create');
@endphp

<section class="mt-kpi-grid">
    <div class="mt-kpi-card">
        <div>
            <span class="mt-kpi-label">Mutasi Masuk (TA {{ $taAktif->tahun ?? '2026/2027' }})</span>
            <h2 class="mt-kpi-value green">+{{ $totalMutasiMasuk }} Siswa</h2>
        </div>
        <span class="mt-kpi-pill green">Pindahan Masuk SD</span>
    </div>

    <div class="mt-kpi-card">
        <div>
            <span class="mt-kpi-label">Mutasi Keluar / Non-Aktif (TA {{ $taAktif->tahun ?? '2026/2027' }})</span>
            <h2 class="mt-kpi-value red">-{{ $totalMutasiKeluar }} Siswa</h2>
        </div>
        <span class="mt-kpi-pill amber">Pindah • Lulus • Dll</span>
    </div>

    <div class="mt-kpi-card">
        <div>
            <span class="mt-kpi-label">Total Aktivitas Mutasi Tercatat</span>
            <h2 class="mt-kpi-value dark">{{ $totalAktivitas }} Aktivitas</h2>
        </div>
        <span class="mt-kpi-pill teal">Sinkron Laporan LPB</span>
    </div>
</section>

<section class="mt-main-card">
    <div class="mt-toolbar">
        <form method="GET" action="{{ route('kesiswaan.mutasi.index') }}" class="mt-filter-group">
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Cari nama siswa, NISN, atau keterangan..." class="mt-search-input">

            <select name="jenis" class="mt-select" onchange="this.form.submit()">
                <option value="">Semua Jenis Mutasi</option>
                @foreach(['Mutasi Masuk', 'Keluar (Pindah)', 'Mengundurkan Diri', 'Dikeluarkan', 'Meninggal Dunia', 'Lulus (Tamat)'] as $j)
                    <option value="{{ $j }}" {{ request('jenis') === $j ? 'selected' : '' }}>{{ $j }}</option>
                @endforeach
            </select>

            <select name="kelas_id" class="mt-select" onchange="this.form.submit()">
                <option value="">Semua Rombel</option>
                @foreach($kelasList as $kls)
                    <option value="{{ $kls->id }}" {{ (string) request('kelas_id') === (string) $kls->id ? 'selected' : '' }}>
                        {{ $kls->nama_kelas }}
                    </option>
                @endforeach
            </select>

            <select name="sort" class="mt-select" onchange="this.form.submit()">
                <option value="terbaru" {{ request('sort', 'terbaru') === 'terbaru' ? 'selected' : '' }}>Urut: Terbaru</option>
                <option value="terlama" {{ request('sort') === 'terlama' ? 'selected' : '' }}>Urut: Terlama</option>
                <option value="nama_asc" {{ request('sort') === 'nama_asc' ? 'selected' : '' }}>Urut: Nama A–Z</option>
            </select>
        </form>

        @if($canCreateMutasi)
            <a href="{{ route('kesiswaan.mutasi.create') }}" class="mt-btn-add">
                <i class="fa-solid fa-plus"></i>
                <span>Catat Mutasi Siswa</span>
            </a>
        @endif
    </div>

    <div class="mt-table-wrap">
        <table class="mt-table">
            <thead>
                <tr>
                    <th>NAMA PESERTA DIDIK</th>
                    <th>NISN / ROMBEL</th>
                    <th>JENIS MUTASI</th>
                    <th>KETERANGAN AKTIVITAS MUTASI</th>
                    <th>TGL AKTIVITAS</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                @forelse($mutasiList as $item)
                    @php
                        $words     = explode(' ', trim($item['nama_lengkap'] ?? 'PD'));
                        $initials  = strtoupper(substr($words[0] ?? 'P', 0, 1) . substr($words[1] ?? ($words[0] ?? 'D'), 0, 1));
                        $badge     = $item['badge_class'] ?? 'pindah';
                        $aksiParts = explode('•', $item['aksi_label'] ?? 'Detail • Surat');
                        $label1    = trim($aksiParts[0] ?? 'Detail');
                        $label2    = trim($aksiParts[1] ?? 'Surat');
                    @endphp
                    <tr>
                        <td>
                            <div class="mt-student-cell">
                                <div class="mt-avatar {{ $badge }}">{{ $initials }}</div>
                                <div class="mt-student-meta">
                                    <strong>{{ $item['nama_lengkap'] }}</strong>
                                    <span>{{ $item['jk_wali'] ?? '-' }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="mt-nisn-cell">
                            <strong>{{ $item['nisn'] ?? '-' }}</strong>
                            <span class="{{ ($item['jenis'] ?? '') === 'Mutasi Masuk' ? '' : 'eks' }}">
                                {{ $item['rombel_label'] ?? '-' }}
                            </span>
                        </td>
                        <td>
                            <span class="mt-type-badge {{ $badge }}">{{ $item['jenis'] }}</span>
                        </td>
                        <td class="mt-ket-cell">
                            <strong>{{ $item['judul_aktivitas'] }}</strong>
                            <span>{{ $item['sub_keterangan'] }}</span>
                        </td>
                        <td class="mt-date-cell">
                            <strong>{{ \Carbon\Carbon::parse($item['tanggal'])->translatedFormat('d M Y') }}</strong>
                            <span>{{ $item['semester_label'] ?? 'Smt Ganjil' }}</span>
                        </td>
                        <td>
                            <div class="mt-action-links">
                                <a href="{{ route('kesiswaan.mutasi.show', $item['id']) }}">{{ $label1 }}</a>
                                <span class="sep">•</span>
                                <a href="{{ route('kesiswaan.mutasi.surat', $item['id']) }}">{{ $label2 }}</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center; padding:34px; color:#94A3B8;">
                            Belum ada catatan aktivitas mutasi siswa.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-pagination-bar">
        <span class="mt-pagination-info">
            Menampilkan {{ $mutasiList->firstItem() ?? 0 }} – {{ $mutasiList->lastItem() ?? 0 }} dari {{ $mutasiList->total() }} aktivitas mutasi siswa SD
        </span>

        @if ($mutasiList->hasPages())
            <div class="mt-pagination-links">
                @if ($mutasiList->onFirstPage())
                    <span class="mt-page-btn disabled">&lsaquo; Sebelumnya</span>
                @else
                    <a href="{{ $mutasiList->previousPageUrl() }}" class="mt-page-btn">&lsaquo; Sebelumnya</a>
                @endif

                @foreach ($mutasiList->getUrlRange(max(1, $mutasiList->currentPage() - 2), min($mutasiList->lastPage(), $mutasiList->currentPage() + 2)) as $page => $url)
                    @if ($page == $mutasiList->currentPage())
                        <span class="mt-page-btn active">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="mt-page-btn">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($mutasiList->hasMorePages())
                    <a href="{{ $mutasiList->nextPageUrl() }}" class="mt-page-btn">Next &rsaquo;</a>
                @else
                    <span class="mt-page-btn disabled">Next &rsaquo;</span>
                @endif
            </div>
        @endif
    </div>
</section>
@endsection