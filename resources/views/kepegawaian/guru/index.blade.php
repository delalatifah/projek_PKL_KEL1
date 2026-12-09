@extends('layouts.kepegawaian-claver')

@section('title', 'Direktori Kartu Data Guru')
@section('page_title', 'Direktori Kartu Data Guru')
@section('page_subtitle', 'Kelola profil pendidik, golongan pangkat, dan status sertifikasi (Serdik)')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/guru_index.css') }}">
@endpush

@section('content')
<div class="kpg-guru-page">

    {{-- NOTIFIKASI SUKSES / VALIDASI --}}
    @if(session('success'))
        <div class="kg-alert kg-alert-success anim-fade-up">
            <span><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</span>
            <button type="button" class="kg-alert-close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div class="kg-alert kg-alert-error anim-fade-up">
            <span><i class="fa-solid fa-triangle-exclamation"></i> {{ $errors->first() }}</span>
            <button type="button" class="kg-alert-close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    @endif

    {{-- ==================== 1. TOOLBAR FILTER & TAMBAH DATA ==================== --}}
    <section class="kg-toolbar anim-fade-up" style="--delay: 0.04s;">
        <form method="GET" action="{{ route('kepegawaian.guru.index') }}" class="kg-filter-group" id="kgFilterForm">
            <div class="kg-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari nama guru, NIP, atau mapel..."
                       autocomplete="off">
            </div>

            <div class="kg-select-wrap">
                <select name="golongan" onchange="document.getElementById('kgFilterForm').submit()">
                    <option value="">Semua Golongan</option>
                    <option value="PNS" {{ request('golongan') === 'PNS' ? 'selected' : '' }}>PNS / ASN</option>
                    <option value="PPPK" {{ request('golongan') === 'PPPK' ? 'selected' : '' }}>PPPK (P3K)</option>
                    <option value="HONORER" {{ request('golongan') === 'HONORER' ? 'selected' : '' }}>GTY / Honorer</option>
                </select>
            </div>

            <div class="kg-select-wrap">
                <select name="serdik" onchange="document.getElementById('kgFilterForm').submit()">
                    <option value="">Status Serdik</option>
                    <option value="sudah" {{ request('serdik') === 'sudah' ? 'selected' : '' }}>Sudah Serdik ✓</option>
                    <option value="belum" {{ request('serdik') === 'belum' ? 'selected' : '' }}>Non-Serdik</option>
                </select>
            </div>
        </form>

        <a href="{{ route('kepegawaian.guru.create') }}" class="btn-add-guru-solid">
            <i class="fa-solid fa-plus"></i>
            <span>Tambah Data Guru</span>
        </a>
    </section>

    {{-- ==================== 2. GRID KARTU PROFIL GURU (3 KOLOM) ==================== --}}
    <section class="kg-cards-grid">
        @forelse($guru as $index => $item)
            @php
                $statusKepeg = strtoupper($item->status_kepegawaian ?? 'HONORER');
                $theme = match(true) {
                    str_contains($statusKepeg, 'PNS')  => 'teal',
                    str_contains($statusKepeg, 'PPPK') => 'blue',
                    default                            => 'amber',
                };

                $inisial = collect(explode(' ', preg_replace('/,.*$/', '', $item->nama_lengkap ?? 'GR')))
                    ->filter()->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'GR';

                $mapelText = !empty($item->mapel)
                    ? 'Guru ' . $item->mapel
                    : (($item->jenis_ptk ?? '') === 'Kepala Sekolah' ? 'Kepala Sekolah' : 'Guru Kelas SD');

                $golBadge = match($theme) {
                    'teal'  => 'PNS • ' . ($item->pangkat_golongan ?: 'IV/a'),
                    'blue'  => 'PPPK • ' . ($item->pangkat_golongan ?: 'IX'),
                    default => 'GTY / Honor',
                };

                $isSerdik = !empty($item->tunjangan);

                $idLabel = !empty($item->nip) ? 'NIP' : 'NUPTK';
                $idValue = $item->nip ?: ($item->nuptk ?: ($item->nik ?: '-'));

                $tugasText = !empty($item->tugas_tambahan) ? $item->tugas_tambahan : 'Guru Mata Pelajaran';

                $tmtLabel = $theme === 'blue' ? 'Masa Kontrak SK' : 'TMT Pengangkatan';
                $tmtValue = !empty($item->tmt_pengangkatan)
                    ? \Carbon\Carbon::parse($item->tmt_pengangkatan)->translatedFormat('d M Y')
                    : ($theme === 'blue' ? '2024 – 2029' : '01 Jul 2021');
            @endphp

            <article class="kg-profile-card anim-fade-up" style="--delay: {{ 0.08 + ($index * 0.05) }}s;">
                <div class="card-top-bar {{ $theme }}"></div>

                <div class="card-inner">
                    <div class="kg-card-head">
                        <div class="kg-avatar {{ $theme }}">{{ $inisial }}</div>
                        <div class="kg-identity">
                            <h3 title="{{ $item->nama_lengkap ?? '-' }}">{{ $item->nama_lengkap ?? '-' }}</h3>
                            <span class="kg-mapel {{ $theme }}">{{ $mapelText }}</span>
                        </div>
                    </div>

                    <div class="kg-badges-row">
                        <span class="kg-pill {{ $theme }}">{{ $golBadge }}</span>

                        @if($isSerdik)
                            <span class="kg-pill serdik-yes">Serdik ✓</span>
                        @else
                            <span class="kg-pill serdik-no">Non-Serdik</span>
                        @endif
                    </div>

                    <div class="kg-spec-box">
                        <div class="spec-row">
                            <span>{{ $idLabel }}</span>
                            <strong>{{ $idValue }}</strong>
                        </div>

                        <div class="spec-row">
                            <span>Tugas Tambahan</span>
                            <strong>{{ $tugasText }}</strong>
                        </div>

                        <div class="spec-row">
                            <span>{{ $tmtLabel }}</span>
                            <strong>{{ $tmtValue }}</strong>
                        </div>
                    </div>

                    <div class="kg-card-actions">
                        <a href="{{ route('kepegawaian.guru.show', $item->id) }}" class="btn-kg-outline">
                            Detail &amp; SK
                        </a>

                        <a href="{{ route('kepegawaian.guru.edit', $item->id) }}" class="btn-kg-solid">
                            Edit Data
                        </a>

                        <form method="POST"
                              action="{{ route('kepegawaian.guru.destroy', $item->id) }}"
                              onsubmit="return confirm('Hapus data guru {{ $item->nama_lengkap ?? '' }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-kg-trash" title="Hapus Data Guru">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="kg-empty-box">
                <i class="fa-solid fa-chalkboard-user"></i>
                <p>Belum ada data guru yang sesuai dengan filter pencarian.</p>
                <a href="{{ route('kepegawaian.guru.create') }}" class="btn-add-guru-solid">
                    + Tambah Data Guru
                </a>
            </div>
        @endforelse
    </section>

    {{-- ==================== 3. PAGINATION FOOTER ==================== --}}
    @if(method_exists($guru, 'total') && $guru->total() > 0)
        <div class="kg-pagination-footer anim-fade-up" style="--delay: 0.25s;">
            <div class="kg-pag-info">
                Menampilkan <strong>{{ $guru->firstItem() }} – {{ $guru->lastItem() }}</strong>
                dari <strong>{{ number_format($guru->total(), 0, ',', '.') }}</strong> kartu profil guru
            </div>

            <div class="kg-pag-buttons">
                @foreach($guru->getUrlRange(max(1, $guru->currentPage() - 1), min($guru->lastPage(), $guru->currentPage() + 1)) as $page => $url)
                    <a href="{{ $url }}" class="kg-pag-btn {{ $page == $guru->currentPage() ? 'active' : '' }}">
                        {{ $page }}
                    </a>
                @endforeach

                @if($guru->hasMorePages())
                    <a href="{{ $guru->nextPageUrl() }}" class="kg-pag-btn next">Next</a>
                @endif
            </div>
        </div>
    @endif

</div>
@endsection