
@extends('layouts.admin')

@section('title', 'Tambah Prestasi')
@section('breadcrumb', 'Pages / Prestasi / Tambah')
@section('page_title', 'Tambah Prestasi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/prestasi.css') }}">
@endpush

@section('content')

<div class="prestasi-page">

    <div class="prestasi-form-card">

        {{-- HEADER FORM --}}
        <div class="prestasi-header">
            <div>
                <h2>
                    <i class="fa-solid fa-trophy"></i>
                    Form Tambah Prestasi
                </h2>
                <p>Tambahkan informasi prestasi yang diraih sekolah.</p>
            </div>
        </div>

        {{-- ALERT ERROR --}}
        @if($errors->any())
            <div class="prestasi-alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                Periksa kembali data yang dimasukkan.
            </div>
        @endif

        <form action="{{ route('adminprofile.prestasi.store') }}"
              method="POST"
              enctype="multipart/form-data">

            @csrf

            {{-- NAMA PRESTASI --}}
            <div class="prestasi-form-group">

                <label for="nama">
                    Nama Prestasi <span style="color:#d95750;">*</span>
                </label>

                <input type="text"
                       name="nama"
                       id="nama"
                       value="{{ old('nama') }}"
                       placeholder="Masukkan nama prestasi"
                       required>

                @error('nama')
                    <span class="prestasi-error">{{ $message }}</span>
                @enderror

            </div>

            {{-- FOTO PRESTASI --}}
            <div class="prestasi-form-group">

                <label for="foto">
                    Foto Prestasi
                    <span style="color:var(--text);">(Opsional)</span>
                </label>

                <input type="file"
                       name="foto"
                       id="foto"
                       accept="image/jpeg,image/png,image/jpg,image/webp">

                <small>Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</small>

                @error('foto')
                    <span class="prestasi-error">{{ $message }}</span>
                @enderror

                {{-- PREVIEW FOTO --}}
                <div class="prestasi-preview-container" id="preview-container">

                    <p style="font-size:12px; color:var(--text); margin-bottom:9px;">
                        Preview Foto:
                    </p>

                    <img src=""
                         id="preview-image"
                         alt="Preview foto prestasi">

                </div>

            </div>

            {{-- TOMBOL --}}
            <div class="prestasi-form-actions">

                <a href="{{ route('adminprofile.prestasi.index') }}"
                   class="prestasi-btn prestasi-btn-cancel">
                    <i class="fa-solid fa-arrow-left"></i>
                    Kembali
                </a>

                <button type="submit"
                        class="prestasi-btn prestasi-btn-save">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Prestasi
                </button>

            </div>

        </form>

    </div>

</div>

@endsection

@push('scripts')
    <script src="{{ asset('js/prestasi.js') }}"></script>
@endpush
