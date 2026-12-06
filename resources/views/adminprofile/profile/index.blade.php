@extends('layouts.admin')

@section('title', 'Profil Sekolah')
@section('breadcrumb', 'Pages / Profil Sekolah')
@section('page_title', 'Profil Sekolah')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/edit-sekolah.css') }}">
@endpush

@section('content')

@php
    /*
    |------------------------------------------------------------------
    | $profil diambil dari controller (route index profil sekolah).
    | Semua field di halaman EDIT harus ditampilkan di halaman INDEX.
    |------------------------------------------------------------------
    */
@endphp

<div class="school-profile-page">

    {{-- HEADER --}}
    <div class="profile-page-header reveal">
        <div>
            <span class="header-label">INFORMASI SEKOLAH</span>
        </div>

        <a href="{{ route('adminprofile.profil.edit', $profil->id ?? 0) }}"
           class="btn-edit-profile">
            <i class="fa-solid fa-pen-to-square"></i>
            Edit Profil
        </a>
    </div>

    {{-- ALERT SUKSES --}}
    @if(session('success'))
        <div class="success-alert reveal">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif

    {{-- IDENTITAS SEKOLAH --}}
    <div class="school-identity reveal">

        <div class="identity-content">

            <div class="school-logo">
                @if($profil?->logo)
                    <img src="{{ asset('storage/' . $profil->logo) }}" alt="Logo Sekolah">
                @else
                    <i class="fa-solid fa-school"></i>
                @endif
            </div>

            <div class="school-name">
                <span class="identity-label">IDENTITAS SEKOLAH</span>
                <h2>{{ $profil->nama_sekolah ?? 'Nama Sekolah Belum Diisi' }}</h2>
                <p>
                    <i class="fa-solid fa-quote-left"></i>
                    {{ $profil->slogan ?? 'Belum ada slogan sekolah' }}
                </p>
            </div>

        </div>

        <div class="school-main-photo">
            @if($profil?->foto_sekolah)
                <img src="{{ asset('storage/' . $profil->foto_sekolah) }}" alt="Foto Sekolah">
            @else
                <div class="photo-placeholder">
                    <i class="fa-solid fa-image"></i>
                    <span>Foto sekolah belum tersedia</span>
                </div>
            @endif
        </div>

    </div>

    {{-- INFORMASI SEKOLAH --}}
    <div class="section-heading reveal">
        <div>
            <h3>Informasi Sekolah</h3>
            <p>Informasi umum dan kontak sekolah</p>
        </div>
        <span class="section-icon">
            <i class="fa-solid fa-circle-info"></i>
        </span>
    </div>

    <div class="information-grid">

        <div class="info-card reveal">
            <div class="info-icon teal">
                <i class="fa-solid fa-calendar-days"></i>
            </div>
            <div class="info-content">
                <span>Tahun Berdiri</span>
                <h4>{{ $profil->tahun_berdiri ?? '-' }}</h4>
            </div>
        </div>

        <div class="info-card reveal">
            <div class="info-icon orange">
                <i class="fa-solid fa-location-dot"></i>
            </div>
            <div class="info-content">
                <span>Alamat Sekolah</span>
                <h4>{{ $profil->alamat ?? '-' }}</h4>
            </div>
        </div>

        <div class="info-card reveal">
            <div class="info-icon blue">
                <i class="fa-solid fa-phone"></i>
            </div>
            <div class="info-content">
                <span>Nomor Telepon</span>
                <h4>{{ $profil->telepon ?? '-' }}</h4>
            </div>
        </div>

        <div class="info-card reveal">
            <div class="info-icon purple">
                <i class="fa-solid fa-envelope"></i>
            </div>
            <div class="info-content">
                <span>Email Sekolah</span>
                <h4>{{ $profil->email ?? '-' }}</h4>
            </div>
        </div>

    </div>

    {{-- MEDIA SOSIAL --}}
    <div class="section-heading reveal">
        <div>
            <h3>Media Sosial</h3>
            <p>Informasi akun media sosial resmi sekolah</p>
        </div>
        <span class="section-icon">
            <i class="fa-solid fa-share-nodes"></i>
        </span>
    </div>

    <div class="social-grid">

        {{-- Instagram --}}
        <div class="profile-social-card reveal">
            <div class="profile-social-icon instagram">
                <i class="fa-brands fa-instagram"></i>
            </div>
            <div class="profile-social-info">
                <span>Instagram</span>
                <h4>{{ $profil->instagram ?? '-' }}</h4>
            </div>
        </div>

        {{-- Facebook --}}
        <div class="profile-social-card reveal">
            <div class="profile-social-icon facebook">
                <i class="fa-brands fa-facebook-f"></i>
            </div>
            <div class="profile-social-info">
                <span>Facebook</span>
                <h4>{{ $profil->facebook ?? '-' }}</h4>
            </div>
        </div>

        {{-- YouTube --}}
        <div class="profile-social-card reveal">
            <div class="profile-social-icon youtube">
                <i class="fa-brands fa-youtube"></i>
            </div>
            <div class="profile-social-info">
                <span>YouTube</span>
                <h4>{{ $profil->youtube ?? '-' }}</h4>
            </div>
        </div>

    </div>

    {{-- DESKRIPSI --}}
    <div class="description-card reveal">
        <div class="description-heading">
            <div class="description-icon">
                <i class="fa-solid fa-book-open"></i>
            </div>
            <div>
                <h3>Deskripsi Sekolah</h3>
                <p>Gambaran singkat mengenai sekolah</p>
            </div>
        </div>

        <p class="description-text">
            {{ $profil->deskripsi ?? 'Belum ada deskripsi sekolah.' }}
        </p>
    </div>

</div>

@endsection

@push('scripts')
    <script src="{{ asset('js/sekolah.js') }}"></script>
@endpush