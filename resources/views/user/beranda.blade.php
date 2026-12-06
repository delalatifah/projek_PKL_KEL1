<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Website resmi profil SDN 8 Panjalu">

    <title>{{ $profil?->nama_sekolah ?? 'SDN 8 Panjalu' }} | Profil Sekolah</title>

    <link rel="stylesheet" href="{{ asset('css/profile-sekolah.css') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>

    {{-- DATA FOTO, LOGO, KONTAK, DAN PENGELOMPOKAN GURU STAFF --}}
    @php
        $fotoSekolah = !empty($profil?->foto_sekolah)
            ? asset('storage/' . $profil->foto_sekolah)
            : asset('images/sekolah.jpg');

        $logoSekolah = !empty($profil?->logo)
            ? asset('storage/' . $profil->logo)
            : null;

        // ALAMAT SEKOLAH
        $alamatSekolah = $profil?->alamat ?? 'Jl. Pendidikan No. 8, Panjalu';

        // WHATSAPP
        $teleponAsli = $profil?->telepon ?? '081234567890';
        $waLink = preg_replace('/[^0-9]/', '', $teleponAsli);

        if (substr($waLink, 0, 1) === '0') {
            $waLink = '62' . substr($waLink, 1);
        }

        $emailAdmin = $profil?->email ?? 'sdn8panjalu@gmail.com';

        $waText = urlencode(
            'Halo Admin ' . ($profil?->nama_sekolah ?? 'SDN 8 Panjalu') .
            ', saya ingin bertanya...'
        );

        /*
        |--------------------------------------------------------------------------
        | PENGELOMPOKAN GURU DAN STAFF
        |--------------------------------------------------------------------------
        */

        $kepalaSekolah = $organisasi->filter(function ($item) {
            $jabatan = strtolower($item->jabatan ?? '');

            return str_contains($jabatan, 'kepala sekolah')
                && !str_contains($jabatan, 'wakil');
        })->values();

        $wakilKepalaSekolah = $organisasi->filter(function ($item) {
            $jabatan = strtolower($item->jabatan ?? '');

            return str_contains($jabatan, 'wakil')
                && str_contains($jabatan, 'kepala sekolah');
        })->values();

        $dataPimpinan = $kepalaSekolah
            ->concat($wakilKepalaSekolah)
            ->values();

        $dataGuru = $organisasi->filter(function ($item) {
            $jabatan = strtolower($item->jabatan ?? '');

            $isPimpinan = str_contains($jabatan, 'kepala sekolah');

            $isGuru = str_contains($jabatan, 'guru')
                || str_contains($jabatan, 'wali kelas');

            return $isGuru && !$isPimpinan;
        })->values();

        $dataStaff = $organisasi->filter(function ($item) {
            $jabatan = strtolower($item->jabatan ?? '');

            $isPimpinan = str_contains($jabatan, 'kepala sekolah');

            $isGuru = str_contains($jabatan, 'guru')
                || str_contains($jabatan, 'wali kelas');

            return !$isPimpinan && !$isGuru;
        })->values();
    @endphp

    {{-- NAVBAR --}}
    <header class="header" id="header">
        <div class="container navbar">

            <a href="#beranda" class="logo">
                <div class="logo-icon">
                    @if($logoSekolah)
                        <img src="{{ $logoSekolah }}"
                            alt="Logo {{ $profil?->nama_sekolah ?? 'SDN 8 Panjalu' }}">
                    @else
                        <i class="fa-solid fa-graduation-cap"></i>
                    @endif
                </div>

                <div class="logo-text">
                    <h3>{{ $profil?->nama_sekolah ?? 'SDN 8 Panjalu' }}</h3>
                    <small>SEKOLAH DASAR NEGERI</small>
                </div>
            </a>

            <nav class="nav-links" id="navLinks">
                <a href="#beranda">Beranda</a>
                <a href="#profil">Profil</a>
                <a href="#struktur">Guru & Staff</a>
                <a href="#fasilitas">Fasilitas</a>
                <a href="#ekstrakurikuler">Eskul</a>
                <a href="#prestasi">Prestasi</a>
                <a href="#galeri">Galeri</a>
                <a href="#berita">Berita</a>
            </nav>

            {{-- FITUR SEARCH --}}
            <form class="navbar-search" id="navbarSearch" role="search">
                <input
                    type="search"
                    id="searchInput"
                    placeholder="Cari informasi..."
                    autocomplete="off"
                    aria-label="Cari informasi sekolah"
                >

                <button type="submit" aria-label="Cari informasi">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </form>

            {{-- TOMBOL HUBUNGI --}}
            <a href="#kontak" class="nav-button">
                Hubungi Kami
                <i class="fa-solid fa-arrow-right"></i>
            </a>

            <button class="menu-toggle" id="menuToggle" aria-label="Buka menu">
                <i class="fa-solid fa-bars"></i>
            </button>

        </div>
    </header>

    {{-- HERO / BERANDA --}}
    <section class="hero" id="beranda">

        <div class="hero-background"
            style="background-image: linear-gradient(rgba(0,0,0,.48), rgba(0,0,0,.48)), url('{{ $fotoSekolah }}');">
        </div>

        <div class="container hero-content">
            <div class="hero-text">

                <span class="hero-label">
                    <i class="fa-solid fa-star"></i>
                    Selamat Datang di Website Resmi
                </span>

                <h1>
                    {{ $profil?->nama_sekolah ?? 'SDN 8 Panjalu' }}<br>
                    <span>Berprestasi & Berkarakter</span>
                </h1>

                <p>
                    {{ $profil?->deskripsi ?? 'Membentuk generasi cerdas, berkarakter, dan berprestasi dalam lingkungan belajar yang nyaman, aman, dan menyenangkan.' }}
                </p>

                <div class="hero-buttons">
                    <a href="#profil" class="btn-primary">
                        Selengkapnya
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                    <a href="#kontak" class="btn-outline">
                        Hubungi Kami
                    </a>
                </div>

                <a href="#"
                    class="hero-info"
                    style="text-decoration: none; color: inherit;">

                    <div class="hero-info-icon">
                        <i class="fa-solid fa-location-dot"></i>
                    </div>

                    <div>
                        <strong>{{ $alamatSekolah }}</strong>
                        <span>Alamat Sekolah</span>
                    </div>
                </a>

            </div>
        </div>

        <div class="hero-bottom">
            <div class="container hero-bottom-content">

                <div class="hero-bottom-item">
                    <i class="fa-solid fa-graduation-cap"></i>
                    Akreditasi {{ $profil?->akreditasi ?? 'A' }}
                </div>

                <div class="hero-bottom-item">
                    <i class="fa-solid fa-user-graduate"></i>
                    Tenaga Pendidik Berpengalaman
                </div>

                <div class="hero-bottom-item">
                    <i class="fa-solid fa-book-open"></i>
                    Kurikulum Merdeka
                </div>

                <div class="hero-bottom-item">
                    <i class="fa-solid fa-shield-heart"></i>
                    Lingkungan Aman & Nyaman
                </div>

            </div>
        </div>

    </section>

    {{-- STATISTIK --}}
    <section class="statistics">
        <div class="container">
            <div class="statistics-box">

                <div class="stat-item">
                    <div class="stat-icon teal">
                        <i class="fa-solid fa-user-graduate"></i>
                    </div>
                    <div>
                        <h2>{{ $profil?->jumlah_siswa ?? 0 }}</h2>
                        <p>Siswa Aktif</p>
                    </div>
                </div>

                <div class="stat-item">
                    <div class="stat-icon coral">
                        <i class="fa-solid fa-chalkboard-user"></i>
                    </div>
                    <div>
                        <h2>{{ $organisasi->count() }}</h2>
                        <p>Guru & Staff</p>
                    </div>
                </div>

                <div class="stat-item">
                    <div class="stat-icon teal">
                        <i class="fa-solid fa-building-columns"></i>
                    </div>
                    <div>
                        <h2>{{ $fasilitas->count() }}</h2>
                        <p>Fasilitas</p>
                    </div>
                </div>

                <div class="stat-item">
                    <div class="stat-icon coral">
                        <i class="fa-solid fa-trophy"></i>
                    </div>
                    <div>
                        <h2>{{ $prestasi->count() }}</h2>
                        <p>Prestasi Diraih</p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- PROFIL SEKOLAH --}}
    <section class="about section-padding" id="profil">
        <div class="container">

            <div class="about-grid">

                <div class="about-images">
                    <div class="about-main-image">
                        <img src="{{ $fotoSekolah }}"
                            alt="Foto {{ $profil?->nama_sekolah ?? 'Sekolah' }}">
                    </div>

                    <div class="experience-box">
                        <i class="fa-solid fa-award"></i>
                        <h3>{{ $profil?->tahun_berdiri ?? '-' }}</h3>
                        <p>Tahun Berdiri</p>
                    </div>
                </div>

                <div class="about-content">
                    <span class="section-label">TENTANG KAMI</span>

                    <h2>
                        Profil
                        <span>{{ $profil?->nama_sekolah ?? 'SDN 8 Panjalu' }}</span>
                    </h2>

                    <p>
                        {{ $profil?->deskripsi ?? 'Sekolah dasar negeri yang berkomitmen mencetak generasi unggul, berkarakter, dan berprestasi.' }}
                    </p>

                    <div class="about-features">

                        <div class="about-feature">
                            <div class="feature-icon">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            Akreditasi {{ $profil?->akreditasi ?? 'A' }}
                        </div>

                        <div class="about-feature">
                            <div class="feature-icon">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            Kurikulum Merdeka
                        </div>

                        <div class="about-feature">
                            <div class="feature-icon">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            Guru Berpengalaman
                        </div>

                        <div class="about-feature">
                            <div class="feature-icon">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            Fasilitas Lengkap
                        </div>

                    </div>
                </div>

            </div>

            {{-- VISI, MISI, DAN TUJUAN --}}
            <div class="program-grid" style="margin-top: 70px;">

                <div class="program-card">
                    <div class="program-content">
                        <div class="program-icon">
                            <i class="fa-solid fa-eye"></i>
                        </div>

                        <span>VISI SEKOLAH</span>
                        <h3>Visi Kami</h3>

                        <p>
                            {{ $profil?->visi ?? 'Menjadi sekolah dasar yang unggul dalam prestasi, berkarakter mulia, berbudaya, dan berwawasan lingkungan.' }}
                        </p>
                    </div>
                </div>

                <div class="program-card">
                    <div class="program-content">
                        <div class="program-icon coral-icon">
                            <i class="fa-solid fa-list-check"></i>
                        </div>

                        <span>MISI SEKOLAH</span>
                        <h3>Misi Kami</h3>

                        <p>
                            {!! nl2br(e($profil?->misi ?? "1. Menyelenggarakan pembelajaran aktif dan inovatif.\n2. Membentuk karakter religius dan disiplin.\n3. Mengembangkan bakat siswa melalui ekstrakurikuler.")) !!}
                        </p>
                    </div>
                </div>

                <div class="program-card">
                    <div class="program-content">
                        <div class="program-icon">
                            <i class="fa-solid fa-bullseye"></i>
                        </div>

                        <span>TUJUAN SEKOLAH</span>
                        <h3>Tujuan Kami</h3>

                        <p>
                            {!! nl2br(e($profil?->tujuan ?? "1. Meningkatkan mutu kelulusan siswa yang berakhlak mulia.\n2. Mengoptimalkan potensi akademik dan non-akademik siswa.")) !!}
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- DATA GURU & STAFF --}}
    <section class="teachers-section section-padding" id="struktur">
        <div class="container">

            <div class="section-heading">
                <div>
                    <span class="section-label">DATA GURU & STAFF</span>

                    <h2>
                        Informasi <span>Guru & Staff</span>
                    </h2>

                    <p>
                        Tenaga pendidik dan kependidikan
                        {{ $profil?->nama_sekolah ?? 'SDN 8 Panjalu' }}.
                    </p>
                </div>
            </div>

            @if($organisasi->count() > 0)

                {{-- KEPALA SEKOLAH DAN WAKIL KEPALA SEKOLAH --}}
                @if($dataPimpinan->count() > 0)

                    <div class="leaders-area">
                        <div class="teachers-grid">
                            @foreach($dataPimpinan as $item)
                                <div class="teacher-card">
                                    <div class="teacher-photo">
                                        @if(!empty($item->foto))
                                            <img src="{{ asset('storage/' . $item->foto) }}"
                                                alt="{{ $item->nama }}">
                                        @else
                                            <div class="teacher-photo-placeholder">
                                                <i class="fa-solid fa-user-tie"></i>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="teacher-info">
                                        <h3>{{ $item->nama }}</h3>
                                        <div class="role-wrapper">
                                            <span class="role-line"></span>
                                            <span class="role-dot"></span>
                                            <span class="teacher-role">
                                                {{ $item->jabatan }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                @endif

                {{-- TOMBOL FILTER GURU DAN STAFF --}}
                <div class="teachers-filter">

                    <button type="button"
                        class="teacher-filter-btn active"
                        data-filter="guru"
                        onclick="filterTenagaPendidik('guru', this)">

                        <i class="fa-solid fa-chalkboard-user"></i>
                        Guru
                    </button>

                    <button type="button"
                        class="teacher-filter-btn"
                        data-filter="staff"
                        onclick="filterTenagaPendidik('staff', this)">

                        <i class="fa-solid fa-user-tie"></i>
                        Staff
                    </button>

                </div>

                {{-- DAFTAR GURU --}}
                <div class="teacher-category" id="guruCategory">

                    <h3 class="teacher-category-title">
                        <i class="fa-solid fa-chalkboard-user"></i>
                        Data Guru
                    </h3>

                    @if($dataGuru->count() > 0)

                        <div class="teachers-grid">

                            @foreach($dataGuru as $item)
                                <div class="teacher-card">

                                    <div class="teacher-photo">
                                        @if(!empty($item->foto))
                                            <img src="{{ asset('storage/' . $item->foto) }}"
                                                alt="{{ $item->nama }}">
                                        @else
                                            <div class="teacher-photo-placeholder">
                                                <i class="fa-solid fa-user-tie"></i>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="teacher-info">
                                        <h3>{{ $item->nama }}</h3>

                                        <div class="role-wrapper">
                                            <span class="role-line"></span>
                                            <span class="role-dot"></span>
                                            <span class="teacher-role">
                                                {{ $item->jabatan ?? 'Guru' }}
                                            </span>
                                        </div>

                                        @if(!empty($item->nip))
                                            <p class="teacher-meta">
                                                <i class="fa-solid fa-id-card"></i>
                                                NIP. {{ $item->nip }}
                                            </p>
                                        @endif

                                        @if(!empty($item->mapel))
                                            <p class="teacher-meta">
                                                <i class="fa-solid fa-book-open"></i>
                                                {{ $item->mapel }}
                                            </p>
                                        @endif
                                    </div>

                                </div>
                            @endforeach

                        </div>

                    @else

                        <div class="org-empty">
                            <i class="fa-solid fa-chalkboard-user"></i>
                            <p>Belum ada data guru.</p>
                        </div>

                    @endif

                </div>

                {{-- DAFTAR STAFF --}}
                <div class="teacher-category" id="staffCategory" hidden>

                    <h3 class="teacher-category-title">
                        <i class="fa-solid fa-user-tie"></i>
                        Data Staff
                    </h3>

                    @if($dataStaff->count() > 0)

                        <div class="teachers-grid">

                            @foreach($dataStaff as $item)
                                <div class="teacher-card">

                                    <div class="teacher-photo">
                                        @if(!empty($item->foto))
                                            <img src="{{ asset('storage/' . $item->foto) }}"
                                                alt="{{ $item->nama }}">
                                        @else
                                            <div class="teacher-photo-placeholder">
                                                <i class="fa-solid fa-user-tie"></i>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="teacher-info">
                                        <h3>{{ $item->nama }}</h3>

                                        <div class="role-wrapper">
                                            <span class="role-line"></span>
                                            <span class="role-dot"></span>
                                            <span class="teacher-role">
                                                {{ $item->jabatan ?? 'Staff' }}
                                            </span>
                                        </div>

                                        @if(!empty($item->nip))
                                            <p class="teacher-meta">
                                                <i class="fa-solid fa-id-card"></i>
                                                NIP. {{ $item->nip }}
                                            </p>
                                        @endif

                                        @if(!empty($item->mapel))
                                            <p class="teacher-meta">
                                                <i class="fa-solid fa-book-open"></i>
                                                {{ $item->mapel }}
                                            </p>
                                        @endif
                                    </div>

                                </div>
                            @endforeach

                        </div>

                    @else

                        <div class="org-empty">
                            <i class="fa-solid fa-user-tie"></i>
                            <p>Belum ada data staff.</p>
                        </div>

                    @endif

                </div>

            @else

                <div class="org-empty">
                    <i class="fa-solid fa-user-tie"></i>
                    <p>Belum ada data guru & staff.</p>
                </div>

            @endif

        </div>
    </section>
        {{-- FASILITAS --}}
    <section class="section-padding" id="fasilitas">
        <div class="container">

            <div class="section-heading">
                <div>
                    <span class="section-label">FASILITAS SEKOLAH</span>

                    <h2>
                        Fasilitas <span>Pendukung Belajar</span>
                    </h2>

                    <p>
                        Berbagai fasilitas yang tersedia untuk mendukung kegiatan belajar mengajar.
                    </p>
                </div>
            </div>

            <div class="carousel-container">

                <button class="carousel-nav-btn prev"
                    onclick="scrollCarousel(this, -1)"
                    aria-label="Sebelumnya">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>

                <div class="carousel-wrapper">
                    <div class="carousel-track" id="fasilitasTrack">

                        @forelse($fasilitas as $item)
                            <div class="carousel-item">

                                <div class="program-card">
                                    <div class="program-image">
                                        @if($item->foto)
                                            <img src="{{ asset('storage/' . $item->foto) }}"
                                                alt="{{ $item->nama }}">
                                        @else
                                            <img src="{{ asset('images/placeholder.jpg') }}"
                                                alt="Foto fasilitas">
                                        @endif
                                    </div>

                                    <div class="program-content">
                                        <span>FASILITAS</span>
                                        <h3>{{ $item->nama }}</h3>

                                        <p>
                                            {{ $item->deskripsi ?? 'Fasilitas pendukung kegiatan belajar siswa.' }}
                                        </p>

                                        <a href="{{ url('/fasilitas?id=' . $item->id) }}"
                                            class="btn-detail">
                                            Lihat Detail
                                            <i class="fa-solid fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>

                            </div>
                        @empty
                            <div class="empty-data">Belum ada data fasilitas.</div>
                        @endforelse

                    </div>
                </div>

                <button class="carousel-nav-btn next"
                    onclick="scrollCarousel(this, 1)"
                    aria-label="Selanjutnya">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>

            </div>
        </div>
    </section>

    {{-- EKSTRAKURIKULER --}}
    <section class="section-padding" id="ekstrakurikuler">
        <div class="container">

            <div class="section-heading">
                <div>
                    <span class="section-label">EKSTRAKURIKULER</span>

                    <h2>
                        Kegiatan <span>Ekstrakurikuler</span>
                    </h2>

                    <p>
                        Wadah pengembangan bakat dan minat siswa di luar jam pelajaran.
                    </p>
                </div>
            </div>

            <div class="carousel-container">

                <button class="carousel-nav-btn prev"
                    onclick="scrollCarousel(this, -1)"
                    aria-label="Sebelumnya">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>

                <div class="carousel-wrapper">
                    <div class="carousel-track" id="eskulTrack">

                        @forelse($eskul as $item)
                            <div class="carousel-item">

                                <div class="program-card">
                                    <div class="program-image">
                                        @if($item->foto)
                                            <img src="{{ asset('storage/' . $item->foto) }}"
                                                alt="{{ $item->nama }}">
                                        @else
                                            <img src="{{ asset('images/placeholder.jpg') }}"
                                                alt="Foto ekstrakurikuler">
                                        @endif
                                    </div>

                                    <div class="program-content">
                                        <span>EKSTRAKURIKULER</span>
                                        <h3>{{ $item->nama }}</h3>

                                        <p>
                                            {{ $item->deskripsi ?? 'Kegiatan pengembangan bakat siswa.' }}
                                        </p>

                                        <a href="{{ url('/ekstrakurikuler?id=' . $item->id) }}"
                                            class="btn-detail">
                                            Lihat Detail
                                            <i class="fa-solid fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>

                            </div>
                        @empty
                            <div class="empty-data">Belum ada data ekstrakurikuler.</div>
                        @endforelse

                    </div>
                </div>

                <button class="carousel-nav-btn next"
                    onclick="scrollCarousel(this, 1)"
                    aria-label="Selanjutnya">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>

            </div>
        </div>
    </section>

    {{-- PRESTASI --}}
    <section class="section-padding" id="prestasi">
        <div class="container">

            <div class="section-heading">
                <div>
                    <span class="section-label">PRESTASI</span>

                    <h2>
                        Prestasi <span>Siswa & Sekolah</span>
                    </h2>

                    <p>
                        Berbagai prestasi yang telah diraih oleh siswa dan sekolah.
                    </p>
                </div>
            </div>

            <div class="carousel-container">

                <button class="carousel-nav-btn prev"
                    onclick="scrollCarousel(this, -1)"
                    aria-label="Sebelumnya">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>

                <div class="carousel-wrapper">
                    <div class="carousel-track" id="prestasiTrack">

                        @forelse($prestasi as $item)
                            <div class="carousel-item">

                                <div class="program-card">
                                    <div class="program-image">
                                        @if($item->foto)
                                            <img src="{{ asset('storage/' . $item->foto) }}"
                                                alt="{{ $item->nama }}">
                                        @else
                                            <img src="{{ asset('images/placeholder.jpg') }}"
                                                alt="Foto prestasi">
                                        @endif
                                    </div>

                                    <div class="program-content">
                                        <span>PRESTASI</span>
                                        <h3>{{ $item->nama }}</h3>

                                        <p>
                                            Prestasi membanggakan yang diraih oleh siswa dan sekolah.
                                        </p>

                                        <a href="{{ url('/prestasi?id=' . $item->id) }}"
                                            class="btn-detail">
                                            Lihat Detail
                                            <i class="fa-solid fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>

                            </div>
                        @empty
                            <div class="empty-data">Belum ada data prestasi.</div>
                        @endforelse

                    </div>
                </div>

                <button class="carousel-nav-btn next"
                    onclick="scrollCarousel(this, 1)"
                    aria-label="Selanjutnya">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>

            </div>
        </div>
    </section>

    {{-- GALERI --}}
    <section class="gallery section-padding" id="galeri">
        <div class="container">

            <div class="section-heading">
                <div>
                    <span class="section-label">GALERI</span>

                    <h2>
                        Galeri <span>Kegiatan Sekolah</span>
                    </h2>

                    <p>
                        Dokumentasi berbagai kegiatan dan momen di sekolah.
                    </p>
                </div>
            </div>

            <div class="carousel-container">

                <button class="carousel-nav-btn prev"
                    onclick="scrollCarousel(this, -1)"
                    aria-label="Sebelumnya">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>

                <div class="carousel-wrapper">
                    <div class="carousel-track" id="galeriTrack">

                        @forelse($galeri as $item)
                            <div class="carousel-item">

                                <div class="gallery-item">
                                    @if($item->foto)
                                        <img src="{{ asset('storage/' . $item->foto) }}"
                                            alt="{{ $item->judul }}">
                                    @else
                                        <img src="{{ asset('images/placeholder.jpg') }}"
                                            alt="Foto galeri">
                                    @endif

                                    <div class="gallery-caption">
                                        {{ $item->judul ?? 'Tanpa Judul' }}
                                    </div>
                                </div>

                            </div>
                        @empty
                            <div class="empty-data">Belum ada foto galeri.</div>
                        @endforelse

                    </div>
                </div>

                <button class="carousel-nav-btn next"
                    onclick="scrollCarousel(this, 1)"
                    aria-label="Selanjutnya">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>

            </div>
        </div>
    </section>

    {{-- BERITA --}}
    <section class="news section-padding" id="berita">
        <div class="container">

            <div class="section-heading">
                <div>
                    <span class="section-label">BERITA</span>

                    <h2>
                        Berita <span>Terbaru</span>
                    </h2>

                    <p>
                        Informasi dan berita terbaru seputar kegiatan sekolah.
                    </p>
                </div>
            </div>

            <div class="carousel-container">

                <button class="carousel-nav-btn prev"
                    onclick="scrollCarousel(this, -1)"
                    aria-label="Sebelumnya">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>

                <div class="carousel-wrapper">
                    <div class="carousel-track" id="beritaTrack">

                        @forelse($berita as $item)
                            <div class="carousel-item">

                                <div class="news-card">
                                    <div class="news-image">
                                        @if($item->foto)
                                            <img src="{{ asset('storage/' . $item->foto) }}"
                                                alt="{{ $item->judul }}">
                                        @else
                                            <img src="{{ asset('images/placeholder.jpg') }}"
                                                alt="Foto berita">
                                        @endif

                                        <span>BERITA</span>
                                    </div>

                                    <div class="news-content">

                                        <div class="news-date">
                                            <i class="fa-regular fa-calendar"></i>

                                            {{ $item->created_at
                                                ? $item->created_at->translatedFormat('d F Y')
                                                : '-' }}
                                        </div>

                                        <h3>{{ $item->judul }}</h3>

                                        <p>
                                            {{ \Illuminate\Support\Str::limit(
                                                strip_tags($item->isi ?? $item->konten ?? ''),
                                                100
                                            ) }}
                                        </p>

                                        <a href="{{ url('/berita?id=' . $item->id) }}"
                                            class="btn-detail">
                                            Baca Selengkapnya
                                            <i class="fa-solid fa-arrow-right"></i>
                                        </a>

                                    </div>
                                </div>

                            </div>
                        @empty
                            <div class="empty-data">Belum ada berita terbaru.</div>
                        @endforelse

                    </div>
                </div>

                <button class="carousel-nav-btn next"
                    onclick="scrollCarousel(this, 1)"
                    aria-label="Selanjutnya">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>

            </div>
        </div>
    </section>
        {{-- KONTAK --}}
    <section class="contact-section" id="kontak">
        <div class="contact-container">

            <div class="contact-heading">
                <h2>
                    Hubungi <span>Kami</span>
                </h2>

                <p>
                    Punya pertanyaan? Silakan hubungi kami melalui kontak di bawah ini.
                </p>
            </div>

            <div class="contact-grid">

                {{-- INFORMASI KONTAK --}}
                <div class="contact-card">

                    <span class="contact-label">
                        INFORMASI KONTAK
                    </span>

                    <h3>
                        Mari <span>Terhubung</span>
                    </h3>

                    <p class="contact-description">
                        Kami siap membantu menjawab pertanyaan seputar sekolah.
                    </p>

                    <div class="contact-list">

                        {{-- ALAMAT --}}
                        <a href="#"
                            class="contact-row"
                            style="text-decoration: none; color: inherit;">

                            <div class="contact-icon">
                                <i class="fa-solid fa-location-dot"></i>
                            </div>

                            <div>
                                <small>LOKASI KAMI</small>
                                <p>
                                    {{ \Illuminate\Support\Str::limit($alamatSekolah, 45) }}
                                </p>
                            </div>
                        </a>

                        {{-- WHATSAPP --}}
                        <a href="https://wa.me/{{ $waLink }}?text={{ $waText }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="contact-row"
                            style="text-decoration: none; color: inherit;">

                            <div class="contact-icon" style="color: #25D366;">
                                <i class="fa-brands fa-whatsapp"></i>
                            </div>

                            <div>
                                <small>WHATSAPP</small>
                                <p style="font-weight: 600;">Chat via WhatsApp</p>
                            </div>
                        </a>

                        {{-- EMAIL --}}
                        <a href="mailto:{{ $emailAdmin }}"
                            class="contact-row"
                            style="text-decoration: none; color: inherit;">

                            <div class="contact-icon">
                                <i class="fa-solid fa-envelope"></i>
                            </div>

                            <div>
                                <small>EMAIL</small>
                                <p>{{ $emailAdmin }}</p>
                            </div>
                        </a>

                    </div>

                    <div class="contact-status">
                        <span></span>
                        Aktif menerima pesan
                    </div>

                </div>

                {{-- MEDIA SOSIAL --}}
                <div class="contact-card social-card">

                    <div class="social-card-icon">
                        <i class="fa-solid fa-share-nodes"></i>
                    </div>

                    <span class="contact-label">
                        MEDIA SOSIAL
                    </span>

                    <h3>
                        Ikuti <span>Kami</span>
                    </h3>

                    <p class="contact-description">
                        Dapatkan informasi terbaru melalui media sosial kami.
                    </p>

                    <div class="social-list">

                        <a href="{{ $profil?->instagram ?? '#' }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="social-item">

                            <div class="social-icon">
                                <i class="fa-brands fa-instagram"></i>
                            </div>

                            <div>
                                <small>INSTAGRAM</small>
                                <p>
                                    {{ $profil?->instagram
                                        ? '@' . str_replace('@', '', basename($profil->instagram))
                                        : '@sdn8panjalu' }}
                                </p>
                            </div>

                            <i class="fa-solid fa-arrow-right social-arrow"></i>
                        </a>

                        <a href="{{ $profil?->facebook ?? '#' }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="social-item">

                            <div class="social-icon">
                                <i class="fa-brands fa-facebook-f"></i>
                            </div>

                            <div>
                                <small>FACEBOOK</small>
                                <p>{{ $profil?->nama_sekolah ?? 'SDN 8 Panjalu' }}</p>
                            </div>

                            <i class="fa-solid fa-arrow-right social-arrow"></i>
                        </a>

                        <a href="{{ $profil?->youtube ?? '#' }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="social-item">

                            <div class="social-icon">
                                <i class="fa-brands fa-youtube"></i>
                            </div>

                            <div>
                                <small>YOUTUBE</small>
                                <p>{{ $profil?->nama_sekolah ?? 'SDN 8 Panjalu' }}</p>
                            </div>

                            <i class="fa-solid fa-arrow-right social-arrow"></i>
                        </a>

                    </div>

                    <a href="mailto:{{ $emailAdmin }}" class="contact-email-button">
                        <i class="fa-solid fa-envelope"></i>
                        Kirim Email
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                </div>

            </div>
        </div>
    </section>

    {{-- FOOTER --}}
    <footer class="footer">
        <div class="container">

            <div class="footer-grid">

                {{-- FOOTER BRAND --}}
                <div class="footer-brand">

                    <div class="footer-logo">
                        <div class="logo">

                            <div class="logo-icon">
                                @if($logoSekolah)
                                    <img src="{{ $logoSekolah }}"
                                        alt="Logo {{ $profil?->nama_sekolah ?? 'SDN 8 Panjalu' }}">
                                @else
                                    <i class="fa-solid fa-graduation-cap"></i>
                                @endif
                            </div>

                            <div class="logo-text">
                                <h3>
                                    {{ $profil?->nama_sekolah ?? 'SDN 8 Panjalu' }}
                                </h3>

                                <small>SEKOLAH DASAR NEGERI</small>
                            </div>

                        </div>
                    </div>

                    <p>
                        Sekolah dasar negeri yang berkomitmen mencetak generasi unggul,
                        berkarakter, dan berprestasi.
                    </p>

                    <div class="social-links">

                        <a href="{{ $profil?->instagram ?? '#' }}" target="_blank" rel="noopener noreferrer">
                            <i class="fa-brands fa-instagram"></i>
                        </a>

                        <a href="{{ $profil?->facebook ?? '#' }}" target="_blank" rel="noopener noreferrer">
                            <i class="fa-brands fa-facebook-f"></i>
                        </a>

                        <a href="{{ $profil?->youtube ?? '#' }}" target="_blank" rel="noopener noreferrer">
                            <i class="fa-brands fa-youtube"></i>
                        </a>

                    </div>

                </div>

                {{-- MENU --}}
                <div class="footer-links">
                    <h3>Menu</h3>

                    <a href="#beranda">Beranda</a>
                    <a href="#profil">Profil</a>
                    <a href="#struktur">Guru & Staff</a>
                    <a href="#fasilitas">Fasilitas</a>
                    <a href="#ekstrakurikuler">Eskul</a>
                    <a href="#prestasi">Prestasi</a>
                </div>

                {{-- LAINNYA --}}
                <div class="footer-links">
                    <h3>Lainnya</h3>

                    <a href="#galeri">Galeri</a>
                    <a href="#berita">Berita</a>
                    <a href="#kontak">Kontak</a>
                </div>

                {{-- KONTAK FOOTER --}}
                <div class="footer-links">
                    <h3>Kontak</h3>

                    <a href="#"
                        style="text-decoration: none; display: flex; gap: 8px; margin-bottom: 10px; color: inherit;">

                        <i class="fa-solid fa-location-dot"></i>
                        {{ $alamatSekolah }}
                    </a>

                    <a href="https://wa.me/{{ $waLink }}?text={{ $waText }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        style="text-decoration: none; display: flex; gap: 8px; margin-bottom: 10px; color: inherit;">

                        <i class="fa-brands fa-whatsapp"></i>
                        {{ $teleponAsli }}
                    </a>

                    <a href="mailto:{{ $emailAdmin }}"
                        style="text-decoration: none; display: flex; gap: 8px; margin-bottom: 10px; color: inherit;">

                        <i class="fa-solid fa-envelope"></i>
                        {{ $emailAdmin }}
                    </a>
                </div>

            </div>

            <div class="footer-bottom">
                <p>
                    &copy; {{ date('Y') }}
                    {{ $profil?->nama_sekolah ?? 'SDN 8 Panjalu' }}.
                    All rights reserved.
                </p>
            </div>

        </div>
    </footer>

    {{-- JAVASCRIPT --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            // =========================================
            // MENU MOBILE
            // =========================================

            const menuToggle = document.getElementById('menuToggle');
            const navLinks = document.getElementById('navLinks');

            if (menuToggle && navLinks) {

                menuToggle.addEventListener('click', function () {
                    navLinks.classList.toggle('show');

                    const icon = menuToggle.querySelector('i');

                    if (icon) {
                        if (navLinks.classList.contains('show')) {
                            icon.classList.remove('fa-bars');
                            icon.classList.add('fa-xmark');
                        } else {
                            icon.classList.remove('fa-xmark');
                            icon.classList.add('fa-bars');
                        }
                    }
                });

                // Tutup menu setelah link navigasi diklik
                navLinks.querySelectorAll('a').forEach(function (link) {
                    link.addEventListener('click', function () {
                        navLinks.classList.remove('show');

                        const icon = menuToggle.querySelector('i');

                        if (icon) {
                            icon.classList.remove('fa-xmark');
                            icon.classList.add('fa-bars');
                        }
                    });
                });
            }

            // =========================================
            // EFEK NAVBAR SAAT SCROLL
            // =========================================

            const header = document.getElementById('header');

            if (header) {
                window.addEventListener('scroll', function () {
                    if (window.scrollY > 50) {
                        header.classList.add('scrolled');
                    } else {
                        header.classList.remove('scrolled');
                    }
                });
            }

            // =========================================
            // FITUR SEARCH NAVBAR
            // =========================================

            const searchForm = document.getElementById('navbarSearch');
            const searchInput = document.getElementById('searchInput');

            if (searchForm && searchInput) {

                searchForm.addEventListener('submit', function (event) {
                    event.preventDefault();

                    const keyword = searchInput.value.trim().toLowerCase();

                    if (keyword === '') {
                        alert('Silakan masukkan informasi yang ingin dicari.');
                        searchInput.focus();
                        return;
                    }

                    // Hapus highlight pencarian sebelumnya
                    document.querySelectorAll('.search-highlight').forEach(function (item) {
                        item.classList.remove('search-highlight');
                    });

                    let foundElement = null;

                    // Daftar bagian yang dapat dicari
                    const searchableSections = [
                        {
                            id: 'struktur',
                            selectors: '.leader-card, .teacher-card'
                        },
                        {
                            id: 'fasilitas',
                            selectors: '.program-card'
                        },
                        {
                            id: 'ekstrakurikuler',
                            selectors: '.program-card'
                        },
                        {
                            id: 'prestasi',
                            selectors: '.program-card'
                        },
                        {
                            id: 'galeri',
                            selectors: '.gallery-item'
                        },
                        {
                            id: 'berita',
                            selectors: '.news-card'
                        }
                    ];

                    // Cari informasi pada setiap bagian
                    for (const section of searchableSections) {

                        const sectionElement = document.getElementById(section.id);

                        if (!sectionElement) {
                            continue;
                        }

                        const items = sectionElement.querySelectorAll(section.selectors);

                        for (const item of items) {

                            const itemText = item.textContent.toLowerCase();

                            if (itemText.includes(keyword)) {
                                foundElement = item;
                                break;
                            }
                        }

                        if (foundElement) {
                            break;
                        }
                    }

                    // Jika data staff ditemukan, tampilkan kategori staff
                    if (
                        foundElement &&
                        foundElement.closest('#staffCategory')
                    ) {
                        const guruCategory = document.getElementById('guruCategory');
                        const staffCategory = document.getElementById('staffCategory');

                        if (guruCategory && staffCategory) {
                            guruCategory.hidden = true;
                            staffCategory.hidden = false;
                        }

                        document.querySelectorAll('.teacher-filter-btn').forEach(function (btn) {
                            btn.classList.remove('active');

                            if (btn.dataset.filter === 'staff') {
                                btn.classList.add('active');
                            }
                        });
                    }

                    // Jika data guru ditemukan, tampilkan kategori guru
                    if (
                        foundElement &&
                        foundElement.closest('#guruCategory')
                    ) {
                        const guruCategory = document.getElementById('guruCategory');
                        const staffCategory = document.getElementById('staffCategory');

                        if (guruCategory && staffCategory) {
                            guruCategory.hidden = false;
                            staffCategory.hidden = true;
                        }

                        document.querySelectorAll('.teacher-filter-btn').forEach(function (btn) {
                            btn.classList.remove('active');

                            if (btn.dataset.filter === 'guru') {
                                btn.classList.add('active');
                            }
                        });
                    }

                    if (foundElement) {

                        // Tutup menu mobile jika sedang terbuka
                        if (navLinks) {
                            navLinks.classList.remove('show');
                        }

                        if (menuToggle) {
                            const icon = menuToggle.querySelector('i');

                            if (icon) {
                                icon.classList.remove('fa-xmark');
                                icon.classList.add('fa-bars');
                            }
                        }

                        // Pindah ke hasil pencarian
                        foundElement.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });

                        // Beri tanda pada hasil pencarian
                        foundElement.classList.add('search-highlight');

                        window.setTimeout(function () {
                            foundElement.classList.remove('search-highlight');
                        }, 2500);

                    } else {
                        alert('Informasi "' + searchInput.value.trim() + '" tidak ditemukan.');
                    }
                });
            }

            // =========================================
            // PERBAIKAN: SCROLL SPY (PINDAH GARIS MERAH)
            // =========================================

            const sections = document.querySelectorAll('section[id]');
            const navItems = document.querySelectorAll('.nav-links a');

            function scrollSpy() {
                const scrollY = window.pageYOffset;

                sections.forEach(current => {
                    const sectionHeight = current.offsetHeight;
                    const sectionTop = current.offsetTop - 150;
                    const sectionId = current.getAttribute('id');

                    if (scrollY > sectionTop && scrollY <= sectionTop + sectionHeight) {
                        navItems.forEach(item => {
                            item.classList.remove('active');

                            if (item.getAttribute('href') === '#' + sectionId) {
                                item.classList.add('active');
                            }
                        });
                    }
                });
            }

            window.addEventListener('scroll', scrollSpy);
            scrollSpy();

        });

        // =========================================
        // FILTER GURU DAN STAFF
        // =========================================

        function filterTenagaPendidik(kategori, button) {

            const guruCategory = document.getElementById('guruCategory');
            const staffCategory = document.getElementById('staffCategory');

            const filterButtons = document.querySelectorAll('.teacher-filter-btn');

            if (!guruCategory || !staffCategory) {
                return;
            }

            // Tampilkan kategori sesuai tombol
            if (kategori === 'guru') {
                guruCategory.hidden = false;
                staffCategory.hidden = true;
            } else if (kategori === 'staff') {
                guruCategory.hidden = true;
                staffCategory.hidden = false;
            }

            // Ubah tombol aktif
            filterButtons.forEach(function (btn) {
                btn.classList.remove('active');
            });

            if (button) {
                button.classList.add('active');
            }
        }

        // =========================================
        // FUNGSI CAROUSEL
        // =========================================

        function scrollCarousel(button, direction) {

            const container = button.closest('.carousel-container');

            if (!container) return;

            const track = container.querySelector('.carousel-track');

            if (!track) return;

            const item = track.querySelector('.carousel-item');

            if (!item) return;

            const style = window.getComputedStyle(track);
            const gap = parseFloat(style.columnGap || style.gap) || 20;
            const itemWidth = item.getBoundingClientRect().width;

            track.scrollBy({
                left: direction * (itemWidth + gap),
                behavior: 'smooth'
            });
        }
    </script>

</body>
</html>