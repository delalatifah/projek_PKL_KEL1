<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Kepala Sekolah — Claver')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/claver/layout/kesiswaan_layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/claver/layout/kepsek_layout.css') }}">
    @stack('styles')
</head>
<body>
@php
    $user = auth()->user();

    $settingsPath = storage_path('app/sistem_settings.json');
    $sysSettings  = \Illuminate\Support\Facades\File::exists($settingsPath)
        ? (json_decode(\Illuminate\Support\Facades\File::get($settingsPath), true) ?? [])
        : [];
    $logoSekolah  = !empty($sysSettings['logo']) ? asset($sysSettings['logo']) : null;

    $helpSubject  = rawurlencode('Bantuan Teknis Portal Kepala Sekolah - Sistem Claver');
    $helpBody     = rawurlencode(
        "Halo Tim Support Claver,\n\n" .
        "Saya membutuhkan bantuan pada Portal Kepala Sekolah:\n" .
        "- Nama Akun : " . ($user->name ?? 'Kepala Sekolah') . "\n" .
        "- Email     : " . ($user->email ?? '-') . "\n" .
        "- Halaman   : " . url()->current() . "\n\n" .
        "Kendala / Pertanyaan:\n"
    );
    $gmailHelpUrl = "https://mail.google.com/mail/?view=cm&fs=1&to=Lymelll30@gmail.com&su={$helpSubject}&body={$helpBody}";

    $urlDashboard  = \Illuminate\Support\Facades\Route::has('kepsek.dashboard') ? route('kepsek.dashboard') : '#';
    $urlRekapPtk   = \Illuminate\Support\Facades\Route::has('kepsek.rekap_ptk')
        ? route('kepsek.rekap_ptk')
        : (\Illuminate\Support\Facades\Route::has('kepegawaian.guru.index') ? route('kepegawaian.guru.index') : '#');
    $urlLaporan    = \Illuminate\Support\Facades\Route::has('kepsek.laporan')
        ? route('kepsek.laporan')
        : (\Illuminate\Support\Facades\Route::has('kepegawaian.laporan.index') ? route('kepegawaian.laporan.index') : '#');
    $urlMonitoring = \Illuminate\Support\Facades\Route::has('kepsek.monitoring')
        ? route('kepsek.monitoring')
        : (\Illuminate\Support\Facades\Route::has('kesiswaan.dashboard') ? route('kesiswaan.dashboard') : '#');
@endphp

