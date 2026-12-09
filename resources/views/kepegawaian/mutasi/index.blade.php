@extends('layouts.kepegawaian-claver')

@section('title', 'Mengelola Mutasi & Penugasan PTK')
@section('page_title', 'Mengelola Mutasi & Penugasan PTK')
@section('page_subtitle', 'Kelola perpindahan PTK antar sekolah, rotasi unit kerja, dan penerbitan SK tugas tambahan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/mutasi_index.css') }}">
@endpush

@section('content')
<div class="kpg-mutasi-page">

    @if(session('success'))
        <div class="km-alert-success anim-fade-up">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="km-alert-danger anim-fade-up" style="margin-bottom: 14px; padding: 12px 16px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b;">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="km-kpi-grid anim-fade-up" style="--delay: 0.04s;">
        <div class="km-kpi-card">
            <div class="km-kpi-icon green"><i class="fa-solid fa-arrow-down"></i></div>
            <div class="km-kpi-meta">
                <span>Mutasi Masuk (2026)</span>
                <strong>{{ $kpi['masuk'] ?? 0 }} PTK</strong>
            </div>
        </div>

        <div class="km-kpi-card">
            <div class="km-kpi-icon red"><i class="fa-solid fa-arrow-up"></i></div>
            <div class="km-kpi-meta">
                <span>Mutasi Keluar / Pensiun</span>
                <strong>{{ $kpi['keluar'] ?? 0 }} PTK</strong>
            </div>
        </div>

        <div class="km-kpi-card">
            <div class="km-kpi-icon blue"><i class="fa-solid fa-right-left"></i></div>
            <div class="km-kpi-meta">
                <span>Penugasan &amp; Rotasi</span>
                <strong>{{ $kpi['penugasan'] ?? 0 }} SK</strong>
            </div>
        </div>

        <div class="km-kpi-card highlight-amber">
            <div class="km-kpi-icon amber"><i class="fa-regular fa-clock"></i></div>
            <div class="km-kpi-meta">
                <span>Menunggu Validasi</span>
                <strong class="text-amber">{{ $kpi['draft'] ?? 0 }} Draft</strong>
            </div>
        </div>
    </section>

    <section class="km-toolbar-box anim-fade-up" style="--delay: 0.09s;">
        <div class="km-tabs">
            <a href="{{ route('kepegawaian.mutasi.index', ['kategori' => 'semua', 'search' => request('search')]) }}"
               class="km-tab {{ ($kategori ?? 'semua') === 'semua' ? 'active' : '' }}">Semua</a>
            <a href="{{ route('kepegawaian.mutasi.index', ['kategori' => 'masuk', 'search' => request('search')]) }}"
               class="km-tab {{ ($kategori ?? '') === 'masuk' ? 'active' : '' }}">Mutasi Masuk</a>
            <a href="{{ route('kepegawaian.mutasi.index', ['kategori' => 'keluar', 'search' => request('search')]) }}"
               class="km-tab {{ ($kategori ?? '') === 'keluar' ? 'active' : '' }}">Mutasi Keluar</a>
            <a href="{{ route('kepegawaian.mutasi.index', ['kategori' => 'penugasan', 'search' => request('search')]) }}"
               class="km-tab {{ ($kategori ?? '') === 'penugasan' ? 'active' : '' }}">Penugasan &amp; SK</a>
        </div>

        <div class="km-toolbar-right">
            <form method="GET" action="{{ route('kepegawaian.mutasi.index') }}" class="km-search-form">
                <input type="hidden" name="kategori" value="{{ $kategori ?? 'semua' }}">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Cari nama PTK, asal sekolah, atau no. SK..." autocomplete="off">
            </form>

            <a href="{{ route('kepegawaian.mutasi.create') }}" class="btn-km-add">
                <i class="fa-solid fa-plus"></i>
                <span>Catat Mutasi / Penugasan</span>
            </a>
        </div>
    </section>

    <section class="km-cards-grid">
        @forelse($records as $idx => $rec)
            <article class="km-card {{ $rec['theme'] }} anim-fade-up" style="--delay: {{ 0.12 + ($idx * 0.05) }}s;">
                <div class="km-card-top">
                    <div class="km-card-top-left">
                        <span class="km-type-badge {{ $rec['theme'] }}">{{ $rec['badge_jenis'] }}</span>
                        <span class="km-tmt-text">TMT: {{ $rec['tmt'] }}</span>
                    </div>
                    <span class="km-status-pill {{ $rec['status_style'] }}">{{ $rec['status_label'] }}</span>
                </div>

                <div class="km-person-row">
                    <div class="km-avatar {{ $rec['theme'] }}">{{ $rec['inisial'] }}</div>
                    <div class="km-person-info">
                        <h3>{{ $rec['nama'] }}</h3>
                        <p>{{ $rec['identitas'] }}</p>
                    </div>
                </div>

                <div class="km-transfer-box">
                    <div class="km-tf-col">
                        <span class="tf-label">{{ $rec['dari_label'] }}</span>
                        <strong class="tf-val">{{ $rec['dari_val'] }}</strong>
                        <span class="tf-sub">{{ $rec['no_sk'] }}</span>
                    </div>

                    <div class="km-tf-arrow {{ $rec['theme'] }}">
                        <i class="fa-solid fa-arrow-right"></i>
                    </div>

                    <div class="km-tf-col">
                        <span class="tf-label">{{ $rec['ke_label'] }}</span>
                        <strong class="tf-val highlight-{{ $rec['theme'] }}">{{ $rec['ke_val'] }}</strong>
                        <span class="tf-sub {{ $rec['ke_sub_color'] }}">{{ $rec['ke_sub'] }}</span>
                    </div>
                </div>

                <div class="km-card-actions">
                    <a href="{{ route('kepegawaian.mutasi.show', $rec['id']) }}" class="btn-km-outline">
                        Lihat Dokumen SK
                    </a>

                    @if($rec['is_draft'])
                        <form method="POST" action="{{ route('kepegawaian.mutasi.sahkan', $rec['id']) }}" class="km-flex-1">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn-km-solid w-full">Sahkan &amp; Terbitkan SK</button>
                        </form>
                    @else
                        <a href="{{ route('kepegawaian.mutasi.edit', $rec['id']) }}" class="btn-km-solid">
                            Edit Mutasi
                        </a>
                    @endif

                    <form method="POST" action="{{ route('kepegawaian.mutasi.destroy', $rec['id']) }}"
                          class="km-flex-1" onsubmit="return confirm('Hapus catatan mutasi/penugasan untuk {{ $rec['nama'] }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-km-danger w-full">
                            {{ $rec['is_draft'] ? 'Hapus Draft' : 'Hapus' }}
                        </button>
                    </form>
                </div>
            </article>
        @empty
            <div class="km-empty-state">
                <i class="fa-solid fa-right-left"></i>
                <p>Tidak ada catatan mutasi atau penugasan PTK yang sesuai dengan filter.</p>
            </div>
        @endforelse
    </section>

    <div class="km-pagination-footer anim-fade-up" style="--delay: 0.25s;">
        <span class="km-pag-info">
            Menampilkan 1 – {{ count($records) }} dari {{ count($records) }} catatan mutasi &amp; penugasan PTK
        </span>
    </div>

</div>
@endsection