@extends('layouts.admin-claver')

@section('title', 'Log Aktivitas & Audit Sistem')
@section('page_title', 'Log Aktivitas & Audit Sistem')
@section('page_subtitle', 'Rekam jejak audit seluruh perubahan data, autentikasi login, dan ekspor laporan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/logs/logs_index.css') }}">
    <style>
        .lkpi-card { cursor: pointer; }
        .lkpi-card.active-kpi {
            border-color: #0F766E;
            box-shadow: 0 8px 20px -6px rgba(15, 118, 110, 0.18);
        }
    </style>
@endpush

@section('content')
@php
    use Carbon\Carbon;
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Schema;

    $toWibTime = function ($val) {
        if (empty($val)) {
            return Carbon::now('Asia/Jakarta')->format('H:i');
        }
        if ($val instanceof \DateTimeInterface) {
            return Carbon::instance($val)->timezone('Asia/Jakarta')->format('H:i');
        }
        $str = trim((string) $val);
        if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $str)) {
            return Carbon::createFromFormat(
                strlen($str) === 5 ? 'H:i' : 'H:i:s',
                $str,
                'Asia/Jakarta'
            )->format('H:i');
        }
        try {
            return Carbon::parse($str)->timezone('Asia/Jakarta')->format('H:i');
        } catch (\Throwable $e) {
            return $str;
        }
    };

    $toWibFull = function ($val) {
        if (empty($val)) {
            return Carbon::now('Asia/Jakarta')
                ->locale('id')
                ->translatedFormat('l, j F Y • H:i:s') . ' WIB';
        }
        if ($val instanceof \DateTimeInterface) {
            return Carbon::instance($val)
                ->timezone('Asia/Jakarta')
                ->locale('id')
                ->translatedFormat('l, j F Y • H:i:s') . ' WIB';
        }
        try {
            return Carbon::parse((string) $val)
                ->timezone('Asia/Jakarta')
                ->locale('id')
                ->translatedFormat('l, j F Y • H:i:s') . ' WIB';
        } catch (\Throwable $e) {
            $str = (string) $val;
            return str_contains(strtoupper($str), 'WIB') ? $str : $str . ' WIB';
        }
    };

    $logItems = [];
    if (is_object($logs) && method_exists($logs, 'items')) {
        $logItems = $logs->items();
    } elseif (is_object($logs) && method_exists($logs, 'all')) {
        $logItems = $logs->all();
    } elseif (is_array($logs)) {
        $logItems = $logs;
    }

    $isFailedOrAlert = function ($item): bool {
        $haystack = strtolower(implode(' ', [
            (string) data_get($item, 'kategori', ''),
            (string) data_get($item, 'judul', ''),
            (string) data_get($item, 'deskripsi', ''),
            (string) data_get($item, 'objek', ''),
            (string) data_get($item, 'info_singkat', ''),
            (string) data_get($item, 'theme', ''),
        ]));
        return str_contains($haystack, 'gagal')
            || str_contains($haystack, 'failed')
            || str_contains($haystack, 'keamanan')
            || str_contains($haystack, 'alert')
            || (string) data_get($item, 'theme', '') === 'red';
    };

    $isDataChange = function ($item): bool {
        $haystack = strtolower(implode(' ', [
            (string) data_get($item, 'kategori', ''),
            (string) data_get($item, 'judul', ''),
            (string) data_get($item, 'deskripsi', ''),
        ]));
        return str_contains($haystack, 'data_siswa')
            || str_contains($haystack, 'hak_akses')
            || str_contains($haystack, 'perubahan')
            || str_contains($haystack, 'update')
            || str_contains($haystack, 'create')
            || str_contains($haystack, 'delete')
            || str_contains($haystack, 'ubah')
            || str_contains($haystack, 'tambah')
            || str_contains($haystack, 'hapus');
    };

    $isExportItem = function ($item): bool {
        $haystack = strtolower(implode(' ', [
            (string) data_get($item, 'kategori', ''),
            (string) data_get($item, 'judul', ''),
            (string) data_get($item, 'deskripsi', ''),
        ]));
        return str_contains($haystack, 'ekspor')
            || str_contains($haystack, 'export')
            || str_contains($haystack, 'unduh')
            || str_contains($haystack, 'download')
            || str_contains($haystack, 'pdf');
    };

    $computedHariIni   = (is_object($logs) && method_exists($logs, 'total')) ? $logs->total() : count($logItems);
    $computedPerubahan = collect($logItems)->filter($isDataChange)->count();
    $computedEkspor    = collect($logItems)->filter($isExportItem)->count();
    $computedGagal     = collect($logItems)->filter($isFailedOrAlert)->count();

    $logTable = collect(['log_aktivitas', 'activity_logs', 'audit_logs', 'logs'])
        ->first(fn ($t) => Schema::hasTable($t));

    if ($logTable) {
        $todayStartWib = Carbon::now('Asia/Jakarta')->startOfDay()->timezone('UTC')->toDateTimeString();
        $todayEndWib   = Carbon::now('Asia/Jakarta')->endOfDay()->timezone('UTC')->toDateTimeString();
        $logCols       = Schema::getColumnListing($logTable);

        if (! isset($kpi['gagal_login'])) {
            $qGagal = DB::table($logTable);
            if (in_array('created_at', $logCols, true)) {
                $qGagal->whereBetween('created_at', [$todayStartWib, $todayEndWib]);
            }
            $qGagal->where(function ($q) use ($logCols) {
                if (in_array('kategori', $logCols, true)) {
                    $q->orWhere('kategori', 'like', '%keamanan%')
                      ->orWhere('kategori', 'like', '%gagal%');
                }
                if (in_array('judul', $logCols, true)) {
                    $q->orWhere('judul', 'like', '%gagal%')
                      ->orWhere('judul', 'like', '%alert%');
                }
                if (in_array('deskripsi', $logCols, true)) {
                    $q->orWhere('deskripsi', 'like', '%gagal login%')
                      ->orWhere('deskripsi', 'like', '%gagal melakukan autentikasi%');
                }
            });
            $computedGagal = max($computedGagal, (int) $qGagal->count());
        }
    }

    $kpiHariIni   = $kpi['hari_ini'] ?? $computedHariIni;
    $kpiPerubahan = $kpi['perubahan_data'] ?? $computedPerubahan;
    $kpiEkspor    = $kpi['ekspor_berkas'] ?? $computedEkspor;
    $kpiGagal     = $kpi['gagal_login'] ?? $computedGagal;

    $activeKategori = request('kategori', '');
    $firstLog = $logItems[0] ?? null;
    $nowWib   = Carbon::now('Asia/Jakarta')->locale('id');
