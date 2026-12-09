@extends('layouts.kepegawaian-claver')

@section('title', 'Riwayat Kepegawaian & Jejak Karir PTK')
@section('page_title', 'Riwayat Kepegawaian & Jejak Karir PTK')
@section('page_subtitle', 'Telusuri rekam jejak pangkat/golongan, kenaikan gaji berkala (KGB), sertifikasi, dan arsip SK PTK')

@push('styles')
<style>
    .rk-shell {
        display: grid;
        grid-template-columns: 310px 1fr;
        gap: 20px;
        align-items: start;
    }
    .rk-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 18px;
    }
    .rk-box-title {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: #0f172a;
    }
    .rk-box-sub {
        margin: 3px 0 12px;
        font-size: 12px;
        color: #64748b;
    }
    .rk-search {
        width: 100%;
        padding: 9px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        font-size: 12.5px;
        color: #0f172a;
        background: #f8fafc;
        margin-bottom: 12px;
    }
    .rk-filter-row {
        display: flex;
        gap: 6px;
        margin-bottom: 14px;
        flex-wrap: wrap;
    }
    .rk-filter-btn {
        padding: 5px 10px;
        border-radius: 8px;
        font-size: 11.5px;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
    }
    .rk-filter-btn.active {
        background: #0f766e;
        border-color: #0f766e;
        color: #ffffff;
    }
    .rk-ptk-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        text-decoration: none;
        color: #0f172a;
        background: #ffffff;
        margin-bottom: 8px;
    }
    .rk-ptk-card.active {
        border-color: #0f766e;
        background: #f0fdfa;
    }
    .rk-ptk-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }
    .rk-avatar {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background: #f1f5f9;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 12px;
        flex: 0 0 auto;
    }
    .rk-ptk-card.active .rk-avatar {
        background: #0f766e;
        color: #ffffff;
    }
    .rk-ptk-name {
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .rk-ptk-meta {
        font-size: 11.5px;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .rk-left-foot {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 10px;
        font-size: 11.5px;
        color: #64748b;
    }
    .rk-left-foot a {
        color: #0f766e;
        font-weight: 600;
        text-decoration: none;
    }

    .rk-profile-card {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
        padding-bottom: 16px;
        border-bottom: 1px solid #f1f5f9;
    }
    .rk-profile-avatar {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: #0f766e;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 15px;
        flex: 0 0 auto;
    }
    .rk-chip {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 700;
        background: #ecfdf5;
        color: #047857;
    }
    .rk-chip.slate {
        background: #f1f5f9;
        color: #475569;
    }
    .btn-rk-add {
        flex: 0 0 auto;
        width: auto;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 14px;
        border-radius: 10px;
        background: #0f766e;
        color: #ffffff;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
    }
    .rk-tab-bar {
        display: flex;
        gap: 8px;
        margin: 14px 0 18px;
        flex-wrap: wrap;
    }
    .rk-tab-link {
        padding: 7px 14px;
        border-radius: 9px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        color: #64748b;
        background: #f8fafc;
    }
    .rk-tab-link.active {
        background: #0f766e;
        color: #ffffff;
    }

    .rk-timeline {
        position: relative;
        padding-left: 26px;
    }
    .rk-timeline::before {
        content: "";
        position: absolute;
        left: 7px;
        top: 10px;
        bottom: 10px;
        width: 2px;
        background: #e2e8f0;
    }
    .rk-tl-item {
        position: relative;
        margin-bottom: 14px;
    }
    .rk-tl-item:last-child {
        margin-bottom: 0;
    }
    .rk-tl-dot {
        position: absolute;
        left: -24px;
        top: 18px;
        width: 11px;
        height: 11px;
        border-radius: 999px;
        background: #0f766e;
        border: 3px solid #ccfbf1;
    }
    .rk-tl-item.dot-blue .rk-tl-dot {
        background: #2563eb;
        border-color: #dbeafe;
    }
    .rk-tl-item.dot-amber .rk-tl-dot {
        background: #d97706;
        border-color: #fef3c7;
    }
    .rk-tl-card {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        background: #ffffff;
    }
    .rk-tl-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 6px;
    }
    .rk-tl-badge {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 700;
        background: #ecfdf5;
        color: #047857;
    }
    .rk-tl-item.dot-blue .rk-tl-badge {
        background: #eff6ff;
        color: #1d4ed8;
    }
    .rk-tl-item.dot-amber .rk-tl-badge {
        background: #fffbeb;
        color: #b45309;
    }
    .rk-tl-title {
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
    }
    .rk-tl-sub {
        font-size: 12px;
        color: #64748b;
        margin-top: 3px;
    }
    .rk-tl-foot {
        display: flex;
        justify-content: flex-end;
        margin-top: 8px;
    }
    .rk-tl-link {
        font-size: 12px;
        font-weight: 600;
        color: #0f766e;
        text-decoration: none;
    }
    .rk-right-foot {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 16px;
        padding-top: 12px;
        border-top: 1px solid #f1f5f9;
        font-size: 11.5px;
        color: #64748b;
    }
    .rk-right-foot a {
        color: #0f766e;
        font-weight: 600;
        text-decoration: none;
    }
    @media (max-width: 920px) {
        .rk-shell {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="kpg-riwayat-page">

    @if(session('success'))
        <div style="margin-bottom: 14px; padding: 11px 15px; border-radius: 10px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 13px;">
            {{ session('success') }}
        </div>
    @endif

    <div class="rk-shell">
        <aside class="rk-box">
            <h4 class="rk-box-title">Pilih Profil PTK</h4>
            <p class="rk-box-sub">Klik nama PTK untuk melihat lini masa karir</p>

            <form method="GET" action="{{ route('kepegawaian.riwayat.index') }}">
                <input type="hidden" name="tipe" value="{{ $tipePtk }}">
                <input type="hidden" name="tab" value="{{ $tabRiwayat }}">
                @if($showAllPtk)
                    <input type="hidden" name="semua_ptk" value="1">
                @endif
                @if($selectedPtk)
                    <input type="hidden" name="ptk" value="{{ $selectedPtk['key'] }}">
                @endif
                <input type="text" name="search" value="{{ $searchPtk }}" class="rk-search"
                       placeholder="Cari nama atau NIP / NUPTK..." autocomplete="off">
            </form>

            <div class="rk-filter-row">
                <a href="{{ route('kepegawaian.riwayat.index', ['tipe' => 'semua', 'search' => $searchPtk, 'tab' => $tabRiwayat, 'semua_ptk' => $showAllPtk ? 1 : null]) }}"
                   class="rk-filter-btn {{ $tipePtk === 'semua' ? 'active' : '' }}">Semua</a>
                <a href="{{ route('kepegawaian.riwayat.index', ['tipe' => 'guru', 'search' => $searchPtk, 'tab' => $tabRiwayat, 'semua_ptk' => $showAllPtk ? 1 : null]) }}"
                   class="rk-filter-btn {{ $tipePtk === 'guru' ? 'active' : '' }}">Guru ({{ $ptkCounts['guru'] }})</a>
                <a href="{{ route('kepegawaian.riwayat.index', ['tipe' => 'tendik', 'search' => $searchPtk, 'tab' => $tabRiwayat, 'semua_ptk' => $showAllPtk ? 1 : null]) }}"
                   class="rk-filter-btn {{ $tipePtk === 'tendik' ? 'active' : '' }}">Tendik ({{ $ptkCounts['tendik'] }})</a>
            </div>

            @forelse($visiblePtk as $ptk)
                @php $isActive = $selectedPtk && $selectedPtk['key'] === $ptk['key']; @endphp
                <a href="{{ route('kepegawaian.riwayat.index', ['ptk' => $ptk['key'], 'tipe' => $tipePtk, 'search' => $searchPtk, 'tab' => $tabRiwayat, 'semua_ptk' => $showAllPtk ? 1 : null]) }}"
                   class="rk-ptk-card {{ $isActive ? 'active' : '' }}">
                    <div class="rk-ptk-left">
                        <span class="rk-avatar">{{ $ptk['inisial'] }}</span>
                        <div style="min-width: 0;">
                            <div class="rk-ptk-name">{{ $ptk['nama'] }}</div>
                            <div class="rk-ptk-meta">{{ $ptk['jabatan'] }} &bull; {{ $ptk['status_peg'] }}</div>
                        </div>
                    </div>
                    @if($isActive)
                        <span style="color: #0f766e; font-size: 13px; font-weight: 700;">&rsaquo;</span>
                    @endif
                </a>
            @empty
                <p style="font-size: 12.5px; color: #64748b; margin: 10px 0;">Data PTK tidak ditemukan.</p>
            @endforelse

            <div class="rk-left-foot">
                <span>Menampilkan {{ $visiblePtk->count() }} dari {{ $totalFilteredPtk }} PTK</span>
                @if($totalFilteredPtk > 6 && $searchPtk === '')
                    <a href="{{ route('kepegawaian.riwayat.index', ['ptk' => $selectedPtk['key'] ?? null, 'tipe' => $tipePtk, 'tab' => $tabRiwayat, 'semua_ptk' => $showAllPtk ? null : 1]) }}">
                        {{ $showAllPtk ? 'Ringkas &rsaquo;' : 'Lihat Semua &rsaquo;' }}
                    </a>
                @endif
            </div>
        </aside>

        <section class="rk-box">
            @if($selectedPtk)
                <div class="rk-profile-card">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <span class="rk-profile-avatar">{{ $selectedPtk['inisial'] }}</span>
                        <div>
                            <h3 style="margin: 0 0 3px; font-size: 17px; font-weight: 700; color: #0f172a;">
                                {{ $selectedPtk['nama'] }}
                            </h3>
                            <div style="font-size: 12px; color: #64748b;">
                                NIP: {{ $selectedPtk['nip'] }}
                                @if(!empty($selectedPtk['masa_kerja']))
                                    &bull; Masa Kerja: {{ $selectedPtk['masa_kerja'] }}
                                @endif
                            </div>
                            <div style="margin-top: 6px; display: flex; gap: 6px; flex-wrap: wrap;">
                                <span class="rk-chip">{{ $selectedPtk['status_peg'] }}</span>
                                @if(!empty($selectedPtk['golongan']))
                                    <span class="rk-chip slate">{{ $selectedPtk['golongan'] }}</span>
                                @endif
                                @if(!empty($selectedPtk['jenjang']))
                                    <span class="rk-chip slate">{{ $selectedPtk['jenjang'] }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('kepegawaian.riwayat.create', ['ptk' => $selectedPtk['key']]) }}" class="btn-rk-add">
                        <span>+ Tambah Riwayat SK</span>
                    </a>
                </div>

                <div class="rk-tab-bar">
                    <a href="{{ route('kepegawaian.riwayat.index', ['ptk' => $selectedPtk['key'], 'tipe' => $tipePtk, 'search' => $searchPtk, 'tab' => 'semua', 'semua_ptk' => $showAllPtk ? 1 : null]) }}"
                       class="rk-tab-link {{ $tabRiwayat === 'semua' ? 'active' : '' }}">Semua ({{ $counts['semua'] }})</a>
                    <a href="{{ route('kepegawaian.riwayat.index', ['ptk' => $selectedPtk['key'], 'tipe' => $tipePtk, 'search' => $searchPtk, 'tab' => 'kepangkatan', 'semua_ptk' => $showAllPtk ? 1 : null]) }}"
                       class="rk-tab-link {{ $tabRiwayat === 'kepangkatan' ? 'active' : '' }}">Kepangkatan</a>
                    <a href="{{ route('kepegawaian.riwayat.index', ['ptk' => $selectedPtk['key'], 'tipe' => $tipePtk, 'search' => $searchPtk, 'tab' => 'kgb', 'semua_ptk' => $showAllPtk ? 1 : null]) }}"
                       class="rk-tab-link {{ $tabRiwayat === 'kgb' ? 'active' : '' }}">Gaji Berkala (KGB)</a>
                    <a href="{{ route('kepegawaian.riwayat.index', ['ptk' => $selectedPtk['key'], 'tipe' => $tipePtk, 'search' => $searchPtk, 'tab' => 'sertifikasi', 'semua_ptk' => $showAllPtk ? 1 : null]) }}"
                       class="rk-tab-link {{ $tabRiwayat === 'sertifikasi' ? 'active' : '' }}">Sertifikasi &amp; Diklat</a>
                </div>

                <div class="rk-timeline">
                    @forelse($riwayatList as $item)
                        @php
                            $kat = strtolower((string) ($item->kategori ?? ''));
                            $dotClass = match ($kat) {
                                'kgb' => 'dot-blue',
                                'sertifikasi', 'diklat' => 'dot-amber',
                                default => '',
                            };
                        @endphp
                        <div class="rk-tl-item {{ $dotClass }}">
                            <span class="rk-tl-dot"></span>
                            <div class="rk-tl-card">
                                <div class="rk-tl-top">
                                    <span class="rk-tl-badge">{{ $item->badge_label }}</span>
                                    <span style="font-size: 11.5px; color: #64748b;">{{ $item->periode_label ?? '-' }}</span>
                                </div>
                                <div class="rk-tl-title">{{ $item->judul }}</div>
                                @if(!empty($item->subjudul))
                                    <div class="rk-tl-sub">{{ $item->subjudul }}</div>
                                @endif
                                <div class="rk-tl-foot">
                                    <a href="{{ route('kepegawaian.riwayat.dokumen', $item->id) }}" target="_blank" class="rk-tl-link">
                                        {{ $item->link_label ?? 'Unduh SK (PDF) ↗' }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div style="text-align: center; padding: 28px 14px; color: #64748b; font-size: 13px;">
                            Belum ada riwayat kepegawaian pada kategori ini. Klik <strong>+ Tambah Riwayat SK</strong> untuk mencatat.
                        </div>
                    @endforelse
                </div>

                <div class="rk-right-foot">
                    <span>Menampilkan {{ $riwayatList->count() }} dari {{ $totalRiwayatPtk }} riwayat kepegawaian &amp; arsip SK digital</span>
                    <a href="{{ route('kepegawaian.riwayat.drh', ['ptk' => $selectedPtk['key']]) }}">
                        Cetak Daftar Riwayat Hidup (DRH) &rsaquo;
                    </a>
                </div>
            @else
                <div style="text-align: center; padding: 36px 14px; color: #64748b; font-size: 13px;">
                    Pilih profil PTK terlebih dahulu untuk melihat riwayat kepegawaian.
                </div>
            @endif
        </section>
    </div>

</div>
@endsection