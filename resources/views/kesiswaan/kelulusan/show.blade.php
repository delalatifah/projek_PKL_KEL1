@extends('layouts.kesiswaan')

@section('title', 'Detail Kelulusan & Alumni SD')
@section('page_title', 'Detail Data Kelulusan & Alumni SD')
@section('page_subtitle', 'Kelola rencana sekolah lanjutan (SMP/MTs), nomor seri ijazah, serta pengesahan status lulus')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_kelulusan.css') }}">
@endpush

@section('content')
<div class="kl-center-card kl-center-card--narrow">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; border-bottom:1px solid #E2E8F0; padding-bottom:16px; margin-bottom:20px; flex-wrap:wrap;">
        <div>
            <span class="kl-status-badge {{ $record['badge_class'] }}" style="margin-bottom:6px;">
                {{ $record['status_label'] }}
            </span>
            <h2 style="margin:0; font-size:20px; font-weight:800; color:#0F172A;">{{ $record['nama_lengkap'] }}</h2>
            <p style="margin:4px 0 0; font-size:13px; color:#64748B;">NISN: {{ $record['nisn'] }} • {{ $record['rombel_label'] }}</p>
        </div>

        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('kesiswaan.kelulusan.dokumen', $record['id']) }}" class="kl-btn-primary">
                Cetak {{ $record['aksi_2'] }}
            </a>
            <a href="{{ route('kesiswaan.kelulusan.index') }}"
               style="padding:10px 16px; border-radius:11px; background:#F1F5F9; color:#334155; text-decoration:none; font-size:13px; font-weight:700;">
                Kembali
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('kesiswaan.kelulusan.update', $record['id']) }}">
        @csrf
        @method('PUT')

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin-bottom:20px;">
            <div>
                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Status Kelulusan *</label>
                <select name="status_kelulusan" style="width:100%; padding:10px 12px; border:1px solid #CBD5E1; border-radius:10px; font-weight:700;">
                    <option value="Aktif" {{ !$record['is_lulus'] ? 'selected' : '' }}>Calon Lulusan (Kelas VI Aktif)</option>
                    <option value="Lulus" {{ $record['is_lulus'] ? 'selected' : '' }}>Lulus (Alumni SD)</option>
                </select>
            </div>

            <div>
                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Tanggal Kelulusan / Estimasi *</label>
                <input type="date" name="tanggal_lulus" value="{{ $record['tanggal_lulus'] }}" required
                       style="width:100%; padding:10px 12px; border:1px solid #CBD5E1; border-radius:10px;">
            </div>

            <div>
                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Nomor Seri Ijazah</label>
                <input type="text" name="no_ijazah" value="{{ $record['no_ijazah'] }}" placeholder="DN-02/D-SD/K13/0491821"
                       style="width:100%; padding:10px 12px; border:1px solid #CBD5E1; border-radius:10px;">
            </div>

            <div>
                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Sekolah Lanjutan (SMP / MTs) *</label>
                <input type="text" name="sekolah_lanjutan" value="{{ $record['sekolah_lanjutan'] }}" required
                       placeholder="Contoh: SMPN 1 Panjalu"
                       style="width:100%; padding:10px 12px; border:1px solid #CBD5E1; border-radius:10px;">
            </div>
        </div>

        <button type="submit" class="kl-btn-primary">
            Simpan Perubahan Data Kelulusan
        </button>
    </form>
</div>
@endsection