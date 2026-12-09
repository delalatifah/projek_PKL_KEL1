@extends('layouts.kepegawaian-claver')

@section('title', 'Tambah Data Tendik')
@section('page_title', 'Tambah Tenaga Kependidikan Baru')
@section('page_subtitle', 'Input biodata staf Tata Usaha, pustakawan, laboran, teknisi, atau petugas layanan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/guru_form.css') }}">
@endpush

@section('content')
<div class="kg-form-card">
    <div class="kg-form-header">
        <h3>Formulir Tenaga Kependidikan Baru</h3>
        <a href="{{ route('kepegawaian.tendik.index') }}" class="kg-btn-back">← Kembali</a>
    </div>

    @if($errors->any())
        <div style="background:#FEE2E2; border:1px solid #FCA5A5; color:#991B1B; padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px;">
            <strong>Gagal menyimpan data:</strong>
            <ul style="margin:6px 0 0 18px; padding:0;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('kepegawaian.tendik.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="kg-grid-3">
            <div class="kg-field">
                <label>Nama Lengkap &amp; Gelar *</label>
                <input type="text" name="nama_lengkap" class="kg-input" value="{{ old('nama_lengkap') }}" required placeholder="Contoh: Rina Nurhayati, S.Kom">
            </div>
            <div class="kg-field">
                <label>Jenis Kelamin *</label>
                <select name="id_jenis_kelamin" class="kg-input" required>
                    <option value="">-- Pilih Jenis Kelamin --</option>
                    @foreach($jenisKelamin as $jk)
                        <option value="{{ $jk->id_jenis_kelamin }}" {{ old('id_jenis_kelamin') == $jk->id_jenis_kelamin ? 'selected' : '' }}>
                            {{ $jk->nama_jenis_kelamin ?? $jk->jenis_kelamin ?? $jk->keterangan ?? 'ID ' . $jk->id_jenis_kelamin }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="kg-field">
                <label>Jabatan / Jenis Tendik *</label>
                <select name="jenis_ptk" class="kg-input" required>
                    <option value="Tenaga Administrasi" {{ old('jenis_ptk') === 'Tenaga Administrasi' ? 'selected' : '' }}>Tenaga Administrasi (TU)</option>
                    <option value="Pustakawan" {{ old('jenis_ptk') === 'Pustakawan' ? 'selected' : '' }}>Pustakawan</option>
                    <option value="Laboran" {{ old('jenis_ptk') === 'Laboran' ? 'selected' : '' }}>Laboran</option>
                    <option value="Teknisi" {{ old('jenis_ptk') === 'Teknisi' ? 'selected' : '' }}>Teknisi / Operator IT</option>
                    <option value="Petugas Layanan Khusus" {{ old('jenis_ptk') === 'Petugas Layanan Khusus' ? 'selected' : '' }}>Petugas Layanan Khusus (Satpam / Kebersihan)</option>
                </select>
            </div>
        </div>

        <div class="kg-grid-3">
            <div class="kg-field">
                <label>NIP (Jika ASN)</label>
                <input type="text" name="nip" class="kg-input" value="{{ old('nip') }}" placeholder="198908212019032011">
            </div>
            <div class="kg-field">
                <label>NUPTK</label>
                <input type="text" name="nuptk" class="kg-input" value="{{ old('nuptk') }}" placeholder="Opsional">
            </div>
            <div class="kg-field">
                <label>Status Kepegawaian *</label>
                <select name="status_kepegawaian" class="kg-input">
                    <option value="PNS" {{ old('status_kepegawaian') === 'PNS' ? 'selected' : '' }}>PNS</option>
                    <option value="PPPK" {{ old('status_kepegawaian') === 'PPPK' ? 'selected' : '' }}>PPPK</option>
                    <option value="PTY / Honor" {{ old('status_kepegawaian') === 'PTY / Honor' ? 'selected' : '' }}>PTY / Honor</option>
                </select>
            </div>
        </div>

        <div class="kg-grid-3">
            <div class="kg-field">
                <label>Pangkat / Golongan</label>
                <input type="text" name="pangkat_golongan" class="kg-input" value="{{ old('pangkat_golongan') }}" placeholder="Contoh: III/c atau IX">
            </div>
            <div class="kg-field">
                <label>Unit Kerja / Tugas Spesifik</label>
                <input type="text" name="tugas_tambahan" class="kg-input" value="{{ old('tugas_tambahan') }}" placeholder="Contoh: Kepala Tata Usaha / Bendahara">
            </div>
            <div class="kg-field">
                <label>TMT Pengangkatan</label>
                <input type="date" name="tmt_pengangkatan" class="kg-input" value="{{ old('tmt_pengangkatan') }}">
            </div>
        </div>

        <div class="kg-grid-2">
            <div class="kg-field">
                <label>Nomor SK Pengangkatan</label>
                <input type="text" name="sk_pengangkatan" class="kg-input" value="{{ old('sk_pengangkatan') }}" placeholder="Contoh: 421.3/145-SK/2026">
            </div>
            <div class="kg-field">
                <label>Unggah Foto / Dokumen SK (PDF/JPG/PNG)</label>
                <input type="file" name="file_sk" class="kg-input" accept=".pdf,.jpg,.jpeg,.png">
            </div>
        </div>

        <div class="kg-form-actions">
            <a href="{{ route('kepegawaian.tendik.index') }}" class="kg-btn-back">Batal</a>
            <button type="submit" class="kg-btn-save">Simpan Data Tendik</button>
        </div>
    </form>
</div>
@endsection