@extends('layouts.kesiswaan')

@section('title', 'Tambah Rombel Baru')
@section('page_title', 'Tambah Rombongan Belajar Baru')
@section('page_subtitle', 'Tambahkan kelas/rombel SD baru sekaligus menentukan Guru Kelas (Wali Kelas) dan kapasitas Dapodik')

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
    </div>

    @if($errors->any())
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:13px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
            <strong>Periksa kembali isian Rombel:</strong>
            <ul style="margin:6px 0 0 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="kls-form-layout">
        {{-- KOLOM KIRI: FORM INPUT --}}
        <form method="POST" action="{{ route('kesiswaan.kelas.store') }}" class="kls-panel">
            @csrf

            <div class="kls-panel-header">
                <div class="kls-panel-icon">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
                <div>
                    <h2>Informasi Rombongan Belajar</h2>
                    <p>Data rombel ini terintegrasi langsung dengan modul Admin & Dapodik SD</p>
                </div>
            </div>

            <div class="kls-field-group">
                <label class="kls-label">Pilih Tingkat Kelas & Fase Kurikulum Merdeka <span style="color:#DC2626;">*</span></label>
                <div class="kls-tingkat-grid">
                    @for($t = 1; $t <= 6; $t++)
                        @php
                            $faseTxt = $t <= 2 ? 'Fase A' : ($t <= 4 ? 'Fase B' : 'Fase C');
                        @endphp
                        <label class="kls-tingkat-option">
                            <input type="radio" name="tingkat" value="{{ $t }}"
                                   data-fase="{{ strtoupper($faseTxt) }}"
                                   {{ (int) old('tingkat', 1) === $t ? 'checked' : '' }}
                                   onchange="updatePreviewRombel()">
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
                    <input type="text" name="nama_kelas" id="inpNamaKelas" value="{{ old('nama_kelas') }}" required
                           placeholder="Contoh: Kelas 1A" class="kls-input" oninput="updatePreviewRombel()">
                </div>

                <div class="kls-field-group">
                    <label class="kls-label">Ruang Kelas</label>
                    <input type="text" name="ruangan" id="inpRuangan" value="{{ old('ruangan') }}"
                           placeholder="Contoh: Ruang Kelas 01" class="kls-input" oninput="updatePreviewRombel()">
                </div>
            </div>

            <div class="kls-field-grid-2">
                <div class="kls-field-group">
                    <label class="kls-label">Guru Kelas (Wali Kelas)</label>
                    <select name="wali_id" id="inpWali" class="kls-select" onchange="updatePreviewRombel()">
                        <option value="">-- Pilih Guru Kelas --</option>
                        @foreach($waliList as $w)
                            @php $wNama = $w->nama_lengkap ?? $w->nama ?? 'Guru #' . $w->id; @endphp
                            <option value="{{ $w->id }}" data-nama="{{ $wNama }}"
                                    {{ (string) old('wali_id') === (string) $w->id ? 'selected' : '' }}>
                                {{ $wNama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="kls-field-group">
                    <label class="kls-label">Kapasitas Kursi (Maks. 32 Dapodik)</label>
                    <input type="number" name="kapasitas" id="inpKapasitas" value="{{ old('kapasitas', 32) }}"
                           min="1" max="60" class="kls-input" oninput="updatePreviewRombel()">
                </div>
            </div>

            <div class="kls-form-actions">
                <a href="{{ route('kesiswaan.kelas.index') }}" class="kls-btn-cancel">Batal</a>
                <button type="submit" class="kls-btn-add">
                    <i class="fa-solid fa-check"></i>
                    <span>Simpan Rombel Baru</span>
                </button>
            </div>
        </form>

        {{-- KOLOM KANAN: LIVE PREVIEW KARTU ROMBEL --}}
        <aside class="kls-preview-sticky">
            <div class="kls-preview-badge-top">
                <span class="pulse-dot"></span>
                <span>Pratinjau Kartu Rombel</span>
            </div>

            <article class="kls-card">
                <div>
                    <div class="kls-card-top">
                        <div class="kls-card-identity">
                            <div class="kls-code-box teal" id="prevCode">1A</div>
                            <div class="kls-card-title">
                                <strong id="prevTitle">Kelas 1A — Reguler</strong>
                                <span id="prevSub">Ruang Kelas 01 • Kurikulum Merdeka</span>
                            </div>
                        </div>
                        <span class="kls-fase-badge teal" id="prevFase">FASE A</span>
                    </div>

                    <div class="kls-wali-box">
                        <span>Guru Kelas (Wali Kelas)</span>
                        <strong id="prevWali">Belum Ditentukan</strong>
                    </div>

                    <div class="kls-cap-meta">
                        <strong id="prevCap">Kapasitas: 0 / 32 Siswa</strong>
                        <span>0 L • 0 P</span>
                    </div>

                    <div class="kls-progress-track">
                        <div class="kls-progress-fill teal" style="width: 12%;"></div>
                    </div>
                </div>

                <div class="kls-card-footer">
                    <span class="kls-link-anggota">Anggota Rombel ›</span>
                    <span class="kls-link-edit">Edit Kelas</span>
                </div>
            </article>
        </aside>
    </div>

</div>

@push('scripts')
<script>
function updatePreviewRombel() {
    const nama  = document.getElementById('inpNamaKelas')?.value.trim() || 'Kelas 1A';
    const ruang = document.getElementById('inpRuangan')?.value.trim() || 'Ruang ' + nama;
    const kap   = document.getElementById('inpKapasitas')?.value || '32';
    const waliSel = document.getElementById('inpWali');
    const waliOpt = waliSel?.options[waliSel.selectedIndex];
    const waliTxt = (waliOpt && waliOpt.value) ? waliOpt.dataset.nama : 'Belum Ditentukan';

    const radioTingkat = document.querySelector('input[name="tingkat"]:checked');
    const faseTxt = radioTingkat ? radioTingkat.dataset.fase : 'FASE A';

    const kode = nama.replace(/^kelas\s*/i, '').toUpperCase().slice(0, 4) || '1A';

    document.getElementById('prevCode').textContent  = kode;
    document.getElementById('prevTitle').textContent = nama + ' — Reguler';
    document.getElementById('prevSub').textContent   = ruang + ' • Kurikulum Merdeka';
    document.getElementById('prevFase').textContent  = faseTxt;
    document.getElementById('prevWali').textContent  = waliTxt;
    document.getElementById('prevCap').textContent   = 'Kapasitas: 0 / ' + kap + ' Siswa';
}
document.addEventListener('DOMContentLoaded', updatePreviewRombel);
</script>
@endpush
@endsection