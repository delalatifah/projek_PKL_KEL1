@extends('layouts.kesiswaan')

@section('title', 'Arsip dan Riwayat Siswa')
@section('page_title', 'Arsip dan Riwayat')
@section('page_subtitle', 'Kartu arsip peserta didik par angkatan. Arsip yang telah berusia lebih dari 5 tahun otomatis dibersihkan oleh sistem')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_riwayat.css') }}">
@endpush

@section('content')

@if(session('success'))
    <div style="background:#F0FDFA; border:1px solid #99F6E4; color:#0F766E; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:10px;">
        <i class="fa-solid fa-circle-check"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if(session('error'))
    <div style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:10px;">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span>{{ session('error') }}</span>
    </div>
@endif

{{-- 1. 3 KARTU KPI ARSIP & RETENSI --}}
<section class="rw-kpi-grid">
    <div class="rw-kpi-card">
        <div>
            <span class="rw-kpi-label">Arsip Angkatan Aktif (&le; 5 Tahun)</span>
            <h2 class="rw-kpi-value dark">{{ $jumlahAngkatanAktif }} Angkatan</h2>
        </div>
        <span class="rw-kpi-pill teal">{{ $rentangAktif }}</span>
    </div>

    <div class="rw-kpi-card">
        <div>
            <span class="rw-kpi-label">Jadwal Hapus Otomatis (&gt; 5 Tahun)</span>
            <h2 class="rw-kpi-value danger">{{ $jumlahJadwalHapus }} Siswa</h2>
        </div>
        <span class="rw-kpi-pill danger">{{ $labelAngkatanHapus }}</span>
    </div>

    <div class="rw-kpi-card">
        <div>
            <span class="rw-kpi-label">Kebijakan Retensi Penyimpanan</span>
            <h2 class="rw-kpi-value teal">{{ $retensiLabel }}</h2>
        </div>
        <span class="rw-kpi-pill green">{{ $autoPurgeOn ? 'Aktif ✓' : 'Nonaktif' }}</span>
    </div>
</section>

