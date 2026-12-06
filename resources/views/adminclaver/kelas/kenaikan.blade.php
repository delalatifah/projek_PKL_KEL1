@extends('layouts.admin-claver')

@section('title', 'Proses Kenaikan Kelas & Kelulusan')
@section('page_title', 'Proses Kenaikan Kelas & Kelulusan')
@section('page_subtitle', 'Pindahkan peserta didik aktif ke rombel tingkat berikutnya, tinggal kelas, atau proses kelulusan kelas akhir')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/gtk/gtk_action.css') }}">
    <style>
        .kn-workspace {
            display: grid;
            grid-template-columns: 380px minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }
        .kn-info-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            background: #F0FDF4;
            border: 1px solid #BBF7D0;
            border-radius: 14px;
            padding: 14px 18px;
            margin-bottom: 18px;
            font-size: 13px;
            color: #166534;
        }
        .kn-table-wrap {
            overflow-x: auto;
        }
        .kn-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .kn-table th {
            text-align: left;
            padding: 11px 12px;
            color: #64748B;
            font-size: 12px;
            font-weight: 700;
            border-bottom: 1px solid #E2E8F0;
            background: #F8FAFC;
        }
        .kn-table td {
            padding: 11px 12px;
            border-bottom: 1px solid #F1F5F9;
            vertical-align: middle;
        }
        .kn-table tr:hover td {
            background: #F8FAFC;
        }
        .kn-check {
            width: 17px;
            height: 17px;
            accent-color: #14796B;
            cursor: pointer;
        }
        .kn-counter-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ECFDF5;
            color: #065F46;
            border: 1px solid #A7F3D0;
            font-size: 12px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 999px;
        }
        @media (max-width: 1024px) {
            .kn-workspace { grid-template-columns: 1fr; }
        }
    </style>
@endpush

@section('content')
@php
    $anggotaAsal = $selectedKelasAsal
        ? $selectedKelasAsal->riwayat_kelas->sortBy(fn($r) => $r->siswa?->nama_lengkap ?? '')->values()
        : collect();
@endphp

