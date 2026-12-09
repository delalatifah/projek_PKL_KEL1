@extends('layouts.kesiswaan')

@section('title', 'Pengaturan Semester & Sinkronisasi')
@section('page_title', 'Pengaturan Semester & Sinkronisasi Modul')
@section('page_subtitle', 'Atur penguncian arsip semester lama dan sinkronisasi data dengan Admin serta Kepegawaian')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_tahun_ajaran.css') }}">
@endpush

@section('content')
<div class="ta-subpage-wrap">
    <div class="ta-subpage-nav">
        <a href="{{ route('kesiswaan.tahun_ajaran.index') }}" class="ta-back-link">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Tahun Ajaran</span>
        </a>
    </div>

    <form method="POST" action="{{ route('kesiswaan.tahun_ajaran.pengaturan.update') }}" class="ta-main-card">
        @csrf
        <div class="ta-panel-head">
            <div class="ta-panel-icon"><i class="fa-solid fa-sliders"></i></div>
            <div>
                <h2>Konfigurasi Semester Berjalan ({{ $taAktif ? "{$taAktif->tahun} {$taAktif->semester}" : 'Aktif' }})</h2>
                <p>Sinkronisasi lintas modul Kesiswaan, Kepegawaian, dan Super Admin Claver</p>
            </div>
        </div>

        <div style="display:grid; gap:12px; margin-bottom:16px;">
            <label class="ta-check-card">
                <input type="checkbox" name="kunci_arsip_otomatis" value="1" {{ !empty($pengaturan['kunci_arsip_otomatis']) ? 'checked' : '' }}>
                <span>Kunci otomatis arsip semester sebelumnya saat semester baru diaktifkan</span>
            </label>

            <label class="ta-check-card">
                <input type="checkbox" name="sinkron_kepegawaian" value="1" {{ !empty($pengaturan['sinkron_kepegawaian']) ? 'checked' : '' }}>
                <span>Sinkronkan periode tugas Wali Kelas & GTK aktif dengan modul Kepegawaian</span>
            </label>

            <label class="ta-check-card">
                <input type="checkbox" name="sinkron_admin" value="1" {{ !empty($pengaturan['sinkron_admin']) ? 'checked' : '' }}>
                <span>Sinkronkan kalender akademik & status tahun pelajaran dengan Super Admin Claver</span>
            </label>
        </div>

        <div>
            <label class="ta-label">Catatan Kurikulum / Kalender Akademik</label>
            <input type="text" name="catatan_kalender" value="{{ $pengaturan['catatan_kalender'] ?? '' }}"
                   class="ta-search-input" style="width:100%;">
        </div>

        <div class="ta-form-actions">
            <a href="{{ route('kesiswaan.tahun_ajaran.index') }}" class="ta-btn-outline">Batal</a>
            <button type="submit" class="ta-btn-primary">
                <i class="fa-solid fa-check"></i>
                <span>Simpan Pengaturan</span>
            </button>
        </div>
    </form>
</div>
@endsection