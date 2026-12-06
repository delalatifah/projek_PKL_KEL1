@extends('layouts.admin')

@section('title', 'Dashboard Kepegawaian | CLAVER')
@section('breadcrumb', 'Pages / Kepegawaian / Dashboard')
@section('page_title', 'Dashboard Kepegawaian')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/beranda-kepegawaian.css') }}">
@endpush

@section('content')

<div class="kepegawaian-dashboard">

    {{-- WELCOME --}}
    <section class="kep-welcome">
        <div class="welcome-text">
            <span class="welcome-label">PERSONNEL MANAGEMENT SYSTEM</span>
            <h2>
                Selamat Datang,
                {{ Auth::user()->name ?? 'Admin Kepegawaian' }}!
            </h2>
            <p>
                Kelola informasi guru dan tenaga kependidikan
                secara terstruktur dalam satu sistem.
            </p>
            <a href="#" class="welcome-button">
                <i class="fas fa-user-plus"></i>
                Data Pegawai
            </a>
        </div>

        <div class="welcome-icon">
            <i class="fas fa-user-tie"></i>
        </div>
    </section>

    {{-- STATISTIK PEGAWAI --}}
    <div class="section-heading">
        <div>
            <span class="section-subtitle">RINGKASAN KEPEGAWAIAN</span>
            <h3>Statistik Pegawai</h3>
        </div>
        <i class="fas fa-users"></i>
    </div>

    <div class="kep-stats">

        <div class="kep-stat-card">
            <div class="stat-icon purple">
                <i class="fas fa-user-tie"></i>
            </div>
            <div>
                <span>Total Pegawai</span>
                <h2>{{ $totalPegawai ?? 0 }}</h2>
                <small>Seluruh tenaga kerja</small>
            </div>
        </div>

        <div class="kep-stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>
            <div>
                <span>Jumlah Guru</span>
                <h2>{{ $totalGuru ?? 0 }}</h2>
                <small>Tenaga pendidik</small>
            </div>
        </div>

        <div class="kep-stat-card">
            <div class="stat-icon orange">
                <i class="fas fa-users"></i>
            </div>
            <div>
                <span>Tenaga Kependidikan</span>
                <h2>{{ $totalTenagaKependidikan ?? 0 }}</h2>
                <small>Staf sekolah</small>
            </div>
        </div>

        <div class="kep-stat-card">
            <div class="stat-icon green">
                <i class="fas fa-circle-check"></i>
            </div>
            <div>
                <span>Pegawai Aktif</span>
                <h2>{{ $pegawaiAktif ?? 0 }}</h2>
                <small>Status aktif</small>
            </div>
        </div>

        <div class="kep-stat-card">
            <div class="stat-icon pink">
                <i class="fas fa-user-clock"></i>
            </div>
            <div>
                <span>Pegawai Nonaktif</span>
                <h2>{{ $pegawaiNonaktif ?? 0 }}</h2>
                <small>Status nonaktif</small>
            </div>
        </div>

    </div>

    {{-- DATA TERBARU & AKSES CEPAT --}}
    <div class="kep-bottom">

        {{-- DATA PEGAWAI TERBARU --}}
        <div class="kep-card">
            <div class="card-heading">
                <div>
                    <h3>Data Pegawai Terbaru</h3>
                    <p>Daftar guru dan tenaga kependidikan</p>
                </div>
            </div>

            <div class="table-responsive">
                <table class="employee-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Pegawai</th>
                            <th>Jabatan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pegawaiTerbaru ?? [] as $index => $pegawai)
                            <tr>
                                <td>{{ sprintf('%02d', $index + 1) }}</td>
                                <td>{{ $pegawai['nama'] ?? '-' }}</td>
                                <td>{{ $pegawai['jabatan'] ?? '-' }}</td>
                                <td>
                                    <span class="status-badge">
                                        {{ $pegawai['status'] ?? '-' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty-data">
                                    Belum ada data pegawai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <a href="#" class="see-all">
                Lihat Semua Pegawai
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        {{-- AKSES CEPAT --}}
        <div class="kep-card">
            <div class="card-heading">
                <div>
                    <span class="quick-label">AKSES CEPAT</span>
                    <h3>Kelola Kepegawaian</h3>
                </div>
            </div>

            <div class="quick-list">

                <a href="#" class="quick-item">
                    <div class="quick-icon purple">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div class="quick-info">
                        <strong>Tambah Pegawai</strong>
                        <small>Input data pegawai baru</small>
                    </div>
                    <i class="fas fa-chevron-right arrow"></i>
                </a>

                <a href="#" class="quick-item">
                    <div class="quick-icon blue">
                        <i class="fas fa-address-card"></i>
                    </div>
                    <div class="quick-info">
                        <strong>Kelola Biodata</strong>
                        <small>Perbarui informasi pegawai</small>
                    </div>
                    <i class="fas fa-chevron-right arrow"></i>
                </a>

                <a href="#" class="quick-item">
                    <div class="quick-icon green">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <div class="quick-info">
                        <strong>Riwayat Pendidikan</strong>
                        <small>Kelola riwayat pendidikan</small>
                    </div>
                    <i class="fas fa-chevron-right arrow"></i>
                </a>

                <a href="#" class="quick-item">
                    <div class="quick-icon orange">
                        <i class="fas fa-print"></i>
                    </div>
                    <div class="quick-info">
                        <strong>Cetak Laporan Pegawai</strong>
                        <small>Unduh laporan kepegawaian</small>
                    </div>
                    <i class="fas fa-chevron-right arrow"></i>
                </a>

            </div>
        </div>

    </div>

    <div class="kep-footer">
        <p>© {{ date('Y') }} CLAVER - Sistem Informasi Sekolah</p>
        <span>Dashboard Kepegawaian</span>
    </div>

</div>

@endsection