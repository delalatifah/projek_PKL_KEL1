
@extends('layouts.admin')

@section('title', 'Tambah Berita')
@section('breadcrumb', 'Pages / Berita / Tambah')
@section('page_title', 'Tambah Berita')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/berita.css') }}">

    <style>
        .berita-form-card {
            background: var(--white);
            border: 1px solid rgba(36, 156, 155, 0.1);
            border-radius: var(--radius);
            padding: 25px;
            box-shadow: var(--shadow);
            max-width: 900px;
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
            background: var(--primary-light);
            color: var(--primary);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
        }

        .berita-form-heading h3 {
            font-size: 17px;
            color: var(--dark);
            margin: 0 0 4px;
            font-weight: 700;
        }

        .berita-form-heading p {
            font-size: 12px;
            color: var(--text);
            margin: 0;
        }

        .berita-form-group {
            margin-bottom: 20px;
        }

        .berita-form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
        }

        .berita-form-group label span {
            color: var(--coral);
        }

        .berita-form-control {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--border);
            border-radius: 9px;
            outline: none;
            font-size: 13px;
            color: var(--dark);
            background: var(--white);
            transition: var(--transition);
            font-family: inherit;
        }

        .berita-form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(36, 156, 155, 0.1);
        }

        .berita-form-control::placeholder {
            color: #aab8b8;
        }

        .berita-form-group textarea {
            min-height: 180px;
            resize: vertical;
            line-height: 1.6;
        }

        .berita-file-info {
            font-size: 11px;
            color: var(--text);
            margin-top: 7px;
        }

        .berita-preview {
            display: none;
            margin-top: 12px;
            max-width: 220px;
            max-height: 150px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid var(--primary-light);
        }

        .berita-form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
            margin-top: 25px;
        }

        .berita-btn-batal,
        .berita-btn-simpan {
            padding: 11px 20px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
        }

        .berita-btn-batal {
            background: var(--light);
            color: var(--text);
            border: 1px solid var(--border);
        }

        .berita-btn-batal:hover {
            background: var(--border);
            color: var(--dark);
        }

        .berita-btn-simpan {
            background: var(--primary);
            color: white;
            border: none;
        }

        .berita-btn-simpan:hover {
            background: var(--primary-dark);
        }

        .berita-error {
            color: #dc3545;
            font-size: 11px;
            margin-top: 6px;
            display: block;
        }

        @media (max-width: 600px) {
            .berita-form-card {
                padding: 18px;
            }

            .berita-form-actions {
                flex-direction: column-reverse;
            }

            .berita-btn-batal,
            .berita-btn-simpan {
                justify-content: center;
                width: 100%;
            }
        }
    </style>
@endpush

@section('content')

<div class="berita-form-card">

    {{-- HEADER FORM --}}
    <div class="berita-form-heading">
        <div class="berita-form-icon">
            <i class="fa-solid fa-newspaper"></i>
        </div>

        <div>
            <h3>Form Tambah Berita</h3>
            <p>Lengkapi informasi berita sekolah di bawah ini.</p>
        </div>
    </div>

    {{-- PESAN ERROR --}}
    @if($errors->any())
        <div style="background: #fff0f0; color: #dc3545; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; font-size: 12px;">
            <strong>Data belum berhasil disimpan.</strong>
            <ul style="margin: 8px 0 0 18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- FORM TAMBAH BERITA --}}
    <form
        action="{{ route('adminprofile.berita.store') }}"
        method="POST"
        enctype="multipart/form-data"
    >
        @csrf

        {{-- JUDUL --}}
        <div class="berita-form-group">
            <label>Judul Berita <span>*</span></label>

            <input
                type="text"
                name="judul"
                class="berita-form-control"
                placeholder="Masukkan judul berita"
                value="{{ old('judul') }}"
                required
            >

            @error('judul')
                <span class="berita-error">{{ $message }}</span>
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
                <option value="Kegiatan" {{ old('kategori') == 'Kegiatan' ? 'selected' : '' }}>Kegiatan</option>
                <option value="Prestasi" {{ old('kategori') == 'Prestasi' ? 'selected' : '' }}>Prestasi</option>
                <option value="Pengumuman" {{ old('kategori') == 'Pengumuman' ? 'selected' : '' }}>Pengumuman</option>
                <option value="Akademik" {{ old('kategori') == 'Akademik' ? 'selected' : '' }}>Akademik</option>
                <option value="Informasi" {{ old('kategori') == 'Informasi' ? 'selected' : '' }}>Informasi</option>
                <option value="Lainnya" {{ old('kategori') == 'Lainnya' ? 'selected' : '' }}>Lainnya</option>
            </select>

            @error('kategori')
                <span class="berita-error">{{ $message }}</span>
            @enderror
        </div>

        {{-- ISI BERITA --}}
        <div class="berita-form-group">
            <label>Isi Berita <span>*</span></label>

            <textarea
                name="isi"
                class="berita-form-control"
                placeholder="Tuliskan isi berita sekolah..."
                required
            >{{ old('isi') }}</textarea>

            @error('isi')
                <span class="berita-error">{{ $message }}</span>
            @enderror
        </div>

        {{-- FOTO --}}
        <div class="berita-form-group">
            <label>Foto Berita</label>

            <input
                type="file"
                name="foto"
                id="fotoBerita"
                class="berita-form-control"
                accept="image/jpeg,image/png,image/jpg,image/webp"
            >

            <p class="berita-file-info">
                <i class="fa-solid fa-circle-info"></i>
                Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.
            </p>

            <img
                id="previewFoto"
                class="berita-preview"
                alt="Preview Foto Berita"
            >

            @error('foto')
                <span class="berita-error">{{ $message }}</span>
            @enderror
        </div>

        {{-- TOMBOL --}}
        <div class="berita-form-actions">

            <a
                href="{{ route('adminprofile.berita.index') }}"
                class="berita-btn-batal"
            >
                <i class="fa-solid fa-arrow-left"></i>
                Batal
            </a>

            <button type="submit" class="berita-btn-simpan">
                <i class="fa-solid fa-floppy-disk"></i>
                Simpan Berita
            </button>

        </div>

    </form>
</div>

@endsection

@push('scripts')
<script>
    // Preview foto sebelum disimpan
    document.getElementById('fotoBerita').addEventListener('change', function(event) {
        const file = event.target.files[0];
        const preview = document.getElementById('previewFoto');

        if (file) {
            preview.src = URL.createObjectURL(file);
            preview.style.display = 'block';
        } else {
            preview.src = '';
            preview.style.display = 'none';
        }
    });
</script>
@endpush

@push('scripts')
    <script src="{{ asset('js/berita.js') }}"></script>
@endpush