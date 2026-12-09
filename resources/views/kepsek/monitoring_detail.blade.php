@extends('layouts.kepsek')

@section('title', 'Detail Rombel Tingkat Kelas ' . $tingkat . ' — Claver')
@section('page_title', 'Detail Monitoring Tingkat Kelas ' . $tingkat . ' (' . $fase . ')')
@section('page_subtitle', 'Rincian rombongan belajar, wali kelas bertugas, dan daftar peserta didik per kelas')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepsek/kepsek_monitoring.css') }}">
@endpush

@section('content')
<div class="kp-mon-detail-top">
    <a href="{{ route('kepsek.monitoring') }}" class="kp-mon-btn-back">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Kembali ke Kartu Rombel</span>
    </a>
</div>

{{-- RINGKASAN TINGKAT --}}
<section class="kp-mon-detail-stats">
    <div class="kp-mon-stat-card">
        <span>Total Peserta Didik</span>
        <strong>{{ (int) $totalSiswa }} Siswa</strong>
    </div>
    <div class="kp-mon-stat-card">
        <span>Komposisi Laki-laki &amp; Perempuan</span>
        <strong>{{ (int) $lakiCnt }} L &bull; {{ (int) $perempCnt }} P</strong>
    </div>
    <div class="kp-mon-stat-card">
        <span>Kelengkapan Data Pokok</span>
        <strong>{{ (int) $validCnt }} / {{ (int) $totalSiswa }} Valid</strong>
    </div>
</section>

{{-- DAFTAR WALI KELAS ROMBEL --}}
<section class="kp-mon-main-card" style="margin-bottom: 18px;">
    <h3 class="kp-mon-sec-title">Wali Kelas Bertugas — Tingkat {{ $tingkat }}</h3>
    <div class="kp-mon-wali-chips">
        @foreach($waliList as $w)
            <a href="{{ route('kepsek.monitoring.show', ['tingkat' => $tingkat, 'rombel' => $w['kelas']]) }}"
               class="kp-mon-wali-chip {{ strtolower($fRombel) === strtolower($w['kelas']) ? 'active' : '' }}">
                <strong>{{ $w['kelas'] }}</strong>
                <span>{{ $w['wali'] }}</span>
            </a>
        @endforeach
    </div>
</section>

{{-- TABEL PESERTA DIDIK DI TINGKAT TERSEBUT --}}
<section class="kp-mon-main-card">
    <div class="kp-mon-toolbar" style="margin-bottom: 14px;">
        <form method="GET" action="{{ route('kepsek.monitoring.show', ['tingkat' => $tingkat]) }}" class="kp-mon-filters">
            <input type="text"
                   name="q"
                   value="{{ request('q') }}"
                   placeholder="Cari nama siswa atau NISN..."
                   class="kp-mon-search-input">

            <select name="rombel" class="kp-mon-select" onchange="this.form.submit()">
                <option value="">Semua Rombel Tingkat {{ $tingkat }}</option>
                @foreach($waliList as $w)
                    <option value="{{ $w['kelas'] }}" {{ strtolower($fRombel) === strtolower($w['kelas']) ? 'selected' : '' }}>
                        Rombel {{ $w['kelas'] }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="kp-mon-btn-filter">Cari</button>
            <a href="{{ route('kepsek.monitoring.show', ['tingkat' => $tingkat]) }}" class="kp-mon-btn-reset">Reset</a>
        </form>
    </div>

    <div class="kp-mon-table-wrap">
        <table class="kp-mon-table">
            <thead>
                <tr>
                    <th>NO</th>
                    <th>NAMA PESERTA DIDIK</th>
                    <th>NISN</th>
                    <th>ROMBEL</th>
                    <th>L/P</th>
                    <th>VALIDASI DATA</th>
                </tr>
            </thead>
            <tbody>
                @forelse($mappedSiswa as $i => $s)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td><strong>{{ $s['nama'] }}</strong></td>
                        <td class="mono">{{ $s['nisn'] }}</td>
                        <td><span class="kp-mon-kls-pill">{{ $s['kelas'] }}</span></td>
                        <td>{{ $s['jk'] }}</td>
                        <td>
                            <span class="kp-mon-valid-badge {{ $s['is_valid'] ? 'ok' : 'warn' }}">
                                {{ $s['is_valid'] ? 'Valid' : 'Cek Data' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center; padding:28px; color:#94A3B8;">
                            Belum ada data peserta didik pada tingkat/rombel ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection