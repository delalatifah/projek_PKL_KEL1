@extends('layouts.kesiswaan')

@section('title', 'Memproses Kenaikan Kelas SD (Kelas 1–5)')
@section('page_title', 'Memproses Kenaikan Kelas SD (Kelas 1–5)')
@section('page_subtitle', 'Pemetaan rombel asal ke rombel tujuan tingkat berikutnya serta pencatatan siswa tinggal kelas')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_kenaikan_kelas.css') }}">
@endpush

@section('content')

@if(session('success'))
    <div style="background:#F0FDFA; border:1px solid #99F6E4; color:#0F766E; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:10px;">
        <i class="fa-solid fa-circle-check"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

{{-- 1. PANEL PEMETAAN ROMBEL ASAL -> ROMBEL TUJUAN --}}
<form method="POST" action="{{ route('kesiswaan.kenaikan_kelas.proses') }}" id="formKenaikanKelas">
    @csrf
    <input type="hidden" name="kelas_asal_id" value="{{ $selectedAsalId }}">
    <input type="hidden" name="ta_tujuan_id" value="{{ $taTujuan->id ?? '' }}">

    <section class="kk-mapper-card">
        <div class="kk-route-group">
            <div class="kk-select-box">
                <span class="kk-eyebrow">ROMBEL ASAL (TA {{ $taAsal->tahun ?? '2026/2027' }})</span>
                <select class="kk-select"
                        onchange="window.location.href='{{ route('kesiswaan.kenaikan_kelas.index') }}?kelas_asal_id=' + this.value">
                    @foreach($kelasAsalList as $kls)
                        @php $jml = $countPerKelas[$kls->id] ?? 0; @endphp
                        <option value="{{ $kls->id }}" {{ $selectedAsalId === $kls->id ? 'selected' : '' }}>
                            {{ $kls->nama_kelas }} ({{ $jml }} Siswa)
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="kk-arrow-circle" title="Naik ke tingkat berikutnya">
                <i class="fa-solid fa-arrow-right"></i>
            </div>

            <div class="kk-select-box">
                <span class="kk-eyebrow teal">ROMBEL TUJUAN (TA {{ $taTujuan->tahun ?? '2027/2028' }})</span>
                <select name="kelas_tujuan_id" id="globalTujuanSelect" class="kk-select teal-outline" onchange="syncAllTargetSelects(this.value)">
                    @foreach($kelasTujuanList as $klsT)
                        <option value="{{ $klsT->id }}" {{ $selectedTujuanId === $klsT->id ? 'selected' : '' }}>
                            {{ $klsT->nama_kelas }} — {{ ucwords(strtolower($faseTujuan['kode'])) }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="kk-action-right">
            <div class="kk-summary-pill">
                <span>Terpilih Naik Kelas</span>
                <strong id="kkSummaryText">{{ $siswaRombel->count() }} Naik • 0 Tinggal Kelas</strong>
            </div>

            <button type="submit" class="kk-btn-process"
                    onclick="return confirm('Proses kenaikan kelas untuk seluruh siswa terpilih di {{ $kelasAsal->nama_kelas ?? 'rombel ini' }}?')">
                <span>Proses Kenaikan Kelas</span>
                <i class="fa-solid fa-check"></i>
            </button>
        </div>
    </section>

    {{-- 2. DAFTAR PESERTA DIDIK — PENETAPAN KENAIKAN --}}
    <section class="kk-main-card">
        <div class="kk-card-header">
            <div>
                <h2>Daftar Peserta Didik {{ $kelasAsal->nama_kelas ?? '' }} — Penetapan Kenaikan</h2>
                <p>Centang siswa yang dinyatakan naik kelas. Hilangkan centang untuk mengubah status menjadi "Tinggal Kelas" di {{ $kelasAsal->nama_kelas ?? 'kelas asal' }}.</p>
            </div>

            <button type="button" class="kk-btn-select-all" onclick="toggleSelectAllNaik()">
                <i class="fa-solid fa-check-double"></i>
                <span id="btnSelectAllLabel">Pilih Semua Siswa ({{ $siswaRombel->count() }})</span>
            </button>
        </div>

        <div class="kk-table-wrap">
            <table class="kk-table">
                <thead>
                    <tr>
                        <th style="width:42px;">
                            <input type="checkbox" id="checkMaster" class="kk-checkbox" checked onchange="toggleMasterCheckbox(this.checked)">
                        </th>
                        <th>NAMA PESERTA DIDIK</th>
                        <th>NISN</th>
                        <th>KELAS ASAL</th>
                        <th>STATUS KENAIKAN</th>
                        <th>ROMBEL TUJUAN</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($siswaRombel as $sw)
                        @php
                            $jkLabel = $jkMap[$sw->id_jenis_kelamin] ?? 'Peserta Didik';
                        @endphp
                        <tr id="row-siswa-{{ $sw->id }}">
                            <td>
                                <input type="hidden" name="siswa_ids[]" value="{{ $sw->id }}">
                                <input type="checkbox"
                                       name="naik_ids[]"
                                       value="{{ $sw->id }}"
                                       class="kk-checkbox item-naik-check"
                                       data-id="{{ $sw->id }}"
                                       checked
                                       onchange="onRowStatusChange({{ $sw->id }}, this.checked)">
                            </td>
                            <td class="kk-student-info">
                                <strong>{{ $sw->nama_lengkap }}</strong>
                                <span>{{ $jkLabel }} • Wali: {{ $namaWaliAsal }}</span>

                                {{-- Input catatan otomatis muncul bila tidak dicentang (Tinggal Kelas) --}}
                                <div class="kk-tinggal-note-wrap" id="note-wrap-{{ $sw->id }}" style="display:none;">
                                    <input type="text"
                                           name="catatan_tinggal[{{ $sw->id }}]"
                                           value="Catatan: Mengulang di {{ $kelasAsal->nama_kelas ?? 'kelas asal' }} atas persetujuan orang tua"
                                           class="kk-tinggal-input">
                                </div>
                            </td>
                            <td style="font-weight:700; color:#0F172A;">
                                {{ $sw->nisn ?: 'Proses NISN' }}
                            </td>
                            <td>
                                <span id="asal-pill-{{ $sw->id }}" class="kk-pill-asal">
                                    {{ $kelasAsal->nama_kelas ?? '-' }}
                                </span>
                            </td>
                            <td>
                                <span id="status-pill-{{ $sw->id }}" class="kk-status-pill naik">
                                    Naik Kelas ✓
                                </span>
                            </td>
                            <td>
                                {{-- Dropdown saat Naik Kelas --}}
                                <select name="tujuan_per_siswa[{{ $sw->id }}]"
                                        id="target-naik-{{ $sw->id }}"
                                        class="kk-row-select">
                                    @foreach($kelasTujuanList as $klsT)
                                        <option value="{{ $klsT->id }}" {{ $selectedTujuanId === $klsT->id ? 'selected' : '' }}>
                                            {{ $klsT->nama_kelas }}
                                        </option>
                                    @endforeach
                                </select>

                                {{-- Pill terkunci & Hidden input cadangan saat Tinggal Kelas --}}
                                <span id="target-tinggal-{{ $sw->id }}"
                                      class="kk-row-select tinggal"
                                      style="display:none; cursor:default;">
                                    {{ $kelasAsal->nama_kelas ?? '-' }}
                                </span>
                                <input type="hidden" name="tujuan_per_siswa[{{ $sw->id }}]" id="target-tinggal-val-{{ $sw->id }}" value="{{ $selectedAsalId }}" disabled>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center; padding:34px; color:#94A3B8;">
                                Belum ada peserta didik aktif yang terdaftar di rombel <strong>{{ $kelasAsal->nama_kelas ?? 'ini' }}</strong>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top:16px; padding-top:14px; border-top:1px solid #F1F5F9; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <span style="font-size:12.5px; color:#64748B;">
                Menampilkan {{ $siswaRombel->count() }} siswa aktif di rombel {{ $kelasAsal->nama_kelas ?? '-' }}
            </span>
            <span style="font-size:12px; font-weight:700; color:#0F766E;">
                Otomatis tersinkron ke Riwayat Kelas & Data Siswa (F-PD)
            </span>
        </div>
    </section>
</form>

@push('scripts')
<script>
function onRowStatusChange(id, isNaik) {
    const row             = document.getElementById('row-siswa-' + id);
    const noteWrap        = document.getElementById('note-wrap-' + id);
    const asalPill        = document.getElementById('asal-pill-' + id);
    const statusPill      = document.getElementById('status-pill-' + id);
    const targetNaik      = document.getElementById('target-naik-' + id);
    const targetTinggal   = document.getElementById('target-tinggal-' + id);
    const targetTinggalVal = document.getElementById('target-tinggal-val-' + id);

    if (isNaik) {
        row.classList.remove('is-tinggal');
        noteWrap.style.display = 'none';
        asalPill.classList.remove('amber');
        statusPill.className = 'kk-status-pill naik';
        statusPill.textContent = 'Naik Kelas ✓';
        targetNaik.disabled = false;
        targetNaik.style.display = 'inline-block';
        targetTinggal.style.display = 'none';
        if (targetTinggalVal) targetTinggalVal.disabled = true;
    } else {
        row.classList.add('is-tinggal');
        noteWrap.style.display = 'block';
        asalPill.classList.add('amber');
        statusPill.className = 'kk-status-pill tinggal';
        statusPill.textContent = 'Tinggal Kelas';
        targetNaik.disabled = true;
        targetNaik.style.display = 'none';
        targetTinggal.style.display = 'inline-block';
        if (targetTinggalVal) targetTinggalVal.disabled = false;
    }

    recalculateKenaikanSummary();
}

function recalculateKenaikanSummary() {
    const checks  = document.querySelectorAll('.item-naik-check');
    const total   = checks.length;
    let naikCount = 0;

    checks.forEach(cb => {
        if (cb.checked) naikCount++;
    });

    const tinggalCount = total - naikCount;
    const summaryEl    = document.getElementById('kkSummaryText');
    const masterEl     = document.getElementById('checkMaster');

    if (summaryEl) {
        summaryEl.textContent = `${naikCount} Naik • ${tinggalCount} Tinggal Kelas`;
    }
    if (masterEl) {
        masterEl.checked = (total > 0 && naikCount === total);
    }
}

function toggleMasterCheckbox(checked) {
    document.querySelectorAll('.item-naik-check').forEach(cb => {
        cb.checked = checked;
        onRowStatusChange(cb.dataset.id, checked);
    });
}

function toggleSelectAllNaik() {
    const checks     = document.querySelectorAll('.item-naik-check');
    const allChecked = Array.from(checks).every(cb => cb.checked);
    toggleMasterCheckbox(!allChecked);
}

function syncAllTargetSelects(newKelasId) {
    document.querySelectorAll('select[id^="target-naik-"]').forEach(sel => {
        if (!sel.disabled) {
            sel.value = newKelasId;
        }
    });
}
</script>
@endpush
@endsection