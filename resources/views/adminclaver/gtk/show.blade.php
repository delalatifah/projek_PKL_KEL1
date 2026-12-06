@extends('layouts.admin-claver')

@section('title', 'Detail Profil GTK')
@section('page_title', 'Detail Profil Tenaga Pendidik')
@section('page_subtitle', 'Rincian lengkap Dapodik GTK, SK kepegawaian, kompetensi, keluarga, dan rekening')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/gtk/gtk_action.css') }}">
@endpush

@section('content')
<div class="ga-page-wrap">

    <div class="ga-topbar-nav anim-fade-up" style="--delay: 0.03s;">
        <div class="ga-breadcrumb">
            <a href="{{ route('adminclaver.gtk.index') }}">Direktori Tenaga Pendidik</a>
            <span>/</span>
            <strong>Detail Profil</strong>
        </div>

        <div class="ga-top-actions">

            <a href="{{ route('adminclaver.gtk.edit', $gtk->id) }}" class="btn-ga-submit">
                <i class="fa-regular fa-pen-to-square"></i>
                <span>Edit Data GTK</span>
            </a>
        </div>
    </div>

    @php
        $inisial = collect(explode(' ', preg_replace('/,.*$/', '', $gtk->nama_lengkap)))
            ->filter()
            ->take(2)
            ->map(fn($w) => strtoupper(substr($w, 0, 1)))
            ->implode('') ?: 'GR';

        $kelasDiampu = $gtk->kelas_diampu?->pluck('nama_kelas')->join(', ') ?: 'Bukan Wali Kelas';
    @endphp

    {{-- BANNER PROFIL GTK --}}
    <section class="ga-profile-hero anim-fade-up" style="--delay: 0.07s;">
        <div class="ga-hero-left">
            @if($gtk->foto)
                <img src="{{ asset('storage/' . $gtk->foto) }}" alt="{{ $gtk->nama_lengkap }}" style="width:68px;height:68px;border-radius:16px;object-fit:cover;border:2px solid #E2E8F0;">
            @else
                <div class="ga-hero-avatar">{{ $inisial }}</div>
            @endif
            <div>
                <div class="ga-hero-badges">
                    <span class="ga-badge {{ $gtk->is_aktif ? 'green' : 'gray' }}">{{ $gtk->is_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                    <span class="ga-badge {{ $gtk->status_kepegawaian === 'PNS' ? 'green' : 'amber' }}">{{ $gtk->status_kepegawaian }}</span>
                    <span class="ga-badge purple">{{ $gtk->jenis_ptk }}</span>
                </div>
                <h2>{{ $gtk->nama_lengkap }}</h2>
                <p>
                    @if($gtk->nip)
                        NIP. {{ $gtk->nip }}
                    @elseif($gtk->nuptk)
                        NUPTK. {{ $gtk->nuptk }}
                    @else
                        NIK. {{ $gtk->nik ?? '-' }}
                    @endif
                    &bull; {{ $gtk->mapel ?: 'Guru Kelas / PTK' }}
                </p>
            </div>
        </div>

        <form method="POST"
              action="{{ route('adminclaver.gtk.destroy', $gtk->id) }}"
              onsubmit="return confirm('Yakin ingin menghapus permanen data GTK {{ $gtk->nama_lengkap }}?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn-ga-danger">
                <i class="fa-regular fa-trash-can"></i>
                <span>Hapus GTK</span>
            </button>
        </form>
    </section>

    {{-- GRID DETAIL INFORMASI --}}
    <div class="ga-detail-grid anim-fade-up" style="--delay: 0.12s;">

        {{-- 1. IDENTITAS UTAMA PTK --}}
        <section class="ga-card">
            <div class="ga-card-head">
                <div class="ga-head-icon teal"><i class="fa-regular fa-id-card"></i></div>
                <div>
                    <h3>1. Identitas Utama PTK</h3>
                    <p>Data identitas kependudukan dan biodata pribadi</p>
                </div>
            </div>
            <div class="ga-spec-list">
                <div class="ga-spec-row"><span>Nama Lengkap</span><strong>{{ $gtk->nama_lengkap }}</strong></div>
                <div class="ga-spec-row"><span>NIK</span><strong>{{ $gtk->nik ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>Nomor KK</span><strong>{{ $gtk->no_kk ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>NIP</span><strong>{{ $gtk->nip ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>NUPTK</span><strong>{{ $gtk->nuptk ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>Jenis Kelamin</span><strong>{{ $gtk->jenis_kelamin?->nama_jenis_kelamin ?? '-' }}</strong></div>
                <div class="ga-spec-row"><span>Agama</span><strong>{{ $gtk->agama?->nama_agama ?? '-' }}</strong></div>
                <div class="ga-spec-row"><span>Tempat, Tanggal Lahir</span><strong>{{ ($gtk->tempat_lahir ?: '-') . ($gtk->tanggal_lahir ? ', ' . $gtk->tanggal_lahir->translatedFormat('d F Y') : '') }}</strong></div>
                <div class="ga-spec-row"><span>Kewarganegaraan</span><strong>{{ $gtk->kewarganegaraan ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>Nama Ibu Kandung</span><strong>{{ $gtk->nama_ibu_kandung ?: '-' }}</strong></div>
            </div>
        </section>

        {{-- 2. KEPEGAWAIAN & SK --}}
        <section class="ga-card">
            <div class="ga-card-head">
                <div class="ga-head-icon purple"><i class="fa-solid fa-briefcase"></i></div>
                <div>
                    <h3>2. Status Kepegawaian &amp; SK</h3>
                    <p>Jabatan, penugasan, SK pengangkatan, golongan, dan Karpeg</p>
                </div>
            </div>
            <div class="ga-spec-list">
                <div class="ga-spec-row"><span>Status Kepegawaian</span><strong>{{ $gtk->status_kepegawaian ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>Jenis PTK</span><strong>{{ $gtk->jenis_ptk ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>Mapel / Bidang Studi</span><strong>{{ $gtk->mapel ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>Jabatan</span><strong>{{ $gtk->jabatan ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>Tugas Tambahan</span><strong>{{ $gtk->tugas_tambahan ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>Wali Kelas Diampu</span><strong>{{ $kelasDiampu }}</strong></div>
                <div class="ga-spec-row"><span>Lembaga Pengangkatan</span><strong>{{ $gtk->lembaga_pengangkatan ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>SK / Tgl CPNS</span><strong>{{ ($gtk->sk_cpns ?: '-') . ($gtk->tanggal_cpns ? ' (' . $gtk->tanggal_cpns->translatedFormat('d/m/Y') . ')' : '') }}</strong></div>
                <div class="ga-spec-row"><span>SK / TMT Pengangkatan</span><strong>{{ ($gtk->sk_pengangkatan ?: '-') . ($gtk->tmt_pengangkatan ? ' (' . $gtk->tmt_pengangkatan->translatedFormat('d/m/Y') . ')' : '') }}</strong></div>
                <div class="ga-spec-row"><span>Pangkat / Golongan</span><strong>{{ $gtk->pangkat_golongan ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>TMT PNS</span><strong>{{ $gtk->tmt_pns ? $gtk->tmt_pns->translatedFormat('d F Y') : '-' }}</strong></div>
                <div class="ga-spec-row"><span>Sumber Gaji</span><strong>{{ $gtk->sumber_gaji ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>Karpeg / Karis-Karsu</span><strong>{{ ($gtk->karpeg ?: '-') . ' / ' . ($gtk->karis_karsu ?: '-') }}</strong></div>
            </div>
        </section>

        {{-- 3. ALAMAT & KONTAK --}}
        <section class="ga-card">
            <div class="ga-card-head">
                <div class="ga-head-icon blue"><i class="fa-solid fa-location-dot"></i></div>
                <div>
                    <h3>3. Alamat Domisili &amp; Kontak</h3>
                    <p>Alamat lengkap, koordinat tempat tinggal, nomor HP/telepon, dan email</p>
                </div>
            </div>
            <div class="ga-spec-list">
                <div class="ga-spec-row"><span>Alamat</span><strong>{{ $gtk->alamat ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>RT / RW / Dusun</span><strong>{{ ($gtk->rt ?: '-') . ' / ' . ($gtk->rw ?: '-') . ($gtk->dusun ? ' • ' . $gtk->dusun : '') }}</strong></div>
                <div class="ga-spec-row"><span>Kelurahan / Kecamatan</span><strong>{{ ($gtk->kelurahan ?: '-') . ', ' . ($gtk->kecamatan ?: '-') }}</strong></div>
                <div class="ga-spec-row"><span>Kode Pos</span><strong>{{ $gtk->kode_pos ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>Lintang / Bujur</span><strong>{{ ($gtk->lintang ?: '-') . ' / ' . ($gtk->bujur ?: '-') }}</strong></div>
                <div class="ga-spec-row"><span>No. HP / WhatsApp</span><strong>{{ $gtk->no_hp ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>Telepon</span><strong>{{ $gtk->telepon ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>Email</span><strong>{{ $gtk->email ?: '-' }}</strong></div>
            </div>
        </section>

        {{-- 4. KOMPETENSI, KELUARGA, PAJAK & REKENING --}}
        <section class="ga-card">
            <div class="ga-card-head">
                <div class="ga-head-icon teal"><i class="fa-solid fa-building-columns"></i></div>
                <div>
                    <h3>4. Kompetensi, Keluarga &amp; Rekening</h3>
                    <p>Lisensi kepala sekolah, pasangan, NPWP, dan data rekening bank</p>
                </div>
            </div>
            <div class="ga-spec-list">
                <div class="ga-spec-row"><span>NUKS / Lisensi Kepsek</span><strong>{{ ($gtk->nuks ?: '-') . ' (' . ($gtk->sudah_lisensi_kepsek ? 'Sudah Lisensi' : 'Belum') . ')' }}</strong></div>
                <div class="ga-spec-row"><span>Diklat Kepengawasan</span><strong>{{ $gtk->pernah_diklat_kepengawasan ? 'Pernah' : 'Belum' }}</strong></div>
                <div class="ga-spec-row"><span>Braille / Bahasa Isyarat</span><strong>{{ ($gtk->keahlian_braille ? 'Ya' : 'Tidak') . ' / ' . ($gtk->keahlian_bahasa_isyarat ? 'Ya' : 'Tidak') }}</strong></div>
                <div class="ga-spec-row"><span>Status Perkawinan</span><strong>{{ $gtk->status_perkawinan ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>Nama Suami / Istri</span><strong>{{ $gtk->nama_suami_istri ?: '-' }}</strong></div>
                <div class="ga-spec-row"><span>NIP / Pekerjaan Pasangan</span><strong>{{ ($gtk->nip_suami_istri ?: '-') . ' • ' . ($gtk->pekerjaan_suami_istri ?: '-') }}</strong></div>
                <div class="ga-spec-row"><span>NPWP / Wajib Pajak</span><strong>{{ ($gtk->npwp ?: '-') . ' (' . ($gtk->nama_wajib_pajak ?: '-') . ')' }}</strong></div>
                <div class="ga-spec-row"><span>Bank &amp; No. Rekening</span><strong>{{ ($gtk->bank ?: '-') . ' - ' . ($gtk->nomor_rekening_bank ?: '-') }}</strong></div>
                <div class="ga-spec-row"><span>Rekening Atas Nama</span><strong>{{ $gtk->rekening_atas_nama ?: '-' }}</strong></div>
            </div>
        </section>

        {{-- 5. RIWAYAT PENDIDIKAN, DIKLAT & TUNJANGAN --}}
        <section class="ga-card" style="grid-column: span 2;">
            <div class="ga-card-head">
                <div class="ga-head-icon purple"><i class="fa-solid fa-graduation-cap"></i></div>
                <div>
                    <h3>5. Riwayat Pendidikan, Diklat, Penghargaan &amp; Tunjangan</h3>
                    <p>Rekam jejak kualifikasi akademik, pelatihan, penghargaan, dan tunjangan profesi</p>
                </div>
            </div>
            <div class="ga-spec-list">
                <div class="ga-spec-row"><span>Riwayat Pendidikan</span><strong>{{ is_array($gtk->riwayat_pendidikan) ? json_encode($gtk->riwayat_pendidikan) : ($gtk->riwayat_pendidikan ?: '-') }}</strong></div>
                <div class="ga-spec-row"><span>Tunjangan / Sertifikasi</span><strong>{{ is_array($gtk->tunjangan) ? json_encode($gtk->tunjangan) : ($gtk->tunjangan ?: '-') }}</strong></div>
                <div class="ga-spec-row"><span>Riwayat Diklat</span><strong>{{ is_array($gtk->diklat) ? json_encode($gtk->diklat) : ($gtk->diklat ?: '-') }}</strong></div>
                <div class="ga-spec-row"><span>Riwayat Penghargaan</span><strong>{{ is_array($gtk->penghargaan) ? json_encode($gtk->penghargaan) : ($gtk->penghargaan ?: '-') }}</strong></div>
                <div class="ga-spec-row"><span>Riwayat Beasiswa</span><strong>{{ is_array($gtk->beasiswa) ? json_encode($gtk->beasiswa) : ($gtk->beasiswa ?: '-') }}</strong></div>
            </div>
        </section>

    </div>

</div>
@endsection