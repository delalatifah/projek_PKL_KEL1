@extends('layouts.kesiswaan')

@section('title', 'Import & Export Data Siswa via Template Excel')
@section('page_title', 'Import & Export Data Siswa via Template Excel')
@section('page_subtitle', 'Unduh template Excel resmi Formulir F-PD / Dapodik, isi data massal peserta didik baru atau rombel, lalu unggah ke sistem')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_excel.css') }}">
@endpush

@section('content')

@if(session('success'))
    <div class="ex-alert success">
        <i class="fa-solid fa-circle-check"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if(session('error'))
    <div class="ex-alert error">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span>{{ session('error') }}</span>
    </div>
@endif

{{-- 1. LANGKAH 1 & LANGKAH 2 --}}
<section class="ex-top-grid">
    {{-- Langkah 1: Unduh Template Excel --}}
    <div class="ex-step-card">
        <div>
            <span class="ex-step-tag">LANGKAH 1</span>
            <h2 class="ex-step-title">Unduh Template Excel (.xls / .xlsx)</h2>
            <p class="ex-step-desc">
                Gunakan template lengkap 23 field Formulir F-PD atau file rekap Dapodik—sistem otomatis mencocokkan seluruh kolom siswa, orang tua, &amp; PIP.
            </p>

            <div class="ex-template-meta">
                <span>Template_Data_Siswa_SD_FPD_{{ date('Y') }}.xls</span>
                <strong>23 Kolom Lengkap (F-PD)</strong>
            </div>
        </div>

        <div class="ex-step-actions">
            <a href="{{ route('kesiswaan.excel.template') }}" class="ex-btn-solid">
                Unduh Template Kosong
            </a>
            <a href="{{ route('kesiswaan.excel.export') }}" class="ex-btn-outline">
                Export Data Siswa Saat Ini
            </a>
        </div>
    </div>

    {{-- Langkah 2: Unggah File Excel --}}
    <form method="POST" action="{{ route('kesiswaan.excel.import') }}" enctype="multipart/form-data" class="ex-step-card">
        @csrf
        <div>
            <span class="ex-step-tag">LANGKAH 2</span>
            <h2 class="ex-step-title">Unggah File Excel yang Sudah Diisi</h2>
            <p class="ex-step-desc">
                Sekali impor bisa memproses banyak siswa sekaligus dan otomatis mengarah ke halaman Data Siswa.
            </p>

            <label for="fileExcelInput" id="exDropzone" class="ex-dropzone">
                <input type="file" id="fileExcelInput" name="file_excel" accept=".xlsx,.xls,.csv,.txt" required hidden>
                <div class="ex-upload-icon">
                    <i class="fa-solid fa-arrow-up-from-bracket"></i>
                </div>
                <div id="exSelectedFileName" class="ex-drop-title">
                    Seret file Excel (.xlsx / .xls / .csv) ke sini atau Klik Pilih File
                </div>
                <div class="ex-drop-sub">
                    Maksimal ukuran file 10 MB • Maksimal 500 baris siswa per unggahan
                </div>
            </label>
        </div>

        <div class="ex-step-actions" style="margin-top:12px;">
            <button type="submit" class="ex-btn-solid" style="width:100%; justify-content:center;">
                <i class="fa-solid fa-file-import"></i> Import &amp; Buka Data Siswa
            </button>
        </div>
    </form>
</section>

