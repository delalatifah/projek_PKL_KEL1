
@extends('layouts.admin')

@section('title', 'Tambah Ekstrakurikuler')
@section('breadcrumb', 'Pages / Ekstrakurikuler / Tambah')
@section('page_title', 'Tambah Ekstrakurikuler')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/ekstrakulikuler.css') }}">
@endpush

@section('content')

<div class="eskul-page">

    {{-- Alert Validasi --}}
    @if($errors->any())
        <div class="eskul-alert error">
            <i class="fa-solid fa-circle-exclamation"></i>
            Periksa kembali data yang kamu masukkan.
        </div>
    @endif

    <div class="eskul-form-card">

        {{-- Heading --}}
        <div class="eskul-form-heading">

            <div class="eskul-form-icon">
                <i class="fa-solid fa-futbol"></i>
            </div>

            <div>
                <h3>Form Tambah Ekstrakurikuler</h3>
                <p>Tambahkan informasi kegiatan ekstrakurikuler sekolah.</p>
            </div>

        </div>

        <form action="{{ route('adminprofile.ekstrakurikuler.store') }}"
              method="POST"
              enctype="multipart/form-data"
              class="form-eskul">

            @csrf

            {{-- Nama Kegiatan --}}
            <div class="eskul-form-group">

                <label for="nama">
                    Nama Kegiatan <span>*</span>
                </label>

                <input
                    type="text"
                    id="nama"
                    name="nama"
                    value="{{ old('nama') }}"
                    placeholder="Contoh: Pramuka"
                    class="@error('nama') eskul-input-error @enderror"
                    required
                >

                @error('nama')
                    <small class="eskul-error">{{ $message }}</small>
                @enderror

            </div>

            {{-- Deskripsi --}}
            <div class="eskul-form-group">

                <label for="deskripsi">Deskripsi Kegiatan</label>

                <textarea
                    id="deskripsi"
                    name="deskripsi"
                    rows="5"
                    placeholder="Tuliskan deskripsi kegiatan ekstrakurikuler..."
                    class="@error('deskripsi') eskul-input-error @enderror"
                >{{ old('deskripsi') }}</textarea>

                @error('deskripsi')
                    <small class="eskul-error">{{ $message }}</small>
                @enderror

            </div>

            {{-- Foto --}}
            <div class="eskul-form-group">

                <label for="foto">Foto Kegiatan</label>

                <input
                    type="file"
                    id="foto"
                    name="foto"
                    accept="image/jpeg,image/png,image/jpg,image/webp"
                    class="@error('foto') eskul-input-error @enderror"
                >

                <small style="color: var(--text); display: block; margin-top: 8px;">
                    Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.
                </small>

                @error('foto')
                    <small class="eskul-error">{{ $message }}</small>
                @enderror

                {{-- Preview Foto --}}
                <div id="preview-container"
                     class="eskul-image-preview"
                     style="display: none;">

                    <p style="font-size: 12px; color: var(--text); margin-bottom: 10px;">
                        Preview Foto:
                    </p>

                    <img id="preview-image" src="" alt="Preview Foto">

                </div>

            </div>

            {{-- Tombol --}}
            <div class="eskul-form-actions">

                <a href="{{ route('adminprofile.ekstrakurikuler.index') }}"
                   class="btn-eskul-cancel">
                    <i class="fa-solid fa-arrow-left"></i>
                    Batal
                </a>

                <button type="submit" class="btn-eskul-save">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Ekstrakurikuler
                </button>

            </div>

        </form>

    </div>

</div>

@endsection

@push('scripts')
    <script src="{{ asset('js/ekstrakurikuler.js') }}"></script>
@endpush
