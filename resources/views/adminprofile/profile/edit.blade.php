
@extends('layouts.admin')

@section('title', 'Edit Profil Sekolah')
@section('breadcrumb', 'Pages / Profil Sekolah / Edit')
@section('page_title', 'Edit Profil Sekolah')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/edit-profil-sekolah.css') }}">
@endpush

@section('content')

@php
    $dataProfil = $profil ?? null;
@endphp

<div class="edit-school-page">

    {{-- HEADER HALAMAN --}}
    <div class="edit-page-header">
        <div>
            <span class="header-label">PENGATURAN SEKOLAH</span>
        </div>
    </div>

    {{-- PESAN ERROR --}}
    @if ($errors->any())
        <div class="validation-alert">
            <div class="alert-icon">
                <i class="fa-solid fa-circle-exclamation"></i>
            </div>

            <div>
                <strong>Periksa kembali data yang dimasukkan.</strong>

                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- FORM EDIT PROFIL --}}
    <form
        action="{{ route('adminprofile.profil.update', $dataProfil?->id ?? 0) }}"
        method="POST"
        enctype="multipart/form-data"
        class="edit-profile-form"
    >
        @csrf
        @method('PUT')

        {{-- IDENTITAS SEKOLAH --}}
        <div class="form-section">

            <div class="form-section-heading">
                <div class="form-heading-icon">
                    <i class="fa-solid fa-school"></i>
                </div>

                <div>
                    <h3>Identitas Sekolah</h3>
                    <p>Informasi dasar mengenai identitas sekolah.</p>
                </div>
            </div>

            <div class="form-grid">

                {{-- KOLOM KIRI --}}
                <div class="form-column">

                    <div class="form-group">
                        <label for="nama_sekolah">
                            Nama Sekolah <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="nama_sekolah"
                            name="nama_sekolah"
                            value="{{ old('nama_sekolah', $dataProfil?->nama_sekolah) }}"
                            placeholder="Contoh: SDN 8 Panjalu"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="slogan">Slogan Sekolah</label>

                        <input
                            type="text"
                            id="slogan"
                            name="slogan"
                            value="{{ old('slogan', $dataProfil?->slogan) }}"
                            placeholder="Contoh: Membangun Generasi Cerdas"
                        >
                    </div>

                    <div class="form-group">
                        <label for="tahun_berdiri">Tahun Berdiri</label>

                        <input
                            type="number"
                            id="tahun_berdiri"
                            name="tahun_berdiri"
                            value="{{ old('tahun_berdiri', $dataProfil?->tahun_berdiri) }}"
                            placeholder="Contoh: 2000"
                            min="1800"
                            max="2100"
                        >
                    </div>

                </div>

                {{-- KOLOM KANAN --}}
                <div class="form-column">

                    <div class="form-group">
                        <label for="deskripsi">Deskripsi Sekolah</label>

                        <textarea
                            id="deskripsi"
                            name="deskripsi"
                            rows="7"
                            placeholder="Tuliskan deskripsi singkat mengenai sekolah..."
                        >{{ old('deskripsi', $dataProfil?->deskripsi) }}</textarea>
                    </div>

                </div>

            </div>
        </div>

        {{-- INFORMASI KONTAK --}}
        <div class="form-section">

            <div class="form-section-heading">
                <div class="form-heading-icon orange">
                    <i class="fa-solid fa-address-book"></i>
                </div>

                <div>
                    <h3>Informasi Kontak</h3>
                    <p>Alamat dan informasi komunikasi sekolah.</p>
                </div>
            </div>

            <div class="form-grid">

                <div class="form-column">

                    <div class="form-group">
                        <label for="alamat">Alamat Lengkap</label>

                        <textarea
                            id="alamat"
                            name="alamat"
                            rows="4"
                            placeholder="Masukkan alamat lengkap sekolah..."
                        >{{ old('alamat', $dataProfil?->alamat) }}</textarea>
                    </div>

                </div>

                <div class="form-column">

                    <div class="form-group">
                        <label for="telepon">Nomor Telepon</label>

                        <input
                            type="text"
                            id="telepon"
                            name="telepon"
                            value="{{ old('telepon', $dataProfil?->telepon) }}"
                            placeholder="Contoh: 0265xxxxxx"
                        >
                    </div>

                    <div class="form-group">
                        <label for="email">Email Sekolah</label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email', $dataProfil?->email) }}"
                            placeholder="Contoh: sekolah@gmail.com"
                        >
                    </div>

                </div>

            </div>
        </div>

        {{-- MEDIA SOSIAL --}}
        <div class="form-section">

            <div class="form-section-heading">
                <div class="form-heading-icon purple">
                    <i class="fa-solid fa-share-nodes"></i>
                </div>

                <div>
                    <h3>Media Sosial</h3>
                    <p>Tambahkan tautan media sosial resmi sekolah.</p>
                </div>
            </div>

            <div class="form-grid">

                <div class="form-column">

                    <div class="form-group">
                        <label for="instagram">
                            <i class="fa-brands fa-instagram social-label instagram"></i>
                            Link Instagram
                        </label>

                        <input
                            type="url"
                            id="instagram"
                            name="instagram"
                            value="{{ old('instagram', $dataProfil?->instagram) }}"
                            placeholder="https://instagram.com/..."
                        >
                    </div>

                    <div class="form-group">
                        <label for="facebook">
                            <i class="fa-brands fa-facebook social-label facebook"></i>
                            Link Facebook
                        </label>

                        <input
                            type="url"
                            id="facebook"
                            name="facebook"
                            value="{{ old('facebook', $dataProfil?->facebook) }}"
                            placeholder="https://facebook.com/..."
                        >
                    </div>

                </div>

                <div class="form-column">

                    <div class="form-group">
                        <label for="youtube">
                            <i class="fa-brands fa-youtube social-label youtube"></i>
                            Link YouTube
                        </label>

                        <input
                            type="url"
                            id="youtube"
                            name="youtube"
                            value="{{ old('youtube', $dataProfil?->youtube) }}"
                            placeholder="https://youtube.com/..."
                        >
                    </div>

                </div>

            </div>
        </div>

        {{-- FOTO DAN LOGO SEKOLAH --}}
        <div class="form-section">

            <div class="form-section-heading">
                <div class="form-heading-icon coral">
                    <i class="fa-solid fa-images"></i>
                </div>

                <div>
                    <h3>Logo dan Foto Sekolah</h3>
                    <p>Kelola gambar identitas dan foto utama sekolah.</p>
                </div>
            </div>

            <div class="upload-grid">

                {{-- LOGO SEKOLAH --}}
                <div class="upload-card">

                    <div class="upload-card-heading">
                        <i class="fa-solid fa-school"></i>
                        <h4>Logo Sekolah</h4>
                    </div>

                    <div class="image-preview logo-preview" id="logoPreview">
                        @if($dataProfil?->logo)
                            <img
                                src="{{ asset('storage/' . $dataProfil->logo) }}"
                                alt="Logo Sekolah"
                                id="logoPreviewImage"
                            >
                        @else
                            <div class="empty-preview" id="logoPlaceholder">
                                <i class="fa-solid fa-image"></i>
                                <span>Belum ada logo</span>
                            </div>
                        @endif
                    </div>

                    <label for="logo" class="upload-button">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        Pilih Logo
                    </label>

                    <input
                        type="file"
                        name="logo"
                        id="logo"
                        accept="image/*"
                        class="file-input"
                    >

                    <small>Format gambar: JPG, JPEG, PNG. Kosongkan jika tidak ingin mengubah logo.</small>

                </div>

                {{-- FOTO UTAMA --}}
                <div class="upload-card">

                    <div class="upload-card-heading">
                        <i class="fa-solid fa-image"></i>
                        <h4>Foto Utama Sekolah</h4>
                    </div>

                    <div class="image-preview school-photo-preview" id="photoPreview">
                        @if($dataProfil?->foto_sekolah)
                            <img
                                src="{{ asset('storage/' . $dataProfil->foto_sekolah) }}"
                                alt="Foto Sekolah"
                                id="photoPreviewImage"
                            >
                        @else
                            <div class="empty-preview" id="photoPlaceholder">
                                <i class="fa-solid fa-images"></i>
                                <span>Belum ada foto sekolah</span>
                            </div>
                        @endif
                    </div>

                    <label for="foto_sekolah" class="upload-button">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        Pilih Foto
                    </label>

                    <input
                        type="file"
                        name="foto_sekolah"
                        id="foto_sekolah"
                        accept="image/*"
                        class="file-input"
                    >

                    <small>Gunakan foto lingkungan atau bangunan sekolah. Kosongkan jika tidak ingin mengubah foto.</small>

                </div>

            </div>
        </div>

        {{-- TOMBOL AKSI --}}
        <div class="form-actions">

            <a href="{{ route('adminprofile.profil.index') }}" class="btn-cancel">
                <i class="fa-solid fa-xmark"></i>
                Batal
            </a>

            <button type="submit" class="btn-save">
                <i class="fa-solid fa-floppy-disk"></i>
                Simpan Perubahan
            </button>

        </div>

    </form>

</div>

@endsection

@push('scripts')
    <script src="{{ asset('js/edit-profil-sekolah.js') }}"></script>
@endpush
