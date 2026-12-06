@extends('layouts.admin-claver')

@section('title', 'Manajemen Data Kelas & Rombel')
@section('page_title', 'Manajemen Data Kelas & Rombel')
@section('page_subtitle', 'Pengaturan rombongan belajar, wali kelas, kapasitas ruang, dan ketua kelas')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kelas/kelas_index.css') }}">
@endpush

@section('content')
@php
    $ketuaJsonPath = storage_path('app/ketua_kelas.json');
    $ketuaJsonMap  = \Illuminate\Support\Facades\File::exists($ketuaJsonPath)
        ? (json_decode(\Illuminate\Support\Facades\File::get($ketuaJsonPath), true) ?? [])
        : [];
@endphp

<div class="kelas-page">

    {{-- ==================== 1. SUMMARY CARDS (FASE A, B, C) ==================== --}}
    <section class="fase-summary-grid anim-fade-up" style="--delay: 0.04s;">
        @foreach($faseSummary as $fase)
            @php
                $persenIsi = $fase['siswa'] > 0
                    ? min(100, round(($fase['siswa'] / $fase['kapasitas']) * 100))
                    : 0;
            @endphp

            <div class="fase-card">
                <div class="fase-left">
                    <div class="fase-badge {{ $fase['theme'] }}">
                        {{ $fase['kode'] }}
                    </div>
                    <div class="fase-info">
                        <h3>{{ $fase['judul'] }}</h3>
                        <p>{{ $fase['rombel'] }} Rombel • {{ number_format($fase['siswa'], 0, ',', '.') }} Siswa</p>
                    </div>
                </div>

                <span class="fase-pill {{ $fase['theme'] }}">
                    {{ $persenIsi }}% Terisi
                </span>
            </div>
        @endforeach
    </section>

    {{-- ==================== 2. FILTER TABS & TOOLBAR ==================== --}}
    <section class="kelas-toolbar anim-fade-up" style="--delay: 0.10s;">
        {{-- SEGMENTED TABS TINGKAT --}}
        <div class="tingkat-tabs">
            <a href="{{ route('adminclaver.kelas.index', request()->except('tingkat')) }}"
               class="tab-item {{ !request()->filled('tingkat') ? 'active' : '' }}">
                Semua ({{ $totalSemuaRombel }})
            </a>

            @for($t = 1; $t <= 6; $t++)
                <a href="{{ route('adminclaver.kelas.index', array_merge(request()->all(), ['tingkat' => $t])) }}"
                   class="tab-item {{ request('tingkat') == $t ? 'active' : '' }}">
                    Kelas {{ $t }} ({{ $jumlahPerTingkat[$t] ?? 0 }})
                </a>
            @endfor
        </div>

        {{-- SEARCH & ACTION BUTTONS --}}
        <div class="toolbar-actions">
            <form method="GET" action="{{ route('adminclaver.kelas.index') }}" class="kelas-search-box">
                @if(request()->filled('tingkat'))
                    <input type="hidden" name="tingkat" value="{{ request('tingkat') }}">
                @endif
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari kelas / wali kelas..."
                       autocomplete="off">
            </form>

            <a href="{{ route('adminclaver.kenaikan_kelas.index') }}" class="btn-denah" title="Kenaikan & Mutasi Kelas">
                Kenaikan
            </a>

            <a href="{{ route('adminclaver.kelas.create') }}" class="btn-buat-rombel">
                <i class="fa-solid fa-plus"></i>
                <span>Buat Rombel</span>
            </a>
        </div>
    </section>

    {{-- ==================== 3. GRID KARTU ROMBEL (3 KOLOM) ==================== --}}
    <section class="rombel-cards-grid">
        @foreach($kelas as $index => $item)
            @php
                // Warna tema berdasarkan tingkat (Fase A = Teal, Fase B = Blue, Fase C = Amber)
                $theme = match(true) {
                    in_array($item->tingkat, [5, 6]) => 'teal',
                    in_array($item->tingkat, [3, 4]) => 'blue',
                    default                          => 'amber',
                };

                $kapasitas   = $item->kapasitas ?: 30;
                $totalSiswa  = $item->jumlah_siswa ?? 0;
                $sisaKursi   = max(0, $kapasitas - $totalSiswa);
                $persenPenuh = min(100, round(($totalSiswa / max(1, $kapasitas)) * 100));

                // Hitung Laki-laki & Perempuan di kelas ini
                $jmlLaki = $item->riwayat_kelas->filter(function ($rk) {
                    return str_contains(strtolower($rk->siswa?->jenis_kelamin?->nama_jenis_kelamin ?? ''), 'laki');
                })->count();

                $jmlPerempuan = $item->riwayat_kelas->filter(function ($rk) {
                    return str_contains(strtolower($rk->siswa?->jenis_kelamin?->nama_jenis_kelamin ?? ''), 'perempuan');
                })->count();

                $waliId   = $item->wali_kelas_id ?? $item->guru_id ?? $item->id_guru ?? $item->id_wali_kelas ?? null;
                $waliNama = $item->wali_kelas?->nama_lengkap
                    ?? ($waliId ? \App\Models\Guru::find($waliId)?->nama_lengkap : null)
                    ?? 'Belum Ditentukan';

                $waliInisial = $waliNama !== 'Belum Ditentukan'
                    ? collect(explode(' ', preg_replace('/,.*$/', '', $waliNama)))
                        ->filter()->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->implode('')
                    : '?';

                $ruangan = $item->ruangan
                    ?? $item->ruang
                    ?? $item->nama_ruang
                    ?? $item->lokasi
                    ?? $item->kode_ruang
                    ?? ('Gedung Utama • R-0' . $item->tingkat);

                // Ambil Ketua Kelas dari JSON map atau kolom database (bukan siswa urutan pertama)
                $ketuaId = $item->ketua_kelas_id ?? $item->ketua_siswa_id ?? $item->ketua_id ?? $item->id_ketua_kelas ?? $item->siswa_ketua_id ?? null;
                $ketua   = $ketuaJsonMap[(string) $item->id]
                    ?? $ketuaJsonMap[(int) $item->id]
                    ?? $item->ketua_kelas
                    ?? $item->nama_ketua_kelas
                    ?? $item->nama_ketua
                    ?? $item->ketua
                    ?? ($ketuaId ? ($item->riwayat_kelas->firstWhere('siswa_id', $ketuaId)?->siswa?->nama_lengkap ?? \App\Models\Siswa::find($ketuaId)?->nama_lengkap) : null)
                    ?? '-';
            @endphp

            <article class="rombel-card anim-fade-up" style="--delay: {{ 0.14 + ($index * 0.04) }}s;">
                {{-- TOP ROW: BADGE KELAS + RUANGAN + STATUS KURSI --}}
                <div class="rc-top">
                    <div class="rc-title-group">
                        <span class="kelas-pill {{ $theme }}">{{ $item->nama_kelas }}</span>
                        <span class="ruang-text">{{ $ruangan }}</span>
                    </div>

                    @if($sisaKursi <= 0)
                        <span class="seat-pill full">Penuh</span>
                    @else
                        <span class="seat-pill {{ $theme }}">{{ $sisaKursi }} Kursi</span>
                    @endif
                </div>

                {{-- WALI KELAS --}}
                <div class="rc-teacher">
                    <div class="teacher-mini-avatar {{ $theme }}">
                        {{ $waliInisial }}
                    </div>
                    <div class="teacher-mini-info">
                        <span>Wali Kelas</span>
                        <strong>{{ $waliNama }}</strong>
                    </div>
                </div>

                {{-- KAPASITAS SISWA & PROGRESS BAR --}}
                <div class="rc-capacity">
                    <div class="cap-row">
                        <span>Kapasitas Siswa ({{ $jmlLaki }} L / {{ $jmlPerempuan }} P)</span>
                        <strong class="cap-text-{{ $theme }}">{{ $totalSiswa }} / {{ $kapasitas }}</strong>
                    </div>
                    <div class="cap-track">
                        <div class="cap-fill {{ $theme }}" style="width: {{ $persenPenuh }}%;"></div>
                    </div>
                </div>

                {{-- FOOTER: KETUA KELAS & KELOLA KELAS --}}
                <div class="rc-footer">
                    <div class="ketua-info">
                        <span>Ketua:</span>
                        <strong>{{ $ketua }}</strong>
                    </div>

                    <a href="{{ route('adminclaver.kelas.show', $item->id) }}" class="btn-kelola-kelas">
                        Kelola Kelas
                    </a>
                </div>
            </article>
        @endforeach

        {{-- KARTU TAMBAH ROMBONGAN BELAJAR (DASHED CARD DI AKHIR GRID) --}}
        <a href="{{ route('adminclaver.kelas.create') }}" class="add-rombel-card anim-fade-up" style="--delay: 0.25s;">
            <div class="add-plus-circle">
                <i class="fa-solid fa-plus"></i>
            </div>
            <h3>Tambah Rombongan Belajar</h3>
            <p>Buat kelas baru, tetapkan wali kelas,<br>dan atur alokasi ruang belajar</p>
        </a>
    </section>

</div>
@endsection