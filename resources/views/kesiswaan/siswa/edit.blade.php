@extends('layouts.kesiswaan')

@section('title', 'Edit F-PD ' . $siswa->nama_lengkap)
@section('page_title', 'Edit Formulir Peserta Didik (F-PD)')
@section('page_subtitle', 'Pembaruan NIK, NISN, rombel aktif, orang tua/wali, serta status bantuan PIP/KIP')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_siswa.css') }}">
@endpush

@section('content')
<div class="fpd-form-wrap">

    <div class="fpd-subpage-nav">
        <a href="{{ route('kesiswaan.siswa.index') }}" class="fpd-back-link">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Daftar Siswa F-PD</span>
        </a>

        <a href="{{ route('kesiswaan.siswa.show', $siswa->id) }}" class="fpd-back-link">
            <i class="fa-regular fa-eye"></i>
            <span>Lihat Pratinjau F-PD</span>
        </a>
    </div>

    @if($errors->any())
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:14px 18px; border-radius:12px; margin-bottom:16px; font-size:13px;">
            <strong>Periksa kembali isian Formulir F-PD:</strong>
            <ul style="margin:6px 0 0 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('kesiswaan.siswa.update', $siswa->id) }}">
        @csrf
        @method('PUT')

        {{-- BAGIAN A: IDENTITAS PESERTA DIDIK --}}
        <div class="fpd-form-card">
            <div class="fpd-sec-head">
                <div class="fpd-sec-icon teal"><i class="fa-solid fa-user-pen"></i></div>
                <div>
                    <h3>A. Identitas Peserta Didik — {{ $siswa->nama_lengkap }}</h3>
                    <p>Pastikan 16 digit NIK & 10 digit NISN sesuai dengan dokumen Dukcapil & Dapodik</p>
                </div>
            </div>

            <div class="fpd-grid-3">
                <div>
                    <label class="fpd-label">Nama Lengkap <span style="color:#DC2626;">*</span></label>
                    <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $siswa->nama_lengkap) }}" required class="fpd-input">
                </div>
                <div>
                    <label class="fpd-label">NIS Sekolah <span style="color:#DC2626;">*</span></label>
                    <input type="text" name="nis" value="{{ old('nis', $siswa->nis) }}" required class="fpd-input">
                </div>
                <div>
                    <label class="fpd-label">NISN (10 Digit)</label>
                    <input type="text" name="nisn" value="{{ old('nisn', $siswa->nisn) }}" maxlength="10" class="fpd-input">
                </div>

                <div>
                    <label class="fpd-label">NIK Siswa (16 Digit)</label>
                    <input type="text" name="nik" value="{{ old('nik', $siswa->nik) }}" maxlength="16" placeholder="16 digit NIK sesuai KK" class="fpd-input">
                </div>
                <div>
                    <label class="fpd-label">Nomor Kartu Keluarga (No. KK)</label>
                    <input type="text" name="no_kk" value="{{ old('no_kk', $siswa->no_kk) }}" maxlength="16" class="fpd-input">
                </div>
                <div>
                    <label class="fpd-label">No. Registrasi Akta Lahir</label>
                    <input type="text" name="no_reg_akta_lahir" value="{{ old('no_reg_akta_lahir', $siswa->no_reg_akta_lahir) }}" class="fpd-input">
                </div>

                <div>
                    <label class="fpd-label">Jenis Kelamin <span style="color:#DC2626;">*</span></label>
                    <select name="id_jenis_kelamin" required class="fpd-form-select">
                        @foreach($jkList as $jk)
                            <option value="{{ $jk->id_jenis_kelamin }}" {{ old('id_jenis_kelamin', $siswa->id_jenis_kelamin) == $jk->id_jenis_kelamin ? 'selected' : '' }}>
                                {{ $jk->nama_jenis_kelamin }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="fpd-label">Tempat Lahir <span style="color:#DC2626;">*</span></label>
                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $siswa->tempat_lahir) }}" required class="fpd-input">
                </div>
                <div>
                    <label class="fpd-label">Tanggal Lahir <span style="color:#DC2626;">*</span></label>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', optional($siswa->tanggal_lahir)->format('Y-m-d')) }}" required class="fpd-input">
                </div>

                <div>
                    <label class="fpd-label">Rombel Aktif</label>
                    <select name="kelas_id" class="fpd-form-select">
                        <option value="">-- Pilih Rombel --</option>
                        @foreach($kelasList as $kls)
                            <option value="{{ $kls->id }}" {{ old('kelas_id', $kelasAktifId) == $kls->id ? 'selected' : '' }}>
                                {{ $kls->nama_kelas }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="fpd-label">Status Siswa</label>
                    <select name="status" class="fpd-form-select">
                        @foreach(['Aktif', 'Pindah', 'Keluar', 'Lulus'] as $st)
                            <option value="{{ $st }}" {{ old('status', $siswa->status) === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="fpd-label">No. HP / WhatsApp Orang Tua</label>
                    <input type="text" name="no_hp" value="{{ old('no_hp', $siswa->no_hp) }}" class="fpd-input">
                </div>
            </div>

            <div style="margin-top:14px;">
                <label class="fpd-label">Alamat Lengkap</label>
                <textarea name="alamat" rows="2" class="fpd-textarea">{{ old('alamat', $siswa->alamat) }}</textarea>
            </div>
        </div>

        {{-- BAGIAN B: DATA ORANG TUA / WALI --}}
        <div class="fpd-form-card">
            <div class="fpd-sec-head">
                <div class="fpd-sec-icon blue"><i class="fa-solid fa-users"></i></div>
                <div>
                    <h3>B. Data Orang Tua Kandung / Wali</h3>
                    <p>Informasi ayah, ibu kandung, dan pekerjaan orang tua</p>
                </div>
            </div>

            <div class="fpd-grid-3">
                <div>
                    <label class="fpd-label">Nama Ayah Kandung</label>
                    <input type="text" name="nama_ayah" value="{{ old('nama_ayah', $siswa->nama_ayah) }}" class="fpd-input">
                </div>
                <div>
                    <label class="fpd-label">NIK Ayah</label>
                    <input type="text" name="nik_ayah" value="{{ old('nik_ayah', $siswa->nik_ayah) }}" maxlength="16" class="fpd-input">
                </div>
                <div>
                    <label class="fpd-label">Pekerjaan Ayah</label>
                    <input type="text" name="pekerjaan_ayah" value="{{ old('pekerjaan_ayah', $siswa->pekerjaan_ayah) }}" class="fpd-input">
                </div>

                <div>
                    <label class="fpd-label">Nama Ibu Kandung</label>
                    <input type="text" name="nama_ibu" value="{{ old('nama_ibu', $siswa->nama_ibu) }}" class="fpd-input">
                </div>
                <div>
                    <label class="fpd-label">NIK Ibu</label>
                    <input type="text" name="nik_ibu" value="{{ old('nik_ibu', $siswa->nik_ibu) }}" maxlength="16" class="fpd-input">
                </div>
                <div>
                    <label class="fpd-label">Pekerjaan Ibu</label>
                    <input type="text" name="pekerjaan_ibu" value="{{ old('pekerjaan_ibu', $siswa->pekerjaan_ibu) }}" class="fpd-input">
                </div>
            </div>
        </div>

        {{-- BAGIAN C: BANTUAN PIP / KIP --}}
        <div class="fpd-form-card">
            <div class="fpd-sec-head">
                <div class="fpd-sec-icon amber"><i class="fa-solid fa-hand-holding-heart"></i></div>
                <div>
                    <h3>C. Kesejahteraan & Bantuan PIP / KIP</h3>
                    <p>Kelola status penerima bantuan pendidikan siswa</p>
                </div>
            </div>

            <div class="fpd-grid-2">
                <div>
                    <label class="fpd-label">Nomor KIP</label>
                    <input type="text" name="nomor_kip" value="{{ old('nomor_kip', $siswa->nomor_kip) }}" class="fpd-input">
                </div>
                <div>
                    <label class="fpd-label">Alasan Layak PIP</label>
                    <input type="text" name="alasan_layak_pip" value="{{ old('alasan_layak_pip', $siswa->alasan_layak_pip) }}" class="fpd-input">
                </div>
            </div>

            <div class="fpd-check-pills">
                <label class="fpd-check-pill">
                    <input type="checkbox" name="layak_pip" value="1" {{ old('layak_pip', $siswa->layak_pip) ? 'checked' : '' }}>
                    <span>Layak Usulan PIP</span>
                </label>
                <label class="fpd-check-pill">
                    <input type="checkbox" name="penerima_kip" value="1" {{ old('penerima_kip', $siswa->penerima_kip) ? 'checked' : '' }}>
                    <span>Penerima KIP Aktif</span>
                </label>
            </div>
        </div>

        <div class="fpd-form-actions">
            <a href="{{ route('kesiswaan.siswa.index') }}" class="fpd-btn-cancel">Batal</a>
            <button type="submit" class="fpd-btn-add">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Simpan Perubahan F-PD</span>
            </button>
        </div>
    </form>
</div>
@endsection