@extends('layouts.kepegawaian-claver')

@section('title', 'Direktori Tenaga Kependidikan (Tendik)')
@section('page_title', 'Direktori Tenaga Kependidikan (Tendik)')
@section('page_subtitle', 'Kelola staf Tata Usaha, pustakawan, laboran, teknisi, dan petugas layanan sekolah')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/tendik_index.css') }}">
@endpush

@section('content')
<div class="kpg-guru-page">

    {{-- ==================== 1. TOOLBAR FILTER & TAMBAH DATA ==================== --}}
    <section class="kg-toolbar anim-fade-up" style="--delay: 0.04s;">
        <form method="GET" action="{{ route('kepegawaian.tendik.index') }}" class="kg-filter-group" id="ktFilterForm">
            {{-- SEARCH INPUT --}}
            <div class="kg-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari nama Tendik, NIP, atau unit kerja..."
                       autocomplete="off">
            </div>

            {{-- FILTER UNIT KERJA --}}
            <div class="kg-select-wrap">
                <select name="unit_kerja" onchange="document.getElementById('ktFilterForm').submit()">
                    <option value="">Semua Unit Kerja</option>
                    <option value="Tata Usaha" {{ request('unit_kerja') === 'Tata Usaha' ? 'selected' : '' }}>Administrasi &amp; Tata Usaha</option>
                    <option value="Pustakawan" {{ request('unit_kerja') === 'Pustakawan' ? 'selected' : '' }}>Perpustakaan Utama</option>
                    <option value="Laboran" {{ request('unit_kerja') === 'Laboran' ? 'selected' : '' }}>Lab TIK &amp; IPA</option>
                    <option value="Keuangan" {{ request('unit_kerja') === 'Keuangan' ? 'selected' : '' }}>Keuangan &amp; Aset</option>
                    <option value="Sarpras" {{ request('unit_kerja') === 'Sarpras' ? 'selected' : '' }}>Sarana &amp; Prasarana</option>
                </select>
            </div>

            {{-- FILTER STATUS PEGAWAI --}}
            <div class="kg-select-wrap">
                <select name="status_pegawai" onchange="document.getElementById('ktFilterForm').submit()">
                    <option value="">Status Pegawai</option>
                    <option value="PNS" {{ request('status_pegawai') === 'PNS' ? 'selected' : '' }}>PNS</option>
                    <option value="PPPK" {{ request('status_pegawai') === 'PPPK' ? 'selected' : '' }}>PPPK (P3K)</option>
                    <option value="HONORER" {{ request('status_pegawai') === 'HONORER' ? 'selected' : '' }}>PTY / Honor</option>
                </select>
            </div>
        </form>

        <a href="{{ Route::has('adminclaver.gtk.create') ? route('adminclaver.gtk.create', ['kategori' => 'tendik']) : '#' }}"
           class="btn-add-guru-solid">
            <i class="fa-solid fa-plus"></i>
            <span>Tambah Data Tendik</span>
        </a>
    </section>

    {{-- ==================== 2. GRID KARTU PROFIL TENDIK (3 KOLOM) ==================== --}}
    <section class="kg-cards-grid">
        @forelse($tendik as $index => $item)
            @php
                // Tentukan tema warna kartu berdasarkan status kepegawaian
                $statusKepeg = strtoupper($item->status_kepegawaian ?? 'HONORER');
                $theme = match(true) {
                    str_contains($statusKepeg, 'PNS')  => 'teal',
                    str_contains($statusKepeg, 'PPPK') => 'blue',
                    default                            => 'amber',
                };

                // Inisial Nama
                $inisial = collect(explode(' ', preg_replace('/,.*$/', '', $item->nama_lengkap)))
                    ->filter()->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'TD';

                // Jabatan Tendik
                $jabatanText = $item->jenis_ptk ?: 'Tenaga Administrasi Sekolah';

                // Badge Status Kepegawaian
                $golBadge = match($theme) {
                    'teal'  => 'PNS • ' . ($item->pangkat_golongan ?: 'III/c'),
                    'blue'  => 'PPPK • ' . ($item->pangkat_golongan ?: 'IX'),
                    default => 'PTY / Honor',
                };

                // Badge Kedua: Sertifikat / Peran Khusus
                $specBadge = $item->tugas_tambahan ?: match(true) {
                    str_contains(strtolower($jabatanText), 'pustaka') => 'Sertifikat Perpus',
                    str_contains(strtolower($jabatanText), 'laboran') => 'Teknisi ANBK',
                    str_contains(strtolower($jabatanText), 'bendahara') => 'SK Bendahara',
                    str_contains(strtolower($jabatanText), 'tata usaha') => 'Operator Dapodik',
                    default => 'Shift Pagi',
                };
                $hasSpecialCert = $theme !== 'amber' || str_contains(strtolower($jabatanText), 'laboran');

                // Baris 1: NIP / NUPTK / NIK
                if ($item->nip) {
                    $idLabel = 'NIP';
                    $idValue = $item->nip;
                } elseif ($item->nuptk) {
                    $idLabel = 'NUPTK';
                    $idValue = $item->nuptk;
                } else {
                    $idLabel = 'NIK / ID Pegawai';
                    $idValue = $item->nik ?: ('TDK-' . str_pad($item->id, 3, '0', STR_PAD_LEFT));
                }

                // Baris 2: Unit Kerja
                $unitKerja = match(true) {
                    str_contains(strtolower($jabatanText), 'tata usaha') => 'Administrasi & Umum',
                    str_contains(strtolower($jabatanText), 'pustaka')    => 'Perpustakaan Utama',
                    str_contains(strtolower($jabatanText), 'laboran')    => 'Lab TIK 1 & Server',
                    str_contains(strtolower($jabatanText), 'bendahara')  => 'Keuangan & Aset',
                    str_contains(strtolower($jabatanText), 'sarpras')    => 'Sarana & Prasarana',
                    default => 'Layanan Sekolah',
                };

                // Baris 3: Jam Kerja Efektif
                $jamKerja = ($item->beban_jp ?: '37.5') . ' Jam / Minggu';

                // Baris 4: TMT / Masa Kontrak
                $tmtLabel = match($theme) {
                    'teal'  => 'TMT Pengangkatan',
                    'blue'  => 'TMT Jabatan',
                    default => 'TMT Mulai Tugas',
                };
                $tmtValue = $item->tmt_pengangkatan
                    ? \Carbon\Carbon::parse($item->tmt_pengangkatan)->translatedFormat('d M Y')
                    : '12 Jul 2020';
            @endphp

            <article class="kg-profile-card anim-fade-up" style="--delay: {{ 0.08 + ($index * 0.05) }}s;">
                {{-- TOP ACCENT LINE --}}
                <div class="card-top-bar {{ $theme }}"></div>

                <div class="card-inner">
                    {{-- HEADER PROFIL --}}
                    <div class="kg-card-head">
                        <div class="kg-avatar {{ $theme }}">{{ $inisial }}</div>
                        <div class="kg-identity">
                            <h3 title="{{ $item->nama_lengkap }}">{{ $item->nama_lengkap }}</h3>
                            <span class="kg-mapel {{ $theme }}">{{ $jabatanText }}</span>
                        </div>
                    </div>

                    {{-- PILLS: STATUS & KEAHLIAN / SHIFT --}}
                    <div class="kg-badges-row">
                        <span class="kg-pill {{ $theme }}">{{ $golBadge }}</span>
                        <span class="kg-pill {{ $hasSpecialCert ? 'serdik-yes' : 'serdik-no' }}">{{ $specBadge }}</span>
                    </div>

                    {{-- BOX RINCIAN KEPEGAWAIAN --}}
                    <div class="kg-spec-box">
                        <div class="spec-row">
                            <span>{{ $idLabel }}</span>
                            <strong>{{ $idValue }}</strong>
                        </div>

                        <div class="spec-row">
                            <span>Unit Kerja</span>
                            <strong>{{ $unitKerja }}</strong>
                        </div>

                        <div class="spec-row">
                            <span>Jam Kerja Efektif</span>
                            <strong class="text-green">{{ $jamKerja }}</strong>
                        </div>

                        <div class="spec-row">
                            <span>{{ $tmtLabel }}</span>
                            <strong>{{ $tmtValue }}</strong>
                        </div>
                    </div>

                    {{-- ACTION BUTTONS FOOTER --}}
                    <div class="kg-card-actions">
                        <a href="{{ Route::has('adminclaver.gtk.show') ? route('adminclaver.gtk.show', $item->id) : '#' }}"
                           class="btn-kg-outline">
                            Detail &amp; SK
                        </a>

                        <a href="{{ Route::has('adminclaver.gtk.edit') ? route('adminclaver.gtk.edit', $item->id) : '#' }}"
                           class="btn-kg-solid">
                            Edit Data
                        </a>

                        <form method="POST"
                              action="{{ Route::has('adminclaver.gtk.destroy') ? route('adminclaver.gtk.destroy', $item->id) : '#' }}"
                              onsubmit="return confirm('Hapus data Tendik {{ $item->nama_lengkap }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-kg-trash" title="Hapus Data Tendik">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="kg-empty-box">
                <i class="fa-solid fa-users-gear"></i>
                <p>Belum ada data Tenaga Kependidikan yang sesuai dengan filter pencarian.</p>
                <a href="{{ Route::has('adminclaver.gtk.create') ? route('adminclaver.gtk.create', ['kategori' => 'tendik']) : '#' }}"
                   class="btn-add-guru-solid">
                    + Tambah Data Tendik
                </a>
            </div>
        @endforelse
    </section>

    {{-- ==================== 3. PAGINATION FOOTER ==================== --}}
    @if($tendik->total() > 0)
        <div class="kg-pagination-footer anim-fade-up" style="--delay: 0.25s;">
            <div class="kg-pag-info">
                Menampilkan <strong>{{ $tendik->firstItem() }} – {{ $tendik->lastItem() }}</strong>
                dari <strong>{{ number_format($tendik->total(), 0, ',', '.') }}</strong> kartu profil Tenaga Kependidikan
            </div>

            <div class="kg-pag-buttons">
                @foreach($tendik->getUrlRange(max(1, $tendik->currentPage() - 1), min($tendik->lastPage(), $tendik->currentPage() + 1)) as $page => $url)
                    <a href="{{ $url }}" class="kg-pag-btn {{ $page == $tendik->currentPage() ? 'active' : '' }}">
                        {{ $page }}
                    </a>
                @endforeach

                @if($tendik->hasMorePages())
                    <a href="{{ $tendik->nextPageUrl() }}" class="kg-pag-btn next">Next</a>
                @endif
            </div>
        </div>
    @endif

</div>
@endsection