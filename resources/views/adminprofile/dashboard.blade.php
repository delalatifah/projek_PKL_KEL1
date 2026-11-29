
@extends('layouts.admin')

@section('title', 'Dashboard')
@section('breadcrumb', 'Pages / Dashboard')
@section('page_title', 'Dashboard Overview')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}">
@endpush

@section('content')

    <!-- WELCOME -->
    <section class="welcome-card">
        <div class="welcome-text">
            <span class="welcome-tag">ADMINISTRATOR PANEL</span>

            <h1>
                Selamat Datang Kembali!
                <span class="wave-emoji">👋</span>
            </h1>

            <p>
                Kelola informasi profil sekolah dengan mudah melalui
                dashboard administrator.
            </p>

            <div class="welcome-date">
                <i class="fa-regular fa-calendar-check"></i>
                <span id="welcome-day">Hari ini</span>
            </div>
        </div>

        <div class="welcome-illustration">
            <i class="fa-solid fa-school"></i>
            <i class="fa-solid fa-graduation-cap cap-icon"></i>
            <span class="circle-decoration"></span>
        </div>
    </section>


    <!-- CHART & STATISTIK -->
    <section class="statistics-section">

        <div class="section-heading">
            <div>
                <span class="section-subtitle">RINGKASAN DATA</span>
                <h2>Statistik Website</h2>
            </div>

            <span class="live-status">
                <span></span> Data Real-time
            </span>
        </div>


        <!-- GRAFIK PENAMBAHAN DATA -->
        <div class="chart-card">

            <div class="chart-header">
                <div>
                    <h3>Statistik Penambahan Data</h3>
                    <p id="chartDescription">
                        Persentase penambahan data minggu ini
                    </p>
                </div>

                <select class="chart-filter" id="chartFilter">
                    <option value="minggu">Minggu Ini</option>
                    <option value="bulan">Bulan Ini</option>
                </select>
            </div>

            <!-- PERSENTASE -->
            <div class="chart-percentage">
                <h2 id="percentageValue">0%</h2>
                <span id="percentageLabel">
                    Dibandingkan periode sebelumnya
                </span>
            </div>

            <!-- GRAFIK -->
            <div class="chart-container">
                <canvas id="visitorChart"></canvas>
            </div>

        </div>


        <!-- GRID STATISTIK -->
        <div class="stats-grid">

            <!-- PROFIL -->
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon purple">
                        <i class="fa-solid fa-school"></i>
                    </div>
                    <span class="stat-label">Profil</span>
                </div>

                <h2>{{ $counts['profile'] ?? 0 }}</h2>
                <p>Data Profile Sekolah</p>
            </div>


            <!-- ORGANISASI -->
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon blue">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <span class="stat-label">Organisasi</span>
                </div>

                <h2>{{ $counts['organization'] ?? 0 }}</h2>
                <p>Data Organisasi</p>
            </div>


            <!-- FASILITAS -->
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon orange">
                        <i class="fa-solid fa-building"></i>
                    </div>
                    <span class="stat-label">Fasilitas</span>
                </div>

                <h2>{{ $counts['facility'] ?? 0 }}</h2>
                <p>Data Fasilitas</p>
            </div>


            <!-- EKSTRAKURIKULER -->
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon green">
                        <i class="fa-solid fa-futbol"></i>
                    </div>
                    <span class="stat-label">Ekstrakurikuler</span>
                </div>

                <h2>{{ $counts['extracurricular'] ?? 0 }}</h2>
                <p>Data Ekstrakurikuler</p>
            </div>


            <!-- BERITA -->
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon pink">
                        <i class="fa-solid fa-newspaper"></i>
                    </div>
                    <span class="stat-label">Berita</span>
                </div>

                <h2>{{ $counts['news'] ?? 0 }}</h2>
                <p>Artikel dan Berita</p>
            </div>


            <!-- GALERI -->
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon cyan">
                        <i class="fa-solid fa-images"></i>
                    </div>
                    <span class="stat-label">Galeri</span>
                </div>

                <h2>{{ $counts['gallery'] ?? 0 }}</h2>
                <p>Foto Kegiatan</p>
            </div>


            <!-- PRESTASI -->
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon gold">
                        <i class="fa-solid fa-trophy"></i>
                    </div>
                    <span class="stat-label">Prestasi</span>
                </div>

                <h2>{{ $counts['achievement'] ?? 0 }}</h2>
                <p>Data Prestasi Sekolah</p>
            </div>

        </div>

    </section>


    <!-- BOTTOM CONTENT -->
    <section class="bottom-grid">

        <!-- LOKASI SEKOLAH -->
        <div class="content-card location-card">

            <div class="card-heading">
                <div>
                    <span class="section-subtitle">LOKASI SEKOLAH</span>
                    <h3>Live Location</h3>
                </div>

                <span class="location-badge">
                    <i class="fa-solid fa-location-dot"></i>
                    Lokasi
                </span>
            </div>

            <div class="map-container">
                <iframe
                    src="https://maps.google.com/maps?q={{ urlencode($schoolAddress ?? 'SDN 8 Panjalu, Ciamis') }}&output=embed"
                    loading="lazy"
                    allowfullscreen>
                </iframe>
            </div>

            <div class="location-info">
                <div class="location-pin">
                    <i class="fa-solid fa-location-dot"></i>
                </div>

                <div>
                    <strong>Lokasi Sekolah</strong>
                    <p>
                        {{ $schoolAddress ?? 'Jl. Pendidikan No. 8, Panjalu' }}
                    </p>
                </div>
            </div>

        </div>


        <!-- FITUR CEPAT -->
        <div class="content-card quick-card">

            <div class="card-heading">
                <div>
                    <span class="section-subtitle">AKSES CEPAT</span>
                    <h3>Quick Actions</h3>
                </div>

                <i class="fa-solid fa-bolt quick-heading-icon"></i>
            </div>

            <div class="quick-list">

                <a href="{{ url('/web-profile/berita/create') }}" class="quick-item">
                    <div class="quick-icon quick-purple">
                        <i class="fa-solid fa-plus"></i>
                    </div>

                    <div>
                        <strong>Tambah Berita</strong>
                        <small>Buat artikel terbaru</small>
                    </div>

                    <i class="fa-solid fa-chevron-right arrow"></i>
                </a>


                <a href="{{ url('/web-profile/galeri/create') }}" class="quick-item">
                    <div class="quick-icon quick-blue">
                        <i class="fa-solid fa-image"></i>
                    </div>

                    <div>
                        <strong>Tambah Galeri</strong>
                        <small>Upload foto kegiatan</small>
                    </div>

                    <i class="fa-solid fa-chevron-right arrow"></i>
                </a>


                <a href="{{ url('/web-profile/prestasi/create') }}" class="quick-item">
                    <div class="quick-icon quick-orange">
                        <i class="fa-solid fa-award"></i>
                    </div>

                    <div>
                        <strong>Tambah Prestasi</strong>
                        <small>Kelola prestasi sekolah</small>
                    </div>

                    <i class="fa-solid fa-chevron-right arrow"></i>
                </a>


                <a href="{{ url('/web-profile/fasilitas/create') }}" class="quick-item">
                    <div class="quick-icon quick-green">
                        <i class="fa-solid fa-building"></i>
                    </div>

                    <div>
                        <strong>Tambah Fasilitas</strong>
                        <small>Tambahkan fasilitas baru</small>
                    </div>

                    <i class="fa-solid fa-chevron-right arrow"></i>
                </a>

            </div>

        </div>

    </section>


    <!-- FOOTER -->
    <footer class="dashboard-footer">
        <p>
            © {{ date('Y') }} SDN 8 Panjalu. All Rights Reserved.
        </p>

        <span>
            Made with <i class="fa-solid fa-heart"></i> for Education
        </span>
    </footer>

