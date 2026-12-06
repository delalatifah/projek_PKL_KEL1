<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard Utama') | Claver</title>

    {{-- FONT --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- FONT AWESOME --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    {{-- CSS CLAVER --}}
    <link rel="stylesheet" href="{{ asset('css/claver/layout/admin-claver.css') }}">

    @stack('styles')
</head>

<body>

@php
    $user    = Auth::user();
    $roleKey = $user->claverRole?->name ?? $user->role;

    $roleInfo = match($roleKey) {
        'admin', 'admin_claver'    => ['panel' => 'Admin Panel',       'label' => 'Super Admin'],
        'kepegawaian'              => ['panel' => 'Kepegawaian Panel', 'label' => 'Staf Kepegawaian'],
        'kesiswaan'                => ['panel' => 'Kesiswaan Panel',   'label' => 'Staf Kesiswaan'],
        'kepsek', 'kepala_sekolah' => ['panel' => 'Kepsek Panel',      'label' => 'Kepala Sekolah'],
        default                    => ['panel' => 'Claver Panel',      'label' => 'Pengguna'],
    };

    $dashboardRoute = match($roleKey) {
        'kepegawaian'              => route('kepegawaian.dashboard'),
        'kesiswaan'                => route('kesiswaan.dashboard'),
        'kepsek', 'kepala_sekolah' => route('kepsek.dashboard'),
        default                    => route('adminclaver.beranda'),
    };

    $inisial = collect(explode(' ', $user->name ?? 'AD'))
        ->take(2)
        ->map(fn($w) => strtoupper(substr($w, 0, 1)))
        ->implode('');

    // Baca logo sekolah dari file pengaturan sistem
    $settingsPath = storage_path('app/sistem_settings.json');
    $sysSettings  = \Illuminate\Support\Facades\File::exists($settingsPath)
        ? (json_decode(\Illuminate\Support\Facades\File::get($settingsPath), true) ?? [])
        : [];
    $logoUrl      = $sysSettings['logo_url'] ?? null;

    // Konfigurasi tautan langsung ke Gmail Compose
    $supportEmail   = 'Lymelll30@gmail.com';
    $supportSubject = rawurlencode('Bantuan Sistem Claver - ' . ($user->name ?? 'Admin'));
    $supportBody    = rawurlencode(
        "Halo Tim Support Claver,\n\n" .
        "Saya membutuhkan bantuan terkait sistem panel Claver:\n" .
        "- Nama Pengguna : " . ($user->name ?? '-') . "\n" .
        "- Email Akun    : " . ($user->email ?? '-') . "\n" .
        "- Role          : " . ($roleInfo['label'] ?? '-') . "\n" .
        "- Halaman       : " . url()->current() . "\n\n" .
        "Detail Kendala:\n"
    );
    $gmailComposeUrl = "https://mail.google.com/mail/?view=cm&fs=1&to={$supportEmail}&su={$supportSubject}&body={$supportBody}";
@endphp

<div class="dashboard-wrapper">

    {{-- OVERLAY MOBILE --}}
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    {{-- ==================== SIDEBAR ==================== --}}
    <aside class="sidebar" id="sidebar">

        {{-- BRAND --}}
        <div class="brand">
            <div class="brand-icon" id="sidebarLogoBox" style="overflow: hidden;">
                @if(!empty($logoUrl))
                    <img src="{{ $logoUrl }}"
                         alt="Logo Sekolah"
                         style="width: 100%; height: 100%; object-fit: cover; border-radius: inherit;">
                @else
                    <i class="fa-solid fa-xmark"></i>
                @endif
            </div>

            <div class="brand-text">
                <h2>Claver</h2>
                <span>{{ $roleInfo['panel'] }}</span>
            </div>
        </div>

        {{-- PROFILE CARD --}}
        <div class="sidebar-profile">
            <div class="profile-avatar">
                {{ $inisial ?: 'AD' }}
            </div>
            <div class="profile-info">
                <h4>{{ $user->name ?? 'Administrator' }}</h4>
                <span>{{ $roleInfo['label'] }}</span>
            </div>
        </div>

        {{-- NAVIGATION --}}
        <nav class="sidebar-menu">

            {{-- DASHBOARD --}}
            <a href="{{ $dashboardRoute }}"
               class="menu-item {{ request()->routeIs('adminclaver.beranda', 'kepegawaian.dashboard', 'kesiswaan.dashboard', 'kepsek.dashboard') ? 'active' : '' }}">
                <i class="fa-solid fa-house"></i>
                <span>Dashboard</span>
            </a>

            {{-- DATA MASTER --}}
            <p class="menu-label">DATA MASTER</p>

            @if(in_array($roleKey, ['admin', 'admin_claver', 'kesiswaan', 'kepsek', 'kepala_sekolah']))
                <a href="{{ route('adminclaver.siswa.index') }}"
                   class="menu-item {{ request()->routeIs('adminclaver.siswa.*') ? 'active' : '' }}">
                    <i class="fa-regular fa-user"></i>
                    <span>Data Siswa</span>
                </a>
            @endif

            @if(in_array($roleKey, ['admin', 'admin_claver', 'kepegawaian', 'kepsek', 'kepala_sekolah']))
                <a href="{{ route('adminclaver.gtk.index') }}"
                   class="menu-item {{ request()->routeIs('adminclaver.gtk.*') ? 'active' : '' }}">
                    <i class="fa-regular fa-user"></i>
                    <span>Data Guru</span>
                </a>
            @endif

            @if(in_array($roleKey, ['admin', 'admin_claver', 'kesiswaan', 'kepsek', 'kepala_sekolah']))
                <a href="{{ route('adminclaver.kelas.index') }}"
                   class="menu-item {{ request()->routeIs('adminclaver.kelas.*') ? 'active' : '' }}">
                    <i class="fa-regular fa-rectangle-list"></i>
                    <span>Data Kelas</span>
                </a>

                <a href="{{ route('adminclaver.tahun_ajaran.index') }}"
                   class="menu-item {{ request()->routeIs('adminclaver.tahun_ajaran.*') ? 'active' : '' }}">
                    <i class="fa-regular fa-calendar"></i>
                    <span>Tahun Ajaran</span>
                </a>
            @endif

            {{-- ADMINISTRASI (Hanya Super Admin) --}}
            @if(in_array($roleKey, ['admin', 'admin_claver']))
                <p class="menu-label">ADMINISTRASI</p>

                <a href="{{ url('/web-claver/admin/users') }}"
                   class="menu-item {{ request()->is('web-claver/admin/users*') ? 'active' : '' }}">
                    <i class="fa-regular fa-user"></i>
                    <span>Manajemen User</span>
                </a>

                <a href="{{ url('/web-claver/admin/hak-akses') }}"
                   class="menu-item {{ request()->is('web-claver/admin/hak-akses*') ? 'active' : '' }}">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>Role & Hak Akses</span>
                </a>

                <a href="{{ url('/web-claver/admin/logs') }}"
                   class="menu-item {{ request()->is('web-claver/admin/logs*') ? 'active' : '' }}">
                    <i class="fa-regular fa-clock"></i>
                    <span>Log Aktivitas</span>
                </a>

                <a href="{{ url('/web-claver/admin/pengaturan') }}"
                   class="menu-item {{ request()->is('web-claver/admin/pengaturan*') ? 'active' : '' }}">
                    <i class="fa-solid fa-gear"></i>
                    <span>Pengaturan</span>
                </a>
            @endif

        </nav>

        {{-- SIDEBAR BOTTOM --}}
        <div class="sidebar-bottom">

            {{-- BUTUH BANTUAN (LANGSUNG BUKA GMAIL KE Lymelll30@gmail.com) --}}
            <a href="{{ $gmailComposeUrl }}"
               target="_blank"
               rel="noopener noreferrer"
               class="sidebar-help"
               title="Kirim email bantuan ke Lymelll30@gmail.com">
                <i class="fa-regular fa-circle-question"></i>
                <span>Butuh Bantuan</span>
            </a>

            {{-- KELUAR AKUN --}}
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="logout">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span>Logout</span>
                </button>
            </form>

        </div>

    </aside>


    {{-- ==================== MAIN CONTENT ==================== --}}
    <main class="main-content">

        {{-- TOPBAR --}}
        <header class="topbar">

            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka Menu">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <div>
                    <h2>@yield('page_title', 'Dashboard Utama')</h2>
                    <p class="topbar-subtitle">@yield('page_subtitle', 'Ringkasan data akademik dan operasional sekolah')</p>
                </div>
            </div>

            <div class="topbar-right">

                {{-- DATE AND CLOCK --}}
                <div class="date-clock">
                    <div class="clock-icon">
                        <i class="fa-regular fa-clock"></i>
                    </div>
                    <div>
                        <h3 id="current-time">00:00 WIB</h3>
                        <p id="current-date">Memuat...</p>
                    </div>
                </div>

                {{-- NOTIFICATION BELL --}}
                <button type="button" class="notif-btn" title="Notifikasi">
                    <i class="fa-regular fa-bell"></i>
                </button>

            </div>

        </header>

        {{-- NOTIFIKASI SESSION --}}
        @if(session('success'))
            <div class="alert-box success">
                <i class="fa-solid fa-circle-check"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="alert-box error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- PAGE CONTENT --}}
        <section class="page-content">
            @yield('content')
        </section>

        {{-- FOOTER --}}
        <footer class="dashboard-footer">
            <p>© {{ date('Y') }} Claver Student Data System.</p>
        </footer>

    </main>

</div>


{{-- DIGITAL CLOCK & MOBILE DRAWER SCRIPT --}}
<script>
    function updateClock() {
        const now = new Date();
        const date = now.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'short',
            year: 'numeric'
        });
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');

        document.getElementById('current-time').textContent = `${hours}:${minutes} WIB`;
        document.getElementById('current-date').textContent = date;
    }
    updateClock();
    setInterval(updateClock, 1000);

    // Toggle Sidebar pada Mobile / Tablet
    const menuBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    menuBtn?.addEventListener('click', () => {
        sidebar?.classList.toggle('open');
        overlay?.classList.toggle('active');
    });

    overlay?.addEventListener('click', () => {
        sidebar?.classList.remove('open');
        overlay?.classList.remove('active');
    });
</script>

@stack('scripts')

</body>
</html>