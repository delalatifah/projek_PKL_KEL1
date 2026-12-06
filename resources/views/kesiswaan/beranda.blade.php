
@extends('layouts.admin')

@section('title', 'Dashboard Kesiswaan | CLAVER')
@section('breadcrumb', 'Pages / Kesiswaan / Dashboard')
@section('page_title', 'Dashboard Kesiswaan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/beranda-kesiswaan.css') }}">
@endpush

@section('content')

<div class="kesiswaan-dashboard">

    <!-- WELCOME BANNER -->
    <section class="welcome-card">

        <div class="welcome-text">

            <span class="welcome-tag">
                STUDENT MANAGEMENT SYSTEM
            </span>

            <h2>
                Selamat Datang,
                {{ Auth::user()->name ?? 'Admin Kesiswaan' }}!
            </h2>

            <p>
                Kelola data siswa, kelas, mutasi, dan administrasi
                kesiswaan secara terstruktur dalam satu sistem.
            </p>

            <a href="#" class="welcome-button">
                <i class="fas fa-user-plus"></i>
                Kelola Data Siswa
            </a>

        </div>

        <div class="welcome-illustration">
            <i class="fas fa-user-graduate"></i>
        </div>

    </section>


    <!-- STATISTIK -->
    <section class="statistics-section">

        <div class="section-heading">
            <span class="section-subtitle">RINGKASAN KESISWAAN</span>
            <h2>Statistik Siswa</h2>
        </div>

        <div class="stats-grid">

            <div class="stat-card">
                <div class="stat-icon purple">
                    <i class="fas fa-users"></i>
                </div>

                <h2>{{ $totalSiswa ?? 0 }}</h2>
                <p>Total Siswa</p>
            </div>

            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-person"></i>
                </div>

                <h2>{{ $siswaLakiLaki ?? 0 }}</h2>
                <p>Siswa Laki-laki</p>
            </div>

            <div class="stat-card">
                <div class="stat-icon pink">
                    <i class="fas fa-person-dress"></i>
                </div>

                <h2>{{ $siswaPerempuan ?? 0 }}</h2>
                <p>Siswa Perempuan</p>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-user-check"></i>
                </div>

                <h2>{{ $siswaAktif ?? 0 }}</h2>
                <p>Siswa Aktif</p>
            </div>

            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-right-left"></i>
                </div>

                <h2>{{ $totalMutasi ?? 0 }}</h2>
                <p>Data Mutasi</p>
            </div>

        </div>

    </section>


    <!-- DATA TERBARU DAN AKSES CEPAT -->
    <section class="bottom-grid">

        <!-- DATA SISWA TERBARU -->
        <div class="content-card student-card">

            <div class="card-heading">
                <div>
                    <h3>Data Siswa Terbaru</h3>
                    <p>Daftar siswa yang terakhir ditambahkan</p>
                </div>
            </div>

            <div class="table-responsive">

                <table class="student-table">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Siswa</th>
                            <th>NIS</th>
                            <th>Kelas</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse (($siswaTerbaru ?? []) as $index => $siswa)
                            <tr>
                                <td>{{ sprintf('%02d', $index + 1) }}</td>
                                <td>{{ $siswa['nama'] ?? '-' }}</td>
                                <td>{{ $siswa['nis'] ?? '-' }}</td>
                                <td>{{ $siswa['kelas'] ?? '-' }}</td>
                                <td>
                                    <span class="status-badge">
                                        {{ $siswa['status'] ?? 'Aktif' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="empty-data">
                                    Belum ada data siswa.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

            <a href="#" class="see-all">
                Lihat Semua Siswa
                <i class="fas fa-arrow-right"></i>
            </a>

        </div>


        <!-- AKSES CEPAT -->
        <div class="content-card quick-card">

            <div class="card-heading">
                <div>
                    <span class="quick-label">AKSES CEPAT</span>
                    <h3>Kelola Kesiswaan</h3>
                </div>
            </div>

            <div class="quick-list">

                <a href="#" class="quick-item">

                    <div class="quick-icon purple">
                        <i class="fas fa-user-plus"></i>
                    </div>

                    <div class="quick-info">
                        <strong>Tambah Siswa</strong>
                        <small>Input data siswa baru</small>
                    </div>

                    <i class="fas fa-chevron-right arrow"></i>

                </a>


                <a href="#" class="quick-item">

                    <div class="quick-icon blue">
                        <i class="fas fa-address-card"></i>
                    </div>

                    <div class="quick-info">
                        <strong>Buku Induk Siswa</strong>
                        <small>Kelola identitas dan biodata siswa</small>
                    </div>

                    <i class="fas fa-chevron-right arrow"></i>

                </a>


                <a href="#" class="quick-item">

                    <div class="quick-icon green">
                        <i class="fas fa-school"></i>
                    </div>

                    <div class="quick-info">
                        <strong>Data Kelas</strong>
                        <small>Kelola kelas dan rombongan belajar</small>
                    </div>

                    <i class="fas fa-chevron-right arrow"></i>

                </a>


                <a href="#" class="quick-item">

                    <div class="quick-icon orange">
                        <i class="fas fa-right-left"></i>
                    </div>

                    <div class="quick-info">
                        <strong>Mutasi Siswa</strong>
                        <small>Kelola data mutasi siswa</small>
                    </div>

                    <i class="fas fa-chevron-right arrow"></i>

                </a>


                <a href="#" class="quick-item">

                    <div class="quick-icon pink">
                        <i class="fas fa-file-lines"></i>
                    </div>

                    <div class="quick-info">
                        <strong>Laporan Kesiswaan</strong>
                        <small>Lihat dan cetak laporan siswa</small>
                    </div>

                    <i class="fas fa-chevron-right arrow"></i>

                </a>

            </div>

        </div>

    </section>


    <!-- FOOTER -->
    <footer class="dashboard-footer">

        <p>
            &copy; {{ date('Y') }} Claver Student Data System.
        </p>

        <span>Student Management</span>

    </footer>

</div>

@endsection
