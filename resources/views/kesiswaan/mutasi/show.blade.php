@extends('layouts.kesiswaan')

@section('title', 'Detail Aktivitas Mutasi Siswa')
@section('page_title', 'Detail Aktivitas Mutasi Siswa SD')
@section('page_subtitle', 'Rincian dokumen mutasi dan status peserta didik dalam sistem')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_mutasi.css') }}">
@endpush

@section('content')
<div class="mt-center-card mt-center-card--detail">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; border-bottom:1px solid #E2E8F0; padding-bottom:16px; margin-bottom:18px; flex-wrap:wrap;">
        <div>
            <span style="display:inline-block; padding:4px 10px; border-radius:8px; background:#F0FDFA; color:#0F766E; font-size:12px; font-weight:800; margin-bottom:6px;">
                {{ $record['jenis'] }}
            </span>
            <h2 style="margin:0; font-size:20px; font-weight:800; color:#0F172A;">{{ $record['nama_lengkap'] }}</h2>
            <p style="margin:4px 0 0; font-size:13px; color:#64748B;">NISN: {{ $record['nisn'] }} • {{ $record['rombel_label'] }}</p>
        </div>

        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('kesiswaan.mutasi.surat', $record['id']) }}" target="_blank"
               style="padding:9px 15px; border-radius:10px; background:#0F766E; color:#fff; text-decoration:none; font-size:13px; font-weight:700;">
                Cetak Dokumen / Surat
            </a>
            <a href="{{ route('kesiswaan.mutasi.index') }}"
               style="padding:9px 15px; border-radius:10px; background:#F1F5F9; color:#334155; text-decoration:none; font-size:13px; font-weight:700;">
                Kembali
            </a>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:16px; font-size:13.5px;">
        <div>
            <span style="color:#64748B; display:block; font-size:11.5px; margin-bottom:3px;">Keterangan Utama</span>
            <strong>{{ $record['judul_aktivitas'] }}</strong>
        </div>
        <div>
            <span style="color:#64748B; display:block; font-size:11.5px; margin-bottom:3px;">Tanggal Aktivitas</span>
            <strong>{{ \Carbon\Carbon::parse($record['tanggal'])->translatedFormat('d F Y') }}</strong>
        </div>
        <div>
            <span style="color:#64748B; display:block; font-size:11.5px; margin-bottom:3px;">Nomor Surat / Dokumen</span>
            <strong>{{ $record['nomor_surat'] ?? '-' }}</strong>
        </div>
        <div>
            <span style="color:#64748B; display:block; font-size:11.5px; margin-bottom:3px;">Rincian Catatan</span>
            <strong>{{ $record['sub_keterangan'] }}</strong>
        </div>
    </div>
</div>
@endsection