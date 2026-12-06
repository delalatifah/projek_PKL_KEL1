@extends('layouts.admin-claver')

@section('title', 'Detail Profil Siswa')
@section('page_title', 'Detail Profil Peserta Didik')
@section('page_subtitle', 'Rincian lengkap seluruh data Dapodik, Buku Klapper, orang tua, bantuan, dan status akademik')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/siswa/siswa_action.css') }}">
@endpush

@section('content')
<div class="sa-page-wrap">

    {{-- TOP BAR NAV --}}
    <div class="sa-topbar-nav anim-fade-up" style="--delay: 0.03s;">
        <div class="sa-breadcrumb">
            <a href="{{ route('adminclaver.siswa.index') }}">Data Siswa</a>
            <span>/</span>
            <strong>Detail Profil Lengkap</strong>
        </div>

        <div class="sa-top-actions">

            <a href="{{ route('adminclaver.siswa.edit', $siswa->id) }}" class="btn-sa-submit">
                <i class="fa-regular fa-pen-to-square"></i>
                <span>Edit Data Siswa</span>
            </a>
        </div>
    </div>

    @php
        $inisial = collect(explode(' ', $siswa->nama_lengkap))
            ->filter()
            ->take(2)
            ->map(fn($w) => strtoupper(substr($w, 0, 1)))
            ->implode('') ?: 'SW';

        $riwayatAktif = $siswa->riwayat_kelas?->sortByDesc('id')->first();
        $namaKelas    = $riwayatAktif?->kelas?->nama_kelas ?? 'Belum Ada Kelas';
        $jkText       = $siswa->jenis_kelamin?->nama_jenis_kelamin ?? '-';
        $agamaText    = $siswa->agama?->nama_agama ?? '-';
        $statusText   = $siswa->status ?? 'Aktif';
    @endphp

    {{-- BANNER PROFIL SISWA --}}
    <section class="sa-profile-hero anim-fade-up" style="--delay: 0.07s;">
        <div class="sa-hero-left">
            @if($siswa->foto)
                <img src="{{ asset('storage/' . $siswa->foto) }}" alt="{{ $siswa->nama_lengkap }}" style="width:68px;height:68px;border-radius:16px;object-fit:cover;border:2px solid #E2E8F0;">
            @else
                <div class="sa-hero-avatar">{{ $inisial }}</div>
            @endif
            <div>
                <div class="sa-hero-badges">
                    <span class="sa-badge {{ $statusText === 'Aktif' ? 'green' : 'gray' }}">{{ $statusText }}</span>
                    <span class="sa-badge blue">{{ $namaKelas }}</span>
                    <span class="sa-badge gray">Angkatan {{ $siswa->angkatan ?: '-' }}</span>
                </div>
                <h2>{{ $siswa->nama_lengkap }}</h2>
                <p>NIS: {{ $siswa->nis ?? '-' }} &bull; NISN: {{ $siswa->nisn ?: '-' }} &bull; NIK: {{ $siswa->nik ?: '-' }}</p>
            </div>
        </div>

        <form method="POST"
              action="{{ route('adminclaver.siswa.destroy', $siswa->id) }}"
              onsubmit="return confirm('Yakin ingin menghapus permanen data siswa {{ $siswa->nama_lengkap }}?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn-sa-danger">
                <i class="fa-regular fa-trash-can"></i>
                <span>Hapus Siswa</span>
            </button>
        </form>
    </section>

    {{-- GRID INFORMASI DETAIL LENGKAP (6 KARTU) --}}
    <div class="sa-detail-grid anim-fade-up" style="--delay: 0.12s;">

        {{-- 1. IDENTITAS UTAMA & BUKU KLAPPER --}}
        <section class="sa-card">
            <div class="sa-card-head">
                <div class="sa-head-icon teal"><i class="fa-regular fa-id-card"></i></div>
                <div>
                    <h3>1. Identitas Utama &amp; Buku Klapper</h3>
                    <p>Nomor induk, kependudukan, kelahiran, dan agama</p>
                </div>
            </div>
            <div class="sa-spec-list">
                <div class="sa-spec-row"><span>NIS / NIPD</span><strong>{{ $siswa->nis ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>NISN</span><strong>{{ $siswa->nisn ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>NIK Siswa</span><strong>{{ $siswa->nik ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>No. Kartu Keluarga (KK)</span><strong>{{ $siswa->no_kk ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>No. Reg. Akta Lahir</span><strong>{{ $siswa->no_reg_akta_lahir ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Nama Lengkap</span><strong>{{ $siswa->nama_lengkap }}</strong></div>
                <div class="sa-spec-row"><span>Nama Panggilan</span><strong>{{ $siswa->nama_panggilan ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Jenis Kelamin</span><strong>{{ $jkText }}</strong></div>
                <div class="sa-spec-row"><span>Agama</span><strong>{{ $agamaText }}</strong></div>
                <div class="sa-spec-row"><span>Tempat Lahir</span><strong>{{ $siswa->tempat_lahir ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Tanggal Lahir</span><strong>{{ $siswa->tanggal_lahir ? $siswa->tanggal_lahir->translatedFormat('d F Y') : '-' }}</strong></div>
                <div class="sa-spec-row"><span>Kebutuhan Khusus</span><strong>{{ $siswa->kebutuhan_khusus ?: 'Tidak ada' }}</strong></div>
            </div>
        </section>

        {{-- 2. ALAMAT LENGKAP & KONTAK --}}
        <section class="sa-card">
            <div class="sa-card-head">
                <div class="sa-head-icon blue"><i class="fa-solid fa-location-dot"></i></div>
                <div>
                    <h3>2. Alamat Lengkap &amp; Kontak</h3>
                    <p>Domisili Dapodik, koordinat, transportasi, dan komunikasi</p>
                </div>
            </div>
            <div class="sa-spec-list">
                <div class="sa-spec-row"><span>Alamat Jalan</span><strong>{{ $siswa->alamat ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>RT / RW</span><strong>{{ ($siswa->rt || $siswa->rw) ? ($siswa->rt ?? '-') . ' / ' . ($siswa->rw ?? '-') : '-' }}</strong></div>
                <div class="sa-spec-row"><span>Dusun</span><strong>{{ $siswa->dusun ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Kelurahan / Desa</span><strong>{{ $siswa->kelurahan ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Kecamatan</span><strong>{{ $siswa->kecamatan ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Kode Pos</span><strong>{{ $siswa->kode_pos ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Lintang (Latitude)</span><strong>{{ $siswa->lintang ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Bujur (Longitude)</span><strong>{{ $siswa->bujur ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Jenis Tinggal</span><strong>{{ $siswa->jenis_tinggal ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Alat Transportasi</span><strong>{{ $siswa->alat_transportasi ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Telepon Rumah</span><strong>{{ $siswa->telepon ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>No. HP / WhatsApp</span><strong>{{ $siswa->no_hp ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Email Siswa</span><strong>{{ $siswa->email ?: '-' }}</strong></div>
            </div>
        </section>

        {{-- 3. DATA AYAH & IBU KANDUNG --}}
        <section class="sa-card">
            <div class="sa-card-head">
                <div class="sa-head-icon teal"><i class="fa-solid fa-user-group"></i></div>
                <div>
                    <h3>3. Data Ayah &amp; Ibu Kandung</h3>
                    <p>Identitas, tahun lahir, pendidikan, pekerjaan, dan penghasilan orang tua</p>
                </div>
            </div>
            <div class="sa-spec-list">
                <div class="sa-spec-row"><span>Nama Ayah</span><strong>{{ $siswa->nama_ayah ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>NIK Ayah</span><strong>{{ $siswa->nik_ayah ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Tahun Lahir Ayah</span><strong>{{ $siswa->tahun_lahir_ayah ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Pendidikan Ayah</span><strong>{{ $siswa->pendidikan_ayah ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Pekerjaan Ayah</span><strong>{{ $siswa->pekerjaan_ayah ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Penghasilan Ayah</span><strong>{{ $siswa->penghasilan_ayah ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Nama Ibu</span><strong>{{ $siswa->nama_ibu ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>NIK Ibu</span><strong>{{ $siswa->nik_ibu ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Tahun Lahir Ibu</span><strong>{{ $siswa->tahun_lahir_ibu ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Pendidikan Ibu</span><strong>{{ $siswa->pendidikan_ibu ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Pekerjaan Ibu</span><strong>{{ $siswa->pekerjaan_ibu ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Penghasilan Ibu</span><strong>{{ $siswa->penghasilan_ibu ?: '-' }}</strong></div>
            </div>
        </section>

        {{-- 4. DATA WALI & DATA PERIODIK KELUARGA --}}
        <section class="sa-card">
            <div class="sa-card-head">
                <div class="sa-head-icon blue"><i class="fa-solid fa-ruler-combined"></i></div>
                <div>
                    <h3>4. Data Wali &amp; Data Periodik Fisik</h3>
                    <p>Biodata wali murid, urutan saudara, jarak rumah, dan kesehatan fisik</p>
                </div>
            </div>
            <div class="sa-spec-list">
                <div class="sa-spec-row"><span>Nama Wali</span><strong>{{ $siswa->nama_wali ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>NIK Wali</span><strong>{{ $siswa->nik_wali ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Tahun Lahir Wali</span><strong>{{ $siswa->tahun_lahir_wali ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Pendidikan Wali</span><strong>{{ $siswa->pendidikan_wali ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Pekerjaan Wali</span><strong>{{ $siswa->pekerjaan_wali ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Penghasilan Wali</span><strong>{{ $siswa->penghasilan_wali ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Anak Ke-berapa</span><strong>{{ $siswa->anak_ke ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Jumlah Saudara Kandung</span><strong>{{ $siswa->jml_saudara_kandung ?? '-' }}</strong></div>
                <div class="sa-spec-row"><span>Jarak Rumah ke Sekolah</span><strong>{{ $siswa->jarak_rumah_km ? $siswa->jarak_rumah_km . ' KM' : '-' }}</strong></div>
                <div class="sa-spec-row"><span>Berat Badan</span><strong>{{ $siswa->berat_badan ? $siswa->berat_badan . ' KG' : '-' }}</strong></div>
                <div class="sa-spec-row"><span>Tinggi Badan</span><strong>{{ $siswa->tinggi_badan ? $siswa->tinggi_badan . ' CM' : '-' }}</strong></div>
                <div class="sa-spec-row"><span>Lingkar Kepala</span><strong>{{ $siswa->lingkar_kepala ? $siswa->lingkar_kepala . ' CM' : '-' }}</strong></div>
            </div>
        </section>

        {{-- 5. DATA KESEJAHTERAAN & BANTUAN --}}
        <section class="sa-card">
            <div class="sa-card-head">
                <div class="sa-head-icon teal"><i class="fa-solid fa-hand-holding-heart"></i></div>
                <div>
                    <h3>5. Kesejahteraan &amp; Bantuan Sosial</h3>
                    <p>Kepemilikan KPS, KIP, KKS, kelayakan PIP, dan rekening bank</p>
                </div>
            </div>
            <div class="sa-spec-list">
                <div class="sa-spec-row"><span>Penerima KPS</span><strong>{{ $siswa->penerima_kps ? 'Ya' : 'Tidak' }}</strong></div>
                <div class="sa-spec-row"><span>Nomor KPS</span><strong>{{ $siswa->no_kps ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Penerima KIP</span><strong>{{ $siswa->penerima_kip ? 'Ya' : 'Tidak' }}</strong></div>
                <div class="sa-spec-row"><span>Nomor KIP</span><strong>{{ $siswa->nomor_kip ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Nama di KIP</span><strong>{{ $siswa->nama_di_kip ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Nomor KKS</span><strong>{{ $siswa->nomor_kks ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Layak PIP</span><strong>{{ $siswa->layak_pip ? 'Ya' : 'Tidak' }}</strong></div>
                <div class="sa-spec-row"><span>Alasan Layak PIP</span><strong>{{ $siswa->alasan_layak_pip ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Nama Bank</span><strong>{{ $siswa->bank ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Nomor Rekening Bank</span><strong>{{ $siswa->nomor_rekening_bank ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Rekening Atas Nama</span><strong>{{ $siswa->rekening_atas_nama ?: '-' }}</strong></div>
            </div>
        </section>

        {{-- 6. STATUS AKADEMIK, KELULUSAN (STTB) & MUTASI --}}
        <section class="sa-card">
            <div class="sa-card-head">
                <div class="sa-head-icon blue"><i class="fa-solid fa-graduation-cap"></i></div>
                <div>
                    <h3>6. Akademik, Kelulusan (STTB) &amp; Mutasi</h3>
                    <p>Kelas aktif, riwayat asal/tujuan sekolah, mutasi, dan nomor ijazah</p>
                </div>
            </div>
            <div class="sa-spec-list">
                <div class="sa-spec-row"><span>Kelas / Rombel</span><strong>{{ $namaKelas }}</strong></div>
                <div class="sa-spec-row"><span>Status Keaktifan</span><strong>{{ $statusText }}</strong></div>
                <div class="sa-spec-row"><span>Angkatan</span><strong>{{ $siswa->angkatan ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Sekolah Asal</span><strong>{{ $siswa->sekolah_asal ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Sekolah Tujuan</span><strong>{{ $siswa->sekolah_tujuan ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Tanggal Mutasi</span><strong>{{ $siswa->tanggal_mutasi ? $siswa->tanggal_mutasi->translatedFormat('d F Y') : '-' }}</strong></div>
                <div class="sa-spec-row"><span>Tanggal Lulus</span><strong>{{ $siswa->tanggal_lulus ? $siswa->tanggal_lulus->translatedFormat('d F Y') : '-' }}</strong></div>
                <div class="sa-spec-row"><span>Nomor Peserta UN</span><strong>{{ $siswa->no_peserta_un ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>SKHUN</span><strong>{{ $siswa->skhun ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>No. Seri Ijazah (STTB)</span><strong>{{ $siswa->no_seri_ijazah ?: '-' }}</strong></div>
                <div class="sa-spec-row"><span>Terdaftar Pada</span><strong>{{ $siswa->created_at?->translatedFormat('d M Y, H:i') ?? '-' }} WIB</strong></div>
                <div class="sa-spec-row"><span>Terakhir Diperbarui</span><strong>{{ $siswa->updated_at?->translatedFormat('d M Y, H:i') ?? '-' }} WIB</strong></div>
            </div>
        </section>

    </div>

</div>
@endsection