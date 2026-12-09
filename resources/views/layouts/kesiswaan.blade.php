<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Kesiswaan') — Claver</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/claver/layout/kesiswaan_layout.css') }}">
    @stack('styles')
</head>
<body>
@php
    $user          = auth()->user();
    $taAktifGlobal = \App\Models\TahunAjaran::where('is_aktif', true)->first();

    $settingsPath  = storage_path('app/sistem_settings.json');
    $sysSettings   = \Illuminate\Support\Facades\File::exists($settingsPath)
        ? (json_decode(\Illuminate\Support\Facades\File::get($settingsPath), true) ?? [])
        : [];
    $logoSekolah   = !empty($sysSettings['logo']) ? asset($sysSettings['logo']) : null;

    $helpSubject   = rawurlencode('Bantuan Teknis Modul Kesiswaan - Sistem Claver');
    $helpBody      = rawurlencode(
        "Halo Tim Support Claver,\n\n" .
        "Saya membutuhkan bantuan pada Modul Kesiswaan:\n" .
        "- Nama Akun : " . ($user->name ?? 'Staff Kesiswaan') . "\n" .
        "- Email     : " . ($user->email ?? '-') . "\n" .
        "- Halaman   : " . url()->current() . "\n\n" .
        "Kendala / Pertanyaan:\n"
    );
    $gmailHelpUrl  = "https://mail.google.com/mail/?view=cm&fs=1&to=Lymelll30@gmail.com&su={$helpSubject}&body={$helpBody}";
@endphp

<div class="ks-shell">
    {{-- BACKDROP MOBILE SIDEBAR --}}
    <div class="ks-sidebar-backdrop" id="ksSidebarBackdrop"></div>

    {{-- ==================== SIDEBAR KESISWAAN ==================== --}}
    <aside class="ks-sidebar" id="ksSidebar">
        <div class="ks-brand">
            <div class="ks-brand-logo">
                @if($logoSekolah)
                    <img src="{{ $logoSekolah }}" alt="Logo Sekolah">
                @else
                    <i class="fa-solid fa-graduation-cap"></i>
                @endif
            </div>
            <div class="ks-brand-text">
                <strong>Claver</strong>
                <span>Modul Kesiswaan SD</span>
            </div>
        </div>

        {{-- KARTU PROFIL STAFF KESISWAAN --}}
        <div class="ks-user-card">
            <div class="ks-avatar">KS</div>
            <div class="ks-user-info">
                <strong>{{ $user->name ?? 'Staff Kesiswaan' }}</strong>
                <span>Admin Peserta Didik</span>
            </div>
        </div>

        {{-- MENU NAVIGASI --}}
        <nav class="ks-nav">
            <a href="{{ route('kesiswaan.dashboard') }}"
               class="ks-nav-item {{ request()->routeIs('kesiswaan.dashboard') ? 'active' : '' }}">
                <i class="fa-solid fa-table-cells-large"></i>
                <span>Dashboard Kesiswaan</span>
            </a>

            <div class="ks-nav-group">DATA MASTER & ROMBEL</div>

            <a href="{{ route('kesiswaan.siswa.index') }}"
               class="ks-nav-item {{ request()->routeIs('kesiswaan.siswa.*') ? 'active' : '' }}">
                <i class="fa-regular fa-user"></i>
                <span>Data Siswa (F-PD)</span>
            </a>

            <a href="{{ route('kesiswaan.kelas.index') }}"
               class="ks-nav-item {{ request()->routeIs('kesiswaan.kelas.*') ? 'active' : '' }}">
                <i class="fa-regular fa-rectangle-list"></i>
                <span>Data Kelas</span>
            </a>

            <a href="{{ route('kesiswaan.tahun_ajaran.index') }}"
               class="ks-nav-item {{ request()->routeIs('kesiswaan.tahun_ajaran.*') ? 'active' : '' }}">
                <i class="fa-regular fa-calendar"></i>
                <span>Tahun Ajaran</span>
            </a>

            <div class="ks-nav-group">PERGERAKAN & RIWAYAT</div>

            <a href="{{ route('kesiswaan.kenaikan_kelas.index') }}"
               class="ks-nav-item {{ request()->routeIs('kesiswaan.kenaikan_kelas.*') ? 'active' : '' }}">
                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                <span>Kenaikan Kelas</span>
            </a>

            <a href="{{ route('kesiswaan.mutasi.index') }}"
               class="ks-nav-item {{ request()->routeIs('kesiswaan.mutasi.*') ? 'active' : '' }}">
                <i class="fa-solid fa-right-left"></i>
                <span>Mutasi Siswa</span>
            </a>

            <a href="{{ route('kesiswaan.kelulusan.index') }}"
               class="ks-nav-item {{ request()->routeIs('kesiswaan.kelulusan.*') ? 'active' : '' }}">
                <i class="fa-solid fa-graduation-cap"></i>
                <span>Kelulusan & Alumni</span>
            </a>

            <a href="{{ route('kesiswaan.riwayat.index') }}"
               class="ks-nav-item {{ request()->routeIs('kesiswaan.riwayat.*') ? 'active' : '' }}">
                <i class="fa-regular fa-clock"></i>
                <span>Riwayat Siswa</span>
            </a>

            <div class="ks-nav-group">LAPORAN & DATA EXCEL</div>

            <a href="{{ route('kesiswaan.laporan.index') }}"
               class="ks-nav-item {{ request()->routeIs('kesiswaan.laporan.*') ? 'active' : '' }}">
                <i class="fa-regular fa-file-lines"></i>
                <span>Laporan Kesiswaan</span>
            </a>

            <a href="{{ route('kesiswaan.excel.index') }}"
               class="ks-nav-item {{ request()->routeIs('kesiswaan.excel.*') ? 'active' : '' }}">
                <i class="fa-solid fa-table"></i>
                <span>Import / Export Excel</span>
            </a>
        </nav>

        {{-- FOOTER SIDEBAR --}}
        <div class="ks-sidebar-footer">
            <button type="button" id="ksOpenHelpModal" class="ks-btn-help">
                <i class="fa-regular fa-circle-question"></i>
                <span>Butuh Bantuan</span>
            </button>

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
                <button type="button" class="ks-mobile-toggle" id="ksMobileToggle" aria-label="Buka Menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="ks-topbar-title">
                    <h1>@yield('page_title', 'Dashboard Kesiswaan & Peserta Didik SD')</h1>
                    <p>@yield('page_subtitle', 'Ringkasan statistik siswa aktif (F-PD), sebaran rombel Kelas 1–6, mutasi siswa, dan kelulusan.')</p>
                </div>
            </div>

            <div class="ks-topbar-right">
                <div class="ks-ta-pill">
                    <span class="dot"></span>
                    <span>Tahun Ajaran: {{ $taAktifGlobal ? "{$taAktifGlobal->tahun} {$taAktifGlobal->semester}" : '2026/2027 Ganjil' }}</span>
                </div>

                <div class="ks-clock-pill">
                    <i class="fa-regular fa-clock"></i>
                    <div>
                        <strong id="ksLiveClock">--:-- WIB</strong>
                        <span id="ksLiveDate">-</span>
                    </div>
                </div>

                <button type="button" class="ks-notif-btn" title="Notifikasi Kesiswaan">
                    <i class="fa-regular fa-bell"></i>
                    <span class="notif-dot"></span>
                </button>
            </div>
        </header>

        <main class="ks-content">
            @yield('content')
        </main>
    </div>