{{-- 2. PANEL KARTU ARSIP ANGKATAN --}}
<section class="rw-main-card">
    <div class="rw-toolbar">
        <form method="GET" action="{{ route('kesiswaan.riwayat.index') }}" class="rw-filter-group">
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Cari angkatan atau tahun lulus..." class="rw-search-input">

            <select name="status" class="rw-select" onchange="this.form.submit()">
                <option value="">Status: Semua Angkatan</option>
                <option value="tersimpan" {{ request('status') === 'tersimpan' ? 'selected' : '' }}>Tersimpan (&lt; 5 Th)</option>
                <option value="warning" {{ request('status') === 'warning' ? 'selected' : '' }}>Mendekati Batas</option>
                <option value="lewat_5_th" {{ request('status') === 'lewat_5_th' ? 'selected' : '' }}>Lewat 5 Tahun</option>
                <option value="terhapus" {{ request('status') === 'terhapus' ? 'selected' : '' }}>Terhapus Otomatis</option>
            </select>

            <select name="sort" class="rw-select" onchange="this.form.submit()">
                <option value="terbaru" {{ request('sort', 'terbaru') === 'terbaru' ? 'selected' : '' }}>Urut: Terbaru</option>
                <option value="terlama" {{ request('sort') === 'terlama' ? 'selected' : '' }}>Urut: Terlama</option>
            </select>
        </form>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="{{ route('kesiswaan.riwayat.backup.semua') }}" class="rw-btn-outline">
                Backup Semua Arsip
            </a>
            <button type="button" onclick="openRetensiModal()" class="rw-btn-solid">
                Atur Auto-Hapus {{ $retensiTh }} Th
            </button>
        </div>
    </div>

    @php
        $allDisplayedCards = collect($topRowCards ?? [])->concat(collect($bottomRowCards ?? []));
    @endphp

    @if($allDisplayedCards->isEmpty())
        <div style="text-align:center; padding:36px 16px; color:#64748B; font-size:13.5px;">
            Tidak ada data arsip angkatan yang sesuai dengan filter saat ini.
        </div>
    @else
        <div class="rw-cards-grid">
            @foreach($allDisplayedCards as $card)
                @php $st = $card['status_key']; @endphp
                <div class="rw-year-card {{ $st }}">
                    <div>
                        <div class="rw-card-top">
                            <span class="rw-short-badge {{ $st }}">{{ $card['short_badge'] }}</span>
                            <span class="rw-status-pill {{ $st }}">
                                <i class="{{ $card['badge_icon'] }}"></i>
                                {{ $card['badge_text'] }}
                            </span>
                        </div>

                        <h3 class="rw-card-title">{{ $card['judul'] }}</h3>
                        <p class="rw-card-sub">{{ $card['sub_periode'] }}</p>

                        @if($st === 'terhapus')
                            <div class="rw-summary-box {{ $st }}">
                                <span class="rw-summary-caption">Status Data Arsip</span>
                                <p class="rw-summary-num">
                                    {{ $card['tersisa_count'] }} Tersisa
                                    <span>({{ $card['dihapus_count'] }} Data Dihapus)</span>
                                </p>
                            </div>
                        @else
                            <div class="rw-summary-box {{ $st }}">
                                <span class="rw-summary-caption">Total Arsip Siswa</span>
                                <p class="rw-summary-num">
                                    {{ $card['total_siswa'] }} Siswa
                                    <span>({{ $card['jml_l'] }} L • {{ $card['jml_p'] }} P)</span>
                                </p>
                            </div>
                        @endif

                        <div class="rw-purge-meta">
                            <strong class="{{ $st }}">{{ $card['purge_info'] }}</strong>
                            <span>{{ $card['sisa_purge_sub'] }}</span>
                        </div>
                    </div>

                    <div class="rw-card-actions" style="flex-wrap:wrap; gap:8px;">
                        @if($st === 'terhapus')
                            <a href="{{ route('kesiswaan.riwayat.show', $card['tahun']) }}" class="rw-act-btn dark" style="flex:1 1 100%;">
                                Lihat Log Penghapusan Sistem
                            </a>
                        @elseif($st === 'lewat_5_th')
                            <a href="{{ route('kesiswaan.riwayat.show', $card['tahun']) }}" class="rw-act-btn rose" style="flex:1;">
                                Lihat
                            </a>
                            <form method="POST" action="{{ route('kesiswaan.riwayat.hapus_sekarang', $card['tahun']) }}"
                                  onsubmit="return confirm('Bersihkan biodata Angkatan {{ $card['tahun'] }} sekarang?')">
                                @csrf
                                <button type="submit" class="rw-act-btn danger">
                                    Hapus Kini
                                </button>
                            </form>
                        @elseif($st === 'warning')
                            <a href="{{ route('kesiswaan.riwayat.show', $card['tahun']) }}" class="rw-act-btn primary" style="flex:1;">
                                Buka Arsip Siswa
                            </a>
                            <a href="{{ route('kesiswaan.riwayat.backup', $card['tahun']) }}" class="rw-act-btn amber">
                                Backup
                            </a>
                        @else
                            <a href="{{ route('kesiswaan.riwayat.show', $card['tahun']) }}" class="rw-act-btn primary" style="flex:1;">
                                Buka Arsip Siswa
                            </a>
                            <a href="{{ route('kesiswaan.riwayat.excel', $card['tahun']) }}" class="rw-act-btn ghost">
                                Excel
                            </a>
                        @endif

                        {{-- Tombol Hapus Permanen Arsip --}}
                        <form method="POST" action="{{ route('kesiswaan.riwayat.hapus_permanen', $card['tahun']) }}"
                              onsubmit="return confirm('Yakin ingin menghapus permanen arsip {{ $card['judul'] }}? Data terkait akan dihapus.')"
                              style="margin:0;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rw-act-btn danger" title="Hapus Permanen Arsip {{ $card['tahun'] }}">
                                <i class="fa-solid fa-trash"></i> Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="rw-footer-note">
        Kebijakan Otomatis: Setiap arsip angkatan yang berusia &gt; {{ $retensiTh }} tahun dari tanggal kelulusan/mutasi akan dihapus otomatis oleh sistem pada akhir tahun ajaran.
    </div>
</section>

{{-- Modal Atur Kebijakan Retensi --}}
<div id="retensiModal" class="rw-modal-backdrop">
    <div class="rw-modal-box">
        <h3 style="margin:0 0 6px; font-size:16px; font-weight:800; color:#0F172A;">Pengaturan Retensi &amp; Auto-Purge</h3>
        <p style="margin:0 0 16px; font-size:12.5px; color:#64748B;">Atur masa simpan arsip siswa per angkatan sebelum dibersihkan otomatis.</p>

        <form method="POST" action="{{ route('kesiswaan.riwayat.retensi.update') }}">
            @csrf
            <div style="margin-bottom:14px;">
                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Masa Retensi (Tahun)</label>
                <input type="number" name="masa_retensi_th" min="1" max="20" value="{{ $retensiTh }}" required
                       style="width:100%; padding:9px 12px; border:1px solid #CBD5E1; border-radius:9px;">
            </div>

            <div style="margin-bottom:18px; display:flex; align-items:center; gap:8px;">
                <input type="checkbox" id="autoPurgeCb" name="auto_purge_aktif" value="1" {{ $autoPurgeOn ? 'checked' : '' }}>
                <label for="autoPurgeCb" style="font-size:13px; font-weight:600; color:#334155;">Aktifkan Auto-Purge Otomatis</label>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" onclick="closeRetensiModal()"
                        style="padding:9px 14px; border-radius:9px; border:1px solid #CBD5E1; background:#F8FAFC; font-weight:700; cursor:pointer;">
                    Batal
                </button>
                <button type="submit" class="rw-btn-solid">Simpan Kebijakan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function openRetensiModal() {
    document.getElementById('retensiModal').classList.add('open');
}
function closeRetensiModal() {
    document.getElementById('retensiModal').classList.remove('open');
}
</script>
@endpush
@endsection