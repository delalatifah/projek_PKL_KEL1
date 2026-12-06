@extends('layouts.kepegawaian-claver')

@section('title', 'Laporan & Rekapitulasi Kepegawaian')
@section('page_title', 'Laporan & Rekapitulasi Kepegawaian')
@section('page_subtitle', 'Cetak Daftar Urut Kepangkatan (DUK), rekap beban mengajar JTM, mutasi, dan profil PTK resmi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/laporan_index.css') }}">
@endpush

@section('content')
<div class="kpg-laporan-page">

    {{-- ==================== 1. FILTER BAR & UNDUH PAKET ZIP ==================== --}}
    <section class="kl-filter-card anim-fade-up" style="--delay: 0.04s;">
        <form method="GET" action="{{ route('kepegawaian.laporan.index') }}" class="kl-filter-fields" id="klFilterForm">
            <div class="kl-field">
                <label>PERIODE LAPORAN</label>
                <select name="periode" onchange="document.getElementById('klFilterForm').submit()">
                    <option value="TA 2026/2027 — Ganjil" {{ $periode === 'TA 2026/2027 — Ganjil' ? 'selected' : '' }}>TA 2026/2027 — Ganjil</option>
                    <option value="TA 2026/2027 — Genap" {{ $periode === 'TA 2026/2027 — Genap' ? 'selected' : '' }}>TA 2026/2027 — Genap</option>
                    <option value="TA 2025/2026 — Genap" {{ $periode === 'TA 2025/2026 — Genap' ? 'selected' : '' }}>TA 2025/2026 — Genap</option>
                </select>
            </div>

            <div class="kl-field">
                <label>KATEGORI PTK</label>
                <select name="kategori" onchange="document.getElementById('klFilterForm').submit()">
                    <option value="semua" {{ $kategori === 'semua' ? 'selected' : '' }}>Semua PTK ({{ $totalPtk }})</option>
                    <option value="guru" {{ $kategori === 'guru' ? 'selected' : '' }}>Pendidik / Guru</option>
                    <option value="tendik" {{ $kategori === 'tendik' ? 'selected' : '' }}>Tenaga Kependidikan</option>
                </select>
            </div>

            <div class="kl-field">
                <label>STATUS KEPEGAWAIAN</label>
                <select name="status" onchange="document.getElementById('klFilterForm').submit()">
                    <option value="semua" {{ $status === 'semua' ? 'selected' : '' }}>PNS, PPPK &amp; GTY/PTY</option>
                    <option value="PNS" {{ $status === 'PNS' ? 'selected' : '' }}>Khusus PNS</option>
                    <option value="PPPK" {{ $status === 'PPPK' ? 'selected' : '' }}>Khusus PPPK</option>
                    <option value="HONORER" {{ $status === 'HONORER' ? 'selected' : '' }}>GTY / PTY / Honorer</option>
                </select>
            </div>
        </form>

        <a href="{{ route('kepegawaian.laporan.export', 'paket-lengkap') }}" class="btn-kl-zip">
            Unduh Paket Laporan (ZIP)
        </a>
    </section>

    {{-- ==================== 2. GRID 4 KARTU JENIS LAPORAN (2x2) ==================== --}}
    <section class="kl-reports-grid">
        @foreach($daftarLaporan as $idx => $lap)
            <article class="kl-report-card anim-fade-up" style="--delay: {{ 0.08 + ($idx * 0.05) }}s;">
                <div class="kl-rc-top">
                    <div class="kl-rc-head-left">
                        <div class="kl-rc-icon {{ $lap['theme'] }}">
                            <i class="{{ $lap['icon'] }}"></i>
                        </div>
                        <div>
                            <h3>{{ $lap['judul'] }}</h3>
                            <p>{{ $lap['deskripsi'] }}</p>
                        </div>
                    </div>

                    <span class="kl-rc-badge {{ $lap['theme'] }}">{{ $lap['badge'] }}</span>
                </div>

                <div class="kl-rc-info-strip">
                    <div class="strip-left">
                        <span>{{ $lap['info_label'] }}</span>
                        <strong class="{{ $lap['info_val_cls'] ?? '' }}">{{ $lap['info_val'] }}</strong>
                    </div>

                    <span class="strip-status {{ $lap['status_theme'] }}">{{ $lap['status_text'] }}</span>
                </div>

                <div class="kl-rc-actions">
                    <button type="button"
                            class="btn-kl-outline"
                            onclick="openReportPreview('{{ $lap['judul'] }}', '{{ $periode }}', '{{ $lap['info_val'] }}')">
                        Pratinjau Laporan
                    </button>

                    <button type="button"
                            class="btn-kl-solid"
                            onclick="openReportPreview('{{ $lap['judul'] }}', '{{ $periode }}', '{{ $lap['info_val'] }}', true)">
                        Cetak PDF
                    </button>

                    <a href="{{ route('kepegawaian.laporan.export', $lap['slug']) }}" class="btn-kl-gray">
                        Unduh Excel
                    </a>
                </div>
            </article>
        @endforeach
    </section>

    {{-- ==================== 3. RIWAYAT DOKUMEN LAPORAN TERAKHIR ==================== --}}
    <section class="kl-history-card anim-fade-up" style="--delay: 0.25s;">
        <div class="kl-history-head">
            <h3>Riwayat Dokumen Laporan Terakhir</h3>
            <p>Arsip laporan resmi yang telah digenerate dan siap diunduh ulang kapan saja</p>
        </div>

        <div class="table-responsive">
            <table class="kl-history-table">
                <thead>
                    <tr>
                        <th>NAMA DOKUMEN LAPORAN</th>
                        <th>PERIODE</th>
                        <th>WAKTU CETAK</th>
                        <th class="text-center">FORMAT</th>
                        <th class="text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($riwayatDokumen as $doc)
                        <tr>
                            <td class="doc-name">{{ $doc['nama'] }}</td>
                            <td class="doc-period">{{ $doc['periode'] }}</td>
                            <td class="doc-time">{{ $doc['waktu'] }}</td>
                            <td class="text-center">
                                <span class="fmt-badge {{ $doc['theme'] }}">{{ $doc['format'] }}</span>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('kepegawaian.laporan.export', $doc['slug']) }}" class="doc-download-link">
                                    Unduh Ulang &darr;
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

</div>

{{-- ==================== MODAL PRATINJAU & CETAK PDF LAPORAN ==================== --}}
<div class="kl-modal-backdrop" id="reportPreviewModal">
    <div class="kl-modal-card">
        <div class="kl-modal-head">
            <h4 id="repModalTitle">Pratinjau Laporan Kepegawaian</h4>
            <button type="button" class="kl-modal-close" onclick="closeReportPreview()">&times;</button>
        </div>

        <div class="kl-paper-preview">
            <div class="paper-kop">
                <strong>PEMERINTAH PROVINSI JAWA BARAT — DINAS PENDIDIKAN</strong>
                <span id="repSubTitle">LAPORAN RESMI KEPEGAWAIAN &amp; PTK</span>
                <small id="repPeriodeText">Periode: TA 2026/2027 — Ganjil</small>
            </div>

            <div class="paper-summary-line" id="repCakupanText"></div>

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
                </tbody>
            </table>
        </div>

        <div class="kl-modal-foot">
            <button type="button" class="btn-kl-gray" onclick="closeReportPreview()">Tutup</button>
            <button type="button" class="btn-kl-solid" onclick="window.print()">
                <i class="fa-solid fa-print"></i> Cetak / Simpan PDF
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const repModal = document.getElementById('reportPreviewModal');

    function openReportPreview(judul, periode, cakupan, autoPrint = false) {
        document.getElementById('repModalTitle').textContent = 'Pratinjau: ' + judul;
        document.getElementById('repSubTitle').textContent = judul.toUpperCase();
        document.getElementById('repPeriodeText').textContent = 'Periode Akademik: ' + periode;
        document.getElementById('repCakupanText').textContent = 'Ringkasan Data: ' + cakupan;
        repModal.classList.add('open');

        if (autoPrint) {
            setTimeout(() => window.print(), 250);
        }
    }

    function closeReportPreview() {
        repModal.classList.remove('open');
    }

    repModal?.addEventListener('click', (e) => {
        if (e.target === repModal) closeReportPreview();
    });
</script>
@endpush