
@extends('layouts.admin')

@section('title', 'Detail Prestasi')
@section('breadcrumb', 'Pages / Prestasi / Detail')
@section('page_title', 'Detail Prestasi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/prestasi.css') }}">
@endpush

@section('content')

<div class="prestasi-page">

    <div class="prestasi-detail-card">

        {{-- HEADER --}}
        <div class="prestasi-header">
            <div>
                <h2>
                    <i class="fa-solid fa-trophy"></i>
                    Detail Prestasi
                </h2>
                <p>Informasi lengkap prestasi yang diraih sekolah.</p>
            </div>
        </div>

        {{-- FOTO PRESTASI --}}
        <div style="margin-bottom: 20px;">

            @if($prestasi->foto)
                <img src="{{ asset('storage/' . $prestasi->foto) }}"
                     alt="{{ $prestasi->nama }}"
                     class="prestasi-detail-image">
            @else
                <div class="prestasi-photo-placeholder"
                     style="width:100%; height:250px;">
                    <i class="fa-solid fa-trophy"></i>
                </div>
            @endif

        </div>

        {{-- INFORMASI PRESTASI --}}
        <div class="prestasi-detail-info">

            <span>Nama Prestasi</span>
            <h3 class="prestasi-detail-title">
                {{ $prestasi->nama }}
            </h3>

            <span>Tanggal Ditambahkan</span>
            <strong>
                <i class="fa-regular fa-calendar"
                   style="color:var(--primary); margin-right:5px;"></i>

                {{ $prestasi->created_at
                    ? $prestasi->created_at->format('d F Y')
                    : '-' }}
            </strong>

        </div>

        {{-- TOMBOL AKSI --}}
        <div class="prestasi-form-actions">

            <a href="{{ route('adminprofile.prestasi.index') }}"
               class="prestasi-btn prestasi-btn-cancel">
                <i class="fa-solid fa-arrow-left"></i>
                Kembali
            </a>

            <a href="{{ route('adminprofile.prestasi.edit', $prestasi->id) }}"
               class="prestasi-btn prestasi-btn-save">
                <i class="fa-solid fa-pen"></i>
                Edit Prestasi
            </a>

        </div>

    </div>

</div>

@endsection
@push('scripts')
    <script src="{{ asset('js/prestasi.js') }}"></script>
@endpush
