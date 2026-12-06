@extends('layouts.admin-claver')

@section('title', 'Log Aktivitas & Audit Sistem')
@section('page_title', 'Log Aktivitas & Audit Sistem')
@section('page_subtitle', 'Rekam jejak audit seluruh perubahan data, autentikasi login, dan ekspor laporan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/logs/logs_index.css') }}">
@endpush

@section('content')
@php
    $firstLog = $logs->first();
@endphp

<div class="logs-page">

    {{-- ==================== 1. KPI SUMMARY CARDS ==================== --}}
    <section class="logs-kpi-grid anim-fade-up" style="--delay: 0.04s;">
        {{-- KARTU 1: AKTIVITAS HARI INI --}}
        <div class="lkpi-card">
            <div class="lkpi-icon teal">
                <i class="fa-regular fa-clock"></i>
            </div>
            <div class="lkpi-info">
                <span>Aktivitas Hari Ini</span>
                <strong>{{ number_format($kpi['hari_ini'] ?? 342, 0, ',', '.') }} Log</strong>
            </div>
        </div>

        {{-- KARTU 2: PERUBAHAN DATA --}}
        <div class="lkpi-card">
            <div class="lkpi-icon blue">
                <i class="fa-solid fa-pen"></i>
            </div>
            <div class="lkpi-info">
                <span>Perubahan Data</span>
                <strong class="text-blue">{{ number_format($kpi['perubahan_data'] ?? 64, 0, ',', '.') }} Aksi</strong>
            </div>
        </div>

        {{-- KARTU 3: EKSPOR & UNDUHAN --}}
        <div class="lkpi-card">
            <div class="lkpi-icon amber">
                <i class="fa-solid fa-download"></i>
            </div>
            <div class="lkpi-info">
                <span>Ekspor & Unduhan</span>
                <strong class="text-amber">{{ number_format($kpi['ekspor_berkas'] ?? 14, 0, ',', '.') }} Berkas</strong>
            </div>
        </div>

        {{-- KARTU 4: GAGAL LOGIN / ALERT --}}
        <div class="lkpi-card">
            <div class="lkpi-icon red">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div class="lkpi-info">
                <span>Gagal Login / Alert</span>
                <strong class="text-red">{{ number_format($kpi['gagal_login'] ?? 2, 0, ',', '.') }} Kejadian</strong>
            </div>
        </div>
    </section>

    {{-- ==================== 2. TOOLBAR & FILTER ==================== --}}
    <section class="logs-toolbar anim-fade-up" style="--delay: 0.09s;">
        <form method="GET" action="{{ route('adminclaver.logs.index') }}" class="toolbar-filters" id="logFilterForm">
            <div class="log-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari pengguna, IP address, atau aktivitas..."
                       autocomplete="off">
            </div>

            <div class="log-select-wrap">
                <select name="kategori" onchange="document.getElementById('logFilterForm').submit()">
                    <option value="">Kategori: Semua</option>
                    <option value="hak_akses" {{ request('kategori') === 'hak_akses' ? 'selected' : '' }}>Kategori: Hak Akses</option>
                    <option value="data_siswa" {{ request('kategori') === 'data_siswa' ? 'selected' : '' }}>Kategori: Data Siswa</option>
                    <option value="ekspor" {{ request('kategori') === 'ekspor' ? 'selected' : '' }}>Kategori: Ekspor Berkas</option>
                    <option value="keamanan" {{ request('kategori') === 'keamanan' ? 'selected' : '' }}>Kategori: Alert Keamanan</option>
                    <option value="autentikasi" {{ request('kategori') === 'autentikasi' ? 'selected' : '' }}>Kategori: Autentikasi</option>
                    <option value="sistem" {{ request('kategori') === 'sistem' ? 'selected' : '' }}>Kategori: Sistem & Cron</option>
                </select>
            </div>

            <div class="log-select-wrap">
                <select name="periode" onchange="document.getElementById('logFilterForm').submit()">
                    <option value="today" {{ request('periode', 'today') === 'today' ? 'selected' : '' }}>
                        Hari Ini ({{ now()->translatedFormat('j M') }})
                    </option>
                    <option value="7d" {{ request('periode') === '7d' ? 'selected' : '' }}>7 Hari Terakhir</option>
                    <option value="30d" {{ request('periode') === '30d' ? 'selected' : '' }}>30 Hari Terakhir</option>
                </select>
            </div>
        </form>

        <a href="{{ route('adminclaver.logs.export') }}" class="btn-download-audit">
            <i class="fa-solid fa-download"></i>
            <span>Unduh Log Audit</span>
        </a>
    </section>

    {{-- ==================== 3. WORKSPACE 2 KOLOM ==================== --}}
    <div class="logs-workspace">

        {{-- KOLOM KIRI: LINIMASA AKTIVITAS SISTEM --}}
        <div class="timeline-panel-card anim-fade-up" style="--delay: 0.14s;">
            <div class="tl-panel-header">
                <h2>Linimasa Aktivitas Sistem (Real-Time)</h2>
                <span class="live-tracking-pill">
                    <span class="pulse-dot"></span> Live Tracking
                </span>
            </div>

            <div class="audit-timeline-list">
                @forelse($logs as $index => $log)
                    <div class="audit-item {{ $index === 0 ? 'selected' : '' }}"
                         data-id="{{ $log['id'] }}"
                         data-judul="{{ $log['judul'] }}"
                         data-tanggal="{{ $log['tanggal'] }}"
                         data-aktor="{{ $log['aktor_user'] }}"
                         data-ip="{{ $log['ip'] }}"
                         data-perangkat="{{ $log['perangkat'] }}"
                         data-before="{{ $log['diff_before'] }}"
                         data-after="{{ $log['diff_after'] }}"
                         data-sha="{{ $log['sha256'] }}"
                         data-kategori="{{ $log['kategori'] }}"
                         data-deskripsi="{{ $log['aktor_nama'] . ' ' . $log['deskripsi'] . ($log['objek'] ? ' ' . $log['objek'] : '') }}">

                        {{-- KOLOM WAKTU --}}
                        <div class="audit-time {{ $index === 0 ? 'teal' : ($log['theme'] === 'red' ? 'red' : '') }}">
                            <strong>{{ $log['waktu'] }}</strong>
                            <span>WIB</span>
                        </div>

                        {{-- GARIS & TITIK TIMELINE --}}
                        <div class="audit-axis">
                            <span class="axis-dot {{ $log['theme'] }}"></span>
                            @if(!$loop->last)
                                <span class="axis-line"></span>
                            @endif
                        </div>

                        {{-- KONTEN AKTIVITAS --}}
                        <div class="audit-content">
                            <p class="audit-headline">
                                <strong>{{ $log['aktor_nama'] }}</strong>
                                {{ $log['deskripsi'] }}
                                @if($log['objek'])
                                    <strong>{{ $log['objek'] }}</strong>
                                @endif
                            </p>

                            <div class="audit-meta-row">
                                <span class="cat-badge {{ $log['theme'] }}">{{ $log['kategori'] }}</span>
                                <span class="audit-subtext">{{ $log['info_singkat'] }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="logs-empty">
                        Tidak ada catatan aktivitas yang sesuai dengan filter pencarian.
                    </div>
                @endforelse
            </div>

            {{-- PAGINATION FOOTER --}}
            @if($logs->total() > 0)
                <div class="logs-footer">
                    <div class="lpag-info">
                        Menampilkan <strong>{{ $logs->count() }}</strong> dari <strong>{{ number_format($kpi['hari_ini'] ?? 342, 0, ',', '.') }}</strong> catatan audit hari ini
                    </div>

                    <div class="lpag-controls">
                        @foreach($logs->getUrlRange(1, max(2, $logs->lastPage())) as $page => $url)
                            <a href="{{ $url }}" class="lpag-btn {{ $page == $logs->currentPage() ? 'active' : '' }}">
                                {{ $page }}
                            </a>
                        @endforeach

                        <a href="{{ $logs->nextPageUrl() ?? '#' }}" class="lpag-btn next">Next</a>
                    </div>
                </div>
            @endif
        </div>

        {{-- KOLOM KANAN: DETAIL LOG INSPECTOR --}}
        <aside class="log-detail-card anim-fade-up" style="--delay: 0.18s;">
            @if($firstLog)
                {{-- BANNER HIJAU DETAIL LOG --}}
                <div class="detail-hero-box">
                    <span class="detail-code" id="detCode">DETAIL LOG #{{ $firstLog['id'] }}</span>
                    <h3 id="detTitle">{{ $firstLog['judul'] }}</h3>
                    <p id="detDate">{{ $firstLog['tanggal'] }}</p>
                </div>

                {{-- METADATA EKSEKUSI --}}
                <div class="detail-section">
                    <h4>Metadata Eksekusi</h4>

                    <div class="meta-kv">
                        <span>Aktor</span>
                        <strong id="detAktor">{{ $firstLog['aktor_user'] }}</strong>
                    </div>

                    <div class="meta-kv">
                        <span>Alamat IP</span>
                        <strong id="detIp">{{ $firstLog['ip'] }}</strong>
                    </div>

                    <div class="meta-kv">
                        <span>Perangkat</span>
                        <strong id="detDevice">{{ $firstLog['perangkat'] }}</strong>
                    </div>
                </div>

                {{-- PERBANDINGAN DATA (DIFF) --}}
                <div class="detail-section">
                    <h4>Perbandingan Data (Diff)</h4>

                    <div class="diff-box before">
                        <span class="diff-label">SEBELUM PERUBAHAN</span>
                        <pre id="detBefore">{{ $firstLog['diff_before'] }}</pre>
                    </div>

                    <div class="diff-box after">
                        <span class="diff-label">SESUDAH PERUBAHAN</span>
                        <pre id="detAfter">{{ $firstLog['diff_after'] }}</pre>
                    </div>

                    <div class="sha-box">
                        <span>Checksum Integritas SHA-256</span>
                        <code id="detSha">{{ $firstLog['sha256'] }}</code>
                    </div>
                </div>

                {{-- TOMBOL SALIN JSON --}}
                <button type="button" class="btn-copy-json" id="copyJsonBtn">
                    Salin JSON Audit Log
                </button>
            @endif
        </aside>

    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const items = document.querySelectorAll('.audit-item');
    const detCode = document.getElementById('detCode');
    const detTitle = document.getElementById('detTitle');
    const detDate = document.getElementById('detDate');
    const detAktor = document.getElementById('detAktor');
    const detIp = document.getElementById('detIp');
    const detDevice = document.getElementById('detDevice');
    const detBefore = document.getElementById('detBefore');
    const detAfter = document.getElementById('detAfter');
    const detSha = document.getElementById('detSha');
    const copyBtn = document.getElementById('copyJsonBtn');

    let activeLogData = items[0] ? { ...items[0].dataset } : {};

    items.forEach(item => {
        item.addEventListener('click', function () {
            items.forEach(i => i.classList.remove('selected'));
            this.classList.add('selected');

            activeLogData = { ...this.dataset };

            if (detCode) detCode.textContent = `DETAIL LOG #${this.dataset.id}`;
            if (detTitle) detTitle.textContent = this.dataset.judul;
            if (detDate) detDate.textContent = this.dataset.tanggal;
            if (detAktor) detAktor.textContent = this.dataset.aktor;
            if (detIp) detIp.textContent = this.dataset.ip;
            if (detDevice) detDevice.textContent = this.dataset.perangkat;
            if (detBefore) detBefore.textContent = this.dataset.before;
            if (detAfter) detAfter.textContent = this.dataset.after;
            if (detSha) detSha.textContent = this.dataset.sha;
        });
    });

    copyBtn?.addEventListener('click', function () {
        const jsonPayload = JSON.stringify({
            log_id: activeLogData.id,
            timestamp: activeLogData.tanggal,
            category: activeLogData.kategori,
            actor: activeLogData.aktor,
            ip_address: activeLogData.ip,
            device: activeLogData.perangkat,
            activity: activeLogData.deskripsi,
            diff: {
                before: activeLogData.before,
                after: activeLogData.after
            },
            checksum_sha256: activeLogData.sha
        }, null, 2);

        navigator.clipboard?.writeText(jsonPayload).then(() => {
            const originalText = copyBtn.textContent;
            copyBtn.textContent = '✓ JSON Berhasil Disalin';
            copyBtn.classList.add('copied');
            setTimeout(() => {
                copyBtn.textContent = originalText;
                copyBtn.classList.remove('copied');
            }, 2000);
        });
    });
});
</script>
@endpush