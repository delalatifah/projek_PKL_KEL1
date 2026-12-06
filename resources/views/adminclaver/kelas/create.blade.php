@extends('layouts.admin-claver')

@section('title', 'Buat Rombongan Belajar')
@section('page_title', 'Buat Rombongan Belajar Baru')
@section('page_subtitle', 'Tambahkan kelas baru, ruangan, kapasitas kursi, dan wali kelas pengampu')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/gtk/gtk_action.css') }}">
@endpush

@section('content')
<div class="ga-page-wrap">

    <div class="ga-topbar-nav anim-fade-up">
        <div class="ga-breadcrumb">
            <a href="{{ route('adminclaver.kelas.index') }}">Manajemen Data Kelas &amp; Rombel</a>
            <span>/</span>
            <strong>Buat Rombel</strong>
        </div>

        <a href="{{ route('adminclaver.kelas.index') }}" class="btn-ga-back">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali</span>
        </a>
    </div>

    @if($errors->any())
        <div class="ga-alert-error anim-fade-up">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>
                <strong>Periksa kembali isian formulir:</strong>
                <ul>
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('adminclaver.kelas.store') }}" class="ga-form-layout">
        @csrf

        <section class="ga-card anim-fade-up">
            <div class="ga-card-head">
                <div class="ga-head-icon teal"><i class="fa-solid fa-chalkboard"></i></div>
                <div>
                    <h3>Informasi Rombongan Belajar</h3>
                    <p>Pilih tahun ajaran, tingkat kelas, nama rombel, ruang belajar, kapasitas, dan wali kelas</p>
                </div>
            </div>

            <div class="ga-grid-2">
                <div class="ga-field">
                    <label for="tahun_ajaran_id">Tahun Ajaran <span class="req">*</span></label>
                    <select id="tahun_ajaran_id" name="tahun_ajaran_id" required>
                        @foreach($tahunAjaranList as $ta)
                            <option value="{{ $ta->id }}" {{ old('tahun_ajaran_id', $taAktif?->id) == $ta->id ? 'selected' : '' }}>
                                {{ $ta->tahun }} {{ $ta->is_aktif ? '(Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="ga-field">
                    <label for="tingkat">Tingkat Kelas (SD) <span class="req">*</span></label>
                    <select id="tingkat" name="tingkat" required>
                        @for($t = 1; $t <= 6; $t++)
                            <option value="{{ $t }}" {{ old('tingkat') == $t ? 'selected' : '' }}>Kelas {{ $t }}</option>
                        @endfor
                    </select>
                </div>

                <div class="ga-field">
                    <label for="nama_kelas">Nama Kelas / Rombel <span class="req">*</span></label>
                    <input type="text" id="nama_kelas" name="nama_kelas" value="{{ old('nama_kelas') }}" placeholder="Contoh: Kelas 1 atau Kelas 1A" required>
                </div>

                <div class="ga-field">
                    <label for="ruangan">Lokasi / Kode Ruangan</label>
                    <input type="text" id="ruangan" name="ruangan" value="{{ old('ruangan') }}" placeholder="Contoh: Gedung Utama • R-01">
                </div>

                <div class="ga-field">
                    <label for="kapasitas">Kapasitas Kursi Siswa <span class="req">*</span></label>
                    <input type="number" id="kapasitas" name="kapasitas" value="{{ old('kapasitas', 30) }}" min="1" max="60" required>
                </div>

                <div class="ga-field">
                    <label for="wali_kelas_id">Wali Kelas</label>
                    <select id="wali_kelas_id" name="wali_kelas_id">
                        <option value="">-- Belum Ditentukan --</option>
                        @foreach($guruList as $gr)
                            <option value="{{ $gr->id }}" {{ old('wali_kelas_id') == $gr->id ? 'selected' : '' }}>
                                {{ $gr->nama_lengkap }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="ga-field ga-col-span-2">
                    <label for="ketua_kelas">Nama Ketua Kelas (Opsional)</label>
                    <input type="text" id="ketua_kelas" name="ketua_kelas" value="{{ old('ketua_kelas') }}" placeholder="Nama lengkap ketua kelas">
                </div>
            </div>
        </section>

        <div class="ga-form-footer anim-fade-up">
            <a href="{{ route('adminclaver.kelas.index') }}" class="btn-ga-cancel">Batal</a>
            <button type="submit" class="btn-ga-submit">
                <i class="fa-solid fa-check"></i>
                <span>Simpan Rombel</span>
            </button>
        </div>
    </form>

</div>
@endsection