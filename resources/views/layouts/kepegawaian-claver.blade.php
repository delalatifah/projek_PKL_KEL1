<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Kepegawaian') — Claver Modul Kepegawaian</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/claver/layout/kepegawaian-claver.css') }}">

    @stack('styles')
</head>
<body>
<div class="admin-wrapper">

    {{-- ==================== SIDEBAR KEPEGAWAIAN ==================== --}}
    <aside class="sidebar" id="adminSidebar">
        <div class="sidebar-top">
            <div class="brand-box">
                <div class="brand-logo">
                    <i class="fa-solid fa-xmark"></i>
                </div>
                <div class="brand-text">
                    <span class="brand-name">Claver</span>
                    <span class="brand-sub">Modul Kepegawaian</span>
                </div>
            </div>

            <div class="user-profile-card">
                <div class="user-avatar">KP</div>
                <div class="user-meta">
                    <div class="user-name">{{ Auth::user()->name ?? 'Staff Kepegawaian' }}</div>
                    <div class="user-role">Admin SDM &amp; PTK</div>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="{{ route('kepegawaian.dashboard') }}"
                   class="nav-item {{ request()->routeIs('kepegawaian.dashboard') ? 'active' : '' }}">
                    <i class="fa-solid fa-table-cells-large"></i>
                    <span>Dashboard Kepegawaian</span>
                </a>

                <div class="nav-group-label">DATA MASTER PTK</div>

                <a href="{{ route('kepegawaian.guru.index') }}"
                   class="nav-item {{ request()->routeIs('kepegawaian.guru.*') ? 'active' : '' }}">
                    <i class="fa-regular fa-user"></i>
                    <span>Data Guru</span>
                </a>

                <a href="{{ route('kepegawaian.tendik.index') }}"
                   class="nav-item {{ request()->routeIs('kepegawaian.tendik.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-users"></i>
                    <span>Tenaga Kependidikan</span>
                </a>

<div class="nav-group-label">PENUGASAN &amp; RIWAYAT</div>

                <a href="{{ route('kepegawaian.periode.index') }}"
                   class="nav-item {{ request()->routeIs('kepegawaian.periode.*') ? 'active' : '' }}">
                    <i class="fa-regular fa-calendar"></i>
                    <span>Periode Tugas</span>
                </a>

                <a href="{{ route('kepegawaian.mutasi.index') }}"
                   class="nav-item {{ request()->routeIs('kepegawaian.mutasi.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-right-left"></i>
                    <span>Mutasi / Penugasan</span>
                </a>

 <a href="{{ route('kepegawaian.riwayat.index') }}"
                   class="nav-item {{ request()->routeIs('kepegawaian.riwayat.*') ? 'active' : '' }}">
                    <i class="fa-regular fa-clock"></i>
                    <span>Riwayat Kepegawaian</span>
                </a>

<div class="nav-group-label">LAPORAN &amp; DATA EXCEL</div>

                <a href="{{ route('kepegawaian.laporan.index') }}"
                   class="nav-item {{ request()->routeIs('kepegawaian.laporan.*') ? 'active' : '' }}">
                    <i class="fa-regular fa-file-lines"></i>
                    <span>Laporan Kepegawaian</span>
                </a>
<a href="{{ route('kepegawaian.excel.index') }}"
                   class="nav-item {{ request()->routeIs('kepegawaian.excel.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-table"></i>
                    <span>Import / Export Excel</span>
                </a>
            </nav>
        </div>

        <div class="sidebar-bottom">
            <a href="#" class="btn-help">
                <i class="fa-regular fa-circle-question"></i>
                <span>Butuh Bantuan</span>
            </a>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn-logout">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span>Keluar Akun</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    {{-- ==================== KONTEN UTAMA ==================== --}}
    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka Menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div>
                    <h1 class="page-title">@yield('page_title', 'Dashboard Kepegawaian & SDM')</h1>
                    <p class="page-subtitle">@yield('page_subtitle', 'Ringkasan PTK aktif, komposisi status kepegawaian, dan pengingat jatuh tempo administrasi')</p>
                </div>
            </div>

            <div class="topbar-right">
                @hasSection('topbar_extra')
                    @yield('topbar_extra')
                @endif

                <div class="datetime-pill">
                    <div class="clock-icon">
                        <i class="fa-regular fa-clock"></i>
                    </div>
                    <div class="datetime-text">
                        <span class="live-time" id="liveClock">{{ now()->format('H:i') }} WIB</span>
                        <span class="live-date" id="liveDate">{{ now()->translatedFormat('l, j M Y') }}</span>
                    </div>
                </div>

                <button type="button" class="notif-btn" aria-label="Notifikasi">
                    <i class="fa-regular fa-bell"></i>
                </button>
            </div>
        </header>

        <main class="content-body">
            @yield('content')
        </main>
    </div>

</div>

<script>
    function updateWibClock() {
        const now = new Date();
        const timeStr = new Intl.DateTimeFormat('id-ID', {
            hour: '2-digit', minute: '2-digit', hour12: false, timeZone: 'Asia/Jakarta'
        }).format(now).replace('.', ':');

        const dateStr = new Intl.DateTimeFormat('id-ID', {
            weekday: 'long', day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Asia/Jakarta'
        }).format(now);

        const clockEl = document.getElementById('liveClock');
        const dateEl = document.getElementById('liveDate');
        if (clockEl) clockEl.textContent = `${timeStr} WIB`;
        if (dateEl) dateEl.textContent = dateStr;
    }
    updateWibClock();
    setInterval(updateWibClock, 15000);

    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const menuBtn = document.getElementById('mobileMenuBtn');

    menuBtn?.addEventListener('click', () => {
        sidebar.classList.add('open');
        overlay.classList.add('active');
    });

    overlay?.addEventListener('click', () => {
        sidebar.classList.remove('open');
        overlay.classList.remove('active');
    });
</script>
@stack('scripts')
</body>
</html>