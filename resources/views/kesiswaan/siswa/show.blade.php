@extends('layouts.kesiswaan')

@section('title', 'Detail F-PD ' . $siswa->nama_lengkap)
@section('page_title', 'Detail Formulir Peserta Didik (F-PD)')
@section('page_subtitle', 'Rincian lengkap biodata peserta didik, NIK/NISN, rombel aktif, dan orang tua/wali')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_siswa.css') }}">
@endpush

@section('content')
<div class="fpd-form-wrap">

    <div class="fpd-subpage-nav">
        <a href="{{ route('kesiswaan.siswa.index') }}" class="fpd-back-link">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Daftar Siswa</span>
        </a>

        <a href="{{ route('kesiswaan.siswa.edit', $siswa->id) }}" class="fpd-btn-add">
            <i class="fa-solid fa-pen-to-square"></i>
            <span>Edit Formulir F-PD</span>
        </a>
    </div>

    @php
        $words     = preg_split('/\s+/', trim($siswa->nama_lengkap ?? 'S'));
        $inisial   = strtoupper(substr($words[0] ?? 'S', 0, 1) . substr($words[1] ?? ($words[0] ?? 'D'), 0, 1));
        $nikValid  = !empty($siswa->nik) && strlen(trim($siswa->nik)) === 16;
        $namaKelas = $kelasAktif->nama_kelas ?? 'Belum Masuk Rombel';
    @endphp

    {{-- HERO BANNER BIODATA SISWA --}}
    <section class="fpd-hero-profile">
        <div class="fpd-hero-left">
            <div class="fpd-hero-avatar">{{ $inisial }}</div>
            <div class="fpd-hero-info">
                <h2>{{ $siswa->nama_lengkap }}</h2>
                <div class="fpd-hero-badges">
                    <span class="fpd-rombel-pill teal">{{ $namaKelas }}</span>
                    @if($nikValid)
                        <span class="fpd-valid-pill ok"><i class="fa-solid fa-circle-check"></i> F-PD Lengkap</span>
                    @else
                        <span class="fpd-valid-pill warn"><i class="fa-solid fa-triangle-exclamation"></i> Perlu NIK</span>
                    @endif
                    <span class="fpd-rombel-pill gray">NIS: {{ $siswa->nis ?: '-' }}</span>
                </div>
            </div>
        </div>

        <div style="text-align:right;">
            <small style="display:block; font-size:11px; font-weight:700; color:#64748B; text-transform:uppercase;">Nomor Induk Siswa Nasional</small>
            <strong style="font-size:18px; font-weight:800; color:{{ $siswa->nisn ? '#0F172A' : '#B45309' }};">
                {{ $siswa->nisn ?: 'Proses NISN' }}
            </strong>
        </div>
    </section>

    {{-- CARD 1: IDENTITAS PESERTA DIDIK --}}
    <div class="fpd-form-card">
        <div class="fpd-sec-head">
            <div class="fpd-sec-icon teal"><i class="fa-regular fa-id-card"></i></div>
            <div>
                <h3>Identitas Peserta Didik</h3>
                <p>Data kependudukan dan akademik dasar siswa</p>
            </div>
        </div>

        <div class="fpd-detail-grid">
            <div class="fpd-detail-item">
                <small>Nama Lengkap</small>
                <strong>{{ $siswa->nama_lengkap }}</strong>
            </div>
            <div class="fpd-detail-item">
                <small>NIK Siswa (16 Digit)</small>
                <strong style="color:{{ $nikValid ? '#0F766E' : '#B45309' }};">
                    {{ $siswa->nik ?: 'Belum diisi (Perlu NIK)' }}
                </strong>
            </div>
            <div class="fpd-detail-item">
                <small>Nomor Kartu Keluarga (No. KK)</small>
                <strong>{{ $siswa->no_kk ?: '-' }}</strong>
            </div>
            <div class="fpd-detail-item">
                <small>No. Registrasi Akta Lahir</small>
                <strong>{{ $siswa->no_reg_akta_lahir ?: '-' }}</strong>
            </div>
            <div class="fpd-detail-item">
                <small>Jenis Kelamin</small>
                <strong>{{ $jkMap[$siswa->id_jenis_kelamin] ?? '-' }}</strong>
            </div>
            <div class="fpd-detail-item">
                <small>Tempat, Tanggal Lahir</small>
                <strong>{{ $siswa->tempat_lahir ?: '-' }}, {{ $siswa->tanggal_lahir ? $siswa->tanggal_lahir->translatedFormat('d F Y') : '-' }}</strong>
            </div>
            <div class="fpd-detail-item">
                <small>Sekolah / TK Asal</small>
                <strong>{{ $siswa->sekolah_asal ?: '-' }}</strong>
            </div>
            <div class="fpd-detail-item">
                <small>Status Peserta Didik</small>
                <strong>{{ $siswa->status }}</strong>
            </div>
        </div>

        <div class="fpd-detail-item" style="margin-top:14px;">
            <small>Alamat Lengkap Tempat Tinggal</small>
            <strong>{{ $siswa->alamat ?: '-' }}</strong>
        </div>
    </div>

    {{-- CARD 2: ORANG TUA / WALI & KESEJAHTERAAN PIP --}}
    <div class="fpd-form-card">
        <div class="fpd-sec-head">
            <div class="fpd-sec-icon blue"><i class="fa-solid fa-users"></i></div>
            <div>
                <h3>Orang Tua / Wali & Bantuan PIP/KIP</h3>
                <p>Kontak keluarga dan status bantuan pendidikan</p>
            </div>
        </div>

        <div class="fpd-detail-grid">
            <div class="fpd-detail-item">
                <small>Nama Ayah Kandung</small>
                <strong>{{ $siswa->nama_ayah ?: '-' }}</strong>
            </div>
            <div class="fpd-detail-item">
                <small>Nama Ibu Kandung</small>
                <strong>{{ $siswa->nama_ibu ?: '-' }}</strong>
            </div>
            <div class="fpd-detail-item">
                <small>No. HP / WhatsApp Orang Tua</small>
                <strong>{{ $siswa->no_hp ?: '-' }}</strong>
            </div>
            <div class="fpd-detail-item">
                <small>Status PIP / KIP</small>
                <strong style="color:{{ ($siswa->layak_pip || $siswa->penerima_kip) ? '#2563EB' : '#0F172A' }};">
                    {{ ($siswa->layak_pip || $siswa->penerima_kip) ? 'Terdaftar Penerima / Layak PIP' : 'Reguler (Non-PIP)' }}
                </strong>
            </div>
        </div>
    </div>

</div>
@endsection