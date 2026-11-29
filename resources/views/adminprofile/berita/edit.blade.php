
@extends('layouts.admin')

@section('title', 'Edit Berita')
@section('breadcrumb', 'Pages / Berita / Edit')
@section('page_title', 'Edit Berita')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/berita.css') }}">

<style>
    .berita-form-card {
        background: var(--white);
        border: 1px solid rgba(36, 156, 155, 0.1);
        border-radius: var(--radius);
        padding: 25px;
        max-width: 850px;
        box-shadow: var(--shadow);
    }

    .berita-form-heading {
        display: flex;
        align-items: center;
        gap: 12px;
        padding-bottom: 20px;
        margin-bottom: 25px;
        border-bottom: 1px solid var(--border);
    }

    .berita-form-icon {
        width: 45px;
        height: 45px;
        border-radius: 12px;
        background: var(--primary-light);
        color: var(--primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
    }

    .berita-form-heading h3 {
        color: var(--dark);
        font-size: 17px;
        margin: 0 0 4px;
    }

    .berita-form-heading p {
        color: var(--text);
        font-size: 12px;
        margin: 0;
    }

    .berita-form-group {
        margin-bottom: 20px;
    }

    .berita-form-group label {
        display: block;
        color: var(--dark);
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 9px;
    }

    .berita-form-group label span {
        color: var(--coral);
    }

    .berita-form-control {
        width: 100%;
        padding: 12px 14px;
        border: 1px solid var(--border);
        border-radius: 9px;
        font-size: 13px;
        color: var(--dark);
        background: var(--white);
        outline: none;
        transition: var(--transition);
        font-family: inherit;
    }

    .berita-form-control:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px var(--primary-light);
    }

    .berita-form-control::placeholder {
        color: #aab7b8;
    }

    textarea.berita-form-control {
        min-height: 170px;
        resize: vertical;
        line-height: 1.7;
    }

    .berita-form-hint {
        color: var(--text);
        font-size: 11px;
        margin-top: 7px;
    }

    .berita-foto-lama {
        margin-bottom: 15px;
    }

    .berita-foto-lama img {
        width: 230px;
        max-width: 100%;
        height: 145px;
        object-fit: cover;
        border-radius: 10px;
        border: 2px solid var(--primary-light);
        display: block;
        margin-top: 8px;
    }

    .berita-preview {
        display: none;
        margin-top: 12px;
        max-width: 250px;
    }

    .berita-preview img {
        width: 100%;
        max-height: 160px;
        object-fit: cover;
        border-radius: 10px;
        border: 2px solid var(--primary-light);
    }

    .berita-form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding-top: 20px;
        margin-top: 25px;
        border-top: 1px solid var(--border);
    }

    .berita-btn-kembali,
    .berita-btn-update {
        padding: 11px 20px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        transition: var(--transition);
    }

    .berita-btn-kembali {
        background: var(--light);
        color: var(--text);
        border: 1px solid var(--border);
    }

    .berita-btn-kembali:hover {
        background: var(--border);
        color: var(--dark);
    }

    .berita-btn-update {
        background: var(--primary);
        color: white;
        border: none;
    }

    .berita-btn-update:hover {
        background: var(--primary-dark);
    }

    .berita-error {
        color: #dc2626;
        font-size: 11px;
        margin-top: 6px;
    }

    @media(max-width: 600px) {
        .berita-form-card {
            padding: 18px;
        }

        .berita-form-actions {
            flex-direction: column-reverse;
        }

        .berita-btn-kembali,
        .berita-btn-update {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')

<div class="berita-form-card">

    {{-- HEADING --}}
    <div class="berita-form-heading">
        <div class="berita-form-icon">
            <i class="fa-solid fa-pen-to-square"></i>
        </div>

        <div>
            <h3>Form Edit Berita</h3>
            <p>Perbarui informasi berita sekolah di bawah ini.</p>
        </div>
    </div>

    {{-- ALERT ERROR --}}
    @if($errors->any())
        <div style="background: var(--coral-light); color: #c2413b; padding: 13px 16px; border-radius: 9px; margin-bottom: 20px; font-size: 12px;">
            <strong>Periksa kembali data berikut:</strong>
            <ul style="margin: 8px 0 0 18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- FORM EDIT --}}
    <form
        action="{{ route('adminprofile.berita.update', $berita->id) }}"
        method="POST"
        enctype="multipart/form-data"
    >
        @csrf
        @method('PUT')

        {{-- JUDUL --}}
        <div class="berita-form-group">
            <label>Judul Berita <span>*</span></label>

            <input
                type="text"
                name="judul"
                class="berita-form-control"
                placeholder="Masukkan judul berita"
                value="{{ old('judul', $berita->judul) }}"
                required
            >

            @error('judul')
                <div class="berita-error">{{ $message }}</div>
            @enderror
        </div>

        {{-- KATEGORI --}}
        <div class="berita-form-group">
            <label>Kategori Berita <span>*</span></label>

            <select
                name="kategori"
                class="berita-form-control"
                required
            >
                <option value="">-- Pilih Kategori --</option>

                <option value="Kegiatan" {{ old('kategori', $berita->kategori) == 'Kegiatan' ? 'selected' : '' }}>
                    Kegiatan
                </option>

                <option value="Prestasi" {{ old('kategori', $berita->kategori) == 'Prestasi' ? 'selected' : '' }}>
                    Prestasi
                </option>

                <option value="Pengumuman" {{ old('kategori', $berita->kategori) == 'Pengumuman' ? 'selected' : '' }}>
                    Pengumuman
                </option>

                <option value="Akademik" {{ old('kategori', $berita->kategori) == 'Akademik' ? 'selected' : '' }}>
                    Akademik
                </option>

                <option value="Informasi" {{ old('kategori', $berita->kategori) == 'Informasi' ? 'selected' : '' }}>
                    Informasi
                </option>

                <option value="Lainnya" {{ old('kategori', $berita->kategori) == 'Lainnya' ? 'selected' : '' }}>
                    Lainnya
                </option>
            </select>

            @error('kategori')
                <div class="berita-error">{{ $message }}</div>
            @enderror
        </div>

        {{-- ISI BERITA --}}
        <div class="berita-form-group">
            <label>Isi Berita <span>*</span></label>

            <textarea
                name="isi"
                class="berita-form-control"
                placeholder="Tuliskan isi berita sekolah secara lengkap..."
                required
            >{{ old('isi', $berita->isi) }}</textarea>

            <div class="berita-form-hint">
                Periksa kembali isi berita sebelum menyimpan perubahan.
            </div>

            @error('isi')
                <div class="berita-error">{{ $message }}</div>
            @enderror
        </div>

        {{-- FOTO LAMA --}}
        <div class="berita-form-group">
            <label>Foto Saat Ini</label>

            @if($berita->foto)
                <div class="berita-foto-lama">
                    <img
                        src="{{ asset('storage/' . $berita->foto) }}"
                        alt="Foto Berita Saat Ini"
                    >
                </div>
            @else
                <p class="berita-form-hint">Belum ada foto berita.</p>
            @endif
        </div>

        {{-- GANTI FOTO --}}
        <div class="berita-form-group">
            <label>Ganti Foto</label>

            <input
                type="file"
                name="foto"
                id="berita_foto"
                class="berita-form-control"
                accept="image/jpeg,image/png,image/jpg,image/webp"
            >

            <div class="berita-form-hint">
                Kosongkan jika tidak ingin mengganti foto. Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.
            </div>

            <div class="berita-preview" id="berita_preview">
                <img src="" id="berita_preview_img" alt="Preview Foto Baru">
            </div>

            @error('foto')
                <div class="berita-error">{{ $message }}</div>
            @enderror
        </div>

        {{-- BUTTON --}}
        <div class="berita-form-actions">

            <a
                href="{{ route('adminprofile.berita.index') }}"
                class="berita-btn-kembali"
            >
                <i class="fa-solid fa-arrow-left"></i>
                Kembali
            </a>

            <button type="submit" class="berita-btn-update">
                <i class="fa-solid fa-floppy-disk"></i>
                Simpan Perubahan
            </button>

        </div>

    </form>

</div>

@endsection

@push('scripts')
<script>
    // Preview foto baru
    document.getElementById('berita_foto').addEventListener('change', function(event) {
        const file = event.target.files[0];
        const preview = document.getElementById('berita_preview');
        const previewImg = document.getElementById('berita_preview_img');

        if (file) {
            previewImg.src = URL.createObjectURL(file);
            preview.style.display = 'block';
        } else {
            previewImg.src = '';
            preview.style.display = 'none';
        }
    });
</script>
@endpush

@push('scripts')
    <script src="{{ asset('js/berita.js') }}"></script>
@endpush