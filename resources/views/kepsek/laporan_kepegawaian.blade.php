@extends('layouts.kepsek')

@section('title', 'Laporan Kepegawaian & Pembagian Tugas (SKBM)')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepsek/laporan-kepegawaian.css') }}">
@endpush

@section('content')
@php
    $tahunAjaranView = $tahunAjaran ?? ($taLabel ?? '2026/2027');
    $bulanView = $bulan ?? ($fBulan ?? 'Desember 2026');
    $jenisView = $jenis ?? ($fJenis ?? '');
    $totalJpView = $totalJp ?? 432;
    $totalGuruTerisiView = $totalGuruTerisi ?? ($guruTerisiJp ?? 18);
    $cardsView = $cards ?? [];
@endphp

<div class="lap-kepsek-page">
    <div class="lap-header-row">
        <div>
            <h1>Laporan Kepegawaian &amp; Pembagian Tugas (SKBM)</h1>
            <p>Rekap dokumen resmi kepegawaian, Daftar Urut Kepangkatan (DUK), pembagian jam mengajar, dan berkala PTK di Claver</p>
        </div>
        <div class="lap-header-actions">
            <div class="lap-time-box">
                <span class="lap-clock-icon">&#9200;</span>
                <div>
                    <div class="lap-time-main">{{ now()->locale('id')->translatedFormat('H:i') }} WIB</div>
                    <div class="lap-time-sub">{{ now()->locale('id')->translatedFormat('l, j M Y') }}</div>
                </div>
            </div>
            <button type="button" class="lap-notif-btn" aria-label="Notifikasi">&#128276;</button>
        </div>
    </div>

    {{-- 3 Kad KPI --}}
    <div class="lap-kpi-grid">
        <div class="lap-kpi-card">
            <div class="lap-kpi-label">Periode Laporan Kepegawaian</div>
            <div class="lap-kpi-bottom">
                <strong class="lap-kpi-value">TA {{ $tahunAjaranView }}</strong>
                <span class="lap-kpi-link">{{ $semesterLabel ?? 'Semester Ganjil' }}</span>
            </div>
        </div>

        <div class="lap-kpi-card">
            <div class="lap-kpi-label">Total Beban Mengajar (SKBM)</div>
            <div class="lap-kpi-bottom">
                <strong class="lap-kpi-value teal">{{ $totalJpView }} JP / Mgg</strong>
                <span class="lap-kpi-pill green">{{ $totalGuruTerisiView }} Guru Terisi</span>
            </div>
        </div>

        <div class="lap-kpi-card">
            <div class="lap-kpi-label">Status Pengesahan Dokumen</div>
            <div class="lap-kpi-bottom">
                <strong class="lap-kpi-value">6 Laporan Siap</strong>
                <span class="lap-kpi-check">PDF &amp; Excel &#10003;</span>
            </div>
        </div>
    </div>

    {{-- Penapis & Cetak Paket --}}
    <form method="GET" action="{{ url()->current() }}" class="lap-filter-row" id="filterLaporanForm">
        <select name="tahun_ajaran" class="lap-select" onchange="this.form.submit()">
            <option value="2026/2027" {{ $tahunAjaranView === '2026/2027' ? 'selected' : '' }}>Tahun Ajaran: 2026/2027</option>
            <option value="2025/2026" {{ $tahunAjaranView === '2025/2026' ? 'selected' : '' }}>Tahun Ajaran: 2025/2026</option>
        </select>

        <select name="bulan" class="lap-select" onchange="this.form.submit()">
            <option value="Desember 2026" {{ $bulanView === 'Desember 2026' ? 'selected' : '' }}>Bulan: Desember 2026</option>
            <option value="November 2026" {{ $bulanView === 'November 2026' ? 'selected' : '' }}>Bulan: November 2026</option>
            <option value="Oktober 2026" {{ $bulanView === 'Oktober 2026' ? 'selected' : '' }}>Bulan: Oktober 2026</option>
        </select>

        <select name="jenis" class="lap-select" onchange="this.form.submit()">
            <option value="" {{ $jenisView === '' ? 'selected' : '' }}>Jenis: Semua PTK</option>
            <option value="Guru" {{ $jenisView === 'Guru' ? 'selected' : '' }}>Jenis: Guru</option>
            <option value="Tendik" {{ $jenisView === 'Tendik' ? 'selected' : '' }}>Jenis: Tendik</option>
        </select>

        <button type="button" onclick="window.print()" class="lap-btn-primary">
            Cetak Paket Laporan PTK
        </button>
    </form>

    {{-- Grid 6 Kad Laporan --}}
    <div class="lap-cards-grid">
        @forelse($cardsView as $card)
            <div class="lap-doc-card">
                <div class="lap-doc-top">
                    <span class="lap-code-badge {{ $card['badge_type'] ?? 'green' }}">{{ $card['code'] ?? '-' }}</span>
                    <span class="lap-status-pill {{ $card['badge_type'] ?? 'green' }}">{{ $card['badge'] ?? '' }}</span>
                </div>

                <div class="lap-doc-head">
                    <h2>{{ $card['title'] ?? '' }}</h2>
                    <p>{{ $card['subtitle'] ?? '' }}</p>
                </div>

                <div class="lap-summary-box">
                    <div class="lap-summary-label">{{ $card['box_label'] ?? '' }}</div>
                    <div class="lap-summary-value">{{ $card['box_value'] ?? '' }}</div>
                </div>

                <div class="lap-meta-block">
                    <div class="lap-meta-title {{ $card['meta_type'] ?? 'green' }}">{{ $card['meta_title'] ?? '' }}</div>
                    <div class="lap-meta-sub">{{ $card['meta_sub'] ?? '' }}</div>
                </div>

                <div class="lap-doc-actions">
                    <button type="button" onclick="window.print()" class="lap-btn-pdf">
                        Unduh PDF
                    </button>
                    <button type="button" onclick="exportLaporanCsv('{{ $card['jenis_key'] ?? 'laporan' }}', '{{ $card['title'] ?? 'Laporan' }}')" class="lap-btn-excel">
                        Export Excel
                    </button>
                </div>
            </div>
        @empty
            <div class="lap-doc-card">
                <p>Data kartu laporan belum tersedia.</p>
            </div>
        @endforelse
    </div>

    <div class="lap-footer-note">
        Seluruh dokumen laporan kepegawaian otomatis mencantumkan kop satuan pendidikan dan blok tanda tangan Kepala Sekolah saat diunduh.
    </div>
</div>

<script>
function exportLaporanCsv(jenisKey, title) {
    const rows = [
        ['Dokumen', 'Tahun Ajaran', 'Bulan', 'Dicetak Pada'],
        [title, @json($tahunAjaranView), @json($bulanView), new Date().toLocaleString('id-ID')]
    ];
    const csvContent = rows.map(e => e.map(v => `"${String(v).replace(/"/g, '""')}"`).join(',')).join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', `laporan-${jenisKey}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
}
</script>
@endsection