@extends('layouts.kepsek')

@section('title', 'Rekap Data Guru & Pegawai (PTK) — Claver')
@section('page_title', 'Rekap Data Guru & Pegawai (PTK)')
@section('page_subtitle', 'Daftar lengkap pendidik dan tenaga kependidikan beserta status kepegawaian dan tugas mengajar')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepsek/kepsek_rekap_ptk.css') }}">
@endpush

@section('content')
@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Schema;

    $authUser = auth()->user();

    $checkPtkRbac = function (string $action = 'read') use ($authUser): bool {
        if (!$authUser) {
            return false;
        }

        $roleSlug = strtolower(trim((string) (
            $authUser->role->slug ?? $authUser->role->nama ?? $authUser->role ?? $authUser->role_name ?? ''
        )));
        if (in_array($roleSlug, ['admin', 'admin_claver', 'super_admin', 'superadmin'], true)) {
            return true;
        }

        $rbacTable = collect(['hak_akses', 'role_permissions', 'role_has_permissions', 'permissions'])
            ->first(fn ($t) => Schema::hasTable($t));

        if ($rbacTable) {
            $cols = Schema::getColumnListing($rbacTable);
            $roleCol = collect(['role_id', 'role_key', 'role', 'role_slug'])->first(fn ($c) => in_array($c, $cols, true));
            $modCol  = collect(['module_key', 'modul', 'module', 'permission', 'nama_permission', 'name'])->first(fn ($c) => in_array($c, $cols, true));
            $actCol  = collect(['action', 'aksi', 'ability'])->first(fn ($c) => in_array($c, $cols, true));
            $valCol  = collect(['is_allowed', 'allowed', 'can_access', 'status', 'value'])->first(fn ($c) => in_array($c, $cols, true));

            if ($modCol) {
                $query = DB::table($rbacTable);
                if ($roleCol) {
                    if ($roleCol === 'role_id' && !empty($authUser->role_id)) {
                        $query->where('role_id', $authUser->role_id);
                    } elseif ($roleSlug !== '') {
                        $query->whereRaw("LOWER({$roleCol}) = ?", [$roleSlug]);
                    }
                }

                $rows = $query->get();
                if ($rows->isNotEmpty()) {
                    $mods = ['kepsek_ptk', 'rekap_ptk', 'gtk', 'ptk', 'guru'];
                    $targetAct = strtolower(trim($action));

                    foreach ($rows as $row) {
                        $rowMod = strtolower(trim((string) ($row->{$modCol} ?? '')));
                        $matched = in_array($rowMod, $mods, true);
                        if (!$matched) {
                            foreach ($mods as $m) {
                                if ($rowMod === $m . '.' . $targetAct || $rowMod === $m . '_' . $targetAct) {
                                    $matched = true;
                                    break;
                                }
                            }
                        }
                        if (!$matched) {
                            continue;
                        }
                        if ($actCol) {
                            $rowAct = strtolower(trim((string) ($row->{$actCol} ?? '')));
                            if ($rowAct !== '' && $rowAct !== $targetAct && $rowAct !== '*') {
                                continue;
                            }
                        }
                        if ($valCol) {
                            return in_array($row->{$valCol}, [1, '1', true, 'true', 'allowed', 'izinkan', 'aktif'], true);
                        }
                        return true;
                    }
                    return false;
                }
            }
        }

        return in_array($roleSlug, ['kepsek', 'kepala_sekolah'], true);
    };

    $canExportPtk = $checkPtkRbac('export');

    $urlExportPdf = Route::has('kepsek.rekap_ptk')
        ? route('kepsek.rekap_ptk', array_merge(request()->only(['q', 'jenis', 'status']), ['print' => 1]))
        : url('/web-claver/kepsek/rekap-ptk?print=1');

    $hasFilter = request()->filled('q') || request()->filled('jenis') || request()->filled('status');
@endphp

{{-- 1. 3 KARTU KPI ATAS --}}
<section class="kp-ptk-kpi-grid">
    <div class="kp-ptk-kpi-card">
        <div>
            <span class="kp-ptk-kpi-label">Total PTK Aktif</span>
            <h2 class="kp-ptk-kpi-value">{{ (int) $totalPtk }} Orang</h2>
        </div>
        <span class="kp-ptk-pill blue">{{ (int) $lakiPtk }} L &bull; {{ (int) $perempPtk }} P</span>
    </div>

    <div class="kp-ptk-kpi-card">
        <div>
            <span class="kp-ptk-kpi-label">Status Kepegawaian</span>
            <h2 class="kp-ptk-kpi-value teal">{{ (int) $asnPppkCnt }} ASN/PPPK</h2>
        </div>
        <span class="kp-ptk-pill amber">{{ (int) $honorerCnt }} Honorer</span>
    </div>

    <div class="kp-ptk-kpi-card">
        <div>
            <span class="kp-ptk-kpi-label">Sertifikasi Pendidik</span>
            <h2 class="kp-ptk-kpi-value dark">{{ (int) $serdikCnt }} Serdik</h2>
        </div>
        <span class="kp-ptk-pill green">{{ (int) $persenS1Div }}% S1 / D-IV</span>
    </div>
</section>

