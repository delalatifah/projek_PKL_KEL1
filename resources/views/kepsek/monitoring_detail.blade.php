@extends('layouts.admin-claver')

@section('title', 'Detail Monitoring Kelas ' . ($tingkat ?? '') . ' (' . ($fase ?? '') . ')')

@section('content')
@php
    $tingkatView = $tingkat ?? 1;
    $faseView = $fase ?? 'Fase A';
    $taView = $fTa ?? ($taLabel ?? '2026/2027');
    $waliView = collect($waliList ?? []);
    $siswaView = collect($mappedSiswa ?? []);
    $totalSiswaView = $totalSiswa ?? $siswaView->count();
    $lakiView = $lakiCnt ?? $siswaView->where('jk', 'L')->count();
    $perempView = $perempCnt ?? $siswaView->where('jk', 'P')->count();
    $validView = $validCnt ?? $siswaView->where('is_valid', true)->count();
    $rombelFilterView = $fRombel ?? '';
    $qFilterView = request('q', '');
@endphp

<style>
.mon-detail-page {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.mon-detail-header {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
}

.mon-detail-title {
    margin: 0;
    font-size: 22px;
    font-weight: 700;
    color: #0f172a;
}

.mon-detail-sub {
    margin: 4px 0 0;
    font-size: 13px;
    color: #64748b;
}

.mon-detail-back {
    height: 36px;
    padding: 0 14px;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.mon-detail-back:hover {
    background: #f8fafc;
    color: #0f172a;
}

.mon-detail-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}

.mon-detail-stat-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 16px 18px;
}

.mon-detail-stat-label {
    font-size: 12px;
    color: #64748b;
}

.mon-detail-stat-value {
    margin-top: 6px;
    font-size: 24px;
    font-weight: 700;
    color: #0f172a;
    font-variant-numeric: tabular-nums;
}

.mon-detail-stat-value.is-valid {
    color: #0f766e;
}

.mon-detail-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    overflow: hidden;
}

.mon-detail-panel-head {
    padding: 14px 18px;
    border-bottom: 1px solid #e2e8f0;
    font-size: 14px;
    font-weight: 700;
    color: #0f172a;
    background: #ffffff;
}

.mon-detail-panel-body {
    padding: 16px 18px;
}

.mon-detail-rombel-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

.mon-detail-rombel-card {
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    border-radius: 12px;
    padding: 12px 14px;
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.mon-detail-rombel-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
}

.mon-detail-rombel-name {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
}

.mon-detail-rombel-pill {
    font-size: 11px;
    font-weight: 700;
    padding: 3px 9px;
    border-radius: 999px;
    background: #f0fdfa;
    color: #0f766e;
    border: 1px solid #99f6e4;
    white-space: nowrap;
}

.mon-detail-rombel-wali {
    font-size: 12px;
    color: #475569;
}

.mon-detail-rombel-wali strong {
    color: #0f172a;
}

.mon-detail-rombel-meta {
    font-size: 11px;
    color: #64748b;
    font-variant-numeric: tabular-nums;
}

.mon-detail-rombel-meta strong {
    color: #0f172a;
}

.mon-detail-filter {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 12px 16px;
}

.mon-detail-input,
.mon-detail-select {
    height: 36px;
    padding: 0 12px;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    font-size: 12px;
    color: #0f172a;
}

.mon-detail-input {
    min-width: 240px;
}

.mon-detail-select {
    min-width: 170px;
}

.mon-detail-btn-primary {
    height: 36px;
    padding: 0 14px;
    border-radius: 10px;
    border: none;
    background: #0f766e;
    color: #ffffff;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.mon-detail-btn-primary:hover {
    background: #115e59;
}

.mon-detail-btn-reset {
    height: 36px;
    padding: 0 12px;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #475569;
    font-size: 12px;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
}

.mon-detail-btn-reset:hover {
    background: #f8fafc;
    color: #0f172a;
}

.mon-detail-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.mon-detail-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}

.mon-detail-table th {
    text-align: left;
    padding: 11px 14px;
    background: #f8fafc;
    color: #475569;
    font-weight: 700;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap;
}

.mon-detail-table td {
    padding: 11px 14px;
    border-bottom: 1px solid #f1f5f9;
    color: #0f172a;
    vertical-align: middle;
}

.mon-detail-table tbody tr:hover {
    background: #f8fafc;
}

.mon-detail-nama {
    font-weight: 600;
    color: #0f172a;
}

.mon-detail-badge-valid {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    background: #dcfce7;
    color: #15803d;
}

.mon-detail-badge-cek {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    background: #fef3c7;
    color: #b45309;
}

.mon-detail-empty {
    text-align: center;
    padding: 24px 14px;
    color: #64748b;
    font-size: 12px;
}

@media (max-width: 1024px) {
    .mon-detail-stats,
    .mon-detail-rombel-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 640px) {
    .mon-detail-stats,
    .mon-detail-rombel-grid {
        grid-template-columns: 1fr;
    }

    .mon-detail-input,
    .mon-detail-select {
        width: 100%;
    }
}
</style>

