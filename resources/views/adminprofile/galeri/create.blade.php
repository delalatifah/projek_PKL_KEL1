
@extends('layouts.admin')

@section('title', 'Tambah Foto Galeri')
@section('breadcrumb', 'Pages / Galeri / Tambah')
@section('page_title', 'Tambah Foto Galeri')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/galeri.css') }}">
@endpush

@section('content')

<div class="galeri-form-card">

    {{-- HEADING FORM --}}
    <div class="galeri-form-heading">
        <div class="galeri-form-icon">
            <i class="fa-solid fa-images"></i>
        </div>

        <div>
            <h3>Form Tambah Foto</h3>
            <p>Tambahkan dokumentasi foto kegiatan sekolah.</p>
        </div>
    </div>

    {{-- ALERT VALIDASI --}}
    @if($errors->any())
        <div class="galeri-alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            Periksa kembali data yang kamu masukkan.
        </div>
    @endif

    {{-- FORM TAMBAH GALERI --}}
    <form action="{{ route('adminprofile.galeri.store') }}"
          method="POST"
          enctype="multipart/form-data">

        @csrf

        {{-- JUDUL FOTO --}}
        <div class="galeri-form-group">
            <label>
                Judul Foto <span>(Opsional)</span>
            </label>

            <input type="text"
                   name="judul"
                   value="{{ old('judul') }}"
                   placeholder="Masukkan judul foto">

            @error('judul')
                <span class="galeri-error">{{ $message }}</span>
            @enderror
        </div>

        {{-- FILE FOTO --}}
        <div class="galeri-form-group">
            <label>
                File Foto <span>*</span>
            </label>

            <input type="file"
                   name="foto"
                   id="foto"
                   accept="image/jpeg,image/png,image/jpg,image/webp"
                   required>

            @error('foto')
                <span class="galeri-error">{{ $message }}</span>
            @enderror

            {{-- PREVIEW FOTO --}}
            <div class="galeri-preview" id="preview-container">
                <p style="font-size: 12px; color: var(--text); margin-bottom: 9px;">
                    Preview Foto:
                </p>

                <img src=""
                     id="preview-image"
                     alt="Preview foto">
            </div>
        </div>

        {{-- TOMBOL --}}
        <div class="galeri-form-actions">

            <a href="{{ route('adminprofile.galeri.index') }}"
               class="galeri-btn galeri-btn-back">
                <i class="fa-solid fa-arrow-left"></i>
                Kembali
            </a>

            <button type="submit" class="galeri-btn galeri-btn-save">
                <i class="fa-solid fa-floppy-disk"></i>
                Simpan Foto
            </button>

        </div>

    </form>

</div>

@endsection

{{-- JAVASCRIPT --}}
@push('scripts')
    <script src="{{ asset('js/galeri.js') }}"></script>
@endpush
