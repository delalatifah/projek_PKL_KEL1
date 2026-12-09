@extends('layouts.kesiswaan')

@section('title', 'Edit Tahun Ajaran ' . $ta->tahun)
@section('page_title', 'Edit & Kelola Tahun Ajaran')
@section('page_subtitle', 'Perbarui periode efektif kalender akademik dan informasi semester berjalan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_tahun_ajaran.css') }}">
@endpush

@section('content')
<div class="ta-subpage-wrap">
    <div class="ta-subpage-nav">
        <a href="{{ route('kesiswaan.tahun_ajaran.index') }}" class="ta-back-link">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Daftar Tahun Ajaran</span>
        </a>
    </div>

    <form method="POST" action="{{ route('kesiswaan.tahun_ajaran.update', $ta->id) }}" class="ta-main-card">
        @csrf
        @method('PUT')

        <div class="ta-panel-head">
            <div class="ta-panel-icon"><i class="fa-solid fa-calendar-check"></i></div>
            <div>
                <h2>Kelola TA {{ $ta->tahun }} — Semester {{ $ta->semester }}</h2>
                <p>Perubahan tanggal efektif otomatis tersinkronisasi ke seluruh modul</p>
            </div>
        </div>

        <div class="ta-grid-2">
            <div>
                <label class="ta-label">Tahun Pelajaran <span style="color:#DC2626;">*</span></label>
                <input type="text" name="tahun" value="{{ old('tahun', $ta->tahun) }}" required class="ta-search-input" style="width:100%;">
            </div>

            <div>
                <label class="ta-label">Semester <span style="color:#DC2626;">*</span></label>
                <select name="semester" class="ta-search-input" style="width:100%;">
                    <option value="Ganjil" {{ old('semester', $ta->semester) === 'Ganjil' ? 'selected' : '' }}>Ganjil (1)</option>
                    <option value="Genap" {{ old('semester', $ta->semester) === 'Genap' ? 'selected' : '' }}>Genap (2)</option>
                </select>
            </div>

            <div>
                <label class="ta-label">Tanggal Mulai Efektif</label>
                <input type="date" name="tanggal_mulai"
                       value="{{ old('tanggal_mulai', optional($ta->tanggal_mulai ?? $ta->tgl_mulai)->format('Y-m-d')) }}"
                       class="ta-search-input" style="width:100%;">
            </div>

            <div>
                <label class="ta-label">Tanggal Selesai Efektif</label>
                <input type="date" name="tanggal_selesai"
                       value="{{ old('tanggal_selesai', optional($ta->tanggal_selesai ?? $ta->tgl_selesai)->format('Y-m-d')) }}"
                       class="ta-search-input" style="width:100%;">
            </div>
        </div>

        <div class="ta-form-actions">
            <a href="{{ route('kesiswaan.tahun_ajaran.index') }}" class="ta-btn-outline">Batal</a>
            <button type="submit" class="ta-btn-primary">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>
</div>
@endsection