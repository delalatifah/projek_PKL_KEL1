@extends('layouts.kepegawaian-claver')

@section('title', 'Tambah Riwayat SK Kepegawaian')
@section('page_title', 'Tambah Riwayat SK Kepegawaian')
@section('page_subtitle', 'Catat kenaikan pangkat/golongan, KGB, tugas tambahan, atau sertifikasi PTK')

@push('styles')
<style>
    .rk-form-wrap {
        max-width: 720px;
        margin: 0 auto;
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        padding: 20px;
    }
    .rk-form-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
    }
    .btn-rk-back {
        flex: 0 0 auto;
        width: auto;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 10px;
        border: 1px solid #d1d5db;
        background: #ffffff;
        color: #374151;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
    }
    .rk-field {
        margin-bottom: 14px;
    }
    .rk-field label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 6px;
        color: #1f2937;
    }
    .rk-field input,
    .rk-field select {
        width: 100%;
        padding: 9px 12px;
        border: 1px solid #d1d5db;
        border-radius: 10px;
        font-size: 13.5px;
    }
    .rk-row-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }
    .rk-form-foot {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 18px;
    }
    @media (max-width: 640px) {
        .rk-row-2 {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="kpg-riwayat-page">

    @if($errors->any())
        <div style="max-width: 720px; margin: 0 auto 14px; padding: 12px 16px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b;">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rk-form-wrap">
        <div class="rk-form-head">
            <h4 style="margin: 0;">Form Tambah Riwayat SK</h4>
            <a href="{{ route('kepegawaian.riwayat.index', ['ptk' => $selectedKey]) }}" class="btn-rk-back">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali</span>
            </a>
        </div>

        <form method="POST" action="{{ route('kepegawaian.riwayat.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="rk-field">
                <label>Profil PTK</label>
                <select name="ptk_key" required>
                    @foreach($opsiPtk as $op)
                        <option value="{{ $op['key'] }}" {{ old('ptk_key', $selectedKey) === $op['key'] ? 'selected' : '' }}>
                            {{ $op['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="rk-row-2">
                <div class="rk-field">
                    <label>Kategori Tab</label>
                    <select name="kategori" required>
                        <option value="kepangkatan" {{ old('kategori') === 'kepangkatan' ? 'selected' : '' }}>Kepangkatan</option>
                        <option value="kgb" {{ old('kategori') === 'kgb' ? 'selected' : '' }}>Gaji Berkala (KGB)</option>
                        <option value="sertifikasi" {{ old('kategori') === 'sertifikasi' ? 'selected' : '' }}>Sertifikasi &amp; Diklat</option>
                    </select>
                </div>

                <div class="rk-field">
                    <label>Label Badge</label>
                    <input type="text" name="badge_label" value="{{ old('badge_label') }}"
                           placeholder="Misal: Kenaikan Pangkat / KGB / Sertifikat Pendidik" required>
                </div>
            </div>

            <div class="rk-field">
                <label>Judul Riwayat / SK</label>
                <input type="text" name="judul" value="{{ old('judul') }}"
                       placeholder="Misal: Pembina — Golongan Ruang IV/a" required>
            </div>

            <div class="rk-field">
                <label>Detail No. SK / Pejabat / Beban Jam</label>
                <input type="text" name="subjudul" value="{{ old('subjudul') }}"
                       placeholder="Misal: No. SK: 823.4/112-BKD/2025 • Pejabat Penetap: Gubernur Jawa Barat">
            </div>

            <div class="rk-row-2">
                <div class="rk-field">
                    <label>Tanggal TMT / Kejadian</label>
                    <input type="date" name="tanggal_kejadian" value="{{ old('tanggal_kejadian', date('Y-m-d')) }}">
                </div>

                <div class="rk-field">
                    <label>Label Periode / TMT (Opsional)</label>
                    <input type="text" name="periode_label" value="{{ old('periode_label') }}"
                           placeholder="Misal: TMT: 01 Oktober 2025 atau TA 2024/2025">
                </div>
            </div>

            <div class="rk-row-2">
                <div class="rk-field">
                    <label>Upload Dokumen SK / Sertifikat (PDF/JPG/PNG)</label>
                    <input type="file" name="file_dokumen" accept=".pdf,.jpg,.jpeg,.png">
                </div>

                <div class="rk-field">
                    <label>Teks Link Dokumen</label>
                    <input type="text" name="link_label" value="{{ old('link_label') }}"
                           placeholder="Misal: Unduh SK (PDF) atau Lihat Sertifikat">
                </div>
            </div>

            <div class="rk-form-foot">
                <a href="{{ route('kepegawaian.riwayat.index', ['ptk' => $selectedKey]) }}" class="btn-rk-back">Batal</a>
                <button type="submit" class="btn-rk-primary">Simpan Riwayat</button>
            </div>
        </form>
    </div>

</div>
@endsection