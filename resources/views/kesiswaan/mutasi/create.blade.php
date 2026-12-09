@extends('layouts.kesiswaan')

@section('title', 'Catat Mutasi Siswa SD')
@section('page_title', 'Catat Aktivitas Mutasi Siswa SD')
@section('page_subtitle', 'Pilih jenis mutasi masuk atau mutasi keluar/non-aktif — otomatis tersinkron ke Data Siswa (F-PD) dan Rombel')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_mutasi.css') }}">
@endpush

@section('content')
<div class="mt-center-card">
    @if ($errors->any())
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:12px 16px; border-radius:10px; margin-bottom:16px; font-size:13px;">
            <ul style="margin:0; padding-left:18px;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('kesiswaan.mutasi.store') }}">
        @csrf

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:16px; margin-bottom:18px;">
            <div>
                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Jenis Mutasi *</label>
                <select name="jenis" id="jenisMutasiSelect" required onchange="toggleMutasiMode(this.value)"
                        style="width:100%; padding:10px 12px; border:1.5px solid #0F766E; border-radius:10px; font-weight:700; background:#F0FDFA; color:#0F766E;">
                    <option value="Mutasi Masuk" {{ old('jenis') === 'Mutasi Masuk' ? 'selected' : '' }}>Mutasi Masuk (Pindahan Masuk SD)</option>
                    <option value="Keluar (Pindah)" {{ old('jenis') === 'Keluar (Pindah)' ? 'selected' : '' }}>Keluar (Pindah Sekolah)</option>
                    <option value="Mengundurkan Diri" {{ old('jenis') === 'Mengundurkan Diri' ? 'selected' : '' }}>Mengundurkan Diri</option>
                    <option value="Dikeluarkan" {{ old('jenis') === 'Dikeluarkan' ? 'selected' : '' }}>Dikeluarkan (SK Kepsek)</option>
                    <option value="Meninggal Dunia" {{ old('jenis') === 'Meninggal Dunia' ? 'selected' : '' }}>Meninggal Dunia</option>
                    <option value="Lulus (Tamat)" {{ old('jenis') === 'Lulus (Tamat)' ? 'selected' : '' }}>Lulus (Tamat Belajar SD)</option>
                </select>
            </div>

            <div>
                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Tanggal Aktivitas Mutasi *</label>
                <input type="date" name="tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" required
                       style="width:100%; padding:10px 12px; border:1px solid #CBD5E1; border-radius:10px;">
            </div>

            <div>
                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Nomor Surat / SK / Ijazah</label>
                <input type="text" name="nomor_surat" value="{{ old('nomor_surat') }}" placeholder="Contoh: 421.2/088/2026"
                       style="width:100%; padding:10px 12px; border:1px solid #CBD5E1; border-radius:10px;">
            </div>
        </div>

        {{-- BLOK A: KHUSUS MUTASI MASUK (OTOMATIS BUAT F-PD + MASUK ROMBEL) --}}
        <div id="blokMutasiMasuk" style="background:#F8FAFC; border:1px solid #E2E8F0; border-radius:14px; padding:18px; margin-bottom:18px;">
            <h3 style="margin:0 0 12px; font-size:14px; font-weight:800; color:#0F766E;">Biodata Peserta Didik Baru (Mutasi Masuk — Otomatis Masuk F-PD)</h3>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:14px;">
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Nama Lengkap Siswa *</label>
                    <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" placeholder="Nama sesuai Akta/KK"
                           style="width:100%; padding:9px 12px; border:1px solid #CBD5E1; border-radius:9px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">NIS Lokal *</label>
                    <input type="text" name="nis" value="{{ old('nis') }}" placeholder="Contoh: 2627015"
                           style="width:100%; padding:9px 12px; border:1px solid #CBD5E1; border-radius:9px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">NISN (10 Digit)</label>
                    <input type="text" name="nisn" value="{{ old('nisn') }}" placeholder="Contoh: 3158412761"
                           style="width:100%; padding:9px 12px; border:1px solid #CBD5E1; border-radius:9px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">NIK (16 Digit)</label>
                    <input type="text" name="nik" maxlength="16" value="{{ old('nik') }}" placeholder="16 digit NIK"
                           style="width:100%; padding:9px 12px; border:1px solid #CBD5E1; border-radius:9px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Jenis Kelamin *</label>
                    <select name="id_jenis_kelamin" style="width:100%; padding:9px 12px; border:1px solid #CBD5E1; border-radius:9px;">
                        @foreach($jkList as $jk)
                            <option value="{{ $jk->id_jenis_kelamin }}">{{ $jk->nama_jenis_kelamin }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Tempat Lahir *</label>
                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', 'Ciamis') }}"
                           style="width:100%; padding:9px 12px; border:1px solid #CBD5E1; border-radius:9px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Tanggal Lahir *</label>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', '2017-05-10') }}"
                           style="width:100%; padding:9px 12px; border:1px solid #CBD5E1; border-radius:9px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#0F766E; margin-bottom:5px;">Ditempatkan ke Rombel *</label>
                    <select name="kelas_id" style="width:100%; padding:9px 12px; border:1px solid #CBD5E1; border-radius:9px;">
                        @foreach($kelasList as $kls)
                            <option value="{{ $kls->id }}">{{ $kls->nama_kelas }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Sekolah Asal</label>
                    <input type="text" name="sekolah_asal" value="{{ old('sekolah_asal') }}" placeholder="Contoh: SDN 2 Kawali"
                           style="width:100%; padding:9px 12px; border:1px solid #CBD5E1; border-radius:9px;">
                </div>
                <div>
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Nama Orang Tua / Wali</label>
                    <input type="text" name="nama_wali" value="{{ old('nama_wali') }}" placeholder="Nama Ayah/Ibu/Wali"
                           style="width:100%; padding:9px 12px; border:1px solid #CBD5E1; border-radius:9px;">
                </div>
            </div>
        </div>

        {{-- BLOK B: KHUSUS MUTASI KELUAR / PINDAH / NON-AKTIF --}}
        <div id="blokMutasiKeluar" style="display:none; background:#FFFBEB; border:1px solid #FDE68A; border-radius:14px; padding:18px; margin-bottom:18px;">
            <h3 style="margin:0 0 10px; font-size:14px; font-weight:800; color:#B45309;">Pilih Peserta Didik Aktif yang Mengalami Mutasi</h3>
            <select name="siswa_id" style="width:100%; padding:10px 12px; border:1px solid #FCD34D; border-radius:10px; background:#FFFFFF; font-weight:600;">
                <option value="">-- Pilih Peserta Didik --</option>
                @foreach($siswaAktifList as $sw)
                    <option value="{{ $sw->id }}" {{ (string) old('siswa_id') === (string) $sw->id ? 'selected' : '' }}>
                        {{ $sw->nama_lengkap }} (NISN: {{ $sw->nisn ?: 'Proses' }}) — {{ $sw->kelas_aktif_nama }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- KETERANGAN AKTIVITAS MUTASI --}}
        <div style="display:grid; grid-template-columns:1fr; gap:14px;">
            <div>
                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Keterangan Utama Aktivitas Mutasi *</label>
                <input type="text" name="judul_aktivitas" value="{{ old('judul_aktivitas') }}" required
                       placeholder="Contoh: Pindahan dari SDN 2 Kawali / Pindah ke SDN 045 Bandung / Lulus SD TA 2025/2026"
                       style="width:100%; padding:10px 12px; border:1px solid #CBD5E1; border-radius:10px;">
            </div>
            <div>
                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Detail Alasan / Catatan Tambahan</label>
                <input type="text" name="sub_keterangan" value="{{ old('sub_keterangan') }}"
                       placeholder="Contoh: Ikut tugas orang tua / Pindah domisili / Lanjut SMPN 1 Panjalu"
                       style="width:100%; padding:10px 12px; border:1px solid #CBD5E1; border-radius:10px;">
            </div>
        </div>

        <div style="margin-top:22px; display:flex; gap:10px; flex-wrap:wrap;">
            <button type="submit" style="padding:11px 22px; border-radius:10px; background:#0F766E; color:#fff; border:none; font-weight:700; cursor:pointer;">
                Simpan & Sinkronkan Mutasi
            </button>
            <a href="{{ route('kesiswaan.mutasi.index') }}" style="padding:11px 18px; border-radius:10px; background:#F1F5F9; color:#334155; text-decoration:none; font-weight:700;">
                Batal
            </a>
        </div>
    </form>
</div>

@push('scripts')
<script>
function toggleMutasiMode(jenis) {
    const blokMasuk  = document.getElementById('blokMutasiMasuk');
    const blokKeluar = document.getElementById('blokMutasiKeluar');
    if (jenis === 'Mutasi Masuk') {
        blokMasuk.style.display  = 'block';
        blokKeluar.style.display = 'none';
    } else {
        blokMasuk.style.display  = 'none';
        blokKeluar.style.display = 'block';
    }
}
document.addEventListener('DOMContentLoaded', () => {
    toggleMutasiMode(document.getElementById('jenisMutasiSelect').value);
});
</script>
@endpush
@endsection