<div class="mon-detail-page">
    <div class="mon-detail-header">
        <div>
            <h4 class="mon-detail-title">Detail Monitoring — Kelas {{ $tingkatView }} ({{ $faseView }})</h4>
            <p class="mon-detail-sub">
                Data rombel, wali kelas, dan peserta didik aktif — Tahun Ajaran {{ $taView }}
            </p>
        </div>

        <a href="{{ route('kepsek.monitoring', ['ta' => $taView]) }}" class="mon-detail-back">
            Kembali ke Monitoring
        </a>
    </div>

    <div class="mon-detail-stats">
        <div class="mon-detail-stat-card">
            <div class="mon-detail-stat-label">Total Siswa Aktif</div>
            <div class="mon-detail-stat-value">{{ $totalSiswaView }}</div>
        </div>
        <div class="mon-detail-stat-card">
            <div class="mon-detail-stat-label">Laki-Laki (L)</div>
            <div class="mon-detail-stat-value">{{ $lakiView }}</div>
        </div>
        <div class="mon-detail-stat-card">
            <div class="mon-detail-stat-label">Perempuan (P)</div>
            <div class="mon-detail-stat-value">{{ $perempView }}</div>
        </div>
        <div class="mon-detail-stat-card">
            <div class="mon-detail-stat-label">Data Valid</div>
            <div class="mon-detail-stat-value is-valid">{{ $validView }}</div>
        </div>
    </div>

    <div class="mon-detail-panel">
        <div class="mon-detail-panel-head">Rekap Rombel &amp; Wali Kelas</div>
        <div class="mon-detail-panel-body">
            <div class="mon-detail-rombel-grid">
                @forelse ($waliView as $w)
                    <div class="mon-detail-rombel-card">
                        <div class="mon-detail-rombel-top">
                            <span class="mon-detail-rombel-name">{{ $w['kelas'] ?? '-' }}</span>
                            <span class="mon-detail-rombel-pill">{{ $w['total'] ?? 0 }} Siswa</span>
                        </div>
                        <div class="mon-detail-rombel-wali">
                            Wali Kelas: <strong>{{ $w['wali'] ?? 'Belum Ditugaskan' }}</strong>
                        </div>
                        <div class="mon-detail-rombel-meta">
                            L: <strong>{{ $w['l'] ?? 0 }}</strong> &bull;
                            P: <strong>{{ $w['p'] ?? 0 }}</strong> &bull;
                            Valid: <strong>{{ $w['valid'] ?? 0 }}</strong>
                        </div>
                    </div>
                @empty
                    <div class="mon-detail-empty">Belum ada data rombel pada tingkat ini.</div>
                @endforelse
            </div>
        </div>
    </div>

    <form method="GET" action="{{ url()->current() }}" class="mon-detail-filter">
        <input type="hidden" name="ta" value="{{ $taView }}">
        <input
            type="text"
            name="q"
            value="{{ $qFilterView }}"
            class="mon-detail-input"
            placeholder="Cari nama, NISN, NIK, atau rombel..."
        >
        <select name="rombel" class="mon-detail-select">
            <option value="" {{ $rombelFilterView === '' ? 'selected' : '' }}>Semua Rombel</option>
            @foreach ($waliView as $w)
                @php $namaRombelOpt = $w['kelas'] ?? ''; @endphp
                @if ($namaRombelOpt !== '')
                    <option value="{{ $namaRombelOpt }}" {{ strcasecmp($rombelFilterView, $namaRombelOpt) === 0 ? 'selected' : '' }}>
                        {{ $namaRombelOpt }}
                    </option>
                @endif
            @endforeach
        </select>
        <button type="submit" class="mon-detail-btn-primary">Terapkan</button>
        <a href="{{ url()->current() }}?ta={{ urlencode($taView) }}" class="mon-detail-btn-reset">Reset</a>
    </form>

    <div class="mon-detail-panel">
        <div class="mon-detail-panel-head">Daftar Peserta Didik Aktif</div>
        <div class="mon-detail-table-wrap">
            <table class="mon-detail-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Nama Peserta Didik</th>
                        <th>NISN</th>
                        <th>NIK</th>
                        <th>Rombel</th>
                        <th>JK</th>
                        <th>Status Validasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($siswaView as $i => $s)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td class="mon-detail-nama">{{ $s['nama'] ?? '-' }}</td>
                            <td>{{ $s['nisn'] ?? '-' }}</td>
                            <td>{{ $s['nik'] ?? '-' }}</td>
                            <td>{{ $s['kelas'] ?? '-' }}</td>
                            <td>{{ $s['jk'] ?? '-' }}</td>
                            <td>
                                @if (!empty($s['is_valid']))
                                    <span class="mon-detail-badge-valid">Valid</span>
                                @else
                                    <span class="mon-detail-badge-cek">Cek Data</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="mon-detail-empty">
                                Tidak ada data siswa aktif yang ditampilkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection