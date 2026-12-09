@extends('layouts.admin-claver')

@section('title', 'Edit Data Siswa')
@section('page_title', 'Edit Peserta Didik')
@section('page_subtitle', 'Perbarui biodata peserta didik sesuai standar Dapodik Kemendikdasmen')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/siswa/siswa_action.css') }}">
    <style>
        .sa-fpd-wrap {
            max-width: 1120px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .sa-fpd-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .sa-fpd-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #FFFFFF;
            color: #1E293B;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }
        .sa-fpd-back:hover {
            background: #F8FAFC;
            color: #0F172A;
        }
        .sa-fpd-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .sa-fpd-head {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 20px;
        }
        .sa-fpd-badge {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            flex-shrink: 0;
        }
        .sa-fpd-badge.teal {
            background: #CCFBF1;
            color: #0F766E;
        }
        .sa-fpd-badge.blue {
            background: #DBEAFE;
            color: #1D4ED8;
        }
        .sa-fpd-badge.amber {
            background: #FEF3C7;
            color: #B45309;
        }
        .sa-fpd-head h3 {
            margin: 0 0 2px;
            font-size: 15.5px;
            font-weight: 700;
            color: #0F172A;
        }
        .sa-fpd-head p {
            margin: 0;
            font-size: 12.5px;
            color: #64748B;
        }
        .sa-fpd-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px 18px;
        }
        .sa-fpd-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px 18px;
        }
        .sa-fpd-span-3 {
            grid-column: span 3;
        }
        .sa-fpd-span-2 {
            grid-column: span 2;
        }
        .sa-fpd-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .sa-fpd-group label {
            font-size: 12.5px;
            font-weight: 600;
            color: #1E293B;
        }
        .sa-fpd-group label .req {
            color: #DC2626;
        }
        .sa-fpd-group input[type="text"],
        .sa-fpd-group input[type="date"],
        .sa-fpd-group select,
        .sa-fpd-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            font-size: 13px;
            color: #0F172A;
            background: #FFFFFF;
            box-sizing: border-box;
        }
        .sa-fpd-group input::placeholder,
        .sa-fpd-group textarea::placeholder {
            color: #94A3B8;
        }
        .sa-fpd-group input:focus,
        .sa-fpd-group select:focus,
        .sa-fpd-group textarea:focus {
            outline: none;
            border-color: #0F766E;
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.12);
        }
        .sa-fpd-checks {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 6px;
        }
        .sa-fpd-check-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid #CBD5E1;
            background: #FFFFFF;
            border-radius: 10px;
            padding: 9px 14px;
            font-size: 13px;
            font-weight: 600;
            color: #1E293B;
            cursor: pointer;
        }
        .sa-fpd-check-pill input[type="checkbox"] {
            width: 15px;
            height: 15px;
            accent-color: #0F766E;
            cursor: pointer;
        }
        .sa-fpd-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            padding-top: 4px;
        }
        .sa-fpd-btn-cancel {
            background: #FFFFFF;
            color: #334155;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            padding: 10px 18px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }
        .sa-fpd-btn-save {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #0F766E;
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }
        .sa-fpd-btn-save:hover {
            background: #115E59;
        }
        @media (max-width: 900px) {
            .sa-fpd-grid-3,
            .sa-fpd-grid-2 {
                grid-template-columns: 1fr;
            }
            .sa-fpd-span-3,
            .sa-fpd-span-2 {
                grid-column: span 1;
            }
        }
    </style>
@endpush

@section('content')
@php
    $riwayatAktif   = $siswa->riwayat_kelas?->sortByDesc('id')->first();
    $currentKelasId = $riwayatAktif?->kelas_id ?? ($siswa->kelas_id ?? null);
@endphp

<div class="sa-fpd-wrap">

    <div class="sa-fpd-topbar">
        <a href="{{ route('adminclaver.siswa.index') }}" class="sa-fpd-back">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Daftar Siswa</span>
        </a>
    </div>

    @if($errors->any())
        <div class="sa-alert-error">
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

    <form method="POST" action="{{ route('adminclaver.siswa.update', $siswa->id) }}" style="display:flex; flex-direction:column; gap:20px;">
        @csrf
        @method('PUT')
        <input type="hidden" name="status" value="{{ old('status', $siswa->status ?: 'Aktif') }}">

        {{-- ==================== A. IDENTITAS PESERTA DIDIK ==================== --}}
        <section class="sa-fpd-card">
            <div class="sa-fpd-head">
                <div class="sa-fpd-badge teal"><i class="fa-regular fa-id-card"></i></div>
                <div>
                    <h3>A. Identitas Peserta Didik</h3>
                    <p>Nomor induk resmi, nama sesuai akta kelahiran, dan penempatan rombel awal</p>
                </div>
            </div>

            <div class="sa-fpd-grid-3">
                <div class="sa-fpd-group">
                    <label for="nama_lengkap">Nama Lengkap <span class="req">*</span></label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $siswa->nama_lengkap) }}" placeholder="Sesuai akta kelahiran" required>
                </div>

                <div class="sa-fpd-group">
                    <label for="nis">NIS Sekolah <span class="req">*</span></label>
                    <input type="text" id="nis" name="nis" value="{{ old('nis', $siswa->nis) }}" placeholder="Contoh: 20260101" maxlength="20">
                </div>

                <div class="sa-fpd-group">
                    <label for="nisn">NISN (10 Digit)</label>
                    <input type="text" id="nisn" name="nisn" value="{{ old('nisn', $siswa->nisn) }}" placeholder="Kosongkan jika proses NISN" maxlength="20">
                </div>

                <div class="sa-fpd-group">
                    <label for="nik">NIK Siswa (16 Digit)</label>
                    <input type="text" id="nik" name="nik" value="{{ old('nik', $siswa->nik) }}" placeholder="16 digit NIK sesuai KK" maxlength="20">
                </div>

                <div class="sa-fpd-group">
                    <label for="no_kk">Nomor Kartu Keluarga (No. KK)</label>
                    <input type="text" id="no_kk" name="no_kk" value="{{ old('no_kk', $siswa->no_kk) }}" placeholder="16 digit No. KK" maxlength="20">
                </div>

                <div class="sa-fpd-group">
                    <label for="no_reg_akta_lahir">No. Registrasi Akta Lahir</label>
                    <input type="text" id="no_reg_akta_lahir" name="no_reg_akta_lahir" value="{{ old('no_reg_akta_lahir', $siswa->no_reg_akta_lahir) }}" placeholder="Nomor registrasi akta" maxlength="50">
                </div>

                <div class="sa-fpd-group">
                    <label for="id_jenis_kelamin">Jenis Kelamin <span class="req">*</span></label>
                    <select id="id_jenis_kelamin" name="id_jenis_kelamin" required>
                        <option value="">-- Pilih Jenis Kelamin --</option>
                        @foreach($jenisKelaminList as $jk)
                            <option value="{{ $jk->id_jenis_kelamin }}" {{ old('id_jenis_kelamin', $siswa->id_jenis_kelamin) == $jk->id_jenis_kelamin ? 'selected' : '' }}>
                                {{ $jk->nama_jenis_kelamin }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sa-fpd-group">
                    <label for="tempat_lahir">Tempat Lahir <span class="req">*</span></label>
                    <input type="text" id="tempat_lahir" name="tempat_lahir" value="{{ old('tempat_lahir', $siswa->tempat_lahir) }}" placeholder="Kota / Kabupaten lahir">
                </div>

                <div class="sa-fpd-group">
                    <label for="tanggal_lahir">Tanggal Lahir <span class="req">*</span></label>
                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="{{ old('tanggal_lahir', $siswa->tanggal_lahir?->format('Y-m-d')) }}">
                </div>

                <div class="sa-fpd-group">
                    <label for="kelas_id">Penempatan Rombel Awal</label>
                    <select id="kelas_id" name="kelas_id">
                        <option value="">-- Pilih Rombel --</option>
                        @foreach($kelasList as $kls)
                            <option value="{{ $kls->id }}" {{ old('kelas_id', $currentKelasId) == $kls->id ? 'selected' : '' }}>
                                {{ $kls->nama_kelas }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sa-fpd-group">
                    <label for="sekolah_asal">Sekolah / TK Asal</label>
                    <input type="text" id="sekolah_asal" name="sekolah_asal" value="{{ old('sekolah_asal', $siswa->sekolah_asal) }}" placeholder="Contoh: TK / RA / Sekolah Asal">
                </div>

                <div class="sa-fpd-group">
                    <label for="no_hp">No. HP / WhatsApp Orang Tua</label>
                    <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp', $siswa->no_hp) }}" placeholder="08xxxxxxxxxx" maxlength="20">
                </div>

                <div class="sa-fpd-group sa-fpd-span-3">
                    <label for="alamat">Alamat Lengkap Tempat Tinggal</label>
                    <textarea id="alamat" name="alamat" rows="2" placeholder="Nama jalan, RT/RW, Kelurahan, Kecamatan">{{ old('alamat', $siswa->alamat) }}</textarea>
                </div>
            </div>
        </section>

        {{-- ==================== B. DATA ORANG TUA KANDUNG / WALI ==================== --}}
        <section class="sa-fpd-card">
            <div class="sa-fpd-head">
                <div class="sa-fpd-badge blue"><i class="fa-solid fa-users"></i></div>
                <div>
                    <h3>B. Data Orang Tua Kandung / Wali</h3>
                    <p>Data ayah, ibu kandung, atau wali sesuai Kartu Keluarga</p>
                </div>
            </div>

            <div class="sa-fpd-grid-3">
                <div class="sa-fpd-group">
                    <label for="nama_ayah">Nama Ayah Kandung</label>
                    <input type="text" id="nama_ayah" name="nama_ayah" value="{{ old('nama_ayah', $siswa->nama_ayah) }}">
                </div>

                <div class="sa-fpd-group">
                    <label for="nik_ayah">NIK Ayah</label>
                    <input type="text" id="nik_ayah" name="nik_ayah" value="{{ old('nik_ayah', $siswa->nik_ayah) }}" maxlength="20">
                </div>

                <div class="sa-fpd-group">
                    <label for="pekerjaan_ayah">Pekerjaan Ayah</label>
                    <input type="text" id="pekerjaan_ayah" name="pekerjaan_ayah" value="{{ old('pekerjaan_ayah', $siswa->pekerjaan_ayah) }}">
                </div>

                <div class="sa-fpd-group">
                    <label for="nama_ibu">Nama Ibu Kandung</label>
                    <input type="text" id="nama_ibu" name="nama_ibu" value="{{ old('nama_ibu', $siswa->nama_ibu) }}">
                </div>

                <div class="sa-fpd-group">
                    <label for="nik_ibu">NIK Ibu</label>
                    <input type="text" id="nik_ibu" name="nik_ibu" value="{{ old('nik_ibu', $siswa->nik_ibu) }}" maxlength="20">
                </div>

                <div class="sa-fpd-group">
                    <label for="pekerjaan_ibu">Pekerjaan Ibu</label>
                    <input type="text" id="pekerjaan_ibu" name="pekerjaan_ibu" value="{{ old('pekerjaan_ibu', $siswa->pekerjaan_ibu) }}">
                </div>
            </div>
        </section>

        {{-- ==================== C. KESEJAHTERAAN & BANTUAN PIP / KIP ==================== --}}
        <section class="sa-fpd-card">
            <div class="sa-fpd-head">
                <div class="sa-fpd-badge amber"><i class="fa-solid fa-gift"></i></div>
                <div>
                    <h3>C. Kesejahteraan &amp; Bantuan PIP / KIP</h3>
                    <p>Status kelayakan Program Indonesia Pintar (PIP) dan kepemilikan kartu bantuan</p>
                </div>
            </div>

            <div class="sa-fpd-grid-2">
                <div class="sa-fpd-group">
                    <label for="nomor_kip">Nomor KIP (Jika Memiliki)</label>
                    <input type="text" id="nomor_kip" name="nomor_kip" value="{{ old('nomor_kip', $siswa->nomor_kip) }}" placeholder="Nomor kartu KIP" maxlength="50">
                </div>

                <div class="sa-fpd-group">
                    <label for="alasan_layak_pip">Alasan Layak PIP</label>
                    <input type="text" id="alasan_layak_pip" name="alasan_layak_pip" value="{{ old('alasan_layak_pip', $siswa->alasan_layak_pip) }}" placeholder="Contoh: Pemegang PKH / KKS / Yatim Piatu">
                </div>

                <div class="sa-fpd-group sa-fpd-span-2">
                    <div class="sa-fpd-checks">
                        <label class="sa-fpd-check-pill">
                            <input type="checkbox" name="layak_pip" value="1" {{ old('layak_pip', $siswa->layak_pip) ? 'checked' : '' }}>
                            <span>Layak Usulan PIP</span>
                        </label>

                        <label class="sa-fpd-check-pill">
                            <input type="checkbox" name="penerima_kip" value="1" {{ old('penerima_kip', $siswa->penerima_kip) ? 'checked' : '' }}>
                            <span>Penerima KIP Aktif</span>
                        </label>
                    </div>
                </div>
            </div>
        </section>

        <div class="sa-fpd-actions">
            <a href="{{ route('adminclaver.siswa.index') }}" class="sa-fpd-btn-cancel">Batal</a>
            <button type="submit" class="sa-fpd-btn-save">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>

</div>
@endsection