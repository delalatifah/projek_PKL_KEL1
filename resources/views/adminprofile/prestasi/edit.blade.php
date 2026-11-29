
@extends('layouts.admin')

@section('title', 'Edit Prestasi')
@section('breadcrumb', 'Pages / Prestasi / Edit')
@section('page_title', 'Edit Prestasi')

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
                    <i class="fa-solid fa-pen-to-square"></i>
                    Form Edit Prestasi
                </h2>
                <p>Perbarui informasi prestasi sekolah.</p>
            </div>
        </div>

        {{-- ALERT ERROR --}}
        @if($errors->any())
            <div class="prestasi-alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                Periksa kembali data yang dimasukkan.
            </div>
        @endif

        <form action="{{ route('adminprofile.prestasi.update', $prestasi->id) }}"
              method="POST"
              enctype="multipart/form-data">

            @csrf
            @method('PUT')

            {{-- NAMA PRESTASI --}}
            <div class="prestasi-form-group">
                <label for="nama">
                    Nama Prestasi <span style="color:#d95750;">*</span>
                </label>

                <input type="text"
                       name="nama"
                       id="nama"
                       value="{{ old('nama', $prestasi->nama) }}"
                       placeholder="Masukkan nama prestasi"
                       required>

                @error('nama')
                    <span class="prestasi-error">{{ $message }}</span>
                @enderror
            </div>

            {{-- FOTO SAAT INI --}}
            <div class="prestasi-form-group">
                <label>Foto Saat Ini</label>

                <div class="prestasi-current-photo">
                    @if($prestasi->foto)
                        <img src="{{ asset('storage/' . $prestasi->foto) }}"
                             alt="{{ $prestasi->nama }}">
                    @else
                        <div class="prestasi-photo-placeholder">
                            <i class="fa-solid fa-trophy"></i>
                        </div>
                    @endif
                </div>
            </div>

            {{-- GANTI FOTO --}}
            <div class="prestasi-form-group">
                <label for="foto">
                    Ganti Foto <span style="color:var(--text);">(Opsional)</span>
                </label>

                <input type="file"
                       name="foto"
                       id="foto"
                       accept="image/jpeg,image/png,image/jpg,image/webp">

                <small>Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</small>

                @error('foto')
                    <span class="prestasi-error">{{ $message }}</span>
                @enderror

                {{-- PREVIEW FOTO BARU --}}
                <div class="prestasi-preview-container" id="preview-container">
                    <p style="font-size:12px; color:var(--text); margin-bottom:9px;">
                        Preview Foto Baru:
                    </p>

                    <img src=""
                         id="preview-image"
                         alt="Preview foto baru">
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
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>

</div>

@endsection

@push('scripts')
    <script src="{{ asset('js/prestasi.js') }}"></script>
@endpush
