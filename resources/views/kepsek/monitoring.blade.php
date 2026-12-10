@extends('layouts.admin-claver')

@section('title', 'Monitoring Sekolah')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepsek/monitoring-sekolah.css') }}">
@endpush

@section('content')
<div class="mon-page">
    <div class="mon-header">
        <div>
            <h4 class="mon-title">Monitoring Sekolah</h4>
            <p class="mon-sub">
                Rekap rombel, jumlah siswa (L/P), wali kelas, dan validasi data — Tahun Ajaran {{ $taLabel }}
            </p>
        </div>

        <div class="mon-actions">
            <a href="{{ request()->fullUrlWithQuery(['format' => 'xls']) }}" class="mon-btn-export">
                Export XLS
            </a>
        </div>
    </div>

    <form method="GET" action="{{ url()->current() }}" class="mon-filter">
        <input
            type="text"
            name="ta"
            value="{{ $fTa }}"
            class="mon-input"
            placeholder="Tahun Ajaran (cth: 2026/2027)"
        >
        <select name="fase" class="mon-select">
            <option value="" {{ $fFase === '' ? 'selected' : '' }}>Semua Fase (A, B, C)</option>
            <option value="A" {{ str_contains($fFase, 'A') ? 'selected' : '' }}>Fase A (Kelas 1 - 2)</option>
            <option value="B" {{ str_contains($fFase, 'B') ? 'selected' : '' }}>Fase B (Kelas 3 - 4)</option>
            <option value="C" {{ str_contains($fFase, 'C') ? 'selected' : '' }}>Fase C (Kelas 5 - 6)</option>
        </select>
        <button type="submit" class="mon-btn-apply">Terapkan</button>
        <a href="{{ url()->current() }}" class="mon-btn-reset">Reset</a>
    </form>

    <div class="mon-summary-grid">
        <div class="mon-summary-card">
            <div class="mon-summary-label">Total Rombel Aktif</div>
            <div class="mon-summary-value">{{ $totalRombelAll }}</div>
        </div>
        <div class="mon-summary-card">
            <div class="mon-summary-label">Total Siswa Terpantau</div>
            <div class="mon-summary-value">{{ $totalSiswaAll }}</div>
        </div>
    </div>

    <div class="mon-cards-grid">
        @forelse ($tingkatCards as $card)
            <div class="mon-card">
                <div class="mon-card-top">
                    <div>
                        <span class="mon-code-pill">{{ $card['code_label'] }}</span>
                        <h6 class="mon-card-title">{{ $card['title'] }}</h6>
                    </div>
                    <span class="mon-valid-badge {{ $card['is_full_valid'] ? 'is-ok' : 'is-warn' }}">
                        {{ $card['valid_badge'] }}
                    </span>
                </div>

                <p class="mon-rombel-line">
                    {{ $card['rombel_line'] !== '' ? $card['rombel_line'] : 'Belum ada data rombel' }}
                </p>

                <div class="mon-metrics">
                    <div class="mon-metric-item">
                        <div class="mon-metric-label">Total</div>
                        <div class="mon-metric-val">{{ $card['total_siswa'] }}</div>
                    </div>
                    <div class="mon-metric-item">
                        <div class="mon-metric-label">Laki-Laki</div>
                        <div class="mon-metric-val">{{ $card['siswa_l'] }}</div>
                    </div>
                    <div class="mon-metric-item">
                        <div class="mon-metric-label">Perempuan</div>
                        <div class="mon-metric-val">{{ $card['siswa_p'] }}</div>
                    </div>
                </div>

                <div class="mon-wali-box">
                    <div class="mon-wali-heading">Wali Kelas</div>
                    @forelse ($card['wali_list'] as $wali)
                        <div class="mon-wali-row">
                            <span class="mon-wali-rombel">{{ $wali['rombel'] }}</span>
                            <span class="mon-wali-name">{{ $wali['nama'] }}</span>
                        </div>
                    @empty
                        <div class="mon-wali-name">-</div>
                    @endforelse
                </div>

                <div class="mon-card-footer">
                    <a href="{{ $card['detail_url'] }}" class="mon-detail-btn">
                        Lihat Detail Rombel
                    </a>
                </div>
            </div>
        @empty
            <div class="mon-table-card">
                <div class="mon-empty">Tidak ada data tingkat yang sesuai filter.</div>
            </div>
        @endforelse
    </div>

    <div class="mon-table-card">
        <div class="mon-table-head">Rekapitulasi per Tingkat</div>
        <div class="mon-table-wrap">
            <table class="mon-table">
                <thead>
                    <tr>
                        <th>Tingkat / Fase</th>
                        <th>Rombel</th>
                        <th class="mon-num">Total Siswa</th>
                        <th class="mon-num">L</th>
                        <th class="mon-num">P</th>
                        <th>Status Validasi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rombelSummaryList as $row)
                        <tr>
                            <td>Tingkat {{ $row['tingkat'] }} ({{ $row['fase'] }})</td>
                            <td>{{ $row['rombel_line'] !== '' ? $row['rombel_line'] : '-' }}</td>
                            <td class="mon-num">{{ $row['total_siswa'] }}</td>
                            <td class="mon-num">{{ $row['siswa_l'] }}</td>
                            <td class="mon-num">{{ $row['siswa_p'] }}</td>
                            <td>{{ $row['valid_text'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection