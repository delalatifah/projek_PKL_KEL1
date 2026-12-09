@extends('layouts.kepsek')

@section('title', 'Detail Guru & Pegawai — ' . ($detail['nama'] ?? 'PTK'))
@section('page_title', 'Detail Data Guru & Pegawai (PTK)')
@section('page_subtitle', 'Rincian profil, status kepegawaian, sertifikasi, dan penugasan satuan pendidikan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepsek/kepsek_rekap_ptk_detail.css') }}">
@endpush

@section('content')
@php
    $avTheme = match($detail['status_badge'] ?? 'honorer') {
        'pns'   => 'teal',
        'pppk'  => 'indigo',
        default => 'amber',
    };
@endphp

<div class="kp-det-topbar-actions">
    <a href="{{ route('kepsek.rekap_ptk') }}" class="kp-det-btn-back">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Kembali ke Rekap PTK</span>
    </a>
</div>

{{-- KARTU PROFIL UTAMA --}}
<section class="kp-det-hero-card">
    <div class="kp-det-hero-left">
        <div class="kp-det-avatar {{ $avTheme }}">{{ $detail['initials'] }}</div>
        <div class="kp-det-hero-meta">
            <div class="kp-det-badges">
                <span class="kp-det-badge status {{ $detail['status_badge'] }}">{{ $detail['status_label'] }}</span>
                <span class="kp-det-badge sert {{ $detail['sert_badge'] }}">{{ $detail['sert_label'] }}</span>
                <span class="kp-det-badge role">{{ $detail['jenis_kategori'] }}</span>
            </div>
            <h2>{{ $detail['nama'] }}</h2>
            <p>{{ $detail['jabatan'] }} &bull; {{ $detail['beban_tugas'] }}</p>
        </div>
    </div>

    <div class="kp-det-hero-right">
        <div class="kp-det-mini-stat">
            <span>NIP</span>
            <strong>{{ $detail['nip'] }}</strong>
        </div>
        <div class="kp-det-mini-stat">
            <span>NUPTK</span>
            <strong>{{ $detail['nuptk'] }}</strong>
        </div>
    </div>
</section>

{{-- GRID DETAIL 2 KOLOM RESPONSIF --}}
<section class="kp-det-grid">
    {{-- Informasi Identitas & Kepegawaian --}}
    <div class="kp-det-card">
        <div class="kp-det-card-head">
            <i class="fa-regular fa-id-card"></i>
            <h3>Identitas &amp; Kepegawaian</h3>
        </div>

        <dl class="kp-det-list">
            <div class="kp-det-row">
                <dt>Nama Lengkap</dt>
                <dd>{{ $detail['nama'] }}</dd>
            </div>
            <div class="kp-det-row">
                <dt>Jenis Kelamin</dt>
                <dd>{{ $detail['jk'] }}</dd>
            </div>
            <div class="kp-det-row">
                <dt>Tempat, Tanggal Lahir</dt>
                <dd>{{ $detail['ttl'] }}</dd>
            </div>
            <div class="kp-det-row">
                <dt>NIK</dt>
                <dd class="mono">{{ $detail['nik'] }}</dd>
            </div>
            <div class="kp-det-row">
                <dt>Status Kepegawaian</dt>
                <dd>{{ $detail['status_raw'] }}</dd>
            </div>
            <div class="kp-det-row">
                <dt>Pangkat / Golongan</dt>
                <dd>{{ $detail['pangkat_gol'] }}</dd>
            </div>
            <div class="kp-det-row">
                <dt>Pendidikan Terakhir</dt>
                <dd>{{ $detail['pendidikan'] }}</dd>
            </div>
        </dl>
    </div>

    {{-- Informasi Penugasan, Sertifikasi & Kontak --}}
    <div class="kp-det-card">
        <div class="kp-det-card-head">
            <i class="fa-solid fa-briefcase"></i>
            <h3>Penugasan, Sertifikasi &amp; Kontak</h3>
        </div>

        <dl class="kp-det-list">
            <div class="kp-det-row">
                <dt>Jabatan / Tugas</dt>
                <dd>{{ $detail['jabatan'] }}</dd>
            </div>
            <div class="kp-det-row">
                <dt>Mata Pelajaran</dt>
                <dd>{{ $detail['mapel'] }}</dd>
            </div>
            <div class="kp-det-row">
                <dt>Beban / Keterangan Tugas</dt>
                <dd>{{ $detail['beban_tugas'] }}</dd>
            </div>
            <div class="kp-det-row">
                <dt>TMT Tugas</dt>
                <dd>{{ $detail['tmt_tugas'] }}</dd>
            </div>
            <div class="kp-det-row">
                <dt>Status Sertifikasi</dt>
                <dd>{{ $detail['sert_label'] }} ({{ $detail['no_serdik'] }})</dd>
            </div>
            <div class="kp-det-row">
                <dt>No. HP / Telepon</dt>
                <dd>{{ $detail['no_hp'] }}</dd>
            </div>
            <div class="kp-det-row">
                <dt>Email &amp; Alamat</dt>
                <dd>{{ $detail['email'] }} &bull; {{ $detail['alamat'] }}</dd>
            </div>
        </dl>
    </div>
</section>
@endsection