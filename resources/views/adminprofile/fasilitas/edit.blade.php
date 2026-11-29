
@extends('layouts.admin')

@section('title', 'Edit Foto Galeri')
@section('breadcrumb', 'Pages / Galeri / Edit')
@section('page_title', 'Edit Foto Galeri')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/organisasi.css') }}">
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
            <h3>Form Edit Foto</h3>
            <p>Perbarui informasi dokumentasi foto kegiatan sekolah.</p>
        </div>

    </div>

    {{-- ALERT VALIDASI --}}
    @if($errors->any())
        <div class="galeri-alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            Periksa kembali data yang kamu masukkan.
        </div>
    @endif

    {{-- FORM EDIT --}}
    <form action="{{ route('adminprofile.galeri.update', $galeri->id) }}"
          method="POST"
          enctype="multipart/form-data">

        @csrf
        @method('PUT')

        {{-- JUDUL FOTO --}}
        <div class="galeri-form-group">

            <label>
                Judul Foto <span>(Opsional)</span>
            </label>

            <input type="text"
                   name="judul"
                   value="{{ old('judul', $galeri->judul) }}"
                   placeholder="Masukkan judul foto">

            @error('judul')
                <span class="galeri-error">{{ $message }}</span>
            @enderror

        </div>

        {{-- FOTO LAMA --}}
        <div class="galeri-form-group">

            <label>Foto Saat Ini</label>

            <div class="galeri-current-image">

                @if($galeri->foto && file_exists(public_path('storage/' . $galeri->foto)))

                    <img src="{{ asset('storage/' . $galeri->foto) }}"
                         alt="{{ $galeri->judul ?? 'Foto Galeri' }}">

                @else

                    <div class="galeri-img-placeholder">
                        <i class="fa-solid fa-image"></i>
                    </div>

                @endif

            </div>

        </div>

        {{-- GANTI FOTO --}}
        <div class="galeri-form-group">

            <label>Ganti Foto <span>(Opsional)</span></label>

            <input type="file"
                   name="foto"
                   id="foto"
                   accept="image/jpeg,image/png,image/jpg,image/webp">

            @error('foto')
                <span class="galeri-error">{{ $message }}</span>
            @enderror

            {{-- PREVIEW FOTO BARU --}}
            <div class="galeri-preview" id="preview-container">

                <p style="font-size: 12px; color: var(--text); margin-bottom: 9px;">
                    Preview Foto Baru:
                </p>

                <img src=""
                     id="preview-image"
                     alt="Preview foto baru">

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
                Simpan Perubahan

            </button>

        </div>

    </form>

</div>

@endsection

@push('scripts')
    <script src="{{ asset('js/admin/galeri.js') }}"></script>
@endpush
