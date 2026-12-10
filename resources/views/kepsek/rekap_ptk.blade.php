@extends('layouts.kepsek')

@section('title', 'Rekap Data Guru & Pegawai (PTK)')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepsek/rekap_ptk.css') }}">
@endpush

@section('content')
<style>
.kpg-rekap-page {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.page-header-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
}

.page-header-row h1 {
    margin: 0;
    font-size: 22px;
    font-weight: 700;
    color: #0f172a;
}

.page-header-row p {
    margin: 4px 0 0;
    font-size: 13px;
    color: #64748b;
}

.time-pill {
    display: inline-block;
    padding: 8px 14px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    font-size: 12px;
    color: #334155;
    white-space: nowrap;
}

.rekap-kpi-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}

.rekap-kpi-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 18px 20px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.kpi-title {
    font-size: 13px;
    color: #64748b;
    font-weight: 500;
}

.kpi-bottom {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 10px;
}

.kpi-num {
    font-size: 26px;
    font-weight: 700;
    color: #0f172a;
}

.kpi-num.teal {
    color: #0f766e;
}

.kpi-sub.green {
    font-size: 12px;
    font-weight: 600;
    color: #15803d;
}

.kpi-badge.amber {
    font-size: 12px;
    font-weight: 600;
    color: #b45309;
    background: #fef3c7;
    padding: 4px 10px;
    border-radius: 999px;
}

.rekap-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 20px;
}

.rekap-filter-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    margin-bottom: 18px;
}

.filter-input {
    flex: 1 1 240px;
    height: 40px;
    padding: 0 14px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    font-size: 13px;
    color: #0f172a;
}

.filter-select {
    height: 40px;
    padding: 0 12px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    font-size: 13px;
    color: #0f172a;
    background: #ffffff;
}

.btn-unduh-pdf {
    height: 40px;
    padding: 0 16px;
    border: none;
    border-radius: 10px;
    background: #0f766e;
    color: #ffffff;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.btn-unduh-pdf:hover {
    background: #115e59;
}

.table-responsive {
    width: 100%;
    overflow-x: auto;
}

.rekap-table {
    width: 100%;
    border-collapse: collapse;
}

.rekap-table th {
    text-align: left;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.04em;
    color: #64748b;
    background: #f8fafc;
    padding: 12px 14px;
    border-bottom: 1px solid #e2e8f0;
}

.rekap-table td {
    padding: 14px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
    font-size: 13px;
    color: #1e293b;
}

.ptk-user-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.ptk-avatar {
    width: 36px;
    height: 36px;
    border-radius: 999px;
    background: #e0f2fe;
    color: #0369a1;
    font-size: 12px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.ptk-name {
    font-weight: 600;
    color: #0f172a;
}

.ptk-sub {
    font-size: 12px;
    color: #64748b;
}

.td-nip {
    font-weight: 500;
    color: #334155;
}

.td-jabatan {
    font-weight: 600;
    color: #0f172a;
}

.td-tugas-sub {
    font-size: 12px;
    color: #64748b;
}

.badge-status,
.badge-serdik {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
}

.badge-status.pns {
    background: #dcfce7;
    color: #15803d;
}

.badge-status.pppk {
    background: #dbeafe;
    color: #1d4ed8;
}

.badge-status.honorer {
    background: #fef3c7;
    color: #b45309;
}

.badge-serdik.ok {
    background: #ccfbf1;
    color: #0f766e;
}

.badge-serdik.no {
    background: #f1f5f9;
    color: #475569;
}

.link-detail {
    color: #0f766e;
    font-weight: 600;
    text-decoration: none;
}

.link-detail:hover {
    text-decoration: underline;
}

.rekap-footer-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 16px;
}

.rekap-info-text {
    font-size: 12px;
    color: #64748b;
}

.text-right {
    text-align: right !important;
}

.text-center {
    text-align: center !important;
}

@media (max-width: 900px) {
    .rekap-kpi-grid {
        grid-template-columns: 1fr;
    }
}

@media print {
    .rekap-filter-bar .filter-input,
    .rekap-filter-bar .filter-select,
    .btn-unduh-pdf,
    .rekap-pagination {
        display: none !important;
    }
}
</style>