{{-- 2. PANEL TABEL REKAP PTK --}}
<section class="kp-ptk-main-card">
    <div class="kp-ptk-toolbar">
        <form method="GET" action="{{ route('kepsek.rekap_ptk') }}" class="kp-ptk-filter-group" id="kpPtkFilterForm">
            {{-- 1. PENCARIAN + TOMBOL CARI & RESET (SEBELUM FILTER JENIS & STATUS) --}}
            <div class="kp-ptk-search-block">
                <div class="kp-ptk-search-wrap">
                    <i class="fa-solid fa-magnifying-glass kp-ptk-search-icon"></i>
                    <input type="text"
                           name="q"
                           id="kpPtkSearchInput"
                           value="{{ request('q') }}"
                           placeholder="Cari nama guru, pegawai, atau NIP..."
                           class="kp-ptk-search">
                </div>

                <button type="submit" class="kp-ptk-btn-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <span>Cari</span>
                </button>

                @if($hasFilter)
                    <a href="{{ route('kepsek.rekap_ptk') }}" class="kp-ptk-btn-reset">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Reset</span>
                    </a>
                @else
                    <button type="button" id="kpPtkResetBtn" class="kp-ptk-btn-reset">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Reset</span>
                    </button>
                @endif
            </div>

            {{-- 2. FILTER JENIS & STATUS --}}
            <select name="jenis" class="kp-ptk-select" onchange="this.form.submit()">
                <option value="">Jenis: Semua PTK</option>
                <option value="Guru" {{ request('jenis') === 'Guru' ? 'selected' : '' }}>Guru</option>
                <option value="Tendik" {{ request('jenis') === 'Tendik' ? 'selected' : '' }}>Tendik</option>
            </select>

            <select name="status" class="kp-ptk-select" onchange="this.form.submit()">
                <option value="">Status: Semua</option>
                <option value="ASN_PPPK" {{ request('status') === 'ASN_PPPK' ? 'selected' : '' }}>ASN / PPPK</option>
                <option value="PNS" {{ request('status') === 'PNS' ? 'selected' : '' }}>PNS</option>
                <option value="PPPK" {{ request('status') === 'PPPK' ? 'selected' : '' }}>PPPK</option>
                <option value="HONORER" {{ request('status') === 'HONORER' ? 'selected' : '' }}>Honorer</option>
            </select>
        </form>

        @if($canExportPtk)
            <a href="{{ $urlExportPdf }}" class="kp-ptk-btn-pdf" onclick="window.print(); return false;">
                Unduh Rekap PTK (PDF)
            </a>
        @else
            <span class="kp-ptk-btn-pdf" style="opacity:.55; pointer-events:none;">
                Unduh Terkunci
            </span>
        @endif
    </div>

    <div class="kp-ptk-table-wrap">
        <table class="kp-ptk-table">
            <thead>
                <tr>
                    <th>NAMA GURU / PEGAWAI</th>
                    <th>NIP / NUPTK</th>
                    <th>STATUS</th>
                    <th>JABATAN &amp; TUGAS</th>
                    <th>SERTIFIKASI</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ptkPaginator as $row)
                    @php
                        $avTheme = match($row['status_badge']) {
                            'pns'   => 'teal',
                            'pppk'  => 'indigo',
                            default => 'amber',
                        };
                    @endphp
                    <tr>
                        <td>
                            <div class="kp-ptk-person">
                                <div class="kp-ptk-avatar {{ $avTheme }}">{{ $row['initials'] }}</div>
                                <div>
                                    <strong>{{ $row['nama'] }}</strong>
                                    <span>{{ $row['sub_nama'] }}</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="kp-ptk-nip">{{ $row['nip'] }}</span>
                        </td>
                        <td>
                            <span class="kp-ptk-status {{ $row['status_badge'] }}">{{ $row['status_label'] }}</span>
                        </td>
                        <td>
                            <strong>{{ $row['jabatan'] }}</strong>
                            <span>{{ $row['tugas_sub'] }}</span>
                        </td>
                        <td>
                            <span class="kp-ptk-sert {{ $row['sert_badge'] }}">{{ $row['sert_label'] }}</span>
                        </td>
                        <td>
                            @if(\Illuminate\Support\Facades\Route::has('kepsek.rekap_ptk.show'))
                                <a href="{{ route('kepsek.rekap_ptk.show', $row['id']) }}" class="kp-ptk-detail-link">
                                    Detail
                                </a>
                            @else
                                <span class="kp-ptk-detail-link" style="opacity:.5;">Detail</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center; padding:32px; color:#94A3B8;">
                            Belum ada data guru atau pegawai PTK yang tercatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="kp-ptk-pagination-bar">
        <span class="kp-ptk-pagination-info">
            Menampilkan {{ $ptkPaginator->firstItem() ?? 0 }} – {{ $ptkPaginator->lastItem() ?? 0 }} dari {{ $ptkPaginator->total() }} data guru dan pegawai aktif
        </span>

        @if ($ptkPaginator->hasPages())
            <div class="kp-ptk-pagination-links">
                @foreach ($ptkPaginator->getUrlRange(max(1, $ptkPaginator->currentPage() - 2), min($ptkPaginator->lastPage(), $ptkPaginator->currentPage() + 2)) as $page => $url)
                    @if ($page == $ptkPaginator->currentPage())
                        <span class="kp-ptk-page-btn active">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="kp-ptk-page-btn">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($ptkPaginator->hasMorePages())
                    <a href="{{ $ptkPaginator->nextPageUrl() }}" class="kp-ptk-page-btn next">Next</a>
                @else
                    <span class="kp-ptk-page-btn next disabled">Next</span>
                @endif
            </div>
        @endif
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const resetBtn = document.getElementById('kpPtkResetBtn');
    const form     = document.getElementById('kpPtkFilterForm');
    resetBtn?.addEventListener('click', function () {
        const input = document.getElementById('kpPtkSearchInput');
        if (input) input.value = '';
        form?.querySelectorAll('select').forEach((sel) => { sel.value = ''; });
        form?.submit();
    });
});
</script>
@endsection