@endphp

<div class="logs-page">

    {{-- ==================== 1. KPI SUMMARY CARDS (KLIK UNTUK FILTER) ==================== --}}
    <section class="logs-kpi-grid anim-fade-up" style="--delay: 0.04s;">
        {{-- KARTU 1: AKTIVITAS HARI INI --}}
        <div class="lkpi-card {{ $activeKategori === '' ? 'active-kpi' : '' }}"
             data-filter-kategori=""
             title="Tampilkan semua aktivitas">
            <div class="lkpi-icon teal">
                <i class="fa-regular fa-clock"></i>
            </div>
            <div class="lkpi-info">
                <span>Aktivitas Hari Ini</span>
                <strong>{{ number_format((int) $kpiHariIni, 0, ',', '.') }} Log</strong>
            </div>
        </div>

        {{-- KARTU 2: PERUBAHAN DATA --}}
        <div class="lkpi-card {{ in_array($activeKategori, ['data_siswa', 'hak_akses'], true) ? 'active-kpi' : '' }}"
             data-filter-kategori="data_siswa"
             title="Filter kategori perubahan data">
            <div class="lkpi-icon blue">
                <i class="fa-solid fa-pen"></i>
            </div>
            <div class="lkpi-info">
                <span>Perubahan Data</span>
                <strong class="text-blue">{{ number_format((int) $kpiPerubahan, 0, ',', '.') }} Aksi</strong>
            </div>
        </div>

        {{-- KARTU 3: EKSPOR & UNDUHAN --}}
        <div class="lkpi-card {{ $activeKategori === 'ekspor' ? 'active-kpi' : '' }}"
             data-filter-kategori="ekspor"
             title="Filter kategori ekspor berkas">
            <div class="lkpi-icon amber">
                <i class="fa-solid fa-download"></i>
            </div>
            <div class="lkpi-info">
                <span>Ekspor & Unduhan</span>
                <strong class="text-amber">{{ number_format((int) $kpiEkspor, 0, ',', '.') }} Berkas</strong>
            </div>
        </div>

        {{-- KARTU 4: GAGAL LOGIN / ALERT --}}
        <div class="lkpi-card {{ $activeKategori === 'keamanan' ? 'active-kpi' : '' }}"
             data-filter-kategori="keamanan"
             title="Filter kejadian gagal login & alert keamanan">
            <div class="lkpi-icon red">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div class="lkpi-info">
                <span>Gagal Login / Alert</span>
                <strong class="text-red">{{ number_format((int) $kpiGagal, 0, ',', '.') }} Kejadian</strong>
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
                <select name="kategori" id="logKategoriSelect" onchange="document.getElementById('logFilterForm').submit()">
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
                        Hari Ini ({{ $nowWib->translatedFormat('j M') }})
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
                    <span class="pulse-dot"></span> Live Tracking • <span id="wibLiveClock">{{ $nowWib->format('H:i:s') }}</span> WIB
                </span>
            </div>

            <div class="audit-timeline-list">
                @forelse($logItems as $index => $log)
                    @php
                        $logId        = data_get($log, 'id', $index + 1);
                        $logJudul     = data_get($log, 'judul', 'Aktivitas Sistem');
                        $rawWaktu     = data_get($log, 'waktu_wib') ?? data_get($log, 'waktu') ?? data_get($log, 'created_at');
                        $rawTanggal   = data_get($log, 'tanggal_wib') ?? data_get($log, 'tanggal') ?? data_get($log, 'created_at') ?? $rawWaktu;
                        $logWaktuWib  = $toWibTime($rawWaktu);
                        $logTanggal   = $toWibFull($rawTanggal);
                        $logAktorUser = data_get($log, 'aktor_user', '-');
                        $logIp        = data_get($log, 'ip', '127.0.0.1');
                        $logPerangkat = data_get($log, 'perangkat', 'Browser Web');
                        $logBefore    = data_get($log, 'diff_before', '-');
                        $logAfter     = data_get($log, 'diff_after', '-');
                        $logSha       = data_get($log, 'sha256', '-');
                        $logKategori  = data_get($log, 'kategori', 'Sistem');
                        $logAktorNama = data_get($log, 'aktor_nama', 'Sistem');
                        $logDeskripsi = data_get($log, 'deskripsi', '');
                        $logObjek     = data_get($log, 'objek', '');
                        $logTheme     = data_get($log, 'theme', $isFailedOrAlert($log) ? 'red' : 'teal');
                        $logInfo      = data_get($log, 'info_singkat', '');
                    @endphp
                    <div class="audit-item {{ $index === 0 ? 'selected' : '' }}"
                         data-id="{{ $logId }}"
                         data-judul="{{ $logJudul }}"
                         data-tanggal="{{ $logTanggal }}"
                         data-aktor="{{ $logAktorUser }}"
                         data-ip="{{ $logIp }}"
                         data-perangkat="{{ $logPerangkat }}"
                         data-before="{{ $logBefore }}"
                         data-after="{{ $logAfter }}"
                         data-sha="{{ $logSha }}"
                         data-kategori="{{ $logKategori }}"
                         data-deskripsi="{{ trim($logAktorNama . ' ' . $logDeskripsi . ($logObjek ? ' ' . $logObjek : '')) }}">

                        {{-- KOLOM WAKTU WIB --}}
                        <div class="audit-time {{ $index === 0 ? 'teal' : ($logTheme === 'red' ? 'red' : '') }}">
                            <strong>{{ $logWaktuWib }}</strong>
                            <span>WIB</span>
                        </div>

                        {{-- GARIS & TITIK TIMELINE --}}
                        <div class="audit-axis">
                            <span class="axis-dot {{ $logTheme }}"></span>
                            @if(!$loop->last)
                                <span class="axis-line"></span>
                            @endif
                        </div>

                        {{-- KONTEN AKTIVITAS --}}
                        <div class="audit-content">
                            <p class="audit-headline">
                                <strong>{{ $logAktorNama }}</strong>
                                {{ $logDeskripsi }}
                                @if($logObjek)
                                    <strong>{{ $logObjek }}</strong>
                                @endif
                            </p>

                            <div class="audit-meta-row">
                                <span class="cat-badge {{ $logTheme }}">{{ $logKategori }}</span>
                                <span class="audit-subtext">{{ $logInfo }}</span>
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
            @if(is_object($logs) && method_exists($logs, 'total') && $logs->total() > 0)
                <div class="logs-footer">
                    <div class="lpag-info">
                        Menampilkan <strong>{{ $logs->count() }}</strong> dari <strong>{{ number_format((int) $kpiHariIni, 0, ',', '.') }}</strong> catatan audit hari ini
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

        {{-- KOLOM KANAN / PINGGIR: DETAIL LOG INSPECTOR --}}
        <aside class="log-detail-card anim-fade-up" style="--delay: 0.18s;">
            @php
                $firstRawTgl = $firstLog
                    ? (data_get($firstLog, 'tanggal_wib') ?? data_get($firstLog, 'tanggal') ?? data_get($firstLog, 'created_at') ?? data_get($firstLog, 'waktu'))
                    : null;
            @endphp

            <div class="detail-hero-box">
                <span class="detail-code" id="detCode">DETAIL LOG #{{ $firstLog ? data_get($firstLog, 'id', '-') : '-' }}</span>
                <h3 id="detTitle">{{ $firstLog ? data_get($firstLog, 'judul', 'Belum Ada Log Dipilih') : 'Belum Ada Log Dipilih' }}</h3>
                <p id="detDate">{{ $firstLog ? $toWibFull($firstRawTgl) : $toWibFull(null) }}</p>
            </div>

            <div class="detail-section">
                <h4>Metadata Eksekusi</h4>

                <div class="meta-kv">
                    <span>Aktor</span>
                    <strong id="detAktor">{{ $firstLog ? data_get($firstLog, 'aktor_user', '-') : '-' }}</strong>
                </div>

                <div class="meta-kv">
                    <span>Alamat IP</span>
                    <strong id="detIp">{{ $firstLog ? data_get($firstLog, 'ip', '-') : '-' }}</strong>
                </div>

                <div class="meta-kv">
                    <span>Perangkat</span>
                    <strong id="detDevice">{{ $firstLog ? data_get($firstLog, 'perangkat', '-') : '-' }}</strong>
                </div>
            </div>

            <div class="detail-section">
                <h4>Perbandingan Data (Diff)</h4>

                <div class="diff-box before">
                    <span class="diff-label">SEBELUM PERUBAHAN</span>
                    <pre id="detBefore">{{ $firstLog ? data_get($firstLog, 'diff_before', '-') : '-' }}</pre>
                </div>

                <div class="diff-box after">
                    <span class="diff-label">SESUDAH PERUBAHAN</span>
                    <pre id="detAfter">{{ $firstLog ? data_get($firstLog, 'diff_after', '-') : '-' }}</pre>
                </div>

                <div class="sha-box">
                    <span>Checksum Integritas SHA-256</span>
                    <code id="detSha">{{ $firstLog ? data_get($firstLog, 'sha256', '-') : '-' }}</code>
                </div>
            </div>

            <button type="button" class="btn-copy-json" id="copyJsonBtn">
                Salin JSON Audit Log
            </button>
        </aside>

    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const wibClockEl = document.getElementById('wibLiveClock');
    if (wibClockEl) {
        const updateWibClock = () => {
            const nowWib = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            }).format(new Date()).replace(/\./g, ':');
            wibClockEl.textContent = nowWib;
        };
        updateWibClock();
        setInterval(updateWibClock, 1000);
    }

    const kategoriSelect = document.getElementById('logKategoriSelect');
    const filterForm = document.getElementById('logFilterForm');
    document.querySelectorAll('.lkpi-card[data-filter-kategori]').forEach(card => {
        card.addEventListener('click', function () {
            if (!kategoriSelect || !filterForm) return;
            kategoriSelect.value = this.dataset.filterKategori || '';
            filterForm.submit();
        });
    });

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
            log_id: activeLogData.id || null,
            timestamp: activeLogData.tanggal || null,
            category: activeLogData.kategori || null,
            actor: activeLogData.aktor || null,
            ip_address: activeLogData.ip || null,
            device: activeLogData.perangkat || null,
            activity: activeLogData.deskripsi || null,
            diff: {
                before: activeLogData.before || null,
                after: activeLogData.after || null
            },
            checksum_sha256: activeLogData.sha || null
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