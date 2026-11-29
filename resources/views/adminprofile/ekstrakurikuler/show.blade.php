
@extends('layouts.admin')

@section('title', 'Detail Ekstrakurikuler')
@section('breadcrumb', 'Pages / Ekstrakurikuler / Detail')
@section('page_title', 'Detail Ekstrakurikuler')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/ekstrakulikuler.css') }}">
@endpush

@section('content')

<div class="eskul-page">

    <div class="eskul-detail-card">

        {{-- Heading --}}
        <div class="eskul-detail-heading">
            <h3>
                <i class="fa-solid fa-circle-info"></i>
                Informasi Ekstrakurikuler
            </h3>
            <p>Detail informasi kegiatan ekstrakurikuler sekolah.</p>
        </div>

        {{-- Foto --}}
        @if($eskul->foto)
            <img
                src="{{ asset('storage/' . $eskul->foto) }}"
                alt="Foto {{ $eskul->nama }}"
                class="eskul-detail-image"
            >
        @else
            <div class="eskul-no-image">
                <i class="fa-solid fa-futbol"></i>
                <p>Tidak ada foto kegiatan.</p>
            </div>
        @endif

        {{-- Nama Kegiatan --}}
        <div class="eskul-detail-info">
            <label class="eskul-detail-label">Nama Kegiatan</label>
            <p class="eskul-detail-text">{{ $eskul->nama }}</p>
        </div>

        {{-- Deskripsi --}}
        <div class="eskul-detail-info">
            <label class="eskul-detail-label">Deskripsi Kegiatan</label>
            <p class="eskul-detail-text">
                {{ $eskul->deskripsi ?: 'Belum ada deskripsi kegiatan.' }}
            </p>
        </div>

        {{-- Tombol --}}
        <div class="eskul-detail-actions">

            <a href="{{ route('adminprofile.ekstrakurikuler.index') }}"
               class="btn-eskul-cancel">
                <i class="fa-solid fa-arrow-left"></i>
                Kembali
            </a>

            <a href="{{ route('adminprofile.ekstrakurikuler.edit', $eskul->id) }}"
               class="btn-eskul-save">
                <i class="fa-solid fa-pen-to-square"></i>
                Edit Ekstrakurikuler
            </a>

        </div>

    </div>

</div>

@endsection
@push('scripts')
    <script src="{{ asset('js/ekstrakurikuler.js') }}"></script>
@endpush