<div class="ga-page-wrap">

    @if(session('error'))
        <div class="ga-alert-error anim-fade-up">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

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

    {{-- TOP BAR NAVIGASI --}}
    <div class="ga-topbar-nav anim-fade-up">
        <div class="ga-breadcrumb">
            <a href="{{ route('adminclaver.kelas.index') }}">Manajemen Data Kelas &amp; Rombel</a>
            <span>/</span>
            <strong>Kenaikan Kelas &amp; Kelulusan</strong>
        </div>

        <a href="{{ route('adminclaver.kelas.index') }}" class="btn-ga-back">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Daftar Kelas</span>
        </a>
    </div>

    {{-- INFO TAHUN AJARAN AKTIF --}}
    <div class="kn-info-banner anim-fade-up">
        <div style="display:flex;align-items:center;gap:10px;">
            <i class="fa-solid fa-circle-info" style="font-size:16px;color:#15803D;"></i>
            <span>
                Tahun Ajaran Aktif Saat Ini: <strong>{{ $taAktif?->tahun ?? 'Belum diatur' }}</strong>.
                Pilih kelas asal untuk memuat daftar siswa, centang siswa yang akan diproses, lalu tentukan rombel tujuan.
            </span>
        </div>
    </div>

    <div class="kn-workspace anim-fade-up">

        {{-- KOLOM KIRI: PENGATURAN KELAS ASAL & TUJUAN --}}
        <section class="ga-card">
            <div class="ga-card-head">
                <div class="ga-head-icon teal"><i class="fa-solid fa-arrow-up-right-dots"></i></div>
                <div>
                    <h3>Pengaturan Kenaikan</h3>
                    <p>Tentukan rombel asal, tindakan akademik, dan rombel tujuan</p>
                </div>
            </div>

            {{-- Form GET untuk ganti kelas asal & muat ulang daftar siswa --}}
            <form method="GET" action="{{ route('adminclaver.kenaikan_kelas.index') }}" style="margin-bottom:14px;">
                <div class="ga-field">
                    <label for="pilih_kelas_asal">1. Pilih Kelas Asal <span class="req">*</span></label>
                    <select id="pilih_kelas_asal" name="kelas_asal_id" onchange="this.form.submit()">
                        @forelse($kelasAsalList as $ka)
                            <option value="{{ $ka->id }}" {{ (string) ($selectedKelasAsal?->id) === (string) $ka->id ? 'selected' : '' }}>
                                {{ $ka->nama_kelas }} ({{ $ka->jumlah_siswa }} Siswa Aktif)
                            </option>
                        @empty
                            <option value="">-- Tidak ada kelas aktif --</option>
                        @endforelse
                    </select>
                </div>
            </form>

            {{-- Form POST utama terhubung ke tabel siswa di sebelah kanan via form="formKenaikan" --}}
            <form id="formKenaikan"
                  method="POST"
                  action="{{ route('adminclaver.kenaikan_kelas.store') }}"
                  onsubmit="return confirm('Yakin ingin memproses kenaikan/kelulusan untuk peserta didik yang dicentang?')"
                  style="display:flex;flex-direction:column;gap:14px;">
                @csrf
                <input type="hidden" name="kelas_asal_id" value="{{ $selectedKelasAsal?->id }}">

                <div class="ga-field">
                    <label for="mode_kenaikan">2. Tindakan Akademik <span class="req">*</span></label>
                    <select id="mode_kenaikan" name="mode_kenaikan" required>
                        <option value="naik_kelas" {{ old('mode_kenaikan', 'naik_kelas') === 'naik_kelas' ? 'selected' : '' }}>
                            Naik Kelas (Pindah ke Tingkat Berikutnya)
                        </option>
                        <option value="tinggal_kelas" {{ old('mode_kenaikan') === 'tinggal_kelas' ? 'selected' : '' }}>
                            Tinggal Kelas (Mengulang di Tingkat Sama)
                        </option>
                        <option value="lulus" {{ old('mode_kenaikan') === 'lulus' ? 'selected' : '' }}>
                            Luluskan Siswa (Khusus Kelas 6 / Akhir)
                        </option>
                    </select>
                </div>

                <div class="ga-field" id="wrapKelasTujuan">
                    <label for="kelas_tujuan_id">3. Kelas / Rombel Tujuan <span class="req">*</span></label>
                    <select id="kelas_tujuan_id" name="kelas_tujuan_id">
                        <option value="">-- Pilih Kelas Tujuan --</option>
                        @foreach($kelasTujuanList as $kt)
                            @if($selectedKelasAsal && $kt->id === $selectedKelasAsal->id)
                                @continue
                            @endif
                            <option value="{{ $kt->id }}" {{ (string) old('kelas_tujuan_id') === (string) $kt->id ? 'selected' : '' }}>
                                {{ $kt->nama_kelas }} — TA {{ $kt->tahun_ajaran?->tahun ?? '-' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit"
                        class="btn-ga-submit"
                        style="width:100%;justify-content:center;margin-top:4px;"
                        {{ $anggotaAsal->isEmpty() ? 'disabled' : '' }}>
                    <i class="fa-solid fa-check-double"></i>
                    <span>Proses Kenaikan Kelas</span>
                </button>
            </form>
        </section>

        {{-- KOLOM KANAN: DAFTAR SISWA YANG AKAN DIPROSES --}}
        <section class="ga-card">
            <div class="ga-card-head" style="justify-content:space-between;flex-wrap:wrap;gap:10px;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <div class="ga-head-icon blue"><i class="fa-solid fa-users"></i></div>
                    <div>
                        <h3>Daftar Peserta Didik — {{ $selectedKelasAsal?->nama_kelas ?? 'Belum Dipilih' }}</h3>
                        <p>Centang siswa yang naik kelas / lulus (hilangkan centang jika tidak ikut diproses)</p>
                    </div>
                </div>

                <span class="kn-counter-pill" id="selectedCounter">
                    {{ $anggotaAsal->count() }} / {{ $anggotaAsal->count() }} Terpilih
                </span>
            </div>

            <div class="kn-table-wrap">
                <table class="kn-table">
                    <thead>
                        <tr>
                            <th style="width:42px;">
                                <input type="checkbox" id="checkAllSiswa" class="kn-check" checked title="Pilih Semua">
                            </th>
                            <th style="width:48px;">No</th>
                            <th>Nama Peserta Didik</th>
                            <th>NIS / NISN</th>
                            <th style="width:65px;">L/P</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($anggotaAsal as $idx => $rw)
                            @php
                                $sw     = $rw->siswa;
                                $jkKode = str_contains(strtolower($sw?->jenis_kelamin?->nama_jenis_kelamin ?? ''), 'laki') ? 'L' : 'P';
                            @endphp
                            @if($sw)
                                <tr>
                                    <td>
                                        <input type="checkbox"
                                               form="formKenaikan"
                                               name="siswa_ids[]"
                                               value="{{ $sw->id }}"
                                               class="kn-check item-siswa-check"
                                               checked>
                                    </td>
                                    <td>{{ $idx + 1 }}</td>
                                    <td><strong style="color:#0F172A;">{{ $sw->nama_lengkap }}</strong></td>
                                    <td style="color:#475569;">{{ $sw->nis ?? $sw->nisn ?? '-' }}</td>
                                    <td>{{ $jkKode }}</td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="5" style="padding:36px 16px;text-align:center;color:#94A3B8;">
                                    <i class="fa-solid fa-user-slash" style="font-size:24px;margin-bottom:8px;display:block;"></i>
                                    Tidak ada peserta didik aktif pada kelas asal ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modeSelect  = document.getElementById('mode_kenaikan');
    const wrapTujuan  = document.getElementById('wrapKelasTujuan');
    const selectTujuan = document.getElementById('kelas_tujuan_id');
    const checkAll    = document.getElementById('checkAllSiswa');
    const itemChecks  = document.querySelectorAll('.item-siswa-check');
    const counterEl   = document.getElementById('selectedCounter');

    function toggleTujuan() {
        if (!modeSelect || !wrapTujuan) return;
        const isLulus = modeSelect.value === 'lulus';
        wrapTujuan.style.display = isLulus ? 'none' : 'flex';
        if (selectTujuan) {
            selectTujuan.required = !isLulus;
        }
    }

    function updateCounter() {
        if (!counterEl) return;
        const total   = itemChecks.length;
        const checked = document.querySelectorAll('.item-siswa-check:checked').length;
        counterEl.textContent = `${checked} / ${total} Terpilih`;
        if (checkAll) {
            checkAll.checked = total > 0 && checked === total;
        }
    }

    if (modeSelect) {
        modeSelect.addEventListener('change', toggleTujuan);
        toggleTujuan();
    }

    if (checkAll) {
        checkAll.addEventListener('change', function () {
            itemChecks.forEach(cb => cb.checked = this.checked);
            updateCounter();
        });
    }

    itemChecks.forEach(cb => cb.addEventListener('change', updateCounter));
});
</script>
@endpush