{{-- 2. PRATINJAU STRUKTUR KOLOM TEMPLATE EXCEL --}}
<section class="ex-panel">
    <div class="ex-panel-head">
        <div>
            <h3 class="ex-panel-title">Pratinjau Struktur Kolom Template Excel (23 Field Formulir F-PD)</h3>
            <p class="ex-panel-sub">Seluruh field Identitas Peserta Didik, Data Orang Tua Kandung, dan Kesejahteraan PIP/KIP sesuai form tambah siswa (geser tabel ke kanan untuk melihat semua kolom)</p>
        </div>
        <span class="ex-valid-badge">Format Valid <i class="fa-solid fa-check"></i></span>
    </div>

    <div class="ex-table-wrap" style="overflow-x:auto;">
        <table class="ex-table" style="min-width:2400px;">
            <thead>
                <tr>
                    <th>A: NAMA_LENGKAP*</th>
                    <th>B: NIS*</th>
                    <th>C: NISN</th>
                    <th>D: NIK</th>
                    <th>E: NO_KK</th>
                    <th>F: NO_REG_AKTA_LAHIR</th>
                    <th>G: JK*</th>
                    <th>H: TEMPAT_LAHIR*</th>
                    <th>I: TGL_LAHIR*</th>
                    <th>J: ROMBEL</th>
                    <th>K: SEKOLAH_ASAL</th>
                    <th>L: NO_HP</th>
                    <th>M: ALAMAT</th>
                    <th>N: NAMA_AYAH</th>
                    <th>O: NIK_AYAH</th>
                    <th>P: PEKERJAAN_AYAH</th>
                    <th>Q: NAMA_IBU</th>
                    <th>R: NIK_IBU</th>
                    <th>S: PEKERJAAN_IBU</th>
                    <th>T: NOMOR_KIP</th>
                    <th>U: ALASAN_LAYAK_PIP</th>
                    <th>V: LAYAK_PIP</th>
                    <th>W: PENERIMA_KIP</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sampleRows as $sr)
                    <tr>
                        <td><strong>{{ $sr['nama'] }}</strong></td>
                        <td class="mono">{{ $sr['nis'] }}</td>
                        <td class="{{ $sr['nisn'] === '(Kosongkan)' ? 'muted' : 'mono' }}">{{ $sr['nisn'] }}</td>
                        <td class="mono">{{ $sr['nik'] }}</td>
                        <td class="mono">{{ $sr['no_kk'] }}</td>
                        <td class="mono">{{ $sr['no_reg_akta_lahir'] }}</td>
                        <td><span class="ex-jk {{ $sr['jk_style'] }}">{{ $sr['jk'] }}</span></td>
                        <td>{{ $sr['tempat_lahir'] }}</td>
                        <td class="mono">{{ $sr['tgl_lahir'] }}</td>
                        <td><span class="ex-rombel">{{ $sr['rombel'] }}</span></td>
                        <td>{{ $sr['sekolah_asal'] }}</td>
                        <td class="mono">{{ $sr['no_hp'] }}</td>
                        <td>{{ $sr['alamat'] }}</td>
                        <td>{{ $sr['nama_ayah'] }}</td>
                        <td class="mono">{{ $sr['nik_ayah'] }}</td>
                        <td>{{ $sr['pekerjaan_ayah'] }}</td>
                        <td>{{ $sr['nama_ibu'] }}</td>
                        <td class="mono">{{ $sr['nik_ibu'] }}</td>
                        <td>{{ $sr['pekerjaan_ibu'] }}</td>
                        <td class="mono">{{ $sr['nomor_kip'] ?: '-' }}</td>
                        <td>{{ $sr['alasan_layak_pip'] ?: '-' }}</td>
                        <td>{{ $sr['layak_pip'] }}</td>
                        <td>{{ $sr['penerima_kip'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

{{-- 3. RIWAYAT UNGGAHAN FILE EXCEL TERAKHIR --}}
<section class="ex-panel">
    <div class="ex-panel-head">
        <div>
            <h3 class="ex-panel-title">Riwayat Unggahan File Excel Terakhir</h3>
            <p class="ex-panel-sub">Log proses import massal data peserta didik beserta status validasi baris</p>
        </div>
        <span class="ex-stat-pill">
            {{ $totalDiproses }} Baris Diproses • {{ $totalBerhasil }} Berhasil • {{ $totalGagal }} Gagal
        </span>
    </div>

    <div class="ex-table-wrap">
        <table class="ex-table">
            <thead>
                <tr>
                    <th>NAMA FILE EXCEL</th>
                    <th>TANGGAL UNGGAH</th>
                    <th>HASIL IMPORT</th>
                    <th>STATUS</th>
                    <th style="text-align:right;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    @php
                        $st = $log['status'] ?? 'Selesai';
                        $stClass = $st === 'Selesai' ? 'done' : ($st === 'Sebagian' ? 'partial' : 'fail');
                    @endphp
                    <tr>
                        <td>
                            <div class="ex-file-name">{{ $log['nama_file'] }}</div>
                            <div class="ex-file-meta">
                                Diunggah oleh {{ $log['pengunggah'] ?? 'Staff Kesiswaan' }} • {{ $log['ukuran'] ?? '-' }}
                            </div>
                        </td>
                        <td>{{ $log['tanggal_text'] ?? '-' }}</td>
                        <td>
                            <span class="ex-res-ok">{{ $log['berhasil'] ?? 0 }} Berhasil</span>
                            <span class="ex-res-sep">•</span>
                            <span class="ex-res-err">{{ $log['gagal'] ?? 0 }} Gagal</span>
                        </td>
                        <td>
                            <span class="ex-status-pill {{ $stClass }}">
                                {{ $st }} @if($st === 'Selesai') <i class="fa-solid fa-check"></i> @endif
                            </span>
                        </td>
                        <td style="text-align:right;">
                            <a href="{{ route('kesiswaan.excel.log', $log['id']) }}" class="ex-log-link">
                                Log • Unduh
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="ex-empty">
                            Belum ada riwayat unggahan file Excel. Unggah file template yang sudah diisi untuk memulai import massal.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="ex-tips-box">
        <strong>Tips Pengisian Template Excel:</strong>
        <ul>
            <li>Kolom bertanda bintang (*) wajib diisi (`NAMA_LENGKAP*`, `NIS*`, `JK*`, `TEMPAT_LAHIR*`, `TGL_LAHIR*`). • Format tanggal lahir gunakan YYYY-MM-DD (contoh: 2019-05-12).</li>
            <li>Jika NISN siswa Kelas 1 belum terbit, boleh dikosongkan. • Pastikan NIK siswa, ayah, dan ibu terdiri dari tepat 16 digit angka. • Kolom `LAYAK_PIP` dan `PENERIMA_KIP` diisi <strong>Ya</strong> atau <strong>Tidak</strong>.</li>
        </ul>
    </div>
</section>

@push('scripts')
<script>
(function () {
    const input = document.getElementById('fileExcelInput');
    const zone  = document.getElementById('exDropzone');
    const label = document.getElementById('exSelectedFileName');
    if (!input || !zone || !label) return;

    function updateLabel(files) {
        if (files && files.length > 0) {
            label.textContent = 'File dipilih: ' + files[0].name;
        }
    }

    input.addEventListener('change', function () {
        updateLabel(input.files);
    });

    ['dragenter', 'dragover'].forEach(ev => {
        zone.addEventListener(ev, function (e) {
            e.preventDefault();
            zone.classList.add('dragover');
        });
    });

    ['dragleave', 'drop'].forEach(ev => {
        zone.addEventListener(ev, function (e) {
            e.preventDefault();
            zone.classList.remove('dragover');
        });
    });

    zone.addEventListener('drop', function (e) {
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
            input.files = e.dataTransfer.files;
            updateLabel(input.files);
        }
    });
})();
</script>
@endpush
@endsection