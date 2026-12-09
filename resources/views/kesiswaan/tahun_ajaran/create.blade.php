@extends('layouts.kesiswaan')

@section('title', 'Buat Tahun Ajaran Baru')
@section('page_title', 'Buat Tahun Ajaran & Semester Baru')
@section('page_subtitle', 'Tambahkan periode tahun pelajaran baru yang terhubung ke Kesiswaan, Admin, dan Kepegawaian')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_tahun_ajaran.css') }}">
@endpush

@section('content')
<div class="ta-subpage-wrap">
    <div class="ta-subpage-nav">
        <a href="{{ route('kesiswaan.tahun_ajaran.index') }}" class="ta-back-link">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Daftar Tahun Ajaran</span>
        </a>
    </div>

    <div class="ta-form-layout">
        <form method="POST" action="{{ route('kesiswaan.tahun_ajaran.store') }}" class="ta-main-card">
            @csrf
            <div class="ta-panel-head">
                <div class="ta-panel-icon"><i class="fa-regular fa-calendar-plus"></i></div>
                <div>
                    <h2>Form Tahun Pelajaran & Semester</h2>
                    <p>Tentukan tahun ajaran, semester, serta rentang tanggal kalender akademik</p>
                </div>
            </div>

            <div class="ta-grid-2">
                <div>
                    <label class="ta-label">Tahun Pelajaran <span style="color:#DC2626;">*</span></label>
                    <input type="text" name="tahun" id="inpTaTahun" value="{{ old('tahun', '2027/2028') }}" required
                           placeholder="Contoh: 2027/2028" class="ta-search-input" style="width:100%;" oninput="updatePreviewTa()">
                </div>

                <div>
                    <label class="ta-label">Semester <span style="color:#DC2626;">*</span></label>
                    <select name="semester" id="inpTaSemester" class="ta-search-input" style="width:100%;" onchange="updatePreviewTa()">
                        <option value="Ganjil" {{ old('semester') === 'Ganjil' ? 'selected' : '' }}>Ganjil (1)</option>
                        <option value="Genap" {{ old('semester') === 'Genap' ? 'selected' : '' }}>Genap (2)</option>
                    </select>
                </div>

                <div>
                    <label class="ta-label">Tanggal Mulai Efektif</label>
                    <input type="date" name="tanggal_mulai" id="inpTaMulai" value="{{ old('tanggal_mulai') }}"
                           class="ta-search-input" style="width:100%;" onchange="updatePreviewTa()">
                </div>

                <div>
                    <label class="ta-label">Tanggal Selesai Efektif</label>
                    <input type="date" name="tanggal_selesai" id="inpTaSelesai" value="{{ old('tanggal_selesai') }}"
                           class="ta-search-input" style="width:100%;" onchange="updatePreviewTa()">
                </div>
            </div>

            <label class="ta-check-card">
                <input type="checkbox" name="is_aktif" id="inpTaAktif" value="1" onchange="updatePreviewTa()">
                <div>
                    <span style="display:block; color:#0F766E;">Langsung jadikan Tahun Ajaran Aktif</span>
                    <small style="display:block; font-size:11.5px; font-weight:500; color:#64748B; margin-top:2px;">
                        Otomatis mengunci semester sebelumnya dan menyinkronkan periode ke Admin & Kepegawaian.
                    </small>
                </div>
            </label>

            <div class="ta-form-actions">
                <a href="{{ route('kesiswaan.tahun_ajaran.index') }}" class="ta-btn-outline">Batal</a>
                <button type="submit" class="ta-btn-primary">
                    <i class="fa-solid fa-check"></i>
                    <span>Simpan Tahun Ajaran</span>
                </button>
            </div>
        </form>

        {{-- LIVE PREVIEW PERIODE --}}
        <aside class="ta-preview-card">
            <span class="ta-hero-eyebrow"><span class="dot"></span> PRATINJAU PERIODE BARU</span>
            <h3 id="prevTaTitle" style="margin:0 0 8px; font-size:18px; font-weight:800; color:#0F172A;">
                TA 2027/2028 — Semester Ganjil
            </h3>
            <p id="prevTaDate" style="margin:0 0 14px; font-size:12.5px; color:#475569;">
                Rentang tanggal belum ditentukan
            </p>
            <div style="padding-top:12px; border-top:1px solid #CCFBF1; display:flex; align-items:center; justify-content:space-between;">
                <span style="font-size:12px; font-weight:700; color:#64748B;">Status Awal</span>
                <span id="prevTaBadge" class="ta-badge terjadwal">Terjadwal</span>
            </div>
        </aside>
    </div>
</div>

@push('scripts')
<script>
function updatePreviewTa() {
    const tahun   = document.getElementById('inpTaTahun')?.value.trim() || '2027/2028';
    const sem     = document.getElementById('inpTaSemester')?.value || 'Ganjil';
    const mulai   = document.getElementById('inpTaMulai')?.value;
    const selesai = document.getElementById('inpTaSelesai')?.value;
    const aktif   = document.getElementById('inpTaAktif')?.checked;

    document.getElementById('prevTaTitle').textContent = `TA ${tahun} — Semester ${sem}`;
    document.getElementById('prevTaDate').textContent  = (mulai && selesai)
        ? `Periode: ${mulai} s.d. ${selesai}`
        : 'Rentang tanggal belum ditentukan';

    const badge = document.getElementById('prevTaBadge');
    if (aktif) {
        badge.className = 'ta-badge aktif';
        badge.textContent = 'Aktif ✓';
    } else {
        badge.className = 'ta-badge terjadwal';
        badge.textContent = 'Terjadwal';
    }
}
</script>
@endpush
@endsection