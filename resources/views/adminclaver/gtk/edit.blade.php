@extends('layouts.admin-claver')

@section('title', 'Edit Data GTK')
@section('page_title', 'Edit Data Tenaga Pendidik & Kependidikan')
@section('page_subtitle', 'Perbarui seluruh data Dapodik GTK, kepegawaian, SK, kompetensi, keluarga, dan rekening')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/gtk/gtk_action.css') }}">
    <style>
        .ga-check-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px 18px;
        }
        .ga-check-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 14px;
            border: 1px solid #E2E8F0;
            border-radius: 10px;
            background: #F8FAFC;
            font-size: 13px;
            font-weight: 600;
            color: #1E293B;
            cursor: pointer;
        }
        .ga-check-item input[type="checkbox"] {
            width: 17px;
            height: 17px;
            accent-color: #14796B;
            cursor: pointer;
        }
        @media (max-width: 768px) {
            .ga-check-grid { grid-template-columns: 1fr; }
        }
    </style>
@endpush

@section('content')
@php
    $valStatusKepeg = old('status_kepegawaian', $gtk->status_kepegawaian ?? '');
    $valJenisPtk    = old('jenis_ptk', $gtk->jenis_ptk ?? '');
    $valKawin       = old('status_perkawinan', $gtk->status_perkawinan ?? '');

    $opsiStatusKepeg = ['PNS', 'PPPK', 'Guru Honor Sekolah', 'GTY/PTY', 'Honor Daerah', 'Tenaga Honor Sekolah'];
    if ($valStatusKepeg && !collect($opsiStatusKepeg)->contains(fn($v) => strcasecmp($v, $valStatusKepeg) === 0)) {
        array_unshift($opsiStatusKepeg, $valStatusKepeg);
    }

    $opsiJenisPtk = ['Guru', 'Kepala Sekolah', 'Tenaga Administrasi Sekolah', 'Pustakawan', 'Penjaga Sekolah', 'Operator Sekolah'];
    if ($valJenisPtk && !collect($opsiJenisPtk)->contains(fn($v) => strcasecmp($v, $valJenisPtk) === 0)) {
        array_unshift($opsiJenisPtk, $valJenisPtk);
    }

    $opsiKawin = ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'];
    if ($valKawin && !collect($opsiKawin)->contains(fn($v) => strcasecmp($v, $valKawin) === 0)) {
        array_unshift($opsiKawin, $valKawin);
    }
@endphp

<div class="ga-page-wrap">

    <div class="ga-topbar-nav anim-fade-up" style="--delay: 0.03s;">
        <div class="ga-breadcrumb">
            <a href="{{ route('adminclaver.gtk.index') }}">Direktori Tenaga Pendidik</a>
            <span>/</span>
            <a href="{{ route('adminclaver.gtk.show', $gtk->id) }}">{{ $gtk->nama_lengkap }}</a>
            <span>/</span>
            <strong>Edit Data</strong>
        </div>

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

    <form method="POST" action="{{ route('adminclaver.gtk.update', $gtk->id) }}" enctype="multipart/form-data" class="ga-form-layout">
        @csrf
        @method('PUT')

        {{-- ==================== 1. IDENTITAS UTAMA PTK ==================== --}}
        <section class="ga-card anim-fade-up" style="--delay: 0.05s;">
            <div class="ga-card-head">
                <div class="ga-head-icon teal"><i class="fa-regular fa-id-card"></i></div>
                <div>
                    <h3>1. Identitas Utama PTK</h3>
                    <p>Nama lengkap beserta gelar, NUPTK, NIP, NIK, No. KK, kelahiran, dan nama ibu kandung</p>
                </div>
            </div>

            <div class="ga-grid-2">
                <div class="ga-field ga-col-span-2">
                    <label for="nama_lengkap">Nama Lengkap Beserta Gelar <span class="req">*</span></label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $gtk->nama_lengkap) }}" required>
                </div>

                <div class="ga-field">
                    <label for="nik">NIK (16 Digit)</label>
                    <input type="text" id="nik" name="nik" value="{{ old('nik', $gtk->nik) }}" maxlength="20">
                </div>

                <div class="ga-field">
                    <label for="no_kk">Nomor Kartu Keluarga (No. KK)</label>
                    <input type="text" id="no_kk" name="no_kk" value="{{ old('no_kk', $gtk->no_kk) }}" maxlength="20">
                </div>

                <div class="ga-field">
                    <label for="nip">NIP (18 Digit)</label>
                    <input type="text" id="nip" name="nip" value="{{ old('nip', $gtk->nip) }}" maxlength="30">
                </div>

                <div class="ga-field">
                    <label for="nuptk">NUPTK (16 Digit)</label>
                    <input type="text" id="nuptk" name="nuptk" value="{{ old('nuptk', $gtk->nuptk) }}" maxlength="30">
                </div>

                <div class="ga-field">
                    <label for="id_jenis_kelamin">Jenis Kelamin <span class="req">*</span></label>
                    <select id="id_jenis_kelamin" name="id_jenis_kelamin" required>
                        @foreach($jenisKelamin as $jk)
                            <option value="{{ $jk->id_jenis_kelamin }}" {{ (string) old('id_jenis_kelamin', $gtk->id_jenis_kelamin) === (string) $jk->id_jenis_kelamin ? 'selected' : '' }}>
                                {{ $jk->nama_jenis_kelamin }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="ga-field">
                    <label for="id_agama">Agama</label>
                    <select id="id_agama" name="id_agama">
                        <option value="">-- Pilih Agama --</option>
                        @foreach($agamaList as $ag)
                            <option value="{{ $ag->id_agama }}" {{ (string) old('id_agama', $gtk->id_agama) === (string) $ag->id_agama ? 'selected' : '' }}>
                                {{ $ag->nama_agama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="ga-field">
                    <label for="tempat_lahir">Tempat Lahir</label>
                    <input type="text" id="tempat_lahir" name="tempat_lahir" value="{{ old('tempat_lahir', $gtk->tempat_lahir) }}">
                </div>

                <div class="ga-field">
                    <label for="tanggal_lahir">Tanggal Lahir</label>
                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="{{ old('tanggal_lahir', $gtk->tanggal_lahir?->format('Y-m-d')) }}">
                </div>

                <div class="ga-field">
                    <label for="kewarganegaraan">Kewarganegaraan</label>
                    <input type="text" id="kewarganegaraan" name="kewarganegaraan" value="{{ old('kewarganegaraan', $gtk->kewarganegaraan ?? 'Indonesia') }}">
                </div>

                <div class="ga-field">
                    <label for="nama_ibu_kandung">Nama Ibu Kandung</label>
                    <input type="text" id="nama_ibu_kandung" name="nama_ibu_kandung" value="{{ old('nama_ibu_kandung', $gtk->nama_ibu_kandung) }}">
                </div>

                <div class="ga-field ga-col-span-2">
                    <label for="foto">Foto Profil GTK (JPG / PNG / WEBP, Maks. 2MB — Kosongkan jika tidak diubah)</label>
                    @if($gtk->foto)
                        <div style="margin-bottom:8px;display:flex;align-items:center;gap:10px;">
                            <img src="{{ asset('storage/' . $gtk->foto) }}" alt="Foto {{ $gtk->nama_lengkap }}" style="width:48px;height:48px;border-radius:10px;object-fit:cover;border:1px solid #CBD5E1;">
                            <span style="font-size:12px;color:#64748B;">Foto profil saat ini</span>
                        </div>
                    @endif
                    <input type="file" id="foto" name="foto" accept="image/*">
                </div>
            </div>
        </section>

        {{-- ==================== 2. KEPEGAWAIAN & SK ==================== --}}
        <section class="ga-card anim-fade-up" style="--delay: 0.08s;">
            <div class="ga-card-head">
                <div class="ga-head-icon purple"><i class="fa-solid fa-briefcase"></i></div>
                <div>
                    <h3>2. Status Kepegawaian, SK &amp; Penugasan</h3>
                    <p>Status kepegawaian, jenis PTK, mapel, jabatan, SK CPNS/Pengangkatan, golongan, dan Karpeg</p>
                </div>
            </div>

            <div class="ga-grid-2">
                <div class="ga-field">
                    <label for="status_kepegawaian">Status Kepegawaian <span class="req">*</span></label>
                    <select id="status_kepegawaian" name="status_kepegawaian" required>
                        @foreach($opsiStatusKepeg as $sk)
                            <option value="{{ $sk }}" {{ strcasecmp($valStatusKepeg, $sk) === 0 ? 'selected' : '' }}>{{ $sk }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="ga-field">
                    <label for="jenis_ptk">Jenis PTK <span class="req">*</span></label>
                    <select id="jenis_ptk" name="jenis_ptk" required>
                        @foreach($opsiJenisPtk as $jp)
                            <option value="{{ $jp }}" {{ strcasecmp($valJenisPtk, $jp) === 0 ? 'selected' : '' }}>{{ $jp }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="ga-field">
                    <label for="mapel">Bidang Studi / Mata Pelajaran</label>
                    <input type="text" id="mapel" name="mapel" value="{{ old('mapel', $gtk->mapel) }}">
                </div>

                <div class="ga-field">
                    <label for="jabatan">Jabatan di Sekolah</label>
                    <input type="text" id="jabatan" name="jabatan" value="{{ old('jabatan', $gtk->jabatan) }}">
                </div>

                <div class="ga-field">
                    <label for="tugas_tambahan">Tugas Tambahan</label>
                    <input type="text" id="tugas_tambahan" name="tugas_tambahan" value="{{ old('tugas_tambahan', $gtk->tugas_tambahan) }}">
                </div>

                <div class="ga-field">
                    <label for="lembaga_pengangkatan">Lembaga Pengangkatan</label>
                    <input type="text" id="lembaga_pengangkatan" name="lembaga_pengangkatan" value="{{ old('lembaga_pengangkatan', $gtk->lembaga_pengangkatan) }}">
                </div>

                <div class="ga-field">
                    <label for="sk_cpns">No. SK CPNS</label>
                    <input type="text" id="sk_cpns" name="sk_cpns" value="{{ old('sk_cpns', $gtk->sk_cpns) }}">
                </div>

                <div class="ga-field">
                    <label for="tanggal_cpns">Tanggal SK CPNS</label>
                    <input type="date" id="tanggal_cpns" name="tanggal_cpns" value="{{ old('tanggal_cpns', $gtk->tanggal_cpns?->format('Y-m-d')) }}">
                </div>

                <div class="ga-field">
                    <label for="sk_pengangkatan">No. SK Pengangkatan</label>
                    <input type="text" id="sk_pengangkatan" name="sk_pengangkatan" value="{{ old('sk_pengangkatan', $gtk->sk_pengangkatan) }}">
                </div>

                <div class="ga-field">
                    <label for="tmt_pengangkatan">TMT Pengangkatan</label>
                    <input type="date" id="tmt_pengangkatan" name="tmt_pengangkatan" value="{{ old('tmt_pengangkatan', $gtk->tmt_pengangkatan?->format('Y-m-d')) }}">
                </div>

                <div class="ga-field">
                    <label for="pangkat_golongan">Pangkat / Golongan</label>
                    <input type="text" id="pangkat_golongan" name="pangkat_golongan" value="{{ old('pangkat_golongan', $gtk->pangkat_golongan) }}">
                </div>

                <div class="ga-field">
                    <label for="tmt_pns">TMT PNS</label>
                    <input type="date" id="tmt_pns" name="tmt_pns" value="{{ old('tmt_pns', $gtk->tmt_pns?->format('Y-m-d')) }}">
                </div>

                <div class="ga-field">
                    <label for="sumber_gaji">Sumber Gaji</label>
                    <input type="text" id="sumber_gaji" name="sumber_gaji" value="{{ old('sumber_gaji', $gtk->sumber_gaji) }}">
                </div>

                <div class="ga-field">
                    <label for="karpeg">Nomor Karpeg</label>
                    <input type="text" id="karpeg" name="karpeg" value="{{ old('karpeg', $gtk->karpeg) }}">
                </div>

                <div class="ga-field">
                    <label for="karis_karsu">Nomor Karis / Karsu</label>
                    <input type="text" id="karis_karsu" name="karis_karsu" value="{{ old('karis_karsu', $gtk->karis_karsu) }}">
                </div>

                <div class="ga-field">
                    <label for="is_aktif">Status Keaktifan <span class="req">*</span></label>
                    <select id="is_aktif" name="is_aktif">
                        <option value="1" {{ (string) old('is_aktif', $gtk->is_aktif ? '1' : '0') === '1' ? 'selected' : '' }}>Aktif Mengajar / Bertugas</option>
                        <option value="0" {{ (string) old('is_aktif', $gtk->is_aktif ? '1' : '0') === '0' ? 'selected' : '' }}>Nonaktif / Pensiun / Mutasi</option>
                    </select>
                </div>
            </div>
        </section>

        {{-- ==================== 3. ALAMAT, KOORDINAT & KONTAK ==================== --}}
        <section class="ga-card anim-fade-up" style="--delay: 0.11s;">
            <div class="ga-card-head">
                <div class="ga-head-icon blue"><i class="fa-solid fa-location-dot"></i></div>
                <div>
                    <h3>3. Alamat Domisili, Koordinat &amp; Kontak</h3>
                    <p>Alamat lengkap, RT/RW, dusun, kelurahan, kecamatan, kode pos, koordinat, HP/telepon, dan email</p>
                </div>
            </div>

            <div class="ga-grid-2">
                <div class="ga-field ga-col-span-2">
                    <label for="alamat">Alamat Jalan / Rumah</label>
                    <textarea id="alamat" name="alamat" rows="2">{{ old('alamat', $gtk->alamat) }}</textarea>
                </div>

                <div class="ga-field">
                    <label for="rt">RT</label>
                    <input type="text" id="rt" name="rt" value="{{ old('rt', $gtk->rt) }}" maxlength="5">
                </div>

                <div class="ga-field">
                    <label for="rw">RW</label>
                    <input type="text" id="rw" name="rw" value="{{ old('rw', $gtk->rw) }}" maxlength="5">
                </div>

                <div class="ga-field">
                    <label for="dusun">Nama Dusun</label>
                    <input type="text" id="dusun" name="dusun" value="{{ old('dusun', $gtk->dusun) }}">
                </div>

                <div class="ga-field">
                    <label for="kelurahan">Desa / Kelurahan</label>
                    <input type="text" id="kelurahan" name="kelurahan" value="{{ old('kelurahan', $gtk->kelurahan) }}">
                </div>

                <div class="ga-field">
                    <label for="kecamatan">Kecamatan</label>
                    <input type="text" id="kecamatan" name="kecamatan" value="{{ old('kecamatan', $gtk->kecamatan) }}">
                </div>

                <div class="ga-field">
                    <label for="kode_pos">Kode Pos</label>
                    <input type="text" id="kode_pos" name="kode_pos" value="{{ old('kode_pos', $gtk->kode_pos) }}" maxlength="10">
                </div>

                <div class="ga-field">
                    <label for="lintang">Lintang (Latitude)</label>
                    <input type="text" id="lintang" name="lintang" value="{{ old('lintang', $gtk->lintang) }}">
                </div>

                <div class="ga-field">
                    <label for="bujur">Bujur (Longitude)</label>
                    <input type="text" id="bujur" name="bujur" value="{{ old('bujur', $gtk->bujur) }}">
                </div>

                <div class="ga-field">
                    <label for="no_hp">No. HP / WhatsApp</label>
                    <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp', $gtk->no_hp) }}" maxlength="20">
                </div>

                <div class="ga-field">
                    <label for="telepon">Nomor Telepon</label>
                    <input type="text" id="telepon" name="telepon" value="{{ old('telepon', $gtk->telepon) }}" maxlength="20">
                </div>

                <div class="ga-field ga-col-span-2">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $gtk->email) }}">
                </div>
            </div>
        </section>

        {{-- ==================== 4. KOMPETENSI & KEPEMIMPINAN ==================== --}}
        <section class="ga-card anim-fade-up" style="--delay: 0.14s;">
            <div class="ga-card-head">
                <div class="ga-head-icon teal"><i class="fa-solid fa-award"></i></div>
                <div>
                    <h3>4. Kompetensi Khusus &amp; Kepemimpinan</h3>
                    <p>Lisensi kepala sekolah, NUKS, diklat kepengawasan, serta keahlian khusus</p>
                </div>
            </div>

            <div class="ga-grid-2">
                <div class="ga-field ga-col-span-2">
                    <label for="nuks">NUKS (Nomor Unik Kepala Sekolah)</label>
                    <input type="text" id="nuks" name="nuks" value="{{ old('nuks', $gtk->nuks) }}">
                </div>

                <div class="ga-check-grid ga-col-span-2">
                    <label class="ga-check-item">
                        <input type="checkbox" name="sudah_lisensi_kepsek" value="1" {{ old('sudah_lisensi_kepsek', $gtk->sudah_lisensi_kepsek) ? 'checked' : '' }}>
                        <span>Sudah Lisensi Kepala Sekolah</span>
                    </label>

                    <label class="ga-check-item">
                        <input type="checkbox" name="pernah_diklat_kepengawasan" value="1" {{ old('pernah_diklat_kepengawasan', $gtk->pernah_diklat_kepengawasan) ? 'checked' : '' }}>
                        <span>Pernah Diklat Kepengawasan</span>
                    </label>

                    <label class="ga-check-item">
                        <input type="checkbox" name="keahlian_braille" value="1" {{ old('keahlian_braille', $gtk->keahlian_braille) ? 'checked' : '' }}>
                        <span>Keahlian Huruf Braille</span>
                    </label>

                    <label class="ga-check-item">
                        <input type="checkbox" name="keahlian_bahasa_isyarat" value="1" {{ old('keahlian_bahasa_isyarat', $gtk->keahlian_bahasa_isyarat) ? 'checked' : '' }}>
                        <span>Keahlian Bahasa Isyarat</span>
                    </label>
                </div>
            </div>
        </section>

        {{-- ==================== 5. DATA KELUARGA / PASANGAN ==================== --}}
        <section class="ga-card anim-fade-up" style="--delay: 0.17s;">
            <div class="ga-card-head">
                <div class="ga-head-icon purple"><i class="fa-solid fa-people-roof"></i></div>
                <div>
                    <h3>5. Data Keluarga / Pasangan</h3>
                    <p>Status perkawinan, nama suami/istri, NIP pasangan, dan pekerjaan pasangan</p>
                </div>
            </div>

            <div class="ga-grid-2">
                <div class="ga-field">
                    <label for="status_perkawinan">Status Perkawinan</label>
                    <select id="status_perkawinan" name="status_perkawinan">
                        <option value="">-- Pilih Status --</option>
                        @foreach($opsiKawin as $kw)
                            <option value="{{ $kw }}" {{ strcasecmp($valKawin, $kw) === 0 ? 'selected' : '' }}>{{ $kw }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="ga-field">
                    <label for="nama_suami_istri">Nama Suami / Istri</label>
                    <input type="text" id="nama_suami_istri" name="nama_suami_istri" value="{{ old('nama_suami_istri', $gtk->nama_suami_istri) }}">
                </div>

                <div class="ga-field">
                    <label for="nip_suami_istri">NIP Suami / Istri (Jika ASN)</label>
                    <input type="text" id="nip_suami_istri" name="nip_suami_istri" value="{{ old('nip_suami_istri', $gtk->nip_suami_istri) }}">
                </div>

                <div class="ga-field">
                    <label for="pekerjaan_suami_istri">Pekerjaan Suami / Istri</label>
                    <input type="text" id="pekerjaan_suami_istri" name="pekerjaan_suami_istri" value="{{ old('pekerjaan_suami_istri', $gtk->pekerjaan_suami_istri) }}">
                </div>
            </div>
        </section>

        {{-- ==================== 6. PAJAK & REKENING BANK ==================== --}}
        <section class="ga-card anim-fade-up" style="--delay: 0.2s;">
            <div class="ga-card-head">
                <div class="ga-head-icon blue"><i class="fa-solid fa-building-columns"></i></div>
                <div>
                    <h3>6. Data Pajak (NPWP) &amp; Rekening Bank</h3>
                    <p>Nomor NPWP, nama wajib pajak, bank penyalur, nomor rekening, dan nama pemilik rekening</p>
                </div>
            </div>

            <div class="ga-grid-2">
                <div class="ga-field">
                    <label for="npwp">NPWP</label>
                    <input type="text" id="npwp" name="npwp" value="{{ old('npwp', $gtk->npwp) }}">
                </div>

                <div class="ga-field">
                    <label for="nama_wajib_pajak">Nama Wajib Pajak</label>
                    <input type="text" id="nama_wajib_pajak" name="nama_wajib_pajak" value="{{ old('nama_wajib_pajak', $gtk->nama_wajib_pajak) }}">
                </div>

                <div class="ga-field">
                    <label for="bank">Nama Bank</label>
                    <input type="text" id="bank" name="bank" value="{{ old('bank', $gtk->bank) }}">
                </div>

                <div class="ga-field">
                    <label for="nomor_rekening_bank">Nomor Rekening Bank</label>
                    <input type="text" id="nomor_rekening_bank" name="nomor_rekening_bank" value="{{ old('nomor_rekening_bank', $gtk->nomor_rekening_bank) }}">
                </div>

                <div class="ga-field ga-col-span-2">
                    <label for="rekening_atas_nama">Rekening Atas Nama</label>
                    <input type="text" id="rekening_atas_nama" name="rekening_atas_nama" value="{{ old('rekening_atas_nama', $gtk->rekening_atas_nama) }}">
                </div>
            </div>
        </section>

        {{-- ==================== 7. RIWAYAT PENDIDIKAN, DIKLAT & TUNJANGAN ==================== --}}
        <section class="ga-card anim-fade-up" style="--delay: 0.23s;">
            <div class="ga-card-head">
                <div class="ga-head-icon teal"><i class="fa-solid fa-graduation-cap"></i></div>
                <div>
                    <h3>7. Riwayat Pendidikan, Diklat, Penghargaan &amp; Tunjangan</h3>
                    <p>Catatan kualifikasi pendidikan, diklat profesi, penghargaan, beasiswa, dan tunjangan</p>
                </div>
            </div>

            <div class="ga-grid-2">
                <div class="ga-field">
                    <label for="riwayat_pendidikan">Riwayat Pendidikan</label>
                    <textarea id="riwayat_pendidikan" name="riwayat_pendidikan" rows="2">{{ old('riwayat_pendidikan', is_array($gtk->riwayat_pendidikan) ? json_encode($gtk->riwayat_pendidikan) : $gtk->riwayat_pendidikan) }}</textarea>
                </div>

                <div class="ga-field">
                    <label for="tunjangan">Tunjangan / Sertifikasi Profesi</label>
                    <textarea id="tunjangan" name="tunjangan" rows="2">{{ old('tunjangan', is_array($gtk->tunjangan) ? json_encode($gtk->tunjangan) : $gtk->tunjangan) }}</textarea>
                </div>

                <div class="ga-field">
                    <label for="diklat">Riwayat Diklat</label>
                    <textarea id="diklat" name="diklat" rows="2">{{ old('diklat', is_array($gtk->diklat) ? json_encode($gtk->diklat) : $gtk->diklat) }}</textarea>
                </div>

                <div class="ga-field">
                    <label for="penghargaan">Riwayat Penghargaan</label>
                    <textarea id="penghargaan" name="penghargaan" rows="2">{{ old('penghargaan', is_array($gtk->penghargaan) ? json_encode($gtk->penghargaan) : $gtk->penghargaan) }}</textarea>
                </div>

                <div class="ga-field ga-col-span-2">
                    <label for="beasiswa">Riwayat Beasiswa</label>
                    <textarea id="beasiswa" name="beasiswa" rows="2">{{ old('beasiswa', is_array($gtk->beasiswa) ? json_encode($gtk->beasiswa) : $gtk->beasiswa) }}</textarea>
                </div>
            </div>
        </section>

        {{-- FOOTER --}}
        <div class="ga-form-footer anim-fade-up" style="--delay: 0.26s;">
            <a href="{{ route('adminclaver.gtk.index') }}" class="btn-ga-cancel">Batal</a>
            <button type="submit" class="btn-ga-submit">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Simpan Perubahan GTK</span>
            </button>
        </div>
    </form>

</div>
@endsection