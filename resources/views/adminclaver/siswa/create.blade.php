@extends('layouts.admin-claver')

@section('title', 'Tambah Data Siswa')
@section('page_title', 'Tambah Data Siswa Baru')
@section('page_subtitle', 'Formulir lengkap biodata peserta didik sesuai seluruh field Dapodik & Buku Klapper')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/siswa/siswa_action.css') }}">
@endpush

@section('content')
<div class="sa-page-wrap">

    <div class="sa-topbar-nav anim-fade-up" style="--delay: 0.03s;">
        <div class="sa-breadcrumb">
            <a href="{{ route('adminclaver.siswa.index') }}">Data Siswa</a>
            <span>/</span>
            <strong>Tambah Siswa Baru</strong>
        </div>

        <a href="{{ route('adminclaver.siswa.index') }}" class="btn-sa-back">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Daftar</span>
        </a>
    </div>

    @if($errors->any())
        <div class="sa-alert-error anim-fade-up">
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

    <form method="POST" action="{{ route('adminclaver.siswa.store') }}" enctype="multipart/form-data" class="sa-form-layout">
        @csrf

        {{-- ==================== 1. IDENTITAS UTAMA & BUKU KLAPPER ==================== --}}
        <section class="sa-card anim-fade-up" style="--delay: 0.05s;">
            <div class="sa-card-head">
                <div class="sa-head-icon teal"><i class="fa-regular fa-id-card"></i></div>
                <div>
                    <h3>1. Identitas Utama &amp; Buku Klapper</h3>
                    <p>Nomor induk, identitas kependudukan, kelahiran, agama, dan foto siswa</p>
                </div>
            </div>

            <div class="sa-grid-2">
                <div class="sa-field">
                    <label for="nis">NIS / NIPD</label>
                    <input type="text" id="nis" name="nis" value="{{ old('nis') }}" placeholder="Contoh: 262701001" maxlength="20">
                </div>

                <div class="sa-field">
                    <label for="nisn">NISN</label>
                    <input type="text" id="nisn" name="nisn" value="{{ old('nisn') }}" placeholder="10 Digit NISN" maxlength="20">
                </div>

                <div class="sa-field">
                    <label for="nik">NIK Siswa</label>
                    <input type="text" id="nik" name="nik" value="{{ old('nik') }}" placeholder="16 Digit NIK" maxlength="20">
                </div>

                <div class="sa-field">
                    <label for="no_kk">Nomor Kartu Keluarga (KK)</label>
                    <input type="text" id="no_kk" name="no_kk" value="{{ old('no_kk') }}" placeholder="16 Digit No. KK" maxlength="20">
                </div>

                <div class="sa-field">
                    <label for="no_reg_akta_lahir">No. Registrasi Akta Lahir</label>
                    <input type="text" id="no_reg_akta_lahir" name="no_reg_akta_lahir" value="{{ old('no_reg_akta_lahir') }}" maxlength="50">
                </div>

                <div class="sa-field">
                    <label for="nama_lengkap">Nama Lengkap Siswa <span class="req">*</span></label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" placeholder="Sesuai akta kelahiran" required>
                </div>

                <div class="sa-field">
                    <label for="nama_panggilan">Nama Panggilan</label>
                    <input type="text" id="nama_panggilan" name="nama_panggilan" value="{{ old('nama_panggilan') }}" placeholder="Nama panggilan sehari-hari">
                </div>

                <div class="sa-field">
                    <label for="id_jenis_kelamin">Jenis Kelamin <span class="req">*</span></label>
                    <select id="id_jenis_kelamin" name="id_jenis_kelamin" required>
                        @foreach($jenisKelaminList as $jk)
                            <option value="{{ $jk->id_jenis_kelamin }}" {{ old('id_jenis_kelamin') == $jk->id_jenis_kelamin ? 'selected' : '' }}>
                                {{ $jk->nama_jenis_kelamin }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sa-field">
                    <label for="id_agama">Agama</label>
                    <select id="id_agama" name="id_agama">
                        <option value="">-- Pilih Agama --</option>
                        @foreach($agamaList as $ag)
                            <option value="{{ $ag->id_agama }}" {{ old('id_agama') == $ag->id_agama ? 'selected' : '' }}>
                                {{ $ag->nama_agama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sa-field">
                    <label for="tempat_lahir">Tempat Lahir</label>
                    <input type="text" id="tempat_lahir" name="tempat_lahir" value="{{ old('tempat_lahir') }}" placeholder="Contoh: Ciamis">
                </div>

                <div class="sa-field">
                    <label for="tanggal_lahir">Tanggal Lahir</label>
                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}">
                </div>

                <div class="sa-field">
                    <label for="kebutuhan_khusus">Kebutuhan Khusus</label>
                    <input type="text" id="kebutuhan_khusus" name="kebutuhan_khusus" value="{{ old('kebutuhan_khusus', 'Tidak ada') }}">
                </div>

                <div class="sa-field sa-col-span-2">
                    <label for="foto">Foto Resmi Siswa (JPG / PNG / WEBP, Maks. 2MB)</label>
                    <input type="file" id="foto" name="foto" accept="image/*">
                </div>
            </div>
        </section>

        {{-- ==================== 2. ALAMAT LENGKAP & KONTAK ==================== --}}
        <section class="sa-card anim-fade-up" style="--delay: 0.08s;">
            <div class="sa-card-head">
                <div class="sa-head-icon blue"><i class="fa-solid fa-location-dot"></i></div>
                <div>
                    <h3>2. Alamat Lengkap &amp; Kontak (Sesuai Format Dapodik)</h3>
                    <p>Domisili lengkap, koordinat lokasi, tempat tinggal, transportasi, dan kontak</p>
                </div>
            </div>

            <div class="sa-grid-2">
                <div class="sa-field sa-col-span-2">
                    <label for="alamat">Alamat Jalan / Blok</label>
                    <textarea id="alamat" name="alamat" rows="2" placeholder="Nama jalan, nomor rumah, blok...">{{ old('alamat') }}</textarea>
                </div>

                <div class="sa-field">
                    <label for="rt">RT</label>
                    <input type="text" id="rt" name="rt" value="{{ old('rt') }}" placeholder="001" maxlength="5">
                </div>

                <div class="sa-field">
                    <label for="rw">RW</label>
                    <input type="text" id="rw" name="rw" value="{{ old('rw') }}" placeholder="002" maxlength="5">
                </div>

                <div class="sa-field">
                    <label for="dusun">Nama Dusun</label>
                    <input type="text" id="dusun" name="dusun" value="{{ old('dusun') }}">
                </div>

                <div class="sa-field">
                    <label for="kelurahan">Desa / Kelurahan</label>
                    <input type="text" id="kelurahan" name="kelurahan" value="{{ old('kelurahan') }}">
                </div>

                <div class="sa-field">
                    <label for="kecamatan">Kecamatan</label>
                    <input type="text" id="kecamatan" name="kecamatan" value="{{ old('kecamatan') }}">
                </div>

                <div class="sa-field">
                    <label for="kode_pos">Kode Pos</label>
                    <input type="text" id="kode_pos" name="kode_pos" value="{{ old('kode_pos') }}" maxlength="10">
                </div>

                <div class="sa-field">
                    <label for="lintang">Lintang (Latitude)</label>
                    <input type="text" id="lintang" name="lintang" value="{{ old('lintang') }}" placeholder="-7.123456" maxlength="30">
                </div>

                <div class="sa-field">
                    <label for="bujur">Bujur (Longitude)</label>
                    <input type="text" id="bujur" name="bujur" value="{{ old('bujur') }}" placeholder="108.123456" maxlength="30">
                </div>

                <div class="sa-field">
                    <label for="jenis_tinggal">Jenis Tinggal</label>
                    <select id="jenis_tinggal" name="jenis_tinggal">
                        <option value="">-- Pilih Jenis Tinggal --</option>
                        @foreach(['Bersama orang tua', 'Wali', 'Kost', 'Asrama', 'Panti asuhan', 'Lainnya'] as $jt)
                            <option value="{{ $jt }}" {{ old('jenis_tinggal') === $jt ? 'selected' : '' }}>{{ $jt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sa-field">
                    <label for="alat_transportasi">Alat Transportasi</label>
                    <select id="alat_transportasi" name="alat_transportasi">
                        <option value="">-- Pilih Transportasi --</option>
                        @foreach(['Jalan kaki', 'Kendaraan pribadi', 'Kendaraan umum/angkot', 'Jemputan sekolah', 'Ojek', 'Sepeda', 'Lainnya'] as $at)
                            <option value="{{ $at }}" {{ old('alat_transportasi') === $at ? 'selected' : '' }}>{{ $at }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sa-field">
                    <label for="telepon">Telepon Rumah</label>
                    <input type="text" id="telepon" name="telepon" value="{{ old('telepon') }}" maxlength="20">
                </div>

                <div class="sa-field">
                    <label for="no_hp">No. HP / WhatsApp</label>
                    <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" placeholder="081234567890" maxlength="20">
                </div>

                <div class="sa-field sa-col-span-2">
                    <label for="email">Email Siswa</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama.siswa@claver.sch.id">
                </div>
            </div>
        </section>

        {{-- ==================== 3. DATA ORANG TUA & WALI ==================== --}}
        <section class="sa-card anim-fade-up" style="--delay: 0.11s;">
            <div class="sa-card-head">
                <div class="sa-head-icon teal"><i class="fa-solid fa-users"></i></div>
                <div>
                    <h3>3. Data Orang Tua Kandung &amp; Wali</h3>
                    <p>Identitas, tahun lahir, pendidikan, pekerjaan, dan penghasilan Ayah, Ibu, serta Wali</p>
                </div>
            </div>

            <h4 class="sa-sub-heading">A. Data Ayah Kandung</h4>
            <div class="sa-grid-2" style="margin-bottom: 20px;">
                <div class="sa-field">
                    <label for="nama_ayah">Nama Ayah</label>
                    <input type="text" id="nama_ayah" name="nama_ayah" value="{{ old('nama_ayah') }}">
                </div>
                <div class="sa-field">
                    <label for="nik_ayah">NIK Ayah</label>
                    <input type="text" id="nik_ayah" name="nik_ayah" value="{{ old('nik_ayah') }}" maxlength="20">
                </div>
                <div class="sa-field">
                    <label for="tahun_lahir_ayah">Tahun Lahir Ayah</label>
                    <input type="number" id="tahun_lahir_ayah" name="tahun_lahir_ayah" value="{{ old('tahun_lahir_ayah') }}" placeholder="1980" min="1940" max="2025">
                </div>
                <div class="sa-field">
                    <label for="pendidikan_ayah">Pendidikan Ayah</label>
                    <input type="text" id="pendidikan_ayah" name="pendidikan_ayah" value="{{ old('pendidikan_ayah') }}">
                </div>
                <div class="sa-field">
                    <label for="pekerjaan_ayah">Pekerjaan Ayah</label>
                    <input type="text" id="pekerjaan_ayah" name="pekerjaan_ayah" value="{{ old('pekerjaan_ayah') }}">
                </div>
                <div class="sa-field">
                    <label for="penghasilan_ayah">Penghasilan Ayah</label>
                    <input type="text" id="penghasilan_ayah" name="penghasilan_ayah" value="{{ old('penghasilan_ayah') }}">
                </div>
            </div>

            <h4 class="sa-sub-heading">B. Data Ibu Kandung</h4>
            <div class="sa-grid-2" style="margin-bottom: 20px;">
                <div class="sa-field">
                    <label for="nama_ibu">Nama Ibu</label>
                    <input type="text" id="nama_ibu" name="nama_ibu" value="{{ old('nama_ibu') }}">
                </div>
                <div class="sa-field">
                    <label for="nik_ibu">NIK Ibu</label>
                    <input type="text" id="nik_ibu" name="nik_ibu" value="{{ old('nik_ibu') }}" maxlength="20">
                </div>
                <div class="sa-field">
                    <label for="tahun_lahir_ibu">Tahun Lahir Ibu</label>
                    <input type="number" id="tahun_lahir_ibu" name="tahun_lahir_ibu" value="{{ old('tahun_lahir_ibu') }}" placeholder="1983" min="1940" max="2025">
                </div>
                <div class="sa-field">
                    <label for="pendidikan_ibu">Pendidikan Ibu</label>
                    <input type="text" id="pendidikan_ibu" name="pendidikan_ibu" value="{{ old('pendidikan_ibu') }}">
                </div>
                <div class="sa-field">
                    <label for="pekerjaan_ibu">Pekerjaan Ibu</label>
                    <input type="text" id="pekerjaan_ibu" name="pekerjaan_ibu" value="{{ old('pekerjaan_ibu') }}">
                </div>
                <div class="sa-field">
                    <label for="penghasilan_ibu">Penghasilan Ibu</label>
                    <input type="text" id="penghasilan_ibu" name="penghasilan_ibu" value="{{ old('penghasilan_ibu') }}">
                </div>
            </div>

            <h4 class="sa-sub-heading">C. Data Wali</h4>
            <div class="sa-grid-2">
                <div class="sa-field">
                    <label for="nama_wali">Nama Wali</label>
                    <input type="text" id="nama_wali" name="nama_wali" value="{{ old('nama_wali') }}">
                </div>
                <div class="sa-field">
                    <label for="nik_wali">NIK Wali</label>
                    <input type="text" id="nik_wali" name="nik_wali" value="{{ old('nik_wali') }}" maxlength="20">
                </div>
                <div class="sa-field">
                    <label for="tahun_lahir_wali">Tahun Lahir Wali</label>
                    <input type="number" id="tahun_lahir_wali" name="tahun_lahir_wali" value="{{ old('tahun_lahir_wali') }}" min="1940" max="2025">
                </div>
                <div class="sa-field">
                    <label for="pendidikan_wali">Pendidikan Wali</label>
                    <input type="text" id="pendidikan_wali" name="pendidikan_wali" value="{{ old('pendidikan_wali') }}">
                </div>
                <div class="sa-field">
                    <label for="pekerjaan_wali">Pekerjaan Wali</label>
                    <input type="text" id="pekerjaan_wali" name="pekerjaan_wali" value="{{ old('pekerjaan_wali') }}">
                </div>
                <div class="sa-field">
                    <label for="penghasilan_wali">Penghasilan Wali</label>
                    <input type="text" id="penghasilan_wali" name="penghasilan_wali" value="{{ old('penghasilan_wali') }}">
                </div>
            </div>
        </section>

        {{-- ==================== 4. DATA KESEJAHTERAAN & BANTUAN ==================== --}}
        <section class="sa-card anim-fade-up" style="--delay: 0.14s;">
            <div class="sa-card-head">
                <div class="sa-head-icon blue"><i class="fa-solid fa-hand-holding-heart"></i></div>
                <div>
                    <h3>4. Data Kesejahteraan &amp; Bantuan (KPS / KIP / KKS / PIP)</h3>
                    <p>Kartu perlindungan sosial, program Indonesia pintar, dan informasi rekening bank</p>
                </div>
            </div>

            <div class="sa-grid-2">
                <div class="sa-field">
                    <label for="penerima_kps">Penerima KPS</label>
                    <select id="penerima_kps" name="penerima_kps">
                        <option value="0" {{ old('penerima_kps', '0') == '0' ? 'selected' : '' }}>Tidak</option>
                        <option value="1" {{ old('penerima_kps') == '1' ? 'selected' : '' }}>Ya</option>
                    </select>
                </div>

                <div class="sa-field">
                    <label for="no_kps">Nomor KPS</label>
                    <input type="text" id="no_kps" name="no_kps" value="{{ old('no_kps') }}" maxlength="50">
                </div>

                <div class="sa-field">
                    <label for="penerima_kip">Penerima KIP</label>
                    <select id="penerima_kip" name="penerima_kip">
                        <option value="0" {{ old('penerima_kip', '0') == '0' ? 'selected' : '' }}>Tidak</option>
                        <option value="1" {{ old('penerima_kip') == '1' ? 'selected' : '' }}>Ya</option>
                    </select>
                </div>

                <div class="sa-field">
                    <label for="nomor_kip">Nomor KIP</label>
                    <input type="text" id="nomor_kip" name="nomor_kip" value="{{ old('nomor_kip') }}" maxlength="50">
                </div>

                <div class="sa-field">
                    <label for="nama_di_kip">Nama di KIP</label>
                    <input type="text" id="nama_di_kip" name="nama_di_kip" value="{{ old('nama_di_kip') }}">
                </div>

                <div class="sa-field">
                    <label for="nomor_kks">Nomor KKS</label>
                    <input type="text" id="nomor_kks" name="nomor_kks" value="{{ old('nomor_kks') }}" maxlength="50">
                </div>

                <div class="sa-field">
                    <label for="layak_pip">Layak PIP</label>
                    <select id="layak_pip" name="layak_pip">
                        <option value="0" {{ old('layak_pip', '0') == '0' ? 'selected' : '' }}>Tidak</option>
                        <option value="1" {{ old('layak_pip') == '1' ? 'selected' : '' }}>Ya</option>
                    </select>
                </div>

                <div class="sa-field">
                    <label for="alasan_layak_pip">Alasan Layak PIP</label>
                    <input type="text" id="alasan_layak_pip" name="alasan_layak_pip" value="{{ old('alasan_layak_pip') }}">
                </div>

                <div class="sa-field">
                    <label for="bank">Nama Bank</label>
                    <input type="text" id="bank" name="bank" value="{{ old('bank') }}" placeholder="Contoh: BRI / BNI / Mandiri">
                </div>

                <div class="sa-field">
                    <label for="nomor_rekening_bank">Nomor Rekening Bank</label>
                    <input type="text" id="nomor_rekening_bank" name="nomor_rekening_bank" value="{{ old('nomor_rekening_bank') }}" maxlength="50">
                </div>

                <div class="sa-field sa-col-span-2">
                    <label for="rekening_atas_nama">Rekening Atas Nama</label>
                    <input type="text" id="rekening_atas_nama" name="rekening_atas_nama" value="{{ old('rekening_atas_nama') }}">
                </div>
            </div>
        </section>

        {{-- ==================== 5. DATA PERIODIK & KELUARGA ==================== --}}
        <section class="sa-card anim-fade-up" style="--delay: 0.17s;">
            <div class="sa-card-head">
                <div class="sa-head-icon teal"><i class="fa-solid fa-ruler-combined"></i></div>
                <div>
                    <h3>5. Data Periodik &amp; Keluarga</h3>
                    <p>Urutan anak, jumlah saudara kandung, jarak rumah, dan pengukuran fisik periodik</p>
                </div>
            </div>

            <div class="sa-grid-2">
                <div class="sa-field">
                    <label for="anak_ke">Anak Ke-berapa</label>
                    <input type="number" id="anak_ke" name="anak_ke" value="{{ old('anak_ke') }}" min="1" max="50">
                </div>

                <div class="sa-field">
                    <label for="jml_saudara_kandung">Jumlah Saudara Kandung</label>
                    <input type="number" id="jml_saudara_kandung" name="jml_saudara_kandung" value="{{ old('jml_saudara_kandung') }}" min="0" max="50">
                </div>

                <div class="sa-field">
                    <label for="jarak_rumah_km">Jarak Rumah ke Sekolah (KM)</label>
                    <input type="number" step="0.01" id="jarak_rumah_km" name="jarak_rumah_km" value="{{ old('jarak_rumah_km') }}" placeholder="Contoh: 2.50">
                </div>

                <div class="sa-field">
                    <label for="berat_badan">Berat Badan (KG)</label>
                    <input type="number" step="0.01" id="berat_badan" name="berat_badan" value="{{ old('berat_badan') }}" placeholder="Contoh: 45.50">
                </div>

                <div class="sa-field">
                    <label for="tinggi_badan">Tinggi Badan (CM)</label>
                    <input type="number" step="0.01" id="tinggi_badan" name="tinggi_badan" value="{{ old('tinggi_badan') }}" placeholder="Contoh: 155.00">
                </div>

                <div class="sa-field">
                    <label for="lingkar_kepala">Lingkar Kepala (CM)</label>
                    <input type="number" step="0.01" id="lingkar_kepala" name="lingkar_kepala" value="{{ old('lingkar_kepala') }}" placeholder="Contoh: 54.00">
                </div>
            </div>
        </section>

        {{-- ==================== 6. STATUS AKADEMIK, KELULUSAN (STTB) & MUTASI ==================== --}}
        <section class="sa-card anim-fade-up" style="--delay: 0.20s;">
            <div class="sa-card-head">
                <div class="sa-head-icon blue"><i class="fa-solid fa-graduation-cap"></i></div>
                <div>
                    <h3>6. Status Akademik, Kelulusan (STTB) &amp; Mutasi</h3>
                    <p>Penempatan kelas, angkatan, riwayat sekolah asal, mutasi, serta nomor ijazah/STTB</p>
                </div>
            </div>

            <div class="sa-grid-2">
                <div class="sa-field">
                    <label for="kelas_id">Kelas / Rombel Awal</label>
                    <select id="kelas_id" name="kelas_id">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($kelasList as $kls)
                            <option value="{{ $kls->id }}" {{ old('kelas_id') == $kls->id ? 'selected' : '' }}>
                                {{ $kls->nama_kelas }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sa-field">
                    <label for="status">Status Akademik <span class="req">*</span></label>
                    <select id="status" name="status" required>
                        @foreach($statusList as $st)
                            <option value="{{ $st }}" {{ old('status', 'Aktif') === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sa-field">
                    <label for="angkatan">Angkatan (Tahun Masuk)</label>
                    <input type="text" id="angkatan" name="angkatan" value="{{ old('angkatan', date('Y')) }}" maxlength="4">
                </div>

                <div class="sa-field">
                    <label for="sekolah_asal">Sekolah Asal</label>
                    <input type="text" id="sekolah_asal" name="sekolah_asal" value="{{ old('sekolah_asal') }}">
                </div>

                <div class="sa-field">
                    <label for="sekolah_tujuan">Sekolah Tujuan</label>
                    <input type="text" id="sekolah_tujuan" name="sekolah_tujuan" value="{{ old('sekolah_tujuan') }}">
                </div>

                <div class="sa-field">
                    <label for="tanggal_mutasi">Tanggal Mutasi</label>
                    <input type="date" id="tanggal_mutasi" name="tanggal_mutasi" value="{{ old('tanggal_mutasi') }}">
                </div>

                <div class="sa-field">
                    <label for="tanggal_lulus">Tanggal Lulus</label>
                    <input type="date" id="tanggal_lulus" name="tanggal_lulus" value="{{ old('tanggal_lulus') }}">
                </div>

                <div class="sa-field">
                    <label for="no_peserta_un">Nomor Peserta UN</label>
                    <input type="text" id="no_peserta_un" name="no_peserta_un" value="{{ old('no_peserta_un') }}" maxlength="50">
                </div>

                <div class="sa-field">
                    <label for="skhun">SKHUN</label>
                    <input type="text" id="skhun" name="skhun" value="{{ old('skhun') }}" maxlength="50">
                </div>

                <div class="sa-field">
                    <label for="no_seri_ijazah">Nomor Seri Ijazah (Mendapat STTB)</label>
                    <input type="text" id="no_seri_ijazah" name="no_seri_ijazah" value="{{ old('no_seri_ijazah') }}" maxlength="50">
                </div>
            </div>
        </section>

        {{-- FOOTER SIMPAN --}}
        <div class="sa-form-footer anim-fade-up" style="--delay: 0.23s;">
            <a href="{{ route('adminclaver.siswa.index') }}" class="btn-sa-cancel">Batal</a>
            <button type="submit" class="btn-sa-submit">
                <i class="fa-solid fa-check"></i>
                <span>Simpan Data Lengkap Siswa</span>
            </button>
        </div>
    </form>

</div>
@endsection