@extends('layouts.admin-claver')

@section('title', 'Data Siswa')
@section('page_title', 'Data Siswa')
@section('page_subtitle', 'Kelola daftar peserta didik, NISN, kelas, dan status keaktifan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/siswa/siswa-index.css') }}">
    <style>
        .bulk-action-bar {
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 18px;
            margin-bottom: 14px;
            background: #FEF2F2;
            border: 1px solid #FECACA;
            border-radius: 12px;
            animation: fadeInBulk 0.18s ease-out;
        }
        .bulk-action-bar.show {
            display: flex;
        }
        .bulk-info {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13.5px;
            font-weight: 600;
            color: #991B1B;
        }
        .bulk-actions-right {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-bulk-cancel {
            padding: 7px 14px;
            border-radius: 8px;
            border: 1px solid #CBD5E1;
            background: #ffffff;
            color: #475569;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-bulk-delete {
            padding: 7px 16px;
            border-radius: 8px;
            border: none;
            background: #DC2626;
            color: #ffffff;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s ease;
        }
        .btn-bulk-delete:hover {
            background: #B91C1C;
        }
        @keyframes fadeInBulk {
            from { opacity: 0; transform: translateY(-4px); }
            to   { opacity: 1; transform: translateY(0); }
        }
    </style>
@endpush

@section('content')
<div class="siswa-page">

    @if(session('success'))
        <div style="background:#DCFCE7;border:1px solid #BBF7D0;color:#15803D;padding:12px 16px;border-radius:12px;font-size:13px;font-weight:600;margin-bottom:16px;display:flex;align-items:center;gap:10px;">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- ==================== 1. KPI SUMMARY CARDS ==================== --}}
    <section class="siswa-kpi-grid anim-fade-up" style="--delay: 0.05s;">

        {{-- KARTU 1: TOTAL SISWA TERDAFTAR --}}
        <div class="siswa-kpi-card">
            <div class="kpi-header-row">
                <div class="kpi-mini-icon teal">
                    <i class="fa-regular fa-user"></i>
                </div>
                <span class="kpi-title">Total Siswa Terdaftar</span>
            </div>
            <div class="kpi-bottom-row">
                <strong class="kpi-number">{{ number_format($totalSiswaTerdaftar ?? 0, 0, ',', '.') }}</strong>
                <span class="kpi-pill green">100%</span>
            </div>
        </div>

        {{-- KARTU 2: SISWA LAKI-LAKI --}}
        <div class="siswa-kpi-card">
            <div class="kpi-header-row">
                <div class="kpi-mini-icon blue">
                    <i class="fa-regular fa-user"></i>
                </div>
                <span class="kpi-title">Siswa Laki-laki</span>
            </div>
            <div class="kpi-bottom-row">
                <strong class="kpi-number">{{ number_format($totalLaki ?? 0, 0, ',', '.') }}</strong>
                <span class="kpi-pill blue">{{ str_replace('.', ',', $persenLaki ?? 0) }}%</span>
            </div>
        </div>

        {{-- KARTU 3: SISWA PEREMPUAN --}}
        <div class="siswa-kpi-card">
            <div class="kpi-header-row">
                <div class="kpi-mini-icon pink">
                    <i class="fa-regular fa-user"></i>
                </div>
                <span class="kpi-title">Siswa Perempuan</span>
            </div>
            <div class="kpi-bottom-row">
                <strong class="kpi-number">{{ number_format($totalPerempuan ?? 0, 0, ',', '.') }}</strong>
                <span class="kpi-pill pink">{{ str_replace('.', ',', $persenPerempuan ?? 0) }}%</span>
            </div>
        </div>

        {{-- KARTU 4: SISWA BARU --}}
        <div class="siswa-kpi-card">
            <div class="kpi-header-row">
                <div class="kpi-mini-icon yellow">
                    <i class="fa-solid fa-plus"></i>
                </div>
                <span class="kpi-title">Siswa Baru ({{ $tahunIni ?? date('Y') }})</span>
            </div>
            <div class="kpi-bottom-row">
                <strong class="kpi-number">{{ number_format($totalSiswaBaru ?? 0, 0, ',', '.') }}</strong>
                <span class="kpi-pill amber">Kelas 1</span>
            </div>
        </div>

    </section>

    {{-- ==================== 2. MAIN TABLE CARD ==================== --}}
    <section class="siswa-table-card anim-fade-up" style="--delay: 0.14s;">

        {{-- FILTER & TOOLBAR --}}
        <form method="GET" action="{{ route('adminclaver.siswa.index') }}" class="table-toolbar" id="filterForm">
            <div class="toolbar-left">
                {{-- SEARCH INPUT --}}
                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama siswa, NIS, atau NISN..."
                           autocomplete="off">
                </div>

                {{-- FILTER KELAS --}}
                <div class="select-wrapper">
                    <select name="kelas_id" onchange="document.getElementById('filterForm').submit()">
                        <option value="">Semua Kelas</option>
                        @foreach($kelasList as $kelas)
                            <option value="{{ $kelas->id }}" {{ request('kelas_id') == $kelas->id ? 'selected' : '' }}>
                                {{ $kelas->nama_kelas }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- FILTER STATUS --}}
                <div class="select-wrapper">
                    <select name="status" onchange="document.getElementById('filterForm').submit()">
                        <option value="">Status: Semua</option>
                        @foreach($statusList as $st)
                            <option value="{{ $st }}" {{ request('status') == $st ? 'selected' : '' }}>
                                Status: {{ $st }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="toolbar-right">
                {{-- TOMBOL EXPORT --}}
                <a href="{{ url('/web-claver/admin/export?type=siswa') }}" class="btn-export">
                    <i class="fa-solid fa-download"></i>
                    <span>Export</span>
                </a>

                {{-- TOMBOL TAMBAH SISWA --}}
                <a href="{{ route('adminclaver.siswa.create') }}" class="btn-add-siswa">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambah Siswa</span>
                </a>
            </div>
        </form>

        {{-- BAR HAPUS MASSAL (OTOMATIS MUNCUL SAAT ADA CHECKBOX DICENTANG) --}}
        <div class="bulk-action-bar" id="bulkActionBar">
            <div class="bulk-info">
                <i class="fa-solid fa-circle-check"></i>
                <span><strong id="selectedCount">0</strong> data siswa dipilih</span>
            </div>

            <div class="bulk-actions-right">
                <button type="button" class="btn-bulk-cancel" id="btnCancelSelection">
                    Batal Pilih
                </button>
                <button type="button" class="btn-bulk-delete" id="btnBulkDelete">
                    <i class="fa-regular fa-trash-can"></i>
                    <span>Hapus Terpilih</span>
                </button>
            </div>
        </div>

        {{-- FORM TERSEMBUNYI UNTUK BULK DELETE --}}
        <form id="bulkDeleteForm" method="POST" action="{{ route('adminclaver.siswa.bulk_destroy') }}" hidden>
            @csrf
            @method('DELETE')
            <div id="bulkHiddenInputs"></div>
        </form>

        {{-- RESPONSIVE TABLE --}}
        <div class="table-responsive">
            <table class="claver-table">
                <thead>
                    <tr>
                        <th class="col-check">
                            <input type="checkbox" id="checkAll" aria-label="Pilih Semua Siswa">
                        </th>
                        <th>NIS / NISN</th>
                        <th>NAMA LENGKAP SISWA</th>
                        <th>KELAS</th>
                        <th>JENIS KELAMIN</th>
                        <th>NO. TELEPON WALI</th>
                        <th>STATUS</th>
                        <th class="text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $avatarThemes = ['teal', 'pink', 'blue', 'purple', 'orange', 'green'];
                    @endphp

                    @forelse($siswa as $index => $item)
                        @php
                            $inisial = collect(explode(' ', $item->nama_lengkap))
                                ->filter()
                                ->take(2)
                                ->map(fn($w) => strtoupper(substr($w, 0, 1)))
                                ->implode('');

                            $theme = $avatarThemes[$index % count($avatarThemes)];

                            $riwayatAktif = $item->riwayat_kelas?->sortByDesc('id')->first();
                            $namaKelas    = $riwayatAktif?->kelas?->nama_kelas ?? '-';

                            $jkText = $item->jenis_kelamin?->nama_jenis_kelamin ?? '-';
                            $noTelp = $item->no_hp ?? $item->telepon ?? '-';

                            $statusClass = match($item->status) {
                                'Aktif'     => 'badge-aktif',
                                'Lulus'     => 'badge-lulus',
                                'Pindah'    => 'badge-cuti',
                                'Keluar',
                                'Meninggal' => 'badge-nonaktif',
                                default     => 'badge-aktif',
                            };
                        @endphp

                        <tr>
                            <td class="col-check">
                                <input type="checkbox" class="row-check" value="{{ $item->id }}">
                            </td>

                            {{-- NIS / NISN --}}
                            <td>
                                <div class="nis-primary">{{ $item->nis ?? '-' }}</div>
                                <div class="nisn-secondary">{{ $item->nisn ?? '-' }}</div>
                            </td>

                            {{-- NAMA LENGKAP + AVATAR INISIAL --}}
                            <td>
                                <div class="student-identity">
                                    <div class="student-avatar {{ $theme }}">
                                        {{ $inisial ?: 'SW' }}
                                    </div>
                                    <div class="student-meta">
                                        <strong>{{ $item->nama_lengkap }}</strong>
                                        <span>{{ $item->email ?? strtolower(str_replace(' ', '.', $item->nama_lengkap)) . '@claver.sch.id' }}</span>
                                    </div>
                                </div>
                            </td>

                            {{-- KELAS --}}
                            <td>
                                <span class="class-badge">{{ $namaKelas }}</span>
                            </td>

                            {{-- JENIS KELAMIN --}}
                            <td class="text-slate">{{ $jkText }}</td>

                            {{-- NO. TELEPON WALI --}}
                            <td class="text-slate">{{ $noTelp }}</td>

                            {{-- STATUS --}}
                            <td>
                                <span class="status-badge {{ $statusClass }}">{{ $item->status }}</span>
                            </td>

                            {{-- AKSI --}}
                            <td>
                                <div class="action-buttons">
                                    <a href="{{ route('adminclaver.siswa.show', $item->id) }}"
                                       class="btn-icon view"
                                       title="Detail Siswa">
                                        <i class="fa-regular fa-eye"></i>
                                    </a>

                                    <a href="{{ route('adminclaver.siswa.edit', $item->id) }}"
                                       class="btn-icon edit"
                                       title="Edit Data Siswa">
                                        <i class="fa-regular fa-pen-to-square"></i>
                                    </a>

                                    <form method="POST"
                                          action="{{ route('adminclaver.siswa.destroy', $item->id) }}"
                                          style="display:inline;"
                                          onsubmit="return confirm('Yakin ingin menghapus data siswa {{ $item->nama_lengkap }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-icon delete" title="Hapus Data Siswa">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty-state">
                                <div class="empty-content">
                                    <i class="fa-regular fa-folder-open"></i>
                                    <p>Belum ada data siswa yang ditemukan.</p>
                                    <a href="{{ route('adminclaver.siswa.create') }}" class="btn-add-siswa small">
                                        <i class="fa-solid fa-plus"></i> Tambah Siswa Pertama
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- TABLE FOOTER & PAGINATION --}}
        @if($siswa->total() > 0)
            @php
                $startPage = max(1, $siswa->currentPage() - 1);
                $endPage   = min($siswa->lastPage(), $siswa->currentPage() + 1);
                $pageUrls  = $siswa->getUrlRange($startPage, $endPage);
            @endphp

            <div class="table-footer">
                <div class="pagination-info">
                    Menampilkan <strong>{{ $siswa->firstItem() }} - {{ $siswa->lastItem() }}</strong>
                    dari <strong>{{ number_format($siswa->total(), 0, ',', '.') }}</strong> data siswa
                </div>

                <div class="pagination-controls">
                    {{-- PREV --}}
                    @if($siswa->onFirstPage())
                        <span class="page-btn disabled"><i class="fa-solid fa-chevron-left"></i></span>
                    @else
                        <a href="{{ $siswa->previousPageUrl() }}" class="page-btn"><i class="fa-solid fa-chevron-left"></i></a>
                    @endif

                    {{-- PAGE NUMBERS --}}
                    @foreach($pageUrls as $page => $url)
                        <a href="{{ $url }}" class="page-btn {{ $page == $siswa->currentPage() ? 'active' : '' }}">
                            {{ $page }}
                        </a>
                    @endforeach

                    @if($siswa->currentPage() + 1 < $siswa->lastPage())
                        <span class="page-dots">...</span>
                    @endif

                    {{-- NEXT --}}
                    @if($siswa->hasMorePages())
                        <a href="{{ $siswa->nextPageUrl() }}" class="page-btn"><i class="fa-solid fa-chevron-right"></i></a>
                    @else
                        <span class="page-btn disabled"><i class="fa-solid fa-chevron-right"></i></span>
                    @endif
                </div>
            </div>
        @endif

    </section>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const checkAll          = document.getElementById('checkAll');
    const rowChecks         = document.querySelectorAll('.row-check');
    const bulkActionBar     = document.getElementById('bulkActionBar');
    const selectedCountEl   = document.getElementById('selectedCount');
    const btnCancelSelect   = document.getElementById('btnCancelSelection');
    const btnBulkDelete     = document.getElementById('btnBulkDelete');
    const bulkDeleteForm    = document.getElementById('bulkDeleteForm');
    const bulkHiddenInputs  = document.getElementById('bulkHiddenInputs');

    function syncBulkState() {
        const checkedBoxes = Array.from(rowChecks).filter(cb => cb.checked);
        const count = checkedBoxes.length;

        if (selectedCountEl) selectedCountEl.textContent = count;

        if (count > 0) {
            bulkActionBar?.classList.add('show');
        } else {
            bulkActionBar?.classList.remove('show');
        }

        if (checkAll && rowChecks.length > 0) {
            checkAll.checked = (count === rowChecks.length);
            checkAll.indeterminate = (count > 0 && count < rowChecks.length);
        }
    }

    checkAll?.addEventListener('change', function () {
        rowChecks.forEach(cb => cb.checked = this.checked);
        syncBulkState();
    });

    rowChecks.forEach(cb => {
        cb.addEventListener('change', syncBulkState);
    });

    btnCancelSelect?.addEventListener('click', function () {
        rowChecks.forEach(cb => cb.checked = false);
        if (checkAll) {
            checkAll.checked = false;
            checkAll.indeterminate = false;
        }
        syncBulkState();
    });

    btnBulkDelete?.addEventListener('click', function () {
        const checkedBoxes = Array.from(rowChecks).filter(cb => cb.checked);
        if (checkedBoxes.length === 0) return;

        if (!confirm(`Yakin ingin menghapus ${checkedBoxes.length} data siswa terpilih secara permanen?`)) {
            return;
        }

        bulkHiddenInputs.innerHTML = '';
        checkedBoxes.forEach(cb => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = cb.value;
            bulkHiddenInputs.appendChild(input);
        });

        bulkDeleteForm?.submit();
    });
});
</script>
@endpush