@extends('layouts.kepegawaian-claver')

@section('title', 'Import & Export Data Master PTK')
@section('page_title', 'Import & Export Data Master PTK')
@section('page_subtitle', 'Unggah massal data Guru & Tendik via template Excel, unggah arsip SK PDF, atau unduh backup database')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/excel_index.css') }}">
    <style>
        .ke-target-select {
            margin-left: 6px;
            padding: 5px 10px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
    </style>
@endpush

@section('content')
<div class="kpg-excel-page">

    @if(session('success'))
        <div class="ke-alert-success anim-fade-up">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="ke-alert-error anim-fade-up">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="ke-alert-error anim-fade-up">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- ==================== 1. GRID ATAS: IMPORT KIRI & EXPORT KANAN ==================== --}}
    <div class="ke-top-grid">

        {{-- KOLOM KIRI: IMPORT DATA GURU, TENDIK & ARSIP SK --}}
        <section class="ke-card anim-fade-up" style="--delay: 0.04s;">
            <span class="ke-pill-step">LANGKAH 1 &amp; 2</span>
            <h2 class="ke-card-title">Import Data Guru, Tendik &amp; Arsip SK</h2>
            <p class="ke-card-sub">Unduh template baku terlebih dahulu agar kolom otomatis terbaca sistem</p>

            {{-- BOX 1: UNDUH TEMPLATE EXCEL RESMI --}}
            <div class="ke-template-box">
                <div class="ke-tpl-info">
                    <strong>1. Unduh Template Excel Resmi (.xlsx / .csv)</strong>
                    <span>Format baku kolom NIP, NUPTK, Golongan, Serdik, &amp; JTM</span>
                </div>

                <div class="ke-tpl-buttons">
                    <a href="{{ route('kepegawaian.excel.template', 'guru') }}"
                       class="btn-tpl-teal"
                       onclick="setTargetImport('guru')">
                        Template Guru &darr;
                    </a>
                    <a href="{{ route('kepegawaian.excel.template', 'tendik') }}"
                       class="btn-tpl-blue"
                       onclick="setTargetImport('tendik')">
                        Template Tendik &darr;
                    </a>
                </div>
            </div>

            {{-- BOX 2: DROPZONE UNGGAH FILE --}}
            <form method="POST"
                  action="{{ route('kepegawaian.excel.import') }}"
                  enctype="multipart/form-data"
                  id="excelImportForm">
                @csrf

                <div class="ke-dropzone" id="dropzoneArea">
                    <input type="file"
                           name="file_import"
                           id="fileImportInput"
                           accept=".xlsx,.xls,.csv,.txt,.pdf"
                           hidden>

                    <div class="dz-circle-icon">
                        <i class="fa-solid fa-arrow-up"></i>
                    </div>

                    <h4 id="dzMainTitle">Seret &amp; Lepas File Template Excel (.xlsx / .csv) atau Bundel SK (.pdf)</h4>
                    <p id="dzSubTitle">Maksimal ukuran file 15 MB &bull; Sistem otomatis memvalidasi duplikasi NIP/NUPTK</p>

                    <button type="button"
                            class="btn-dz-select"
                            onclick="document.getElementById('fileImportInput').click()">
                        Pilih File dari Komputer
                    </button>
                </div>

                {{-- FOOTER TARGET & TOMBOL VALIDASI --}}
                <div class="ke-import-footer">
                    <div class="ke-target-text">
                        <label for="targetImportSelect">Target Import:</label>
                        <select name="kategori" id="targetImportSelect" class="ke-target-select">
                            <option value="guru" {{ old('kategori', 'guru') === 'guru' ? 'selected' : '' }}>
                                Master Data Guru
                            </option>
                            <option value="tendik" {{ old('kategori') === 'tendik' ? 'selected' : '' }}>
                                Tenaga Kependidikan
                            </option>
                        </select>
                    </div>

                    <button type="submit" class="btn-ke-submit" id="btnSubmitImport" disabled>
                        Validasi &amp; Simpan Data
                    </button>
                </div>
            </form>
        </section>

        {{-- KOLOM KANAN: EXPORT DATABASE --}}
        <aside class="ke-card anim-fade-up" style="--delay: 0.10s;">
            <span class="ke-pill-export">EXPORT DATABASE</span>
            <h2 class="ke-card-title">Unduh Data PTK ke Excel</h2>
            <p class="ke-card-sub">Siap sinkronisasi Dapodik &amp; backup berkala</p>

            {{-- ITEM 1: DATA MASTER GURU --}}
            <div class="ke-export-box">
                <h4>Data Master Guru ({{ $totalGuru }} Aktif)</h4>
                <p>Termasuk golongan, status Serdik, &amp; JTM</p>

                <div class="ke-exp-btns">
                    <a href="{{ route('kepegawaian.excel.export', 'guru') }}" class="btn-exp-solid">
                        Export Excel (.xml)
                    </a>
                    <button type="button" class="btn-exp-outline" onclick="window.print()">
                        Export PDF
                    </button>
                </div>
            </div>

            {{-- ITEM 2: TENAGA KEPENDIDIKAN --}}
            <div class="ke-export-box">
                <h4>Tenaga Kependidikan ({{ $totalTendik }} Aktif)</h4>
                <p>Termasuk unit kerja TU, laboran, &amp; pustakawan</p>

                <div class="ke-exp-btns">
                    <a href="{{ route('kepegawaian.excel.export', 'tendik') }}" class="btn-exp-solid">
                        Export Excel (.xml)
                    </a>
                    <button type="button" class="btn-exp-outline" onclick="window.print()">
                        Export PDF
                    </button>
                </div>
            </div>

            {{-- ITEM 3: SELURUH DATA PTK & RIWAYAT SK --}}
            <div class="ke-export-box highlight-teal">
                <h4>Seluruh Data PTK &amp; Riwayat SK</h4>
                <p class="text-teal">{{ $totalPtk }} PTK + Log Mutasi + Riwayat Golongan</p>

                <a href="{{ route('kepegawaian.excel.export', 'semua') }}" class="btn-exp-full">
                    Unduh Paket Backup Lengkap (.xml)
                </a>
            </div>
        </aside>

    </div>

    {{-- ==================== 2. RIWAYAT UNGGAHAN & VALIDASI IMPORT TERAKHIR ==================== --}}
    <section class="ke-history-card anim-fade-up" style="--delay: 0.18s;">
        <div class="ke-history-head">
            <h3>Riwayat Unggahan &amp; Validasi Import Terakhir</h3>
            <p>Log sinkronisasi file Excel dan arsip SK PDF yang masuk ke database Claver</p>
        </div>

        <div class="table-responsive">
            <table class="ke-history-table">
                <thead>
                    <tr>
                        <th>NAMA FILE UNGGAHAN</th>
                        <th>KATEGORI DATA</th>
                        <th>HASIL VALIDASI</th>
                        <th class="text-center">STATUS</th>
                        <th class="text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($riwayatImport as $row)
                        <tr>
                            <td>
                                <div class="file-title">{{ $row['nama_file'] }}</div>
                                <div class="file-sub">{{ $row['waktu'] }}</div>
                            </td>

                            <td class="cat-cell">{{ $row['kategori'] }}</td>

                            <td>
                                <span class="val-text {{ $row['hasil_cls'] }}">{{ $row['hasil'] }}</span>
                            </td>

                            <td class="text-center">
                                <span class="st-pill {{ $row['status_cls'] }}">{{ $row['status'] }}</span>
                            </td>

                            <td class="text-right">
                                <button type="button"
                                        class="log-action-btn {{ $row['aksi_cls'] }}"
                                        onclick="openLogModal('{{ $row['nama_file'] }}', '{{ $row['kategori'] }}', '{{ $row['hasil'] }}', '{{ $row['detail_log'] }}')">
                                    {{ $row['aksi'] }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

</div>

{{-- ==================== MODAL DETAIL LOG VALIDASI ==================== --}}
<div class="ke-modal-backdrop" id="logDetailModal">
    <div class="ke-modal-card">
        <div class="ke-modal-head">
            <h4 id="logModalTitle">Detail Log Validasi</h4>
            <button type="button" class="ke-modal-close" onclick="closeLogModal()">&times;</button>
        </div>

        <div class="ke-log-box">
            <div class="log-row"><span>Nama File</span><strong id="lFile">-</strong></div>
            <div class="log-row"><span>Kategori</span><strong id="lKat">-</strong></div>
            <div class="log-row"><span>Ringkasan</span><strong id="lHasil">-</strong></div>
            <p class="log-desc" id="lDesc">-</p>
        </div>

        <div class="ke-modal-foot">
            <button type="button" class="btn-dz-select" onclick="closeLogModal()">Tutup</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const fileInput = document.getElementById('fileImportInput');
    const dropzone = document.getElementById('dropzoneArea');
    const submitBtn = document.getElementById('btnSubmitImport');
    const dzTitle = document.getElementById('dzMainTitle');
    const dzSub = document.getElementById('dzSubTitle');
    const targetSelect = document.getElementById('targetImportSelect');

    function setTargetImport(val) {
        if (targetSelect) {
            targetSelect.value = val;
        }
    }

    function handleSelectedFile(file) {
        if (!file) return;
        const lowerName = file.name.toLowerCase();
        if (lowerName.includes('tendik')) {
            setTargetImport('tendik');
        } else if (lowerName.includes('guru')) {
            setTargetImport('guru');
        }

        const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
        dzTitle.textContent = 'File Terpilih: ' + file.name;
        dzSub.textContent = `Ukuran file: ${sizeMb} MB • Siap divalidasi & disimpan ke database`;
        dropzone.classList.add('has-file');
        submitBtn.disabled = false;
        submitBtn.classList.add('ready');
    }

    fileInput?.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            handleSelectedFile(this.files[0]);
        }
    });

    dropzone?.addEventListener('dragover', function (e) {
        e.preventDefault();
        dropzone.classList.add('dragover');
    });

    dropzone?.addEventListener('dragleave', function () {
        dropzone.classList.remove('dragover');
    });

    dropzone?.addEventListener('drop', function (e) {
        e.preventDefault();
        dropzone.classList.remove('dragover');
        if (e.dataTransfer.files && e.dataTransfer.files[0]) {
            fileInput.files = e.dataTransfer.files;
            handleSelectedFile(e.dataTransfer.files[0]);
        }
    });

    // Modal Log
    const logModal = document.getElementById('logDetailModal');
    function openLogModal(file, kat, hasil, desc) {
        document.getElementById('lFile').textContent = file;
        document.getElementById('lKat').textContent = kat;
        document.getElementById('lHasil').textContent = hasil;
        document.getElementById('lDesc').textContent = desc;
        logModal.classList.add('open');
    }
    function closeLogModal() {
        logModal.classList.remove('open');
    }
    logModal?.addEventListener('click', (e) => {
        if (e.target === logModal) closeLogModal();
    });
</script>
@endpush