@extends('layouts.kesiswaan')

@section('title', 'Laporan Kesiswaan & Statistik')
@section('page_title', 'Laporan Kesiswaan & Statistik Sekolah Dasar')
@section('page_subtitle', 'Rekapitulasi Laporan Bulanan Sekolah (LPB), rekap rombel Kelas 1-6, statistik mutasi, & cetak dokumen resmi PDF/Excel')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_laporan.css') }}">
@endpush

@section('content')

{{-- 1. BANNER RINGKASAN PERIODE & STATISTIK --}}
<section class="lp-summary-grid">
    <div class="lp-summary-card">
        <span class="lp-summary-label">Periode Laporan Aktif</span>
        <div class="lp-summary-row">
            <h2 class="lp-summary-val dark">{{ $labelBulan }}</h2>
            <span class="lp-pill teal">{{ $semLabel }}</span>
        </div>
    </div>

    <div class="lp-summary-card">
        <span class="lp-summary-label">Total Peserta Didik (Keadaan Akhir)</span>
        <div class="lp-summary-row">
            <h2 class="lp-summary-val teal">{{ $totalSiswa }} Siswa</h2>
            <span class="lp-pill blue">{{ $jmlRombel }} Rombel</span>
        </div>
    </div>

    <div class="lp-summary-card">
        <span class="lp-summary-label">Status Pengesahan LPB Dinas</span>
        <div class="lp-summary-row">
            <h2 class="lp-summary-val green">Siap Cetak <i class="fa-solid fa-check"></i></h2>
            <span class="lp-pill slate">Data Tervalidasi</span>
        </div>
    </div>
</section>

{{-- 2. PANEL FILTER & 6 KARTU LAPORAN --}}
<section class="lp-main-card">
    <form method="GET" action="{{ route('kesiswaan.laporan.index') }}" class="lp-filter-bar">
        <div class="lp-filter-item">
            <label for="lpTa">Tahun Ajaran:</label>
            <select id="lpTa" name="ta" class="lp-select" onchange="this.form.submit()">
                <option value="{{ $periodeStr }}" selected>{{ $periodeStr }}</option>
            </select>
        </div>

        <div class="lp-filter-item">
            <label for="lpBulan">Bulan:</label>
            <input type="month" id="lpBulan" name="bulan" value="{{ $bulanReq }}" class="lp-select" onchange="this.form.submit()">
        </div>

        <div class="lp-filter-item">
            <label for="lpKat">Kategori:</label>
            <select id="lpKat" name="kategori" class="lp-select" onchange="this.form.submit()">
                <option value="semua" {{ $kategori === 'semua' ? 'selected' : '' }}>Semua Laporan</option>
                <option value="bulanan" {{ $kategori === 'bulanan' ? 'selected' : '' }}>Laporan Bulanan</option>
                <option value="akademik" {{ $kategori === 'akademik' ? 'selected' : '' }}>Rombel &amp; Buku Induk</option>
                <option value="mutasi" {{ $kategori === 'mutasi' ? 'selected' : '' }}>Mutasi &amp; Kelulusan</option>
                <option value="bantuan" {{ $kategori === 'bantuan' ? 'selected' : '' }}>Bantuan PIP / KIP</option>
            </select>
        </div>

        <div class="lp-filter-right">
            <a href="{{ route('kesiswaan.laporan.paket_lpb', ['bulan' => $bulanReq]) }}" target="_blank" class="lp-btn-paket">
                <i class="fa-solid fa-print"></i> Cetak Paket LPB Lengkap
            </a>
        </div>
    </form>

    <div class="lp-cards-grid">
        @foreach($cards as $c)
            @php
                $qParams = ['bulan' => $bulanReq];
                $st = $c['box_style'];
            @endphp
            <div class="lp-report-card">
                <div>
                    <div class="lp-card-top">
                        <span class="lp-code-badge {{ $c['code_style'] }}">{{ $c['code'] }}</span>
                        <span class="lp-card-pill {{ $c['pill_style'] }}">{{ $c['pill'] }}</span>
                    </div>

                    <h3 class="lp-card-title">{{ $c['title'] }}</h3>
                    <p class="lp-card-sub">{{ $c['subtitle'] }}</p>

                    <div class="lp-stat-box {{ $st }}">
                        <span class="lp-stat-caption">{{ $c['box_caption'] }}</span>
                        <p class="lp-stat-value">{{ $c['box_value'] }}</p>
                    </div>

                    <div class="lp-card-meta">
                        <strong class="{{ $c['meta_style'] }}">{{ $c['meta_title'] }}</strong>
                        <span>{{ $c['meta_sub'] }}</span>
                    </div>
                </div>

                <div class="lp-card-actions">
                    <a href="{{ route('kesiswaan.laporan.pdf', array_merge(['jenis' => $c['key']], $qParams)) }}"
                       target="_blank" class="lp-btn-pdf">
                        Unduh PDF
                    </a>
                    <a href="{{ route('kesiswaan.laporan.excel', array_merge(['jenis' => $c['key']], $qParams)) }}"
                       class="lp-btn-excel">
                        Export Excel
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    <p class="lp-footer-note">
        Semua dokumen laporan dilengkapi kop surat sekolah dan kolom pengesahan Kepala Sekolah secara otomatis saat diunduh.
    </p>
</section>
@endsection