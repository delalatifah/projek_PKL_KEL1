
@extends('layouts.admin')

@section('title', 'Edit Ekstrakurikuler')
@section('breadcrumb', 'Pages / Ekstrakurikuler / Edit')
@section('page_title', 'Edit Ekstrakurikuler')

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
                <i class="fa-solid fa-pen-to-square"></i>
            </div>

            <div>
                <h3>Form Edit Ekstrakurikuler</h3>
                <p>Perbarui informasi kegiatan ekstrakurikuler sekolah.</p>
            </div>

        </div>

        <form action="{{ route('adminprofile.ekstrakurikuler.update', $eskul->id) }}"
              method="POST"
              enctype="multipart/form-data"
              class="form-eskul">

            @csrf
            @method('PUT')

            {{-- Nama Kegiatan --}}
            <div class="eskul-form-group">

                <label for="nama">
                    Nama Kegiatan <span>*</span>
                </label>

                <input
                    type="text"
                    id="nama"
                    name="nama"
                    value="{{ old('nama', $eskul->nama) }}"
                    placeholder="Masukkan nama kegiatan"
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
                    placeholder="Masukkan deskripsi kegiatan"
                    class="@error('deskripsi') eskul-input-error @enderror"
                >{{ old('deskripsi', $eskul->deskripsi) }}</textarea>

                @error('deskripsi')
                    <small class="eskul-error">{{ $message }}</small>
                @enderror

            </div>

            {{-- Foto Saat Ini --}}
            <div class="eskul-form-group">

                <label>Foto Saat Ini</label>

                @if($eskul->foto)

                    <div class="eskul-current-image">

                        <p>Foto yang sedang digunakan:</p>

                        <img
                            src="{{ asset('storage/' . $eskul->foto) }}"
                            alt="Foto {{ $eskul->nama }}"
                        >

                    </div>

                @else

                    <div class="eskul-no-image">
                        <i class="fa-solid fa-image"></i>
                    </div>

                    <small style="color: var(--text);">
                        Belum ada foto kegiatan.
                    </small>

                @endif

            </div>

            {{-- Ganti Foto --}}
            <div class="eskul-form-group">

                <label for="foto">Ganti Foto (Opsional)</label>

                <input
                    type="file"
                    id="foto"
                    name="foto"
                    accept="image/jpeg,image/png,image/jpg,image/webp"
                    class="@error('foto') eskul-input-error @enderror"
                >

                <small style="color: var(--text); display: block; margin-top: 8px;">
                    Kosongkan jika tidak ingin mengganti foto.
                    Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.
                </small>

                @error('foto')
                    <small class="eskul-error">{{ $message }}</small>
                @enderror

                {{-- Preview Foto Baru --}}
                <div id="preview-container"
                     class="eskul-image-preview"
                     style="display: none;">

                    <p style="font-size: 12px; color: var(--text); margin-bottom: 10px;">
                        Preview Foto Baru:
                    </p>

                    <img id="preview-image" src="" alt="Preview Foto Baru">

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
                    Simpan Perubahan
                </button>

            </div>

        </form>

    </div>

</div>

@endsection

@push('scripts')
    <script src="{{ asset('js/ekstrakurikuler.js') }}"></script>
@endpush
