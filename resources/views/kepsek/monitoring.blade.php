@extends('layouts.kepsek')

@section('title', 'Monitoring Sekolah (Tampilan Kartu Rombel) — Claver')
@section('page_title', 'Monitoring Sekolah (Tampilan Kartu Rombel)')
@section('page_subtitle', 'Pemantauan tiap tingkat kelas, wali kelas bertugas, jumlah peserta didik, dan status validasi F-PD di Claver')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepsek/kepsek_monitoring.css') }}">
@endpush

@section('content')
@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Schema;

    $authUser = auth()->user();

    $checkMonitorRbac = function (string $action = 'read') use ($authUser): bool {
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
                    $mods = ['kepsek_monitoring', 'monitoring_sekolah', 'monitoring', 'kesiswaan', 'dashboard'];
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

    $canExportMonitor = $checkMonitorRbac('export');

    $fTa            = (string) ($fTa ?? request('ta', '2026/2027'));
    $fFase          = (string) ($fFase ?? request('fase', ''));
    $filteredCards  = collect($filteredCards ?? []);
    $totalRombelAll = (int) ($totalRombelAll ?? $filteredCards->sum('rombel_count'));
    $totalSiswaAll  = (int) ($totalSiswaAll ?? $filteredCards->sum('total_siswa'));

    $exportMonitoringUrl = route('kepsek.monitoring', [
        'format' => 'xls',
        'ta'     => $fTa,
        'fase'   => $fFase,
    ]);
@endphp

<section class="kp-mon-main-card">
    {{-- TOOLBAR FILTER & REKAP RINGKAS --}}
    <div class="kp-mon-toolbar">
        <form method="GET" action="{{ route('kepsek.monitoring') }}" class="kp-mon-filters" id="kpMonFilterForm">
    <select name="ta" class="kp-mon-select" onchange="this.form.submit()">
        <option value="2026/2027" {{ $fTa === '2026/2027' ? 'selected' : '' }}>Tahun Ajaran: 2026/2027</option>
        <option value="2025/2026" {{ $fTa === '2025/2026' ? 'selected' : '' }}>Tahun Ajaran: 2025/2026</option>
    </select>

    <select name="fase" class="kp-mon-select" onchange="this.form.submit()">
        <option value="" {{ $fFase === '' ? 'selected' : '' }}>Fase: Semua (A, B, C)</option>
        <option value="Fase A" {{ $fFase === 'Fase A' ? 'selected' : '' }}>Fase A (Kelas 1–2)</option>
        <option value="Fase B" {{ $fFase === 'Fase B' ? 'selected' : '' }}>Fase B (Kelas 3–4)</option>
        <option value="Fase C" {{ $fFase === 'Fase C' ? 'selected' : '' }}>Fase C (Kelas 5–6)</option>
    </select>

    <div class="kp-mon-summary-pill">
        Total: <strong>{{ $totalRombelAll }} Rombel</strong> &bull; <strong>{{ number_format($totalSiswaAll, 0, ',', '.') }} Siswa</strong>
    </div>
</form>
        @if($canExportMonitor)
            <a href="{{ $exportMonitoringUrl }}" class="kp-mon-btn-export">
                Unduh Rekap Monitoring
            </a>
        @else
            <span class="kp-mon-btn-export" style="opacity:.55; pointer-events:none;">
                Unduh Terkunci
            </span>
        @endif
    </div>

    {{-- GRID 6 KARTU TINGKAT KELAS --}}
    <div class="kp-mon-cards-grid">
        @foreach($filteredCards as $card)
            @php
                $rombelSummary = collect($card['rombel_items'] ?? [])
                    ->map(fn ($r) => $r['nama_kelas'] . ' (' . $r['jumlah'] . ' Siswa)')
                    ->implode(' &bull; ');
            @endphp
            <article class="kp-mon-card">
                <div class="kp-mon-card-top">
                    <span class="kp-mon-kls-tag">{{ $card['kode'] }}</span>
                    <span class="kp-mon-valid-badge {{ !empty($card['is_full_valid']) ? 'ok' : 'warn' }}">
                        {{ $card['valid_label'] }} @if(!empty($card['is_full_valid'])) &check; @endif
                    </span>
                </div>

                <h3 class="kp-mon-card-title">{{ $card['judul'] }}</h3>
                <p class="kp-mon-card-sub">{!! $rombelSummary !!}</p>

                <div class="kp-mon-student-box">
                    <small>Total Peserta Didik</small>
                    <div class="kp-mon-student-row">
                        <strong>{{ (int) ($card['total_siswa'] ?? 0) }} Siswa</strong>
                        <span class="kp-mon-lp">{{ (int) ($card['laki'] ?? 0) }} L &bull; {{ (int) ($card['perempuan'] ?? 0) }} P</span>
                    </div>
                </div>

                <div class="kp-mon-wali-box">
                    <small>Wali Kelas Bertugas:</small>
                    <ul>
                        @foreach(($card['rombel_items'] ?? []) as $rb)
                            <li>&bull; {{ $rb['nama_kelas'] }}: {{ $rb['wali_kelas'] }}</li>
                        @endforeach
                    </ul>
                </div>

                <a href="{{ route('kepsek.monitoring.show', ['tingkat' => $card['tingkat'], 'ta' => $fTa]) }}"
                   class="kp-mon-btn-detail">
                    Lihat Detail Rombel {{ $card['tingkat'] }} &rarr;
                </a>
            </article>
        @endforeach
    </div>
</section>
@endsection