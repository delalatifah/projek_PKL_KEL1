@extends('layouts.admin')

@section('title', 'Edit Fasilitas')
@section('breadcrumb', 'Pages / Fasilitas / Edit')
@section('page_title', 'Edit Fasilitas')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fasilitas.css') }}">
@endpush

@section('content')

<div class="facility-form-card">

    {{-- HEADING FORM --}}
    <div class="facility-form-heading">

        <div class="facility-form-icon">
            <i class="fa-solid fa-building"></i>
        </div>

        <div>
            <h3>Form Edit Fasilitas</h3>
            <p>Perbarui informasi dan dokumentasi fasilitas sekolah.</p>
        </div>

    </div>

    {{-- ALERT VALIDASI --}}
    @if($errors->any())
        <div class="facility-alert error">
            <i class="fa-solid fa-circle-exclamation"></i>
            Periksa kembali data yang kamu masukkan.
        </div>
    @endif

    {{-- FORM EDIT --}}
    <form action="{{ route('adminprofile.fasilitas.update', $fasilitas->id) }}"
          method="POST"
          enctype="multipart/form-data"
          id="facility-form">

        @csrf
        @method('PUT')

        {{-- NAMA FASILITAS --}}
        <div class="form-group">

            <label for="nama">
                Nama Fasilitas
            </label>

            <input type="text"
                   id="nama"
                   name="nama"
                   value="{{ old('nama', $fasilitas->nama) }}"
                   placeholder="Masukkan nama fasilitas"
                   class="@error('nama') facility-input-error @enderror"
                   required>

            @error('nama')
                <span class="facility-error">{{ $message }}</span>
            @enderror

        </div>

        {{-- DESKRIPSI FASILITAS --}}
        <div class="form-group">

            <label for="deskripsi">
                Deskripsi Fasilitas
            </label>

            <textarea id="deskripsi"
                      name="deskripsi"
                      rows="4"
                      placeholder="Masukkan deskripsi fasilitas"
                      class="@error('deskripsi') facility-input-error @enderror">{{ old('deskripsi', $fasilitas->deskripsi) }}</textarea>

            @error('deskripsi')
                <span class="facility-error">{{ $message }}</span>
            @enderror

        </div>

        {{-- FOTO LAMA --}}
        <div class="form-group">

            <label>Foto Saat Ini</label>

            @if($fasilitas->foto && file_exists(public_path('storage/' . $fasilitas->foto)))

                <img src="{{ asset('storage/' . $fasilitas->foto) }}"
                     alt="{{ $fasilitas->nama ?? 'Foto Fasilitas' }}"
                     class="facility-current-image">

            @else

                <div class="facility-no-image">
                    <i class="fa-solid fa-image"></i>
                    <p>Belum ada foto fasilitas.</p>
                </div>

            @endif

        </div>

        {{-- GANTI FOTO --}}
        <div class="form-group">

            <label for="foto">
                Ganti Foto <span>(Opsional)</span>
            </label>

            <input type="file"
                   id="foto"
                   name="foto"
                   accept="image/jpeg,image/png,image/jpg,image/webp"
                   class="@error('foto') facility-input-error @enderror">

            @error('foto')
                <span class="facility-error">{{ $message }}</span>
            @enderror

            {{-- PREVIEW FOTO BARU --}}
            <img src=""
                 id="preview-image"
                 alt="Preview foto baru"
                 class="facility-image-preview">

        </div>

        {{-- TOMBOL --}}
        <div class="facility-form-actions">

            <a href="{{ route('adminprofile.fasilitas.index') }}"
               class="btn-cancel">

                <i class="fa-solid fa-arrow-left"></i>
                Kembali

            </a>

            <button type="submit"
                    class="btn-save"
                    id="btn-save">

                <i class="fa-solid fa-floppy-disk"></i>
                Simpan Perubahan

            </button>

        </div>

    </form>

</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    /* =========================================
       PREVIEW FOTO BARU
    ========================================= */
    const inputFoto   = document.getElementById('foto');
    const previewImg  = document.getElementById('preview-image');

    if (inputFoto && previewImg) {

        inputFoto.addEventListener('change', function (e) {

            const file = e.target.files[0];

            if (!file) {
                previewImg.classList.remove('show');
                previewImg.src = '';
                return;
            }

            // Validasi tipe file
            if (!file.type.startsWith('image/')) {
                alert('File harus berupa gambar.');
                inputFoto.value = '';
                previewImg.classList.remove('show');
                previewImg.src = '';
                return;
            }

            // Validasi ukuran (max 2MB)
            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran foto maksimal 2MB.');
                inputFoto.value = '';
                previewImg.classList.remove('show');
                previewImg.src = '';
                return;
            }

            const reader = new FileReader();

            reader.onload = function (event) {
                previewImg.src = event.target.result;
                previewImg.classList.add('show');
            };

            reader.readAsDataURL(file);

        });

    }

    /* =========================================
       DISABLE TOMBOL SAAT SUBMIT
    ========================================= */
    const form    = document.getElementById('facility-form');
    const btnSave = document.getElementById('btn-save');

    if (form && btnSave) {

        form.addEventListener('submit', function () {

            btnSave.disabled = true;
            btnSave.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';

        });

    }

});
</script>
@endpush