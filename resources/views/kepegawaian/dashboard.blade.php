@extends('layouts.kepegawaian-claver')

@section('title', 'Dashboard Kepegawaian & SDM')
@section('page_title', 'Dashboard Kepegawaian & SDM')
@section('page_subtitle', 'Ringkasan PTK aktif, komposisi status kepegawaian, dan data guru')

@section('topbar_extra')
    <div class="active-period-pill">
        <span class="period-dot"></span>
        <span>Periode Aktif: {{ $periodeText }}</span>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/dashboard.css') }}">
@endpush

@section('content')
<div class="kpg-dashboard">

    {{-- ==================== 1. KARTU KPI ATAS ==================== --}}
    <section class="kpg-kpi-grid anim-fade-up" style="--delay: 0.04s;">
        {{-- KARTU 1: TOTAL PTK AKTIF --}}
        <div class="kkpi-card">
            <div class="kkpi-icon teal">
                <i class="fa-regular fa-user"></i>
            </div>
            <div class="kkpi-body">
                <span class="kkpi-label">Total PTK Aktif</span>
                <strong class="kkpi-value">{{ $totalPtk }} PTK</strong>
                <span class="kkpi-note teal">{{ $ptkBaruNote ?? ($totalPtk . ' PTK terdata aktif') }}</span>
            </div>
        </div>

        {{-- KARTU 2: PENDIDIK / GURU --}}
        <div class="kkpi-card">
            <div class="kkpi-icon blue">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <div class="kkpi-body">
                <span class="kkpi-label">Pendidik / Guru</span>
                <strong class="kkpi-value">{{ $totalGuru }} Guru</strong>
                <span class="kkpi-note blue">{{ $sertifikasi }} Bersertifikat Pendidik (Serdik)</span>
            </div>
        </div>

        {{-- KARTU 3: TENAGA KEPENDIDIKAN --}}
        <div class="kkpi-card">
            <div class="kkpi-icon amber">
                <i class="fa-solid fa-briefcase"></i>
            </div>
            <div class="kkpi-body">
                <span class="kkpi-label">Tenaga Kependidikan</span>
                <strong class="kkpi-value">{{ $totalTendik }} Tendik</strong>
                <span class="kkpi-note amber">TU, Pustakawan, Laboran &amp; Layanan</span>
            </div>
        </div>

        {{-- KARTU 4: JATUH TEMPO (60 HARI) --}}
        <div class="kkpi-card alert-highlight">
            <div class="kkpi-icon red">
                <i class="fa-regular fa-clock"></i>
            </div>
            <div class="kkpi-body">
                <span class="kkpi-label">Jatuh Tempo (60 Hari)</span>
                <strong class="kkpi-value text-red">{{ $jatuhTempoCount }} PTK</strong>
                <span class="kkpi-note red">{{ $jatuhTempoRingkasan ?? ($jatuhTempoCount . ' pengingat administrasi') }}</span>
            </div>
        </div>
    </section>

    {{-- ==================== 2. DATA GURU & DONUT KOMPOSISI ==================== --}}
    <section class="kpg-middle-grid">

        {{-- KIRI: DATA GURU --}}
        <div class="kpg-panel-card anim-fade-up" style="--delay: 0.10s;">
            <div class="panel-head-row">
                <h2>Data Guru</h2>
                <a href="{{ Route::has('adminclaver.gtk.index') ? route('adminclaver.gtk.index') : '#' }}" class="btn-lihat-semua">
                    Lihat Semua
                </a>
            </div>

            <div class="reminder-list">
                @forelse($reminders as $rem)
                    <div class="reminder-row {{ $rem['theme'] }}">
                        <div class="rem-left">
                            <div class="rem-avatar {{ $rem['theme'] }}">{{ $rem['inisial'] }}</div>
                            <div class="rem-info">
                                <strong>{{ $rem['nama'] }}</strong>
                                <span>{{ $rem['detail'] }}</span>
                            </div>
                        </div>

                        <div class="rem-right">
                            <span class="rem-badge {{ $rem['theme'] }}">{{ $rem['badge'] }}</span>
                            <a href="{{ $rem['url'] ?? (Route::has('adminclaver.gtk.index') ? route('adminclaver.gtk.index') : '#') }}"
                               class="rem-action {{ $rem['theme'] }}">
                                {{ $rem['aksi'] }}
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="reminder-row teal">
                        <div class="rem-info">
                            <strong>Belum ada data guru</strong>
                            <span>Data guru akan tampil otomatis setelah data master guru ditambahkan atau diimpor</span>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- KANAN: KOMPOSISI STATUS PTK (DONUT CHART) --}}
        <div class="kpg-panel-card anim-fade-up" style="--delay: 0.15s;">
            <div class="panel-head-col">
                <h2>Komposisi Status PTK</h2>
                <p>Proporsi status kepegawaian dari total {{ $totalPtk }} PTK</p>
            </div>

            <div class="donut-wrapper">
                <canvas id="ptkCompositionChart"></canvas>
                <div class="donut-center-label">
                    <strong>{{ $totalPtk }}</strong>
                    <span>Total PTK</span>
                </div>
            </div>

            <div class="status-legend-list">
                <div class="legend-pill">
                    <div class="leg-left">
                        <span class="ldot teal"></span>
                        <span>PNS (Pegawai Negeri Sipil)</span>
                    </div>
                    <strong class="lval teal">{{ $pns }} PTK ({{ $persenPns }}%)</strong>
                </div>

                <div class="legend-pill">
                    <div class="leg-left">
                        <span class="ldot blue"></span>
                        <span>PPPK (P3K Guru &amp; Tendik)</span>
                    </div>
                    <strong class="lval blue">{{ $pppk }} PTK ({{ $persenPppk }}%)</strong>
                </div>

                <div class="legend-pill">
                    <div class="leg-left">
                        <span class="ldot amber"></span>
                        <span>GTY / PTY / Honorer Sekolah</span>
                    </div>
                    <strong class="lval amber">{{ $honorer }} PTK ({{ $persenHonorer }}%)</strong>
                </div>
            </div>
        </div>

    </section>

    {{-- ==================== 3. AKTIVITAS & PERUBAHAN DATA TERBARU ==================== --}}
    <section class="kpg-panel-card anim-fade-up" style="--delay: 0.20s;">
        <div class="panel-head-row mb-16">
            <div>
                <h2>Aktivitas &amp; Perubahan Data Kepegawaian Terbaru</h2>
                <p class="panel-sub">Log pembaruan data PTK, pengesahan SK mutasi, dan sinkronisasi Excel terakhir</p>
            </div>

            <div class="panel-head-actions">
                <a href="{{ Route::has('kepegawaian.excel.index') ? route('kepegawaian.excel.index') : '#' }}" class="btn-outline-teal">
                    Import Excel PTK
                </a>
                <a href="{{ Route::has('adminclaver.gtk.create') ? route('adminclaver.gtk.create') : '#' }}" class="btn-solid-teal">
                    + Tambah PTK Baru
                </a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="kpg-activity-table">
                <thead>
                    <tr>
                        <th>NAMA PTK</th>
                        <th>JENIS AKTIVITAS</th>
                        <th>KETERANGAN / NOMOR SK</th>
                        <th class="text-right">WAKTU</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($aktivitas as $act)
                        <tr>
                            <td class="td-nama">{{ $act['nama'] }}</td>
                            <td>
                                <span class="act-badge {{ $act['theme'] }}">{{ $act['jenis'] }}</span>
                            </td>
                            <td class="td-ket">{{ $act['keterangan'] }}</td>
                            <td class="td-waktu text-right">{{ $act['waktu'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="td-ket" style="text-align: center;">
                                Belum ada aktivitas perubahan data kepegawaian terbaru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('ptkCompositionChart');
    if (!canvas) return;

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: ['PNS', 'PPPK', 'GTY / PTY / Honorer'],
            datasets: [{
                data: [{{ $pns }}, {{ $pppk }}, {{ $honorer }}],
                backgroundColor: ['#14796B', '#2563EB', '#F59E0B'],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '74%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0F172A',
                    padding: 10,
                    cornerRadius: 8
                }
            }
        }
    });
});
</script>
@endpush