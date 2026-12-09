@extends('layouts.kepegawaian-claver')

@section('title', 'Laporan & Rekapitulasi Kepegawaian')
@section('page_title', 'Laporan & Rekapitulasi Kepegawaian')
@section('page_subtitle', 'Cetak Daftar Urut Kepangkatan (DUK), rekap beban mengajar JTM, mutasi, dan profil PTK resmi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/laporan_index.css') }}">
@endpush

@section('content')
<div class="kpg-laporan-page">

    {{-- ==================== 1. FILTER BAR ==================== --}}
    <section class="kl-filter-card anim-fade-up" style="--delay: 0.04s;">
        <form method="GET" action="{{ route('kepegawaian.laporan.index') }}" class="kl-filter-fields" id="klFilterForm">
            <div class="kl-field">
                <label>PERIODE LAPORAN</label>
                <select name="periode" onchange="document.getElementById('klFilterForm').submit()">
                    <option value="TA 2026/2027 — Ganjil" {{ $periode === 'TA 2026/2027 — Ganjil' ? 'selected' : '' }}>TA 2026/2027 — Ganjil</option>
                    <option value="TA 2026/2027 — Genap" {{ $periode === 'TA 2026/2027 — Genap' ? 'selected' : '' }}>TA 2026/2027 — Genap</option>
                    <option value="TA 2025/2026 — Genap" {{ $periode === 'TA 2025/2026 — Genap' ? 'selected' : '' }}>TA 2025/2026 — Genap</option>
                </select>
            </div>

            <div class="kl-field">
                <label>KATEGORI PTK</label>
                <select name="kategori" onchange="document.getElementById('klFilterForm').submit()">
                    <option value="semua" {{ $kategori === 'semua' ? 'selected' : '' }}>Semua PTK ({{ $totalPtk }})</option>
                    <option value="guru" {{ $kategori === 'guru' ? 'selected' : '' }}>Pendidik / Guru</option>
                    <option value="tendik" {{ $kategori === 'tendik' ? 'selected' : '' }}>Tenaga Kependidikan</option>
                </select>
            </div>

            <div class="kl-field">
                <label>STATUS KEPEGAWAIAN</label>
                <select name="status" onchange="document.getElementById('klFilterForm').submit()">
                    <option value="semua" {{ $status === 'semua' ? 'selected' : '' }}>PNS, PPPK &amp; GTY/PTY</option>
                    <option value="PNS" {{ $status === 'PNS' ? 'selected' : '' }}>Khusus PNS</option>
                    <option value="PPPK" {{ $status === 'PPPK' ? 'selected' : '' }}>Khusus PPPK</option>
                    <option value="HONORER" {{ $status === 'HONORER' ? 'selected' : '' }}>GTY / PTY / Honorer</option>
                </select>
            </div>
        </form>
    </section>

    {{-- ==================== 2. GRID 4 KARTU JENIS LAPORAN (2x2) ==================== --}}
    <section class="kl-reports-grid">
        @foreach($daftarLaporan as $idx => $lap)
            <article class="kl-report-card anim-fade-up" style="--delay: {{ 0.08 + ($idx * 0.05) }}s;">
                <div class="kl-rc-top">
                    <div class="kl-rc-head-left">
                        <div class="kl-rc-icon {{ $lap['theme'] }}">
                            <i class="{{ $lap['icon'] }}"></i>
                        </div>
                        <div>
                            <h3>{{ $lap['judul'] }}</h3>
                            <p>{{ $lap['deskripsi'] }}</p>
                        </div>
                    </div>

                    <span class="kl-rc-badge {{ $lap['theme'] }}">{{ $lap['badge'] }}</span>
                </div>

                <div class="kl-rc-info-strip">
                    <div class="strip-left">
                        <span>{{ $lap['info_label'] }}</span>
                        <strong class="{{ $lap['info_val_cls'] ?? '' }}">{{ $lap['info_val'] }}</strong>
                    </div>

                    <span class="strip-status {{ $lap['status_theme'] }}">{{ $lap['status_text'] }}</span>
                </div>

                <div class="kl-rc-actions">
                    <a href="{{ route('kepegawaian.laporan.pratinjau', ['jenis' => $lap['slug'], 'periode' => $periode, 'kategori' => $kategori, 'status' => $status]) }}"
                       class="btn-kl-outline">
                        Pratinjau Laporan
                    </a>
                </div>
            </article>
        @endforeach
    </section>

    {{-- ==================== 3. RIWAYAT DOKUMEN LAPORAN TERAKHIR ==================== --}}
    <section class="kl-history-card anim-fade-up" style="--delay: 0.25s;">
        <div class="kl-history-head">
            <h3>Riwayat Dokumen Laporan Terakhir</h3>
            <p>Arsip laporan resmi yang telah digenerate dan siap diunduh ulang kapan saja</p>
        </div>

        <div class="table-responsive">
            <table class="kl-history-table">
                <thead>
                    <tr>
                        <th>NAMA DOKUMEN LAPORAN</th>
                        <th>PERIODE</th>
                        <th>WAKTU CETAK</th>
                        <th class="text-center">FORMAT</th>
                        <th class="text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($riwayatDokumen as $doc)
                        <tr>
                            <td class="doc-name">{{ $doc['nama'] }}</td>
                            <td class="doc-period">{{ $doc['periode'] }}</td>
                            <td class="doc-time">{{ $doc['waktu'] }}</td>
                            <td class="text-center">
                                <span class="fmt-badge {{ $doc['theme'] }}">{{ $doc['format'] }}</span>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('kepegawaian.laporan.export', $doc['slug']) }}" class="doc-download-link">
                                    Unduh Ulang &darr;
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection