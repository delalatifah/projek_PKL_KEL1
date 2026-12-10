@extends('layouts.kepsek')

@section('title', 'Detail Data PTK')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepsek/rekap-ptk.css') }}">
@endpush

@section('content')
<style>
.kpg-rekap-page {
    display: flex;
    flex-direction: column;
    gap: 18px;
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

.rekap-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 20px;
}

.ptk-user-cell {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 18px;
    padding-bottom: 14px;
    border-bottom: 1px solid #e2e8f0;
}

.ptk-avatar {
    width: 46px;
    height: 46px;
    border-radius: 999px;
    background: #e0f2fe;
    color: #0369a1;
    font-size: 15px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.ptk-name {
    font-size: 17px;
    font-weight: 700;
    color: #0f172a;
}

.ptk-sub {
    font-size: 12px;
    color: #64748b;
    margin-top: 2px;
}

.detail-list {
    display: flex;
    flex-direction: column;
}

.detail-row {
    display: grid;
    grid-template-columns: 180px minmax(0, 1fr);
    gap: 12px;
    padding: 10px 12px;
    border-bottom: 1px solid #f1f5f9;
    align-items: start;
}

.detail-row:nth-child(odd) {
    background: #f8fafc;
}

.detail-label {
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
}

.detail-value {
    font-size: 13px;
    font-weight: 500;
    color: #0f172a;
    word-break: break-word;
}

@media (max-width: 640px) {
    .detail-row {
        grid-template-columns: 1fr;
        gap: 4px;
    }
}
</style>

@php
    $nama = trim((string) ($ptk->nama_lengkap ?? $ptk->nama_guru ?? $ptk->nama_pegawai ?? $ptk->nama ?? $ptk->name ?? 'PTK'));
    $nip = trim((string) ($ptk->nip ?? '-')) ?: '-';
    $nuptk = trim((string) ($ptk->nuptk ?? '-')) ?: '-';
    $nik = trim((string) ($ptk->nik ?? '-')) ?: '-';
    $jenisPtk = trim((string) ($ptk->jenis_ptk ?? $ptk->kategori ?? $ptk->jenis ?? 'Guru / Pegawai')) ?: 'Guru / Pegawai';
    $statusPeg = trim((string) ($ptk->status_kepegawaian ?? $ptk->status_pegawai ?? $ptk->status ?? '-')) ?: '-';
    $jabatan = trim((string) ($ptk->jabatan ?? $ptk->tugas_tambahan ?? '-')) ?: '-';
    $mapel = trim((string) ($ptk->mapel ?? $ptk->mata_pelajaran ?? $ptk->unit_kerja ?? '-')) ?: '-';
    $pendidikan = trim((string) ($ptk->pendidikan ?? $ptk->jenjang_pendidikan ?? $ptk->pendidikan_terakhir ?? '-')) ?: '-';
    $sertifikasi = trim((string) ($ptk->sertifikasi ?? $ptk->no_serdik ?? $ptk->status_sertifikasi ?? '-')) ?: '-';
    $email = trim((string) ($ptk->email ?? '-')) ?: '-';
    $noHp = trim((string) ($ptk->no_hp ?? $ptk->telepon ?? $ptk->hp ?? '-')) ?: '-';
    $alamat = trim((string) ($ptk->alamat ?? '-')) ?: '-';

    $parts = preg_split('/\s+/', $nama) ?: [];
    $initials = strtoupper(
        substr($parts[0] ?? 'P', 0, 1) . substr($parts[1] ?? ($parts[0] ?? 'T'), 0, 1)
    );
@endphp

<div class="kpg-rekap-page">
    <div class="page-header-row">
        <div>
            <h1>Detail Data PTK</h1>
            <p>Informasi lengkap pendidik dan tenaga kependidikan</p>
        </div>
        <div class="header-meta-right">
            <a href="{{ route('kepsek.rekap_ptk') }}" class="time-pill" style="text-decoration:none;">
                &larr; Kembali ke Rekap PTK
            </a>
        </div>
    </div>

    <div class="rekap-panel">
        <div class="ptk-user-cell">
            <div class="ptk-avatar">{{ $initials }}</div>
            <div>
                <div class="ptk-name">{{ $nama }}</div>
                <div class="ptk-sub">{{ $jenisPtk }} &bull; {{ $jabatan }}</div>
            </div>
        </div>

        <div class="detail-list">
            <div class="detail-row">
                <div class="detail-label">NIP</div>
                <div class="detail-value">{{ $nip }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">NUPTK</div>
                <div class="detail-value">{{ $nuptk }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">NIK</div>
                <div class="detail-value">{{ $nik }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Jenis PTK</div>
                <div class="detail-value">{{ $jenisPtk }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Status Kepegawaian</div>
                <div class="detail-value">{{ $statusPeg }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Jabatan / Tugas</div>
                <div class="detail-value">{{ $jabatan }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Mapel / Unit Kerja</div>
                <div class="detail-value">{{ $mapel }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Pendidikan Terakhir</div>
                <div class="detail-value">{{ $pendidikan }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Sertifikasi</div>
                <div class="detail-value">{{ $sertifikasi }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Email</div>
                <div class="detail-value">{{ $email }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">No. HP</div>
                <div class="detail-value">{{ $noHp }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Alamat</div>
                <div class="detail-value">{{ $alamat }}</div>
            </div>
        </div>
    </div>
</div>
@endsection