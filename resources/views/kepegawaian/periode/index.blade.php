@extends('layouts.kepegawaian-claver')

@section('title', 'Periode Tugas & SK Semester')
@section('page_title', 'Periode Tugas & SK Semester')
@section('page_subtitle', 'Acuan periode tahun ajaran aktif yang tersinkronisasi dari pengaturan Admin Claver')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/periode_index.css') }}">
@endpush

@section('content')
<div class="kpg-periode-page">

    {{-- ==================== 1. BANNER PERIODE AKTIF ==================== --}}
    <section class="kp-active-banner anim-fade-up" style="--delay: 0.04s;">
        <div class="kp-banner-left">
            <div class="kp-banner-meta-top">
                <span class="kp-badge-aktif">PERIODE AKTIF</span>
                <span class="kp-sk-number">No. SK: {{ $periodeAktif['no_sk'] }}</span>
            </div>

            <h2 class="kp-banner-title">{{ $periodeAktif['judul'] }}</h2>

            <p class="kp-banner-desc">
                {{ $periodeAktif['masa_berlaku'] }} &bull; {{ $periodeAktif['ringkasan_ptk'] }}
            </p>
        </div>

        <div class="kp-banner-actions">
            <a href="{{ route('kepegawaian.guru.index') }}" class="btn-kp-solid">
                Lihat Penugasan PTK
            </a>
        </div>
    </section>

    {{-- ==================== 2. TABEL DAFTAR PERIODE (READ-ONLY) ==================== --}}
    <section class="kp-table-card anim-fade-up" style="--delay: 0.10s;">
        <div class="kp-card-header">
            <div>
                <h3>Daftar Tahun Ajaran &amp; SK Pembagian Tugas</h3>
                <p>Data tahun ajaran dan status aktif dikelola secara terpusat melalui panel Admin Claver</p>
            </div>

            <form method="GET" action="{{ route('kepegawaian.periode.index') }}" class="kp-search-form">
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari tahun ajaran / semester..."
                       autocomplete="off">
            </form>
        </div>

        <div class="table-responsive">
            <table class="kp-table">
                <thead>
                    <tr>
                        <th>PERIODE &amp; SEMESTER</th>
                        <th>NOMOR SK TUGAS</th>
                        <th>RENTANG TANGGAL</th>
                        <th class="text-center">STATUS</th>
                        <th class="text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($daftarPeriode as $row)
                        <tr>
                            <td>
                                <div class="kp-col-title">{{ $row['judul'] }}</div>
                                <div class="kp-col-sub {{ $row['status'] === 'aktif' ? 'text-teal' : '' }}">
                                    {{ $row['sub_info'] }}
                                </div>
                            </td>

                            <td>
                                <span class="kp-sk-cell {{ $row['status'] === 'terjadwal' ? 'muted' : ($row['status'] === 'aktif' ? 'bold' : '') }}">
                                    {{ $row['no_sk'] }}
                                </span>
                            </td>

                            <td class="kp-date-cell">
                                {{ $row['rentang'] }}
                            </td>

                            <td class="text-center">
                                @if($row['status'] === 'terjadwal')
                                    <span class="kp-status-pill amber">Terjadwal</span>
                                @elseif($row['status'] === 'aktif')
                                    <span class="kp-status-pill green">Aktif ✓</span>
                                @else
                                    <span class="kp-status-pill gray">Selesai / Arsip</span>
                                @endif
                            </td>

                            <td class="text-right">
                                <div class="kp-action-group">
                                    <a href="{{ route('kepegawaian.periode.show', $row['id']) }}" class="kp-link-action">
                                        {{ $row['status'] === 'arsip' ? 'Lihat Arsip SK' : 'Detail SK' }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="kp-empty-row">
                                Belum ada data Tahun Ajaran yang terdaftar di Admin Claver.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="kp-table-footer">
            <span class="kp-footer-count">
                Menampilkan {{ count($daftarPeriode) }} periode tahun ajaran dari Admin Claver
            </span>
        </div>
    </section>

</div>
@endsection