@endsection


<!-- STYLE -->
@push('styles')
<style>

    .wave-emoji {
        display: inline-block;
        animation: wave-animation 2.5s infinite;
        transform-origin: 70% 70%;
    }

    @keyframes wave-animation {
        0% { transform: rotate(0deg); }
        10% { transform: rotate(14deg); }
        20% { transform: rotate(-8deg); }
        30% { transform: rotate(14deg); }
        40% { transform: rotate(-4deg); }
        50% { transform: rotate(10deg); }
        60% { transform: rotate(0deg); }
        100% { transform: rotate(0deg); }
    }

    .chart-percentage {
        margin: 15px 0 5px;
    }

    .chart-percentage h2 {
        font-size: 32px;
        font-weight: 800;
        color: #249c9b;
        margin: 0 0 5px;
    }

    .chart-percentage span {
        font-size: 12px;
        color: #718387;
    }

</style>
@endpush


<!-- SCRIPT -->
@push('scripts')

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const canvas = document.getElementById('visitorChart');

    if (!canvas) return;

    const ctx = canvas.getContext('2d');

    const filter = document.getElementById('chartFilter');
    const percentageValue = document.getElementById('percentageValue');
    const percentageLabel = document.getElementById('percentageLabel');
    const chartDescription = document.getElementById('chartDescription');

    // DATA DARI DATABASE
    const chartData = {
        minggu: {
            labels: @json($weeklyLabels ?? []),
            values: @json($weeklyValues ?? []),
            percentage: @json($weeklyPercentage ?? 0)
        },

        bulan: {
            labels: @json($monthlyLabels ?? []),
            values: @json($monthlyValues ?? []),
            percentage: @json($monthlyPercentage ?? 0)
        }
    };

    // GRADASI WARNA
    let gradient = ctx.createLinearGradient(0, 0, 0, 400);

    gradient.addColorStop(0, 'rgba(36, 156, 155, 0.4)');
    gradient.addColorStop(1, 'rgba(36, 156, 155, 0.0)');


    // MEMBUAT GRAFIK
    const chart = new Chart(ctx, {

        type: 'line',

        data: {
            labels: chartData.minggu.labels,

            datasets: [{
                label: 'Jumlah Data Ditambahkan',
                data: chartData.minggu.values,

                borderColor: '#249c9b',
                backgroundColor: gradient,

                borderWidth: 3,
                tension: 0.4,
                fill: true,

                pointBackgroundColor: '#dff6f3',
                pointBorderColor: '#249c9b',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    display: false
                }
            },

            scales: {
                y: {
                    beginAtZero: true,

                    ticks: {
                        precision: 0,
                        color: '#9ca3af'
                    },

                    grid: {
                        color: '#f3f4f6',
                        drawBorder: false
                    }
                },

                x: {
                    grid: {
                        display: false
                    },

                    ticks: {
                        color: '#9ca3af'
                    }
                }
            }
        }

    });


    // MENGUBAH DATA GRAFIK
    function updateChart(period) {

        const selected = chartData[period];

        chart.data.labels = selected.labels;
        chart.data.datasets[0].data = selected.values;

        chart.update();

        const percentage = Number(selected.percentage);

        percentageValue.textContent =
            (percentage > 0 ? '+' : '') + percentage + '%';

        percentageValue.style.color =
            percentage > 0 ? '#249c9b' :
            percentage < 0 ? '#f27670' :
            '#192f37';

        if (period === 'minggu') {

            chartDescription.textContent =
                'Persentase penambahan data minggu ini';

        } else {

            chartDescription.textContent =
                'Persentase penambahan data bulan ini';

        }

        percentageLabel.textContent =
            'Dibandingkan periode sebelumnya';

    }


    // FILTER MINGGU DAN BULAN
    filter.addEventListener('change', function () {
        updateChart(this.value);
    });


    // TAMPILAN AWAL
    updateChart('minggu');

});
</script>

@endpush