<div class="ks-shell">
    {{-- BACKDROP MOBILE SIDEBAR --}}
    <div class="ks-sidebar-backdrop" id="kpSidebarBackdrop"></div>

    {{-- ==================== SIDEBAR KEPALA SEKOLAH ==================== --}}
    <aside class="ks-sidebar kp-sidebar" id="kpSidebar">
        <div class="ks-brand">
            <div class="ks-brand-logo kp-brand-logo">
                @if($logoSekolah)
                    <img src="{{ $logoSekolah }}" alt="Logo Sekolah">
                @else
                    <i class="fa-solid fa-graduation-cap"></i>
                @endif
            </div>
            <div class="ks-brand-text">
                <strong>Claver</strong>
                <span>Portal Kepala Sekolah</span>
            </div>
        </div>

        {{-- KARTU PROFIL KEPALA SEKOLAH --}}
        <div class="ks-user-card kp-user-card">
            <div class="ks-avatar kp-avatar">KP</div>
            <div class="ks-user-info">
                <strong>{{ $user->name ?? 'Kepala Sekolah' }}</strong>
                <span>Pimpinan Satuan Pendidikan</span>
            </div>
        </div>

        {{-- MENU NAVIGASI --}}
        <nav class="ks-nav">
            <a href="{{ $urlDashboard }}"
               class="ks-nav-item kp-nav-item {{ request()->routeIs('kepsek.dashboard') ? 'active' : '' }}">
                <i class="fa-solid fa-table-cells-large"></i>
                <span>Dashboard Kepala Sekolah</span>
            </a>

            <div class="ks-nav-group">KEPEGAWAIAN &amp; SDM</div>

            <a href="{{ $urlRekapPtk }}"
               class="ks-nav-item kp-nav-item {{ request()->routeIs('kepsek.rekap_ptk') || request()->routeIs('kepegawaian.guru.*') ? 'active' : '' }}">
                <i class="fa-solid fa-users"></i>
                <span>Rekap Data Guru &amp; Pegawai</span>
            </a>

            <a href="{{ $urlLaporan }}"
               class="ks-nav-item kp-nav-item {{ request()->routeIs('kepsek.laporan*') || request()->routeIs('kepegawaian.laporan.*') ? 'active' : '' }}">
                <i class="fa-regular fa-file-lines"></i>
                <span>Laporan Kepegawaian</span>
            </a>

            <div class="ks-nav-group">PENGAWASAN SEKOLAH</div>

            <a href="{{ $urlMonitoring }}"
               class="ks-nav-item kp-nav-item {{ request()->routeIs('kepsek.monitoring*') ? 'active' : '' }}">
                <i class="fa-solid fa-display"></i>
                <span>Monitoring Sekolah</span>
            </a>
        </nav>

        {{-- FOOTER SIDEBAR --}}
        <div class="ks-sidebar-footer">
            @if(\Illuminate\Support\Facades\Route::has('kesiswaan.bantuan.kirim'))
                <button type="button" id="kpOpenHelpModal" class="ks-btn-help">
                    <i class="fa-regular fa-circle-question"></i>
                    <span>Butuh Bantuan</span>
                </button>
            @else
                <a href="{{ $gmailHelpUrl }}" target="_blank" rel="noopener" class="ks-btn-help">
                    <i class="fa-regular fa-circle-question"></i>
                    <span>Butuh Bantuan</span>
                </a>
            @endif

            <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                @csrf
                <button type="submit" class="ks-btn-logout">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span>Keluar Akun</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- ==================== AREA KONTEN UTAMA ==================== --}}
    <div class="ks-main">
        <header class="ks-topbar">
            <div class="ks-topbar-left">
                <button type="button" class="ks-mobile-toggle" id="kpMobileToggle" aria-label="Buka Menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="ks-topbar-title">
                    <h1>@yield('page_title', 'Dashboard Kepala Sekolah')</h1>
                    <p>@yield('page_subtitle', 'Ringkasan eksekutif kepegawaian dan pemantauan satuan pendidikan di Claver')</p>
                </div>
            </div>

            <div class="ks-topbar-right">
                <div class="ks-clock-pill">
                    <div>
                        <strong id="kpLiveClock">--:-- WIB</strong>
                        <span id="kpLiveDate">-</span>
                    </div>
                </div>

                <button type="button" class="ks-notif-btn" title="Notifikasi Sekolah">
                    <i class="fa-regular fa-bell"></i>
                    <span class="notif-dot"></span>
                </button>
            </div>
        </header>

        @if(session('success'))
            <div style="margin: 14px 24px 0; background:#F0FDFA; border:1px solid #99F6E4; color:#0F766E; padding:12px 16px; border-radius:12px; font-size:13px; font-weight:600; display:flex; align-items:center; gap:10px;">
                <i class="fa-solid fa-circle-check"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div style="margin: 14px 24px 0; background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:12px 16px; border-radius:12px; font-size:13px; font-weight:600; display:flex; align-items:center; gap:10px;">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <main class="ks-content">
            @yield('content')
        </main>
    </div>
</div>