<div class="kpg-rekap-page">
    <div class="page-header-row">
        <div>
            <h1>Rekap Data Guru &amp; Pegawai (PTK)</h1>
            <p>Daftar lengkap pendidik dan tenaga kependidikan beserta status kepegawaian dan tugas mengajar</p>
        </div>
        <div class="header-meta-right">
            <span class="time-pill">{{ now()->locale('id')->translatedFormat('H:i') }} WIB • {{ now()->locale('id')->translatedFormat('l, j M Y') }}</span>
        </div>
    </div>

    <div class="rekap-kpi-grid">
        <div class="rekap-kpi-card">
            <span class="kpi-title">Total PTK Aktif</span>
            <div class="kpi-bottom">
                <strong class="kpi-num">{{ $totalPtk }} Orang</strong>
                <span class="kpi-sub green">{{ $lakiPtk }} L • {{ $perempPtk }} P</span>
            </div>
        </div>

        <div class="rekap-kpi-card">
            <span class="kpi-title">Status Kepegawaian</span>
            <div class="kpi-bottom">
                <strong class="kpi-num teal">{{ $asnPppkCnt }} ASN/PPPK</strong>
                <span class="kpi-badge amber">{{ $honorerCnt }} Honorer</span>
            </div>
        </div>

        <div class="rekap-kpi-card">
            <span class="kpi-title">Sertifikasi Pendidik</span>
            <div class="kpi-bottom">
                <strong class="kpi-num">{{ $serdikCnt }} Serdik</strong>
                <span class="kpi-sub green">{{ $persenS1Div }}% S1 / D-IV</span>
            </div>
        </div>
    </div>

    <div class="rekap-panel">
        <form method="GET" action="{{ url()->current() }}" class="rekap-filter-bar">
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari nama guru, pegawai, atau NIP..."
                class="filter-input"
            >

            <select name="jenis" class="filter-select" onchange="this.form.submit()">
                <option value="">Jenis: Semua PTK</option>
                <option value="Guru" {{ request('jenis') === 'Guru' ? 'selected' : '' }}>Guru</option>
                <option value="Tendik" {{ request('jenis') === 'Tendik' ? 'selected' : '' }}>Tendik</option>
            </select>

            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">Status: Semua</option>
                <option value="ASN_PPPK" {{ request('status') === 'ASN_PPPK' ? 'selected' : '' }}>ASN / PPPK</option>
                <option value="PNS" {{ request('status') === 'PNS' ? 'selected' : '' }}>PNS</option>
                <option value="PPPK" {{ request('status') === 'PPPK' ? 'selected' : '' }}>PPPK</option>
                <option value="HONORER" {{ request('status') === 'HONORER' ? 'selected' : '' }}>Honorer</option>
            </select>

            <button type="button" onclick="window.print()" class="btn-unduh-pdf">
                Unduh Rekap PTK (PDF)
            </button>
        </form>

        <div class="table-responsive">
            <table class="rekap-table">
                <thead>
                    <tr>
                        <th>NAMA GURU / PEGAWAI</th>
                        <th>NIP / NUPTK</th>
                        <th>STATUS</th>
                        <th>JABATAN &amp; TUGAS</th>
                        <th>SERTIFIKASI</th>
                        <th class="text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ptkPaginator as $row)
                        <tr>
                            <td>
                                <div class="ptk-user-cell">
                                    <div class="ptk-avatar">{{ $row['initials'] }}</div>
                                    <div>
                                        <div class="ptk-name">{{ $row['nama'] }}</div>
                                        <div class="ptk-sub">{{ $row['sub_nama'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="td-nip">{{ $row['nip'] }}</td>
                            <td>
                                <span class="badge-status {{ $row['status_badge'] }}">{{ $row['status_label'] }}</span>
                            </td>
                            <td>
                                <div class="td-jabatan">{{ $row['jabatan'] }}</div>
                                <div class="td-tugas-sub">{{ $row['tugas_sub'] }}</div>
                            </td>
                            <td>
                                <span class="badge-serdik {{ $row['sert_badge'] }}">{{ $row['sert_label'] }}</span>
                            </td>
                            <td class="text-right">
                                @if(\Illuminate\Support\Facades\Route::has('kepsek.rekap_ptk.show'))
                                    <a href="{{ route('kepsek.rekap_ptk.show', $row['id']) }}" class="link-detail">Detail</a>
                                @else
                                    <a href="{{ url()->current() . '?detail=' . $row['id'] }}" class="link-detail">Detail</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-6">Tidak ada data PTK yang sesuai dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="rekap-footer-row">
            <div class="rekap-info-text">
                Menampilkan {{ $ptkPaginator->firstItem() ?? 0 }} – {{ $ptkPaginator->lastItem() ?? 0 }} dari {{ $ptkPaginator->total() }} data guru dan pegawai aktif
            </div>
            <div class="rekap-pagination">
                {{ $ptkPaginator->links() }}
            </div>
        </div>
    </div>
</div>
@endsection