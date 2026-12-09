@extends('layouts.kepegawaian-claver')

@section('title', 'Edit Data Tendik')
@section('page_title', 'Edit Data Tenaga Kependidikan')
@section('page_subtitle', 'Perbarui profil pegawai, jabatan unit kerja, atau berkas SK')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/guru_form.css') }}">
@endpush

@section('content')
<div class="kg-form-card">
    <div class="kg-form-header">
        <h3>Edit: {{ $tendik->nama_lengkap }}</h3>
        <a href="{{ route('kepegawaian.tendik.index') }}" class="kg-btn-back">← Kembali</a>
    </div>

    @if($errors->any())
        <div style="background:#FEE2E2; border:1px solid #FCA5A5; color:#991B1B; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px;">
            <strong>Gagal menyimpan perubahan:</strong>
            <ul style="margin:6px 0 0 18px; padding:0;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('kepegawaian.tendik.update', $tendik->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="kg-grid-3">
            <div class="kg-field">
                <label>Nama Lengkap &amp; Gelar *</label>
                <input type="text" name="nama_lengkap" class="kg-input" value="{{ old('nama_lengkap', $tendik->nama_lengkap) }}" required>
            </div>
            <div class="kg-field">
                <label>Jenis Kelamin *</label>
                <select name="id_jenis_kelamin" class="kg-input" required>
                    <option value="">-- Pilih Jenis Kelamin --</option>
                    @foreach($jenisKelamin as $jk)
                        <option value="{{ $jk->id_jenis_kelamin }}" {{ old('id_jenis_kelamin', $tendik->id_jenis_kelamin) == $jk->id_jenis_kelamin ? 'selected' : '' }}>
                            {{ $jk->nama_jenis_kelamin ?? $jk->jenis_kelamin ?? $jk->keterangan ?? 'ID ' . $jk->id_jenis_kelamin }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="kg-field">
                <label>Jabatan / Jenis Tendik *</label>
                <select name="jenis_ptk" class="kg-input" required>
                    @foreach(['Tenaga Administrasi', 'Pustakawan', 'Laboran', 'Teknisi', 'Petugas Layanan Khusus'] as $jab)
                        <option value="{{ $jab }}" {{ old('jenis_ptk', $tendik->jenis_ptk) === $jab ? 'selected' : '' }}>{{ $jab }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="kg-grid-3">
            <div class="kg-field">
                <label>NIP</label>
                <input type="text" name="nip" class="kg-input" value="{{ old('nip', $tendik->nip) }}">
            </div>
            <div class="kg-field">
                <label>NUPTK</label>
                <input type="text" name="nuptk" class="kg-input" value="{{ old('nuptk', $tendik->nuptk) }}">
            </div>
            <div class="kg-field">
                <label>Status Kepegawaian *</label>
                <select name="status_kepegawaian" class="kg-input">
                    <option value="PNS" {{ old('status_kepegawaian', $tendik->status_kepegawaian) === 'PNS' ? 'selected' : '' }}>PNS</option>
                    <option value="PPPK" {{ old('status_kepegawaian', $tendik->status_kepegawaian) === 'PPPK' ? 'selected' : '' }}>PPPK</option>
                    <option value="PTY / Honor" {{ !in_array(old('status_kepegawaian', $tendik->status_kepegawaian), ['PNS', 'PPPK']) ? 'selected' : '' }}>PTY / Honor</option>
                </select>
            </div>
        </div>

        <div class="kg-grid-3">
            <div class="kg-field">
                <label>Pangkat / Golongan</label>
                <input type="text" name="pangkat_golongan" class="kg-input" value="{{ old('pangkat_golongan', $tendik->pangkat_golongan) }}">
            </div>
            <div class="kg-field">
                <label>Unit Kerja / Tugas Spesifik</label>
                <input type="text" name="tugas_tambahan" class="kg-input" value="{{ old('tugas_tambahan', $tendik->tugas_tambahan) }}">
            </div>
            <div class="kg-field">
                <label>TMT Pengangkatan</label>
                <input type="date" name="tmt_pengangkatan" class="kg-input"
                       value="{{ old('tmt_pengangkatan', $tendik->tmt_pengangkatan ? \Carbon\Carbon::parse($tendik->tmt_pengangkatan)->format('Y-m-d') : '') }}">
            </div>
        </div>

        <div class="kg-grid-2">
            <div class="kg-field">
                <label>Nomor SK Pengangkatan</label>
                <input type="text" name="sk_pengangkatan" class="kg-input" value="{{ old('sk_pengangkatan', $tendik->sk_pengangkatan) }}">
            </div>
            <div class="kg-field">
                <label>Ganti Foto / Dokumen SK (Opsional)</label>
                <input type="file" name="file_sk" class="kg-input" accept=".pdf,.jpg,.jpeg,.png">
            </div>
        </div>

        <div class="kg-form-actions">
            <a href="{{ route('kepegawaian.tendik.index') }}" class="kg-btn-back">Batal</a>
            <button type="submit" class="kg-btn-save">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection