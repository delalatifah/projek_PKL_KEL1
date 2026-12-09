@extends('layouts.kepegawaian-claver')

@section('title', 'Edit Data Guru')
@section('page_title', 'Edit Data Guru')
@section('page_subtitle', 'Perbarui data lengkap PTK / Guru')

@push('styles')
<style>
    .kg-form-wrap {
        max-width: 1020px;
        margin: 0 auto;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 22px;
    }
    .kg-form-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }
    .kg-sec-title {
        margin: 22px 0 12px;
        padding-bottom: 6px;
        border-bottom: 1px solid #e2e8f0;
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
    }
    .kg-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    .kg-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }
    .kg-field {
        margin-bottom: 12px;
    }
    .kg-field label {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 5px;
    }
    .kg-field input,
    .kg-field select,
    .kg-field textarea {
        width: 100%;
        padding: 8px 11px;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        font-size: 13px;
        color: #0f172a;
        background: #ffffff;
    }
    .kg-checks {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        margin: 8px 0 14px;
        font-size: 12.5px;
        color: #1e293b;
    }
    .kg-checks label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-weight: 500;
        cursor: pointer;
    }
    .btn-kg-back {
        flex: 0 0 auto;
        width: auto;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
    }
    .btn-kg-save {
        flex: 0 0 auto;
        width: auto;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 16px;
        border-radius: 10px;
        border: none;
        background: #0f766e;
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }
    .kg-form-foot {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 20px;
        padding-top: 16px;
        border-top: 1px solid #e2e8f0;
    }
    @media (max-width: 780px) {
        .kg-grid-2, .kg-grid-3 {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="kpg-guru-page">
    @if($errors->any())
        <div style="max-width: 1020px; margin: 0 auto 14px; padding: 12px 16px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 13px;">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="kg-form-wrap">
        <div class="kg-form-head">
            <h4 style="margin: 0; font-size: 16px;">Form Edit Data Guru — {{ $guru->nama_lengkap ?? '-' }}</h4>
            <a href="{{ route('kepegawaian.guru.show', $guru->id) }}" class="btn-kg-back">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali</span>
            </a>
        </div>

        <form method="POST" action="{{ route('kepegawaian.guru.update', $guru->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="kg-sec-title" style="margin-top: 4px;">1. Identitas Utama PTK</div>
            <div class="kg-grid-3">
                <div class="kg-field">
                    <label>Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $guru->nama_lengkap ?? '') }}" required>
                </div>
                <div class="kg-field">
                    <label>NIP</label>
                    <input type="text" name="nip" value="{{ old('nip', $guru->nip ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>NUPTK</label>
                    <input type="text" name="nuptk" value="{{ old('nuptk', $guru->nuptk ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>NIK</label>
                    <input type="text" name="nik" value="{{ old('nik', $guru->nik ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>No. KK</label>
                    <input type="text" name="no_kk" value="{{ old('no_kk', $guru->no_kk ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Jenis Kelamin</label>
                    @php $jkCurrent = (string) old('id_jenis_kelamin', $guru->id_jenis_kelamin ?? 1); @endphp
                    <select name="id_jenis_kelamin">
                        @if(isset($jenisKelamin) && $jenisKelamin->count() > 0)
                            @foreach($jenisKelamin as $jk)
                                @php $jkId = (string) ($jk->id_jenis_kelamin ?? $jk->id); @endphp
                                <option value="{{ $jkId }}" {{ $jkCurrent === $jkId ? 'selected' : '' }}>
                                    {{ $jk->nama_jenis_kelamin ?? ($jk->keterangan ?? 'JK #' . $jkId) }}
                                </option>
                            @endforeach
                        @else
                            <option value="1" {{ $jkCurrent === '1' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="2" {{ $jkCurrent === '2' ? 'selected' : '' }}>Perempuan</option>
                        @endif
                    </select>
                </div>
                <div class="kg-field">
                    <label>Agama</label>
                    @php $agCurrent = (string) old('id_agama', $guru->id_agama ?? ''); @endphp
                    @if(isset($agamaList) && $agamaList->count() > 0)
                        <select name="id_agama">
                            <option value="">-- Pilih Agama --</option>
                            @foreach($agamaList as $ag)
                                @php $agId = (string) ($ag->id_agama ?? $ag->id); @endphp
                                <option value="{{ $agId }}" {{ $agCurrent === $agId ? 'selected' : '' }}>
                                    {{ $ag->nama_agama ?? ($ag->keterangan ?? 'Agama #' . $agId) }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <input type="number" name="id_agama" value="{{ $agCurrent }}">
                    @endif
                </div>
                <div class="kg-field">
                    <label>Tempat Lahir</label>
                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $guru->tempat_lahir ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $guru->tanggal_lahir ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Kewarganegaraan</label>
                    <input type="text" name="kewarganegaraan" value="{{ old('kewarganegaraan', $guru->kewarganegaraan ?? 'ID') }}">
                </div>
                <div class="kg-field">
                    <label>Nama Ibu Kandung</label>
                    <input type="text" name="nama_ibu_kandung" value="{{ old('nama_ibu_kandung', $guru->nama_ibu_kandung ?? '') }}">
                </div>
            </div>

            <div class="kg-sec-title">2. Alamat &amp; Kontak</div>
            <div class="kg-field">
                <label>Alamat Jalan</label>
                <textarea name="alamat" rows="2">{{ old('alamat', $guru->alamat ?? '') }}</textarea>
            </div>
            <div class="kg-grid-3">
                <div class="kg-field">
                    <label>RT</label>
                    <input type="text" name="rt" value="{{ old('rt', $guru->rt ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>RW</label>
                    <input type="text" name="rw" value="{{ old('rw', $guru->rw ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Dusun</label>
                    <input type="text" name="dusun" value="{{ old('dusun', $guru->dusun ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Kelurahan / Desa</label>
                    <input type="text" name="kelurahan" value="{{ old('kelurahan', $guru->kelurahan ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Kecamatan</label>
                    <input type="text" name="kecamatan" value="{{ old('kecamatan', $guru->kecamatan ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Kode Pos</label>
                    <input type="text" name="kode_pos" value="{{ old('kode_pos', $guru->kode_pos ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Lintang</label>
                    <input type="text" name="lintang" value="{{ old('lintang', $guru->lintang ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Bujur</label>
                    <input type="text" name="bujur" value="{{ old('bujur', $guru->bujur ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Telepon</label>
                    <input type="text" name="telepon" value="{{ old('telepon', $guru->telepon ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>No. HP</label>
                    <input type="text" name="no_hp" value="{{ old('no_hp', $guru->no_hp ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Email</label>
                    <input type="email" name="email" value="{{ old('email', $guru->email ?? '') }}">
                </div>
            </div>

            <div class="kg-sec-title">3. Data Kepegawaian &amp; SK</div>
            <div class="kg-grid-3">
                <div class="kg-field">
                    <label>Status Kepegawaian</label>
                    <input type="text" name="status_kepegawaian" value="{{ old('status_kepegawaian', $guru->status_kepegawaian ?? 'PNS') }}">
                </div>
                <div class="kg-field">
                    <label>Jenis PTK</label>
                    <input type="text" name="jenis_ptk" value="{{ old('jenis_ptk', $guru->jenis_ptk ?? 'Guru') }}">
                </div>
                <div class="kg-field">
                    <label>Tugas Tambahan</label>
                    <input type="text" name="tugas_tambahan" value="{{ old('tugas_tambahan', $guru->tugas_tambahan ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>SK CPNS</label>
                    <input type="text" name="sk_cpns" value="{{ old('sk_cpns', $guru->sk_cpns ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Tanggal CPNS</label>
                    <input type="date" name="tanggal_cpns" value="{{ old('tanggal_cpns', $guru->tanggal_cpns ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>SK Pengangkatan</label>
                    <input type="text" name="sk_pengangkatan" value="{{ old('sk_pengangkatan', $guru->sk_pengangkatan ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>TMT Pengangkatan</label>
                    <input type="date" name="tmt_pengangkatan" value="{{ old('tmt_pengangkatan', $guru->tmt_pengangkatan ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Lembaga Pengangkatan</label>
                    <input type="text" name="lembaga_pengangkatan" value="{{ old('lembaga_pengangkatan', $guru->lembaga_pengangkatan ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Pangkat / Golongan</label>
                    <input type="text" name="pangkat_golongan" value="{{ old('pangkat_golongan', $guru->pangkat_golongan ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>TMT PNS</label>
                    <input type="date" name="tmt_pns" value="{{ old('tmt_pns', $guru->tmt_pns ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Sumber Gaji</label>
                    <input type="text" name="sumber_gaji" value="{{ old('sumber_gaji', $guru->sumber_gaji ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Karpeg</label>
                    <input type="text" name="karpeg" value="{{ old('karpeg', $guru->karpeg ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Karis / Karsu</label>
                    <input type="text" name="karis_karsu" value="{{ old('karis_karsu', $guru->karis_karsu ?? '') }}">
                </div>
            </div>

            <div class="kg-sec-title">4. Kompetensi &amp; Kepemimpinan</div>
            <div class="kg-grid-2">
                <div class="kg-field">
                    <label>NUKS</label>
                    <input type="text" name="nuks" value="{{ old('nuks', $guru->nuks ?? '') }}">
                </div>
            </div>
            <div class="kg-checks">
                <label><input type="checkbox" name="sudah_lisensi_kepsek" value="1" {{ old('sudah_lisensi_kepsek', $guru->sudah_lisensi_kepsek ?? false) ? 'checked' : '' }}> Sudah Lisensi Kepsek</label>
                <label><input type="checkbox" name="pernah_diklat_kepengawasan" value="1" {{ old('pernah_diklat_kepengawasan', $guru->pernah_diklat_kepengawasan ?? false) ? 'checked' : '' }}> Pernah Diklat Kepengawasan</label>
                <label><input type="checkbox" name="keahlian_braille" value="1" {{ old('keahlian_braille', $guru->keahlian_braille ?? false) ? 'checked' : '' }}> Keahlian Braille</label>
                <label><input type="checkbox" name="keahlian_bahasa_isyarat" value="1" {{ old('keahlian_bahasa_isyarat', $guru->keahlian_bahasa_isyarat ?? false) ? 'checked' : '' }}> Keahlian Bahasa Isyarat</label>
            </div>

            <div class="kg-sec-title">5. Data Keluarga / Pasangan</div>
            <div class="kg-grid-2">
                <div class="kg-field">
                    <label>Status Perkawinan</label>
                    <input type="text" name="status_perkawinan" value="{{ old('status_perkawinan', $guru->status_perkawinan ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Nama Suami / Istri</label>
                    <input type="text" name="nama_suami_istri" value="{{ old('nama_suami_istri', $guru->nama_suami_istri ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>NIP Suami / Istri</label>
                    <input type="text" name="nip_suami_istri" value="{{ old('nip_suami_istri', $guru->nip_suami_istri ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Pekerjaan Suami / Istri</label>
                    <input type="text" name="pekerjaan_suami_istri" value="{{ old('pekerjaan_suami_istri', $guru->pekerjaan_suami_istri ?? '') }}">
                </div>
            </div>

            <div class="kg-sec-title">6. Data Pajak &amp; Rekening Gaji</div>
            <div class="kg-grid-3">
                <div class="kg-field">
                    <label>NPWP</label>
                    <input type="text" name="npwp" value="{{ old('npwp', $guru->npwp ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Nama Wajib Pajak</label>
                    <input type="text" name="nama_wajib_pajak" value="{{ old('nama_wajib_pajak', $guru->nama_wajib_pajak ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Bank</label>
                    <input type="text" name="bank" value="{{ old('bank', $guru->bank ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Nomor Rekening Bank</label>
                    <input type="text" name="nomor_rekening_bank" value="{{ old('nomor_rekening_bank', $guru->nomor_rekening_bank ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Rekening Atas Nama</label>
                    <input type="text" name="rekening_atas_nama" value="{{ old('rekening_atas_nama', $guru->rekening_atas_nama ?? '') }}">
                </div>
            </div>

            <div class="kg-sec-title">7. Riwayat Tambahan &amp; Profil Web</div>
            <div class="kg-grid-2">
                <div class="kg-field">
                    <label>Riwayat Pendidikan</label>
                    <textarea name="riwayat_pendidikan" rows="2">{{ old('riwayat_pendidikan', $guru->riwayat_pendidikan ?? '') }}</textarea>
                </div>
                <div class="kg-field">
                    <label>Diklat</label>
                    <textarea name="diklat" rows="2">{{ old('diklat', $guru->diklat ?? '') }}</textarea>
                </div>
                <div class="kg-field">
                    <label>Penghargaan</label>
                    <textarea name="penghargaan" rows="2">{{ old('penghargaan', $guru->penghargaan ?? '') }}</textarea>
                </div>
                <div class="kg-field">
                    <label>Beasiswa</label>
                    <textarea name="beasiswa" rows="2">{{ old('beasiswa', $guru->beasiswa ?? '') }}</textarea>
                </div>
                <div class="kg-field">
                    <label>Tunjangan</label>
                    <textarea name="tunjangan" rows="2">{{ old('tunjangan', $guru->tunjangan ?? '') }}</textarea>
                </div>
                <div class="kg-field">
                    <label>Ganti Foto Profil (Opsional)</label>
                    <input type="file" name="foto" accept="image/*">
                </div>
            </div>
            <div class="kg-grid-2">
                <div class="kg-field">
                    <label>Jabatan</label>
                    <input type="text" name="jabatan" value="{{ old('jabatan', $guru->jabatan ?? '') }}">
                </div>
                <div class="kg-field">
                    <label>Mata Pelajaran (Mapel)</label>
                    <input type="text" name="mapel" value="{{ old('mapel', $guru->mapel ?? '') }}">
                </div>
            </div>
            <div class="kg-checks">
                <label><input type="checkbox" name="is_aktif" value="1" {{ old('is_aktif', $guru->is_aktif ?? true) ? 'checked' : '' }}> PTK Aktif</label>
            </div>

            <div class="kg-form-foot">
                <a href="{{ route('kepegawaian.guru.show', $guru->id) }}" class="btn-kg-back">Batal</a>
                <button type="submit" class="btn-kg-save">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection