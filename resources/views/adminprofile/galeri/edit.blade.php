
@extends('layouts.admin')

@section('title', 'Edit Foto Galeri')
@section('breadcrumb', 'Pages / Galeri / Edit')
@section('page_title', 'Edit Foto Galeri')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/galeri.css') }}">

<style>
    .galeri-form-card {
        width: 100%;
        max-width: 750px;
        margin: 0 auto;
        padding: 28px;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: 18px;
        box-shadow: var(--shadow);
    }

    .galeri-form-heading {
        display: flex;
        align-items: center;
        gap: 14px;
        padding-bottom: 20px;
        margin-bottom: 25px;
        border-bottom: 1px solid var(--border);
    }

    .galeri-form-icon {
        width: 50px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--primary-light);
        color: var(--primary);
        border-radius: 13px;
        font-size: 21px;
    }

    .galeri-form-heading h3 {
        color: var(--dark);
        font-size: 18px;
        margin-bottom: 5px;
    }

    .galeri-form-heading p {
        color: var(--text);
        font-size: 12px;
    }

    .galeri-form-group {
        margin-bottom: 22px;
    }

    .galeri-form-group label {
        display: block;
        color: var(--dark);
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 9px;
    }

    .galeri-form-group label span {
        color: var(--coral);
    }

    .galeri-form-group input {
        width: 100%;
        padding: 13px 15px;
        border: 1px solid var(--border);
        border-radius: 10px;
        background: #fcfefe;
        color: var(--dark);
        font-family: inherit;
        font-size: 13px;
        outline: none;
        transition: var(--transition);
    }

    .galeri-form-group input:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 4px rgba(36, 156, 155, .09);
    }

    .galeri-form-group input[type="file"] {
        background: var(--light);
        cursor: pointer;
    }

    .galeri-form-group input[type="file"]::file-selector-button {
        background: var(--primary-light);
        color: var(--primary-dark);
        border: none;
        padding: 8px 13px;
        border-radius: 7px;
        margin-right: 12px;
        cursor: pointer;
        font-weight: 700;
    }

    .galeri-current-image {
        margin-bottom: 18px;
    }

    .galeri-current-image p {
        color: var(--text);
        font-size: 12px;
        margin-bottom: 9px;
    }

    .galeri-current-image img,
    .galeri-preview img {
        width: 180px;
        height: 130px;
        object-fit: cover;
        border-radius: 10px;
        border: 2px solid var(--primary-light);
    }

    .galeri-preview {
        display: none;
        margin-top: 15px;
        padding: 12px;
        background: var(--light);
        border: 1px dashed var(--primary);
        border-radius: 12px;
    }

    .galeri-error {
        display: block;
        color: #d9534f;
        font-size: 12px;
        margin-top: 7px;
    }

    .galeri-form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 28px;
        padding-top: 20px;
        border-top: 1px solid var(--border);
    }

    .galeri-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 12px 20px;
        border: none;
        border-radius: 9px;
        text-decoration: none;
        cursor: pointer;
        font-size: 13px;
        font-weight: 700;
        transition: var(--transition);
    }

    .galeri-btn-back {
        background: #f1f5f5;
        color: var(--text);
    }

    .galeri-btn-back:hover {
        background: #e4eeee;
        color: var(--dark);
    }

    .galeri-btn-save {
        background: var(--primary);
        color: white;
    }

    .galeri-btn-save:hover {
        background: var(--primary-dark);
        color: white;
        transform: translateY(-2px);
    }

    .galeri-alert {
        padding: 13px 16px;
        margin-bottom: 20px;
        border-radius: 10px;
        background: var(--coral-light);
        color: #c44f49;
        font-size: 12px;
    }

    @media (max-width: 500px) {
        .galeri-form-card {
            padding: 18px;
        }

        .galeri-form-actions {
            flex-direction: column;
        }

        .galeri-btn {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')

<div class="galeri-form-card">

    <div class="galeri-form-heading">
        <div class="galeri-form-icon">
            <i class="fa-solid fa-pen-to-square"></i>
        </div>

        <div>
            <h3>Form Edit Foto</h3>
            <p>Perbarui judul atau foto dokumentasi sekolah.</p>
        </div>
    </div>

    @if($errors->any())
        <div class="galeri-alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            Periksa kembali data yang kamu masukkan.
        </div>
    @endif

    <form action="{{ route('adminprofile.galeri.update', $galeri->id) }}"
          method="POST"
          enctype="multipart/form-data">

        @csrf
        @method('PUT')

        <div class="galeri-form-group">
            <label>Judul Foto <span>(Opsional)</span></label>

            <input type="text"
                   name="judul"
                   value="{{ old('judul', $galeri->judul) }}"
                   placeholder="Masukkan judul foto">

            @error('judul')
                <span class="galeri-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="galeri-form-group">

            <label>Foto Saat Ini</label>

            @if($galeri->foto)
                <div class="galeri-current-image">
                    <img src="{{ asset('storage/' . $galeri->foto) }}"
                         alt="Foto {{ $galeri->judul }}">
                </div>
            @else
                <p style="color: var(--text); font-size: 12px; margin-bottom: 15px;">
                    Belum ada foto.
                </p>
            @endif

            <label>Ganti Foto <span>(Opsional)</span></label>

            <input type="file"
                   name="foto"
                   id="foto"
                   accept="image/jpeg,image/png,image/jpg,image/webp">

            @error('foto')
                <span class="galeri-error">{{ $message }}</span>
            @enderror

            <div class="galeri-preview" id="preview-container">
                <p style="font-size: 12px; color: var(--text); margin-bottom: 9px;">
                    Preview Foto Baru:
                </p>

                <img src="" id="preview-image" alt="Preview foto baru">
            </div>

        </div>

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
<script>
    document.getElementById('foto').addEventListener('change', function(event) {
        const file = event.target.files[0];
        const preview = document.getElementById('preview-container');
        const image = document.getElementById('preview-image');

        if (file) {
            image.src = URL.createObjectURL(file);
            preview.style.display = 'block';
        } else {
            image.src = '';
            preview.style.display = 'none';
        }
    });
</script>
@endpush
{{-- JAVASCRIPT --}}
@push('scripts')
    <script src="{{ asset('js/galeri.js') }}"></script>
@endpush