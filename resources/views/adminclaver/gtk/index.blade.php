@extends('layouts.admin-claver')

@section('title', 'Direktori Tenaga Pendidik')
@section('page_title', 'Direktori Tenaga Pendidik')
@section('page_subtitle', 'Profil guru, bidang studi ampu, beban jam mengajar, dan status kepegawaian')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/gtk/gtk-index.css') }}">
    <style>
        .btn-tc.hapus {
            background: #FEF2F2;
            color: #DC2626;
            border: 1px solid #FECACA;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-tc.hapus:hover {
            background: #FEE2E2;
            border-color: #FCA5A5;
        }
    </style>
@endpush

@section('content')
@php
    $cardThemes = [
        ['avatar' => 'teal',   'subject' => 'blue',   'bar' => 'teal'],
        ['avatar' => 'purple', 'subject' => 'purple', 'bar' => 'purple'],
        ['avatar' => 'blue',   'subject' => 'sky',    'bar' => 'blue'],
        ['avatar' => 'orange', 'subject' => 'amber',  'bar' => 'orange'],
        ['avatar' => 'green',  'subject' => 'green',  'bar' => 'green'],
        ['avatar' => 'pink',   'subject' => 'pink',   'bar' => 'pink'],
    ];

    $kategoriTabs = [
        ''           => 'Semua',
        'guru_kelas' => 'Guru Kelas',
        'guru_mapel' => 'Guru Mapel',
        'tendik'     => 'Tendik',
        'wali_kelas' => 'Wali Kelas',
    ];

    $guruPertama = $gtk->first();
@endphp

