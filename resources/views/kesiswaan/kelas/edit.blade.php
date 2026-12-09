@extends('layouts.kesiswaan')

@section('title', 'Edit Rombel ' . $kelas->nama_kelas)
@section('page_title', 'Edit Data Kelas & Rombongan Belajar')
@section('page_subtitle', 'Perbarui nama rombel, tingkat kelas, ruang kelas, kapasitas kursi, dan Guru Kelas (Wali Kelas)')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_kelas.css') }}">
@endpush

@section('content')
<div class="kls-subpage-wrap">

    <div class="kls-subpage-nav">
        <a href="{{ route('kesiswaan.kelas.index') }}" class="kls-back-link">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Data Kelas & Rombel</span>
        </a>

        <form method="POST" action="{{ route('kesiswaan.kelas.destroy', $kelas->id) }}"
              onsubmit="return confirm('Hapus rombel {{ $kelas->nama_kelas }}?')" style="margin:0;">
            @csrf
            @method('DELETE')
            <button type="submit" class="kls-btn-danger">
                <i class="fa-solid fa-trash-can"></i>
                <span>Hapus Rombel</span>
            </button>
        </form>
    </div>

    @if($errors->any())
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:13px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
            <ul style="margin:0 0 0 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $currentTingkat = $kelas->tingkat ?? (preg_match('/^([1-6])\b/i', trim($kelas->nama_kelas), $m) ? (int) $m[1] : 1);
        $currentWaliId  = $kelas->wali_kelas_id ?? $kelas->pegawai_id ?? $kelas->gtk_id ?? '';
    @endphp

    <div class="kls-form-layout">
        {{-- KOLOM KIRI: FORM EDIT --}}
        <form method="POST" action="{{ route('kesiswaan.kelas.update', $kelas->id) }}" class="kls-panel">
            @csrf
            @method('PUT')

            <div class="kls-panel-header">
                <div class="kls-panel-icon">
                    <i class="fa-solid fa-pen-to-square"></i>
                </div>
                <div>
                    <h2>Edit Pengaturan {{ $kelas->nama_kelas }}</h2>
                    <p>Perubahan otomatis tersinkronisasi dengan daftar rombel di Admin & Kesiswaan</p>
                </div>
            </div>

            <div class="kls-field-group">
                <label class="kls-label">Tingkat Kelas & Fase Kurikulum Merdeka <span style="color:#DC2626;">*</span></label>
                <div class="kls-tingkat-grid">
                    @for($t = 1; $t <= 6; $t++)
                        @php
                            $faseTxt = $t <= 2 ? 'Fase A' : ($t <= 4 ? 'Fase B' : 'Fase C');
                        @endphp
                        <label class="kls-tingkat-option">
                            <input type="radio" name="tingkat" value="{{ $t }}"
                                   data-fase="{{ strtoupper($faseTxt) }}"
                                   {{ (int) old('tingkat', $currentTingkat) === $t ? 'checked' : '' }}
                                   onchange="updatePreviewEditRombel()">
                            <div class="kls-tingkat-pill">
                                <strong>Kls {{ $t }}</strong>
                                <span>{{ $faseTxt }}</span>
                            </div>
                        </label>
                    @endfor
                </div>
            </div>

            <div class="kls-field-grid-2">
                <div class="kls-field-group">
                    <label class="kls-label">Nama Rombel / Kelas <span style="color:#DC2626;">*</span></label>
                    <input type="text" name="nama_kelas" id="editNamaKelas" value="{{ old('nama_kelas', $kelas->nama_kelas) }}"
                           required class="kls-input" oninput="updatePreviewEditRombel()">
                </div>

                <div class="kls-field-group">
                    <label class="kls-label">Ruang Kelas</label>
                    <input type="text" name="ruangan" id="editRuangan" value="{{ old('ruangan', $kelas->ruangan ?? $kelas->kode_ruang ?? '') }}"
                           placeholder="Contoh: Ruang Kelas 01" class="kls-input" oninput="updatePreviewEditRombel()">
                </div>
            </div>

            <div class="kls-field-grid-2">
                <div class="kls-field-group">
                    <label class="kls-label">Guru Kelas (Wali Kelas)</label>
                    <select name="wali_id" id="editWali" class="kls-select" onchange="updatePreviewEditRombel()">
                        <option value="">-- Pilih Guru Kelas --</option>
                        @foreach($waliList as $w)
                            @php $wNama = $w->nama_lengkap ?? $w->nama ?? 'Guru #' . $w->id; @endphp
                            <option value="{{ $w->id }}" data-nama="{{ $wNama }}"
                                    {{ (string) old('wali_id', $currentWaliId) === (string) $w->id ? 'selected' : '' }}>
                                {{ $wNama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="kls-field-group">
                    <label class="kls-label">Kapasitas Kursi (Maks. 32 Dapodik)</label>
                    <input type="number" name="kapasitas" id="editKapasitas" value="{{ old('kapasitas', $kelas->kapasitas ?? 32) }}"
                           min="1" max="60" class="kls-input" oninput="updatePreviewEditRombel()">
                </div>
            </div>

            <div class="kls-form-actions">
                <a href="{{ route('kesiswaan.kelas.index') }}" class="kls-btn-cancel">Batal</a>
                <button type="submit" class="kls-btn-add">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>

        {{-- KOLOM KANAN: LIVE PREVIEW --}}
        <aside class="kls-preview-sticky">
            <div class="kls-preview-badge-top">
                <span class="pulse-dot"></span>
                <span>Pratinjau Perubahan</span>
            </div>

            <article class="kls-card">
                <div>
                    <div class="kls-card-top">
                        <div class="kls-card-identity">
                            <div class="kls-code-box teal" id="prevEditCode">1A</div>
                            <div class="kls-card-title">
                                <strong id="prevEditTitle">{{ $kelas->nama_kelas }} — Reguler</strong>
                                <span id="prevEditSub">{{ $kelas->ruangan ?? 'Ruang ' . $kelas->nama_kelas }} • Kurikulum Merdeka</span>
                            </div>
                        </div>
                        <span class="kls-fase-badge teal" id="prevEditFase">FASE A</span>
                    </div>

                    <div class="kls-wali-box">
                        <span>Guru Kelas (Wali Kelas)</span>
                        <strong id="prevEditWali">Belum Ditentukan</strong>
                    </div>

                    <div class="kls-cap-meta">
                        <strong id="prevEditCap">Kapasitas: {{ $kelas->kapasitas ?? 32 }} Kursi</strong>
                        <span>Aktif</span>
                    </div>

                    <div class="kls-progress-track">
                        <div class="kls-progress-fill teal" style="width: 75%;"></div>
                    </div>
                </div>

                <div class="kls-card-footer">
                    <a href="{{ route('kesiswaan.kelas.show', $kelas->id) }}" class="kls-link-anggota">Kelola Anggota Rombel ›</a>
                    <span class="kls-link-edit">Edit Kelas</span>
                </div>
            </article>
        </aside>
    </div>

</div>

@push('scripts')
<script>
function updatePreviewEditRombel() {
    const nama  = document.getElementById('editNamaKelas')?.value.trim() || 'Kelas 1A';
    const ruang = document.getElementById('editRuangan')?.value.trim() || 'Ruang ' + nama;
    const kap   = document.getElementById('editKapasitas')?.value || '32';
    const waliSel = document.getElementById('editWali');
    const waliOpt = waliSel?.options[waliSel.selectedIndex];
    const waliTxt = (waliOpt && waliOpt.value) ? waliOpt.dataset.nama : 'Belum Ditentukan';

    const radioTingkat = document.querySelector('input[name="tingkat"]:checked');
    const faseTxt = radioTingkat ? radioTingkat.dataset.fase : 'FASE A';

    const kode = nama.replace(/^kelas\s*/i, '').toUpperCase().slice(0, 4) || '1A';

    document.getElementById('prevEditCode').textContent  = kode;
    document.getElementById('prevEditTitle').textContent = nama + ' — Reguler';
    document.getElementById('prevEditSub').textContent   = ruang + ' • Kurikulum Merdeka';
    document.getElementById('prevEditFase').textContent  = faseTxt;
    document.getElementById('prevEditWali').textContent  = waliTxt;
    document.getElementById('prevEditCap').textContent   = 'Kapasitas: Maks. ' + kap + ' Siswa';
}
document.addEventListener('DOMContentLoaded', updatePreviewEditRombel);
</script>
@endpush
@endsection