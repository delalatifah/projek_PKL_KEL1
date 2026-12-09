@extends('layouts.kepegawaian-claver')

@section('title', 'Pratinjau Laporan Kepegawaian')
@section('page_title', 'Pratinjau Laporan Kepegawaian')
@section('page_subtitle', 'Tinjau dan cetak dokumen resmi rekapitulasi PTK')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/laporan_index.css') }}">
    <style>
        .kl-preview-page {
            max-width: 960px;
            margin: 0 auto;
        }
        .kl-preview-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        .kl-preview-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .kl-preview-topbar .btn-kl-gray,
        .kl-preview-topbar .btn-lap-excel,
        .kl-preview-topbar .btn-kl-solid {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            height: 38px;
            padding: 0 15px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            line-height: 1;
            text-decoration: none;
            white-space: nowrap;
            width: auto;
            flex: 0 0 auto;
            box-sizing: border-box;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }
        .kl-preview-topbar .btn-lap-excel {
            background: #ffffff;
            color: #15803d;
            border: 1px solid #86efac;
        }
        .kl-preview-topbar .btn-lap-excel:hover {
            background: #f0fdf4;
            border-color: #22c55e;
            color: #166534;
        }
        .kl-preview-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 24px;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 0;
            }

            html,
            body {
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
            }

            .kl-preview-topbar,
            .no-print,
            header,
            nav,
            aside,
            .sidebar,
            .topbar,
            .navbar,
            .main-header,
            .page-header,
            .content-header,
            [class*="topbar"],
            [class*="header"] {
                display: none !important;
            }

            .kl-paper-preview,
            .kl-paper-preview [class*="header"],
            .paper-kop {
                display: block !important;
            }

            .kpg-laporan-page,
            .kl-preview-page {
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 12mm !important;
            }

            .kl-preview-card {
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                padding: 0 !important;
            }
        }
    </style>
@endpush

@section('content')
<div class="kpg-laporan-page kl-preview-page">

    <div class="kl-preview-topbar no-print">
        <a href="{{ route('kepegawaian.laporan.index', ['periode' => $periode ?? request('periode'), 'kategori' => $kategori ?? request('kategori'), 'status' => $status ?? request('status')]) }}"
           class="btn-kl-gray">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Daftar Laporan</span>
        </a>

        <div class="kl-preview-actions">
            <a href="{{ route('kepegawaian.laporan.excel', [
                   'jenis'    => $jenis,
                   'periode'  => $periode ?? request('periode'),
                   'kategori' => $kategori ?? request('kategori'),
                   'status'   => $status ?? request('status'),
               ]) }}"
               class="btn-lap-excel">
                <i class="fa-solid fa-file-excel"></i>
                <span>Unduh Excel</span>
            </a>

            <button type="button" class="btn-kl-solid" onclick="window.print()">
                <i class="fa-solid fa-print"></i>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>

    <div class="kl-preview-card">
        <div class="kl-paper-preview">
            <div class="paper-kop">
                <strong>PEMERINTAH PROVINSI JAWA BARAT — DINAS PENDIDIKAN</strong>
                <span>{{ strtoupper($judulLaporan ?? str_replace('-', ' ', $jenis)) }}</span>
                <small>Periode Akademik: {{ $periode ?? request('periode', 'TA 2026/2027 — Ganjil') }}</small>
            </div>

            <div class="paper-summary-line">
                Ringkasan Data: {{ $cakupanText ?? ('Kategori: ' . ($kategori ?? request('kategori', 'semua')) . ' • Status: ' . ($status ?? request('status', 'semua'))) }}
            </div>

            <table class="paper-mini-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Lengkap PTK</th>
                        <th>NIP / NUPTK</th>
                        <th>Status / Gol</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($barisLaporan ?? [] as $i => $row)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $row['nama'] ?? '-' }}</td>
                            <td>{{ $row['identitas'] ?? '-' }}</td>
                            <td>{{ $row['status_gol'] ?? '-' }}</td>
                            <td>{{ $row['keterangan'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td>1</td>
                            <td>Drs. Slamet Widodo, M.Pd</td>
                            <td>19780412 200501 1 008</td>
                            <td>PNS • IV/a</td>
                            <td>Guru Matematika (28 JTM)</td>
                        </tr>
                        <tr>
                            <td>2</td>
                            <td>Rina Nurhayati, S.Kom</td>
                            <td>19890821 201903 2 011</td>
                            <td>PPPK • IX</td>
                            <td>Kepala Tata Usaha (37.5 Jam)</td>
                        </tr>
                        <tr>
                            <td>3</td>
                            <td>Siti Rahmawati, S.Si</td>
                            <td>19910315 202012 2 019</td>
                            <td>PNS • III/b</td>
                            <td>Guru Kimia (26 JTM)</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

@if(request()->boolean('cetak'))
@push('scripts')
<script>
    window.addEventListener('load', () => {
        setTimeout(() => window.print(), 250);
    });
</script>
@endpush
@endif