</div>

{{-- MODAL KIRIM BANTUAN LANGSUNG KE Lymelll30@gmail.com --}}
<div id="ksHelpModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fff; width:100%; max-width:500px; border-radius:16px; padding:22px; box-shadow:0 20px 50px rgba(15,23,42,0.22);">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px;">
            <div>
                <h3 style="margin:0; font-size:17px; font-weight:700; color:#0F172A;">Kirim Bantuan Kesiswaan</h3>
                <p style="margin:4px 0 0; font-size:12.5px; color:#64748B;">Langsung dikirim ke <strong>Lymelll30@gmail.com</strong></p>
            </div>
            <button type="button" id="ksCloseHelpModal" style="background:none; border:none; font-size:20px; color:#64748B; cursor:pointer;">&times;</button>
        </div>

        <form method="POST" action="{{ route('kesiswaan.bantuan.kirim') }}">
            @csrf
            <input type="hidden" name="halaman_url" value="{{ url()->current() }}">

            <div style="margin-bottom:12px;">
                <label style="display:block; font-size:12.5px; font-weight:600; color:#334155; margin-bottom:5px;">Subjek Kendala</label>
                <input type="text" name="subjek" required
                       value="Bantuan Teknis Modul Kesiswaan - Sistem Claver"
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
                    Buka di Gmail Web ›
                </a>

                <div style="display:flex; gap:8px;">
                    <button type="button" id="ksCancelHelpModal"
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Jam Real-Time WIB
    function updateClockWIB() {
        const now = new Date();
        const jam = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false }).replace('.', ':');
        const tgl = now.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' });
        const elClock = document.getElementById('ksLiveClock');
        const elDate  = document.getElementById('ksLiveDate');
        if (elClock) elClock.textContent = jam + ' WIB';
        if (elDate)  elDate.textContent  = tgl;
    }
    updateClockWIB();
    setInterval(updateClockWIB, 15000);

    // Drawer Sidebar Mobile / Tablet
    const sidebar   = document.getElementById('ksSidebar');
    const backdrop  = document.getElementById('ksSidebarBackdrop');
    const toggleBtn = document.getElementById('ksMobileToggle');

    toggleBtn?.addEventListener('click', () => {
        sidebar?.classList.toggle('open');
        backdrop?.classList.toggle('show');
    });

    backdrop?.addEventListener('click', () => {
        sidebar?.classList.remove('open');
        backdrop?.classList.remove('show');
    });

    // Modal Bantuan
    const helpModal = document.getElementById('ksHelpModal');
    const openHelp  = document.getElementById('ksOpenHelpModal');
    const closeHelp = document.getElementById('ksCloseHelpModal');
    const cancelHelp = document.getElementById('ksCancelHelpModal');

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