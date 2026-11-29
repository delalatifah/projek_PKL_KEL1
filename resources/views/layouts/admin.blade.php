<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel') | SDN 8 Panjalu</title>

    <!-- FONTS & ICONS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- CSS UTAMA (Sidebar & Dashboard) -->
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}">

    @stack('styles')
</head>

<body>
    <div class="dashboard-wrapper">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <div class="brand">
                <div class="brand-icon">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <h2>SDN 8 Panjalu</h2>
                    <span>Web Profile Admin</span>
                </div>
            </div>

            <div class="sidebar-profile">
                <div class="profile-avatar">
                    {{ substr(Auth::user()->name ?? 'A', 0, 1) }}
                </div>
                <div class="profile-info">
                    <h4>{{ Auth::user()->name ?? 'Administrator' }}</h4>
                    <span>Admin Profile</span>
                </div>
            </div>

            <p class="menu-label">MENU UTAMA</p>

            <nav class="sidebar-menu">

                <a href="{{ url('/web-profile/dashboard') }}"
                   class="menu-item {{ request()->is('web-profile/dashboard') ? 'active' : '' }}">
                    <i class="fa-solid fa-house"></i>
                    <span>Dashboard</span>
                </a>

                <a href="{{ url('/web-profile/profil') }}"
                   class="menu-item {{ request()->is('web-profile/profil*') ? 'active' : '' }}">
                    <i class="fa-solid fa-school"></i>
                    <span>Profile Sekolah</span>
                </a>

                <a href="{{ url('/web-profile/organisasi') }}"
                   class="menu-item {{ request()->is('web-profile/organisasi*') ? 'active' : '' }}">
                    <i class="fa-solid fa-users"></i>
                    <span>Kelola Guru&Staff</span>
                </a>

                <a href="{{ url('/web-profile/fasilitas') }}"
                   class="menu-item {{ request()->is('web-profile/fasilitas*') ? 'active' : '' }}">
                    <i class="fa-solid fa-building"></i>
                    <span>Kelola Fasilitas</span>
                </a>

                <a href="{{ url('/web-profile/ekstrakurikuler') }}"
                   class="menu-item {{ request()->is('web-profile/ekstrakurikuler*') ? 'active' : '' }}">
                    <i class="fa-solid fa-futbol"></i>
                    <span>Ekstrakurikuler</span>
                </a>

                <a href="{{ url('/web-profile/berita') }}"
                   class="menu-item {{ request()->is('web-profile/berita*') ? 'active' : '' }}">
                    <i class="fa-solid fa-newspaper"></i>
                    <span>Kelola Berita</span>
                </a>

                <a href="{{ url('/web-profile/galeri') }}"
                   class="menu-item {{ request()->is('web-profile/galeri*') ? 'active' : '' }}">
                    <i class="fa-solid fa-images"></i>
                    <span>Kelola Galeri</span>
                </a>

                <a href="{{ url('/web-profile/prestasi') }}"
                   class="menu-item {{ request()->is('web-profile/prestasi*') ? 'active' : '' }}">
                    <i class="fa-solid fa-trophy"></i>
                    <span>Kelola Prestasi</span>
                </a>

            </nav>

            <!-- SIDEBAR BOTTOM -->
            <div class="sidebar-bottom">

                <a href="mailto:Lymelll30@gmail.com?subject=Bantuan%20Website%20SDN%208%20Panjalu"
                   class="sidebar-help">

                    <i class="fa-solid fa-circle-question"></i>

                    <div>
                        <strong>Butuh Bantuan?</strong>
                        <small>Hubungi administrator</small>
                    </div>

                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="logout">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span>Logout</span>
                    </button>
                </form>

            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="main-content">

            <!-- TOPBAR -->
            <header class="topbar">

                <div class="topbar-left">
                    <p class="breadcrumb">
                        @yield('breadcrumb', 'Pages / Dashboard')
                    </p>
                    <h2>@yield('page_title', 'Dashboard')</h2>
                </div>

                <div class="topbar-right">

                    <div class="date-clock">
                        <div class="clock-icon">
                            <i class="fa-regular fa-clock"></i>
                        </div>
                        <div>
                            <p id="current-date">Memuat...</p>
                            <h3 id="current-time">00:00:00</h3>
                        </div>
                    </div>

                    <div class="admin-mini">
                        <div class="mini-avatar">
                            {{ substr(Auth::user()->name ?? 'A', 0, 1) }}
                        </div>
                        <div>
                            <strong>Admin</strong>
                            <small>Administrator</small>
                        </div>
                    </div>

                </div>
            </header>

            <!-- ISI HALAMAN -->
            @yield('content')

        </main>
    </div>

    <!-- SCRIPT JAM DIGITAL -->
    <script>
        function updateClock() {
            const now = new Date();

            const date = now.toLocaleDateString('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });

            const time = now.toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            });

            const dateEl = document.getElementById('current-date');
            const timeEl = document.getElementById('current-time');

            if (dateEl) dateEl.textContent = date;
            if (timeEl) timeEl.textContent = time;
        }

        updateClock();
        setInterval(updateClock, 1000);
    </script>

    @stack('scripts')

</body>
</html>