@if(\Illuminate\Support\Facades\Route::has('kesiswaan.bantuan.kirim'))
{{-- MODAL KIRIM BANTUAN LANGSUNG KE Lymelll30@gmail.com --}}
<div id="kpHelpModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fff; width:100%; max-width:500px; border-radius:16px; padding:22px; box-shadow:0 20px 50px rgba(15,23,42,0.22);">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px;">
            <div>
                <h3 style="margin:0; font-size:17px; font-weight:700; color:#0F172A;">Kirim Bantuan Kepala Sekolah</h3>
                <p style="margin:4px 0 0; font-size:12.5px; color:#64748B;">Langsung dikirim ke <strong>Lymelll30@gmail.com</strong></p>
            </div>
            <button type="button" id="kpCloseHelpModal" style="background:none; border:none; font-size:20px; color:#64748B; cursor:pointer;">&times;</button>
        </div>

        <form method="POST" action="{{ route('kesiswaan.bantuan.kirim') }}">
            @csrf
            <input type="hidden" name="halaman_url" value="{{ url()->current() }}">

            <div style="margin-bottom:12px;">
                <label style="display:block; font-size:12.5px; font-weight:600; color:#334155; margin-bottom:5px;">Subjek Kendala</label>
                <input type="text" name="subjek" required
                       value="Bantuan Teknis Portal Kepala Sekolah - Sistem Claver"
                       style="width:100%; padding:9px 12px; border:1px solid #CBD5E1; border-radius:10px; font-size:13.5px; box-sizing:border-box;">
            </div>

            <div style="margin-bottom:14px;">
                <label style="display:block; font-size:12.5px; font-weight:600; color:#334155; margin-bottom:5px;">Pesan / Detail Kendala</label>
                <textarea name="pesan" rows="5" required
                          placeholder="Tuliskan kendala atau pertanyaanmu di sini..."
                          style="width:100%; padding:10px 12px; border:1px solid #CBD5E1; border-radius:10px; font-size:13.5px; resize:vertical; box-sizing:border-box;"></textarea>
            </div>

            <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                <a href="{{ $gmailHelpUrl }}" target="_blank" rel="noopener"
                   style="font-size:12.5px; color:#0F766E; font-weight:600; text-decoration:none;">
                    Buka di Gmail Web &rsaquo;
                </a>

                <div style="display:flex; gap:8px;">
                    <button type="button" id="kpCancelHelpModal"
                            style="padding:9px 14px; border-radius:10px; border:1px solid #CBD5E1; background:#fff; color:#334155; font-size:13px; font-weight:600; cursor:pointer;">
                        Batal
                    </button>
                    <button type="submit"
                            style="padding:9px 16px; border-radius:10px; border:none; background:#0F766E; color:#fff; font-size:13px; font-weight:600; cursor:pointer;">
                        <i class="fa-regular fa-paper-plane"></i> Kirim Sekarang
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    function updateClockWIB() {
        const now = new Date();
        const jam = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false }).replace('.', ':');
        const tgl = now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' });
        const elClock = document.getElementById('kpLiveClock');
        const elDate  = document.getElementById('kpLiveDate');
        if (elClock) elClock.textContent = jam + ' WIB';
        if (elDate)  elDate.textContent  = tgl;
    }
    updateClockWIB();
    setInterval(updateClockWIB, 15000);

    const sidebar   = document.getElementById('kpSidebar');
    const backdrop  = document.getElementById('kpSidebarBackdrop');
    const toggleBtn = document.getElementById('kpMobileToggle');

    toggleBtn?.addEventListener('click', () => {
        sidebar?.classList.toggle('open');
        backdrop?.classList.toggle('show');
    });

    backdrop?.addEventListener('click', () => {
        sidebar?.classList.remove('open');
        backdrop?.classList.remove('show');
    });

    const helpModal  = document.getElementById('kpHelpModal');
    const openHelp   = document.getElementById('kpOpenHelpModal');
    const closeHelp  = document.getElementById('kpCloseHelpModal');
    const cancelHelp = document.getElementById('kpCancelHelpModal');

    openHelp?.addEventListener('click', () => {
        if (helpModal) helpModal.style.display = 'flex';
    });
    closeHelp?.addEventListener('click', () => {
        if (helpModal) helpModal.style.display = 'none';
    });
    cancelHelp?.addEventListener('click', () => {
        if (helpModal) helpModal.style.display = 'none';
    });
    helpModal?.addEventListener('click', (e) => {
        if (e.target === helpModal) helpModal.style.display = 'none';
    });
});
</script>
@stack('scripts')
</body>
</html>