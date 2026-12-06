@extends('layouts.admin-claver')

@section('title', 'Dashboard Utama')
@section('page_title', 'Dashboard Utama')
@section('page_subtitle', 'Ringkasan data akademik dan operasional sekolah')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/beranda-admin.css') }}">
@endpush

@section('content')
<div class="claver-dashboard">

    {{-- 1. HERO WELCOME BANNER --}}
    <section class="welcome-banner anim-fade-up" style="--delay: 0.05s;">
        <div class="welcome-bg-orb orb-1"></div>
        <div class="welcome-bg-orb orb-2"></div>

        <div class="welcome-content">
            <h1>
                Selamat Datang Kembali, {{ Auth::user()->name ?? 'Administrator' }}!
                <span class="wave" aria-hidden="true">👋</span>
            </h1>
            <p>Pantau perkembangan jumlah siswa, tenaga pengajar, dan struktur kelas secara real-time.</p>

            <div class="system-status-pill">
                <span class="status-dot pulse-green"></span>
                <span>Status Sistem: Optimal</span>
            </div>
        </div>
    </section>

    {{-- 2. RINGKASAN DATA MASTER --}}
    <section class="summary-section anim-fade-up" style="--delay: 0.12s;">
        <div class="section-header">
            <h2>Ringkasan Data Master</h2>
            <span class="live-badge">
                <span class="live-dot pulse-teal"></span> Live Data
            </span>
        </div>

        <div class="kpi-grid">
            {{-- KARTU 1: TOTAL SISWA AKTIF --}}
            <div class="kpi-card anim-fade-up" style="--delay: 0.16s;">
                <div class="kpi-icon purple">
                    <i class="fa-solid fa-arrow-up"></i>
                </div>
                <div class="kpi-value count-up" data-target="{{ $totalSiswa ?? 0 }}">
                    {{ number_format($totalSiswa ?? 0, 0, ',', '.') }}
                </div>
                <div class="kpi-label">Total Siswa Aktif</div>
            </div>

            {{-- KARTU 2: TOTAL GURU & STAF --}}
            <div class="kpi-card anim-fade-up" style="--delay: 0.22s;">
                <div class="kpi-icon blue">
                    <i class="fa-solid fa-circle-info"></i>
                </div>
                <div class="kpi-value count-up" data-target="{{ $totalGuru ?? 0 }}">
                    {{ number_format($totalGuru ?? 0, 0, ',', '.') }}
                </div>
                <div class="kpi-label">Total Guru & Staf</div>
            </div>

            {{-- KARTU 3: ROMBONGAN BELAJAR --}}
            <div class="kpi-card anim-fade-up" style="--delay: 0.28s;">
                <div class="kpi-icon orange">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <div class="kpi-value count-up" data-target="{{ $totalKelas ?? 0 }}">
                    {{ number_format($totalKelas ?? 0, 0, ',', '.') }}
                </div>
                <div class="kpi-label">Rombongan Belajar</div>
            </div>

            {{-- KARTU 4: TAHUN AJARAN --}}
            <div class="kpi-card anim-fade-up" style="--delay: 0.34s;">
                <div class="kpi-icon green">
                    <i class="fa-regular fa-calendar"></i>
                </div>
                <div class="kpi-value">{{ $tahunAjaran ?? '2026/2027' }}</div>
                <div class="kpi-label">Tahun Ajaran</div>
            </div>
        </div>
    </section>

    {{-- 3. BOTTOM GRID: GRAFIK & AKSI CEPAT --}}
    <section class="analytics-grid anim-fade-up" style="--delay: 0.40s;">

        {{-- KIRI: GRAFIK PERTUMBUHAN SISWA --}}
        <div class="panel-card chart-panel">
            <div class="panel-header">
                <div>
                    <h3>Statistik Pertumbuhan Siswa</h3>
                    <p>Perkembangan jumlah peserta didik per tahun ajaran</p>
                </div>

                <select class="year-select" id="chartFilter" aria-label="Pilih Tahun Statistik">
                    <option value="current">{{ date('Y') }}</option>
                    <option value="previous">{{ date('Y') - 1 }}</option>
                </select>
            </div>

            <div class="chart-wrapper">
                <canvas id="studentGrowthChart"></canvas>
            </div>
        </div>

        {{-- KANAN: AKSI CEPAT --}}
        <div class="panel-card quick-panel">
            <div class="panel-header">
                <div>
                    <h3>Aksi Cepat</h3>
                    <p>Pintasan pengelolaan data utama</p>
                </div>
            </div>

            <div class="quick-actions-list">
                {{-- AKSI 1: TAMBAH SISWA BARU --}}
                <a href="{{ route('adminclaver.siswa.create') }}" class="action-item">
                    <div class="action-icon purple">
                        <i class="fa-solid fa-plus"></i>
                    </div>
                    <div class="action-text">
                        <strong>Tambah Siswa Baru</strong>
                        <span>Registrasi peserta didik baru</span>
                    </div>
                    <i class="fa-solid fa-chevron-right action-arrow"></i>
                </a>

                {{-- AKSI 2: TAMBAH DATA GURU --}}
                <a href="{{ route('adminclaver.gtk.create') }}" class="action-item">
                    <div class="action-icon blue">
                        <i class="fa-solid fa-circle-info"></i>
                    </div>
                    <div class="action-text">
                        <strong>Tambah Data Guru</strong>
                        <span>Input tenaga pengajar baru</span>
                    </div>
                    <i class="fa-solid fa-chevron-right action-arrow"></i>
                </a>

                {{-- AKSI 3: KELOLA ROMBEL --}}
                <a href="{{ route('adminclaver.kelas.index') }}" class="action-item">
                    <div class="action-icon green">
                        <i class="fa-solid fa-book-open"></i>
                    </div>
                    <div class="action-text">
                        <strong>Kelola Rombel</strong>
                        <span>Atur pembagian kelas siswa</span>
                    </div>
                    <i class="fa-solid fa-chevron-right action-arrow"></i>
                </a>

                {{-- AKSI 4: LIHAT DATA SISWA --}}
                <a href="{{ route('adminclaver.siswa.index') }}" class="action-item highlighted">
                    <div class="action-icon teal">
                        <i class="fa-regular fa-user"></i>
                    </div>
                    <div class="action-text">
                        <strong>Lihat Data Siswa</strong>
                        <span>Lihat daftar seluruh siswa</span>
                    </div>
                    <i class="fa-solid fa-chevron-right action-arrow"></i>
                </a>
            </div>
        </div>

    </section>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. ANIMASI COUNTER ANGKA KPI
    document.querySelectorAll('.count-up').forEach(el => {
        const target = parseInt(el.dataset.target || '0', 10);
        if (target <= 0) return;

        const duration = 900;
        const startTime = performance.now();

        function updateCounter(now) {
            const elapsed = now - startTime;
            const progress = Math.min(elapsed / duration, 1);
            // Ease-out cubic
            const eased = 1 - Math.pow(1 - progress, 3);
            const current = Math.round(eased * target);
            el.textContent = current.toLocaleString('id-ID');

            if (progress < 1) {
                requestAnimationFrame(updateCounter);
            }
        }
        requestAnimationFrame(updateCounter);
    });

    // 2. GRAFIK PERTUMBUHAN SISWA
    const canvas = document.getElementById('studentGrowthChart');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    const gradient = ctx.createLinearGradient(0, 0, 0, 260);
    gradient.addColorStop(0, 'rgba(20, 121, 107, 0.24)');
    gradient.addColorStop(1, 'rgba(20, 121, 107, 0.01)');

    const chartLabels = @json($chartLabels ?? []);
    const chartValues = @json($chartValues ?? []);

    const datasets = {
        current: {
            labels: chartLabels.length > 0
                ? chartLabels
                : ['2020', '2021', '2022', '2023', '2024', '2025', '2026'],
            values: chartValues.length > 0
                ? chartValues
                : [110, 128, 127, 152, 168, 185, 198]
        },
        previous: {
            labels: ['2019', '2020', '2021', '2022', '2023', '2024', '2025'],
            values: [98, 110, 128, 127, 152, 168, 185]
        }
    };

    const chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: datasets.current.labels,
            datasets: [{
                label: 'Jumlah Siswa',
                data: datasets.current.values,
                borderColor: '#14796B',
                backgroundColor: gradient,
                borderWidth: 2.5,
                fill: true,
                tension: 0.25,
                pointRadius: 4,
                pointHoverRadius: 7,
                pointBackgroundColor: '#ffffff',
                pointBorderColor: '#14796B',
                pointBorderWidth: 2.5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: {
                duration: 950,
                easing: 'easeOutQuart'
            },
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0F172A',
                    titleFont: { family: 'DM Sans', size: 12 },
                    bodyFont: { family: 'DM Sans', size: 13, weight: 'bold' },
                    padding: 10,
                    cornerRadius: 8,
                    displayColors: false,
                    callbacks: {
                        label: (context) => `${context.parsed.y} Siswa`
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: '#94A3B8',
                        font: { family: 'DM Sans', size: 11 }
                    },
                    grid: {
                        color: '#F1F5F9',
                        drawTicks: false
                    },
                    border: { display: true, color: '#E2E8F0' }
                },
                x: {
                    ticks: {
                        color: '#64748B',
                        font: { family: 'DM Sans', size: 11, weight: '600' }
                    },
                    grid: { display: false },
                    border: { display: true, color: '#E2E8F0' }
                }
            }
        }
    });

    document.getElementById('chartFilter')?.addEventListener('change', function () {
        const selected = datasets[this.value];
        if (!selected) return;
        chart.data.labels = selected.labels;
        chart.data.datasets[0].data = selected.values;
        chart.update();
    });
});
</script>
@endpush