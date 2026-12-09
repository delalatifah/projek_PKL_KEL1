@extends('layouts.kesiswaan')

@section('title', 'Mengelola Tahun Ajaran & Semester SD')
@section('page_title', 'Mengelola Tahun Ajaran & Semester SD')
@section('page_subtitle', 'Tetapkan tahun pelajaran aktif, rentang kalender akademik, dan kunci arsip semester yang telah selesai')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_tahun_ajaran.css') }}">
    <style>
        .ta-search-form {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .ta-btn-search {
            padding: 9.5px 15px;
            border-radius: 10px;
            background: #0F766E;
            color: #FFFFFF;
            border: none;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background-color 0.2s ease, transform 0.15s ease;
        }
        .ta-btn-search:hover {
            background: #0D5E58;
            transform: translateY(-1px);
        }
        .ta-btn-reset {
            padding: 9px 14px;
            border-radius: 10px;
            background: #F1F5F9;
            color: #475569;
            border: 1px solid #CBD5E1;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        .ta-btn-reset:hover {
            background: #E2E8F0;
            color: #0F172A;
        }
        @media (max-width: 640px) {
            .ta-search-form {
                width: 100%;
            }
            .ta-search-form .ta-search-input {
                flex: 1 1 100%;
            }
            .ta-btn-search,
            .ta-btn-reset {
                flex: 1 1 auto;
                justify-content: center;
            }
        }
    </style>
@endpush

@section('content')

@if(session('success'))
    <div style="background:#F0FDFA; border:1px solid #99F6E4; color:#0F766E; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:10px;">
        <i class="fa-solid fa-circle-check"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if(session('error'))
    <div style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:10px;">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span>{{ session('error') }}</span>
    </div>
@endif

@php
    $canCreateTa = \App\Support\RbacHelper::currentUserAllows('tahun_ajaran', 'create');
    $canUpdateTa = \App\Support\RbacHelper::currentUserAllows('tahun_ajaran', 'update');
@endphp

<section class="ta-active-hero">
    <div>
        <span class="ta-hero-eyebrow"><span class="dot"></span> TAHUN AJARAN AKTIF SAAT INI</span>
        <h2 class="ta-hero-title">
            Tahun Pelajaran {{ $taAktif->tahun ?? '2026/2027' }} — Semester {{ $taAktif->semester ?? 'Ganjil' }}
        </h2>
        <p class="ta-hero-period">
            Periode Efektif: <strong>{{ $bannerPeriode }}</strong> • Kurikulum Merdeka (Fase A, B, C)
        </p>
        <p class="ta-hero-sync">
            Terhubung dengan {{ $jmlRombelAktif }} Rombongan Belajar SD, {{ $jmlSiswaAktif }} Peserta Didik Aktif, dan {{ $jmlGtkAktif }} GTK (Kepegawaian & Admin)
        </p>
    </div>

    <div class="ta-hero-actions">
        @if($canCreateTa)
            <a href="{{ route('kesiswaan.tahun_ajaran.create') }}" class="ta-btn-primary">
                <i class="fa-solid fa-plus"></i>
                <span>Buat Tahun Ajaran Baru</span>
            </a>
        @endif

        @if($canUpdateTa)
            <a href="{{ route('kesiswaan.tahun_ajaran.pengaturan') }}" class="ta-btn-outline">
                <span>Ubah Pengaturan Semester</span>
            </a>
        @endif
    </div>
</section>

<section class="ta-main-card">
    <div class="ta-card-header">
        <div>
            <h2>Daftar Tahun Pelajaran & Riwayat Semester SD</h2>
            <p>Hanya satu semester yang dapat berstatus Aktif. Semester sebelumnya terkunci sebagai arsip rapor & mutasi.</p>
        </div>

        <form method="GET" action="{{ route('kesiswaan.tahun_ajaran.index') }}" class="ta-search-form">
            <input type="text" name="q" value="{{ request('q') }}"
                   placeholder="Cari tahun pelajaran..." class="ta-search-input">
            <button type="submit" class="ta-btn-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <span>Cari</span>
            </button>
            <a href="{{ route('kesiswaan.tahun_ajaran.index') }}" class="ta-btn-reset">
                <i class="fa-solid fa-rotate-left"></i>
                <span>Reset</span>
            </a>
        </form>
    </div>

    <div class="ta-table-wrap">
        <table class="ta-table">
            <thead>
                <tr>
                    <th>TAHUN PELAJARAN</th>
                    <th>SEMESTER</th>
                    <th>RENTANG TANGGAL</th>
                    <th>DATA TERKAIT</th>
                    <th>STATUS</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tahunList as $item)
                    <tr class="{{ $item->status_key === 'aktif' ? 'is-active' : '' }}">
                        <td class="ta-year-cell">
                            <strong class="{{ $item->status_key === 'aktif' ? 'active-teal' : '' }}">
                                TA {{ $item->tahun }}
                            </strong>
                            <span>{{ $item->sub_tahun }}</span>
                        </td>
                        <td style="font-weight:700; color:#0F172A;">
                            {{ $item->semester }}
                        </td>
                        <td style="color:#475569; font-weight:500;">
                            {{ $item->rentang }}
                        </td>
                        <td style="font-weight:700; color:#0F172A;">
                            {{ $item->data_terkait }}
                        </td>
                        <td>
                            @if($item->status_key === 'terjadwal')
                                <span class="ta-badge terjadwal">Terjadwal</span>
                            @elseif($item->status_key === 'aktif')
                                <span class="ta-badge aktif">Aktif ✓</span>
                            @else
                                <span class="ta-badge arsip">Selesai / Arsip</span>
                            @endif
                        </td>
                        <td>
                            @if($item->status_key === 'terjadwal')
                                @if($canUpdateTa)
                                    <form method="POST" action="{{ route('kesiswaan.tahun_ajaran.aktifkan', $item->id) }}"
                                          onsubmit="return confirm('Aktifkan TA {{ $item->tahun }} {{ $item->semester }}? Status aktif akan otomatis tersinkron ke modul Admin & Kepegawaian.')"
                                          style="display:inline; margin:0;">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="ta-btn-activate">Aktifkan</button>
                                    </form>
                                @else
                                    <span class="ta-link-muted">Terkunci</span>
                                @endif
                            @elseif($item->status_key === 'aktif')
                                @if($canUpdateTa)
                                    <a href="{{ route('kesiswaan.tahun_ajaran.edit', $item->id) }}" class="ta-link-teal">
                                        Edit • Kelola
                                    </a>
                                @else
                                    <span class="ta-link-muted">Aktif</span>
                                @endif
                            @else
                                <a href="{{ route('kesiswaan.tahun_ajaran.arsip', $item->id) }}" class="ta-link-muted">
                                    Lihat Arsip
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center; padding:32px; color:#94A3B8;">
                            Belum ada data Tahun Pelajaran.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="ta-note-box">
        <strong>Catatan Pengelolaan Tahun Ajaran Baru:</strong>
        <p>Saat beralih dari Semester Genap ke Tahun Ajaran baru (misal TA 2027/2028 Ganjil), jalankan terlebih dahulu proses Kelulusan Kelas 6 dan Kenaikan Kelas 1–5.</p>
    </div>
</section>
@endsection