<div class="gtk-page">

    {{-- FLASH ALERT SUKSES --}}
    @if(session('success'))
        <div class="anim-fade-up" style="display:flex;align-items:center;gap:10px;background:#ECFDF5;border:1px solid #A7F3D0;color:#065F46;padding:12px 16px;border-radius:12px;font-size:13px;font-weight:600;margin-bottom:16px;">
            <i class="fa-solid fa-circle-check" style="color:#10B981;"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- ==================== 1. TOOLBAR & FILTER PILLS ==================== --}}
    <section class="gtk-toolbar anim-fade-up" style="--delay: 0.04s;">
        <form method="GET" action="{{ route('adminclaver.gtk.index') }}" class="toolbar-filters">
            {{-- SEARCH --}}
            <div class="gtk-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari nama guru, NIP, atau mapel..."
                       autocomplete="off">
            </div>

            {{-- FILTER CATEGORY TABS --}}
            <div class="filter-pills">
                @foreach($kategoriTabs as $val => $label)
                    <a href="{{ route('adminclaver.gtk.index', array_merge(request()->except('page'), ['kategori' => $val ?: null])) }}"
                       class="filter-pill {{ request('kategori', '') === $val ? 'active' : '' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </form>

        {{-- TOMBOL TAMBAH GURU --}}
        <a href="{{ route('adminclaver.gtk.create') }}" class="btn-add-guru">
            <i class="fa-solid fa-plus"></i>
            <span>Tambah Guru</span>
        </a>
    </section>

    {{-- ==================== 2. MAIN WORKSPACE (2 KOLOM) ==================== --}}
    <div class="gtk-workspace">

        {{-- KOLOM KIRI: GRID KARTU GURU + PAGINATION --}}
        <div class="gtk-left-column">
            <div class="teacher-cards-grid">
                @forelse($gtk as $index => $guru)
                    @php
                        $theme   = $cardThemes[$index % count($cardThemes)];
                        $inisial = collect(explode(' ', preg_replace('/,.*$/', '', $guru->nama_lengkap)))
                            ->filter()
                            ->take(2)
                            ->map(fn($w) => strtoupper(substr($w, 0, 1)))
                            ->implode('');

                        $nomorId = $guru->nip
                            ? 'NIP. ' . $guru->nip
                            : ($guru->nuptk ? 'NUPTK. ' . $guru->nuptk : 'NIK. ' . ($guru->nik ?? '-'));

                        $statusKepeg = $guru->status_kepegawaian ?? 'Honorer';
                        $statusBadgeClass = match($statusKepeg) {
                            'PNS'  => 'status-pns',
                            'PPPK' => 'status-pppk',
                            default => 'status-honorer',
                        };

                        $mapel = $guru->bidang_studi ?? ($guru->jenis_ptk === 'Guru' ? 'Guru Kelas SD' : $guru->jenis_ptk);
                        $waliKelas = $guru->kelas_diampu?->first()?->nama_kelas;
                        $tugasTambahan = $waliKelas ? 'Wali ' . $waliKelas : ($guru->tugas_tambahan ?? $guru->jenis_ptk);

                        $jpSaatIni = $guru->beban_jp ?? 24;
                        $jpMaks    = 24;
                        $persenJp  = min(100, round(($jpSaatIni / $jpMaks) * 100));
                        $noHp      = $guru->no_hp ?? $guru->telepon ?? '-';
                    @endphp

                    <article class="teacher-card anim-fade-up {{ $index === 0 ? 'selected' : '' }}"
                             style="--delay: {{ 0.08 + ($index * 0.05) }}s;"
                             data-id="{{ $guru->id }}"
                             data-nama="{{ $guru->nama_lengkap }}"
                             data-inisial="{{ $inisial ?: 'GR' }}"
                             data-mapel="{{ $mapel }}"
                             data-wali="{{ $tugasTambahan }}">

                        {{-- TOP BARIS: AVATAR + NAMA + STATUS --}}
                        <div class="tc-header">
                            <div class="tc-avatar-wrap">
                                <div class="tc-avatar {{ $theme['avatar'] }}">
                                    {{ $inisial ?: 'GR' }}
                                </div>
                                <span class="online-dot" title="Aktif"></span>
                            </div>

                            <div class="tc-identity">
                                <h3 title="{{ $guru->nama_lengkap }}">{{ $guru->nama_lengkap }}</h3>
                                <p>{{ $nomorId }}</p>
                            </div>

                            <span class="kepeg-badge {{ $statusBadgeClass }}">
                                {{ $statusKepeg }}
                            </span>
                        </div>

                        {{-- TAGS: MAPEL & WALI KELAS / JABATAN --}}
                        <div class="tc-tags">
                            <span class="tag-pill subject-{{ $theme['subject'] }}">{{ $mapel }}</span>
                            <span class="tag-pill {{ $waliKelas ? 'role-wali' : 'role-jabatan' }}">{{ $tugasTambahan }}</span>
                        </div>

                        {{-- BEBAN MENGAJAR MINGGUAN --}}
                        <div class="tc-workload">
                            <div class="workload-label-row">
                                <span>Beban Mengajar Mingguan</span>
                                <strong class="jp-text-{{ $theme['bar'] }}">{{ $jpSaatIni }} / {{ $jpMaks }} JP</strong>
                            </div>
                            <div class="progress-track">
                                <div class="progress-fill fill-{{ $theme['bar'] }}" style="width: {{ $persenJp }}%;"></div>
                            </div>
                        </div>

                        {{-- FOOTER: TELEPON & TOMBOL AKSI (EDIT, DETAIL, HAPUS) --}}
                        <div class="tc-footer">
                            <span class="tc-phone">{{ $noHp }}</span>

                            <div class="tc-actions">
                                <a href="{{ route('adminclaver.gtk.edit', $guru->id) }}" class="btn-tc jadwal">
                                    Edit
                                </a>
                                <a href="{{ route('adminclaver.gtk.show', $guru->id) }}" class="btn-tc detail">
                                    Detail
                                </a>
                                <form method="POST"
                                      action="{{ route('adminclaver.gtk.destroy', $guru->id) }}"
                                      onsubmit="return confirm('Yakin ingin menghapus permanen data GTK {{ $guru->nama_lengkap }}?')"
                                      style="display:inline;margin:0;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-tc hapus">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="gtk-empty-state">
                        <i class="fa-solid fa-chalkboard-user"></i>
                        <p>Belum ada data tenaga pendidik yang sesuai filter.</p>
                        <a href="{{ route('adminclaver.gtk.create') }}" class="btn-add-guru">
                            <i class="fa-solid fa-plus"></i> Tambah Data Guru
                        </a>
                    </div>
                @endforelse
            </div>

            {{-- PAGINATION BAWAH --}}
            @if($gtk->total() > 0)
                <div class="gtk-pagination-bar">
                    <div class="pag-info">
                        Menampilkan <strong>{{ $gtk->count() }}</strong> dari <strong>{{ number_format($gtk->total(), 0, ',', '.') }}</strong> tenaga pendidik
                    </div>

                    <div class="pag-buttons">
                        @foreach($gtk->getUrlRange(max(1, $gtk->currentPage() - 1), min($gtk->lastPage(), $gtk->currentPage() + 2)) as $page => $url)
                            <a href="{{ $url }}" class="pag-btn {{ $page == $gtk->currentPage() ? 'active' : '' }}">
                                {{ $page }}
                            </a>
                        @endforeach

                        @if($gtk->hasMorePages())
                            <a href="{{ $gtk->nextPageUrl() }}" class="pag-btn" aria-label="Halaman Berikutnya">
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        {{-- KOLOM KANAN: KOMPOSISI KEPEGAWAIAN & JADWAL MENGAJAR --}}
        <aside class="gtk-right-column anim-fade-up" style="--delay: 0.16s;">

            {{-- PANEL 1: KOMPOSISI KEPEGAWAIAN --}}
            <div class="side-panel-card">
                <div class="side-panel-head">
                    <h3>Komposisi Kepegawaian</h3>
                    <p>Total {{ $totalGtk ?? 0 }} guru & tenaga kependidikan</p>
                </div>

                {{-- SEGMENTED MULTI-COLOR BAR --}}
                <div class="segmented-bar">
                    <span class="seg-teal" style="width: {{ $persenPns }}%;"></span>
                    <span class="seg-blue" style="width: {{ $persenPppk }}%;"></span>
                    <span class="seg-orange" style="width: {{ $persenHonorer }}%;"></span>
                </div>

                {{-- LEGEND LIST --}}
                <ul class="comp-list">
                    <li>
                        <div class="comp-left">
                            <span class="dot teal"></span>
                            <span>Guru PNS / ASN</span>
                        </div>
                        <strong>{{ $totalPns ?? 0 }} Guru</strong>
                    </li>
                    <li>
                        <div class="comp-left">
                            <span class="dot blue"></span>
                            <span>Guru PPPK</span>
                        </div>
                        <strong>{{ $totalPppk ?? 0 }} Guru</strong>
                    </li>
                    <li>
                        <div class="comp-left">
                            <span class="dot orange"></span>
                            <span>Guru Honorer / GTT</span>
                        </div>
                        <strong>{{ $totalHonorer ?? 0 }} Guru</strong>
                    </li>
                </ul>

                <div class="cert-footer">
                    <span>Sertifikasi Pendidik</span>
                    <span class="cert-pill">{{ str_replace('.', ',', $persenSertifikasi) }}% Lulus</span>
                </div>
            </div>

            {{-- PANEL 2: PREVIEW JADWAL MENGAJAR --}}
            <div class="side-panel-card">
                @php
                    $initNama    = $guruPertama?->nama_lengkap ?? 'Drs. Budi Santoso, M.Pd';
                    $initInisial = collect(explode(' ', preg_replace('/,.*$/', '', $initNama)))
                        ->filter()->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'BS';
                    $initMapel   = $guruPertama?->bidang_studi ?? 'Tematik / Matematika';
                    $initWali    = $guruPertama?->kelas_diampu?->first()?->nama_kelas ?? 'Kelas 1A';
                @endphp

                {{-- HEADER GURU TERPILIH --}}
                <div class="schedule-teacher-box">
                    <div class="st-avatar" id="schedAvatar">{{ $initInisial }}</div>
                    <div class="st-info">
                        <h4 id="schedName">{{ $initNama }}</h4>
                        <span>Jadwal Mengajar • {{ now()->translatedFormat('l') }} Ini</span>
                    </div>
                </div>

                {{-- TIMELINE JADWAL --}}
                <div class="schedule-timeline">
                    <div class="timeline-item">
                        <span class="tl-dot teal"></span>
                        <div class="tl-card neutral">
                            <span class="tl-time teal">07:30 - 09:00 WIB</span>
                            <strong class="js-sched-mapel">{{ $initMapel }}</strong>
                            <small>{{ $initWali }} • Ruang Kelas</small>
                        </div>
                    </div>

                    <div class="timeline-item">
                        <span class="tl-dot blue"></span>
                        <div class="tl-card neutral">
                            <span class="tl-time blue">09:30 - 11:00 WIB</span>
                            <strong class="js-sched-mapel">{{ $initMapel }}</strong>
                            <small>Pendalaman Materi • Ruang Kelas</small>
                        </div>
                    </div>

                    <div class="timeline-item">
                        <span class="tl-dot orange"></span>
                        <div class="tl-card warm">
                            <span class="tl-time orange">13:00 - 14:30 WIB</span>
                            <strong id="schedRoleTitle">Bimbingan Wali Kelas</strong>
                            <small id="schedRoleSub">Evaluasi Akademik {{ $initWali }}</small>
                        </div>
                    </div>
                </div>

                {{-- TOMBOL UNDUH REKAP --}}
                <a href="{{ url('/web-claver/admin/laporan?type=jadwal-guru') }}" class="btn-download-rekap">
                    Unduh Rekap Mengajar (PDF)
                </a>
            </div>

        </aside>

    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const cards = document.querySelectorAll('.teacher-card');
    const schedAvatar = document.getElementById('schedAvatar');
    const schedName = document.getElementById('schedName');
    const schedMapels = document.querySelectorAll('.js-sched-mapel');
    const schedRoleSub = document.getElementById('schedRoleSub');

    function activateCard(card) {
        cards.forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');

        if (schedAvatar) schedAvatar.textContent = card.dataset.inisial || 'GR';
        if (schedName) schedName.textContent = card.dataset.nama || '-';
        schedMapels.forEach(el => el.textContent = card.dataset.mapel || 'Mata Pelajaran');
        if (schedRoleSub) schedRoleSub.textContent = `Evaluasi Akademik ${card.dataset.wali || 'Siswa'}`;
    }

    cards.forEach(card => {
        card.addEventListener('click', function (e) {
            if (e.target.closest('a') || e.target.closest('button') || e.target.closest('form')) return;
            activateCard(card);
        });
    });
});
</script>
@endpush