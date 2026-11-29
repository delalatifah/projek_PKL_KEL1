
@extends('layouts.admin')

@section('title', 'Tambah Fasilitas')
@section('breadcrumb', 'Pages / Fasilitas / Tambah')
@section('page_title', 'Tambah Fasilitas')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fasilitas.css') }}">
@endpush

@section('content')

<div class="facility-page">

    {{-- Alert Error --}}
    @if ($errors->any())
        <div class="facility-alert error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>Periksa kembali data yang kamu masukkan.</span>
        </div>
    @endif

    {{-- Form Tambah Fasilitas --}}
    <div class="facility-form-card">

        {{-- Heading Form --}}
        <div class="facility-form-heading">
            <div class="facility-form-icon">
                <i class="fa-solid fa-building"></i>
            </div>

            <div>
                <h3>Form Tambah Fasilitas</h3>
                <p>Silakan lengkapi informasi fasilitas sekolah di bawah ini.</p>
            </div>
        </div>

        <form action="{{ route('adminprofile.fasilitas.store') }}"
              method="POST"
              enctype="multipart/form-data">

            @csrf

            {{-- Nama Fasilitas --}}
            <div class="form-group">
                <label for="nama">Nama Fasilitas</label>

                <input
                    type="text"
                    id="nama"
                    name="nama"
                    value="{{ old('nama') }}"
                    placeholder="Contoh: Perpustakaan Sekolah"
                    class="@error('nama') facility-input-error @enderror"
                    required
                >

                @error('nama')
                    <small class="facility-error">{{ $message }}</small>
                @enderror
            </div>

            {{-- Deskripsi --}}
            <div class="form-group">
                <label for="deskripsi">Deskripsi Fasilitas</label>

                <textarea
                    id="deskripsi"
                    name="deskripsi"
                    rows="5"
                    placeholder="Tuliskan deskripsi fasilitas sekolah..."
                    class="@error('deskripsi') facility-input-error @enderror"
                >{{ old('deskripsi') }}</textarea>

                @error('deskripsi')
                    <small class="facility-error">{{ $message }}</small>
                @enderror
            </div>

            {{-- Foto --}}
            <div class="form-group">
                <label for="foto">Foto Fasilitas</label>

                <input
                    type="file"
                    id="foto"
                    name="foto"
                    accept="image/jpeg,image/png,image/jpg,image/webp"
                    class="@error('foto') facility-input-error @enderror"
                >

                <small style="color: var(--facility-text); display: block; margin-top: 8px;">
                    Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.
                </small>

                @error('foto')
                    <small class="facility-error">{{ $message }}</small>
                @enderror
            </div>

            {{-- Tombol --}}
            <div class="facility-form-actions">

                <a href="{{ route('adminprofile.fasilitas.index') }}"
                   class="btn-cancel">
                    <i class="fa-solid fa-arrow-left"></i>
                    Batal
                </a>

                <button type="submit" class="btn-save">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Fasilitas
                </button>

            </div>

        </form>

    </div>

</div>

@endsection

@push('scripts')
    <script src="{{ asset('js/admin/fasilitas.js') }}"></script>
@endpush
