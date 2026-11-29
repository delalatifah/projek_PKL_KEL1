
@extends('layouts.admin')

@section('title', 'Detail Fasilitas')
@section('breadcrumb', 'Pages / Fasilitas / Detail')
@section('page_title', 'Detail Fasilitas')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fasilitas.css') }}">
@endpush
@section('content')

<div class="content-card" style="background: var(--white); padding: 30px; border-radius: var(--radius); border: 1px solid var(--border);">

    <div style="margin-bottom: 25px;">
        <span style="font-size: 12px; color: var(--primary); font-weight: 700; text-transform: uppercase;">
            Informasi Fasilitas
        </span>

        <h2 style="color: var(--dark); margin-top: 8px;">
            {{ $fasilitas->nama }}
        </h2>
    </div>

    @if($fasilitas->foto)
        <div style="margin-bottom: 25px;">
            <img src="{{ asset('storage/' . $fasilitas->foto) }}"
                 alt="Foto {{ $fasilitas->nama }}"
                 style="width: 100%; max-width: 550px; height: 300px; object-fit: cover; border-radius: 15px;">
        </div>
    @else
        <div style="background: var(--light); padding: 40px; border-radius: 12px; text-align: center; margin-bottom: 25px;">
            <i class="fa-solid fa-building" style="font-size: 45px; color: var(--primary);"></i>
            <p style="color: var(--text); margin-top: 10px;">Tidak ada foto fasilitas.</p>
        </div>
    @endif

    <div style="margin-bottom: 25px;">
        <label style="display: block; color: var(--text); font-size: 12px; font-weight: 700; margin-bottom: 8px;">
            NAMA FASILITAS
        </label>

        <div style="background: var(--light); padding: 15px; border-radius: 10px; color: var(--dark); font-weight: 600;">
            {{ $fasilitas->nama }}
        </div>
    </div>

    <div style="margin-bottom: 25px;">
        <label style="display: block; color: var(--text); font-size: 12px; font-weight: 700; margin-bottom: 8px;">
            DESKRIPSI FASILITAS
        </label>

        <div style="background: var(--light); padding: 15px; border-radius: 10px; color: var(--dark); line-height: 1.7;">
            {{ $fasilitas->deskripsi ?: 'Belum ada deskripsi fasilitas.' }}
        </div>
    </div>

    <div style="display: flex; justify-content: flex-end; gap: 10px;">

        <a href="{{ route('adminprofile.fasilitas.index') }}"
           class="btn-cancel"
           style="text-decoration: none;">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>

        <a href="{{ route('adminprofile.fasilitas.edit', $fasilitas->id) }}"
           class="btn-save"
           style="text-decoration: none;">
            <i class="fa-solid fa-pen"></i> Edit Fasilitas
        </a>

    </div>

</div>

@endsection

@push('scripts')
    <script src="{{ asset('js/fasilitas.js') }}"></script>
@endpush
