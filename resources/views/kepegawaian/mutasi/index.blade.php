@extends('layouts.kepegawaian-claver')

@section('title', 'Mengelola Mutasi & Penugasan PTK')
@section('page_title', 'Mengelola Mutasi & Penugasan PTK')
@section('page_subtitle', 'Kelola perpindahan PTK antar sekolah, rotasi unit kerja, dan penerbitan SK tugas tambahan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/mutasi_index.css') }}">
@endpush

@section('content')
<div class="kpg-mutasi-page">

    @if(session('success'))
        <div class="km-alert-success anim-fade-up">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- ==================== 1. KARTU RINGKASAN KPI ATAS ==================== --}}
    <section class="km-kpi-grid anim-fade-up" style="--delay: 0.04s;">
        <div class="km-kpi-card">
            <div class="km-kpi-icon green">
                <i class="fa-solid fa-arrow-down"></i>
            </div>
            <div class="km-kpi-meta">
                <span>Mutasi Masuk (2026)</span>
                <strong>3 PTK</strong>
            </div>
        </div>

        <div class="km-kpi-card">
            <div class="km-kpi-icon red">
                <i class="fa-solid fa-arrow-up"></i>
            </div>
            <div class="km-kpi-meta">
                <span>Mutasi Keluar / Pensiun</span>
                <strong>1 PTK</strong>
            </div>
        </div>

        <div class="km-kpi-card">
            <div class="km-kpi-icon blue">
                <i class="fa-solid fa-right-left"></i>
            </div>
            <div class="km-kpi-meta">
                <span>Penugasan &amp; Rotasi</span>
                <strong>12 SK</strong>
            </div>
        </div>

        <div class="km-kpi-card highlight-amber">
            <div class="km-kpi-icon amber">
                <i class="fa-regular fa-clock"></i>
            </div>
            <div class="km-kpi-meta">
                <span>Menunggu Validasi</span>
                <strong class="text-amber">2 Draft</strong>
            </div>
        </div>
    </section>

    {{-- ==================== 2. TOOLBAR TAB FILTER, SEARCH & TAMBAH ==================== --}}
    <section class="km-toolbar-box anim-fade-up" style="--delay: 0.09s;">
        <div class="km-tabs">
            <a href="{{ route('kepegawaian.mutasi.index', ['kategori' => 'semua', 'search' => request('search')]) }}"
               class="km-tab {{ $kategori === 'semua' ? 'active' : '' }}">
                Semua
            </a>
            <a href="{{ route('kepegawaian.mutasi.index', ['kategori' => 'masuk', 'search' => request('search')]) }}"
               class="km-tab {{ $kategori === 'masuk' ? 'active' : '' }}">
                Mutasi Masuk
            </a>
            <a href="{{ route('kepegawaian.mutasi.index', ['kategori' => 'keluar', 'search' => request('search')]) }}"
               class="km-tab {{ $kategori === 'keluar' ? 'active' : '' }}">
                Mutasi Keluar
            </a>
            <a href="{{ route('kepegawaian.mutasi.index', ['kategori' => 'penugasan', 'search' => request('search')]) }}"
               class="km-tab {{ $kategori === 'penugasan' ? 'active' : '' }}">
                Penugasan &amp; SK
            </a>
        </div>

        <div class="km-toolbar-right">
            <form method="GET" action="{{ route('kepegawaian.mutasi.index') }}" class="km-search-form">
                <input type="hidden" name="kategori" value="{{ $kategori }}">
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari nama PTK, asal sekolah, atau no. SK..."
                       autocomplete="off">
            </form>

            <button type="button" class="btn-km-add" onclick="openMutasiModal('create')">
                <i class="fa-solid fa-plus"></i>
                <span>Catat Mutasi / Penugasan</span>
            </button>
        </div>
    </section>

    {{-- ==================== 3. GRID KARTU MUTASI & PENUGASAN (2 KOLOM) ==================== --}}
    <section class="km-cards-grid">
        @forelse($records as $idx => $rec)
            <article class="km-card {{ $rec['theme'] }} anim-fade-up" style="--delay: {{ 0.12 + ($idx * 0.05) }}s;">
                {{-- BARIS ATAS: BADGE JENIS, TMT & STATUS --}}
                <div class="km-card-top">
                    <div class="km-card-top-left">
                        <span class="km-type-badge {{ $rec['theme'] }}">{{ $rec['badge_jenis'] }}</span>
                        <span class="km-tmt-text">TMT: {{ $rec['tmt'] }}</span>
                    </div>

                    <span class="km-status-pill {{ $rec['status_style'] }}">{{ $rec['status_label'] }}</span>
                </div>

                {{-- IDENTITAS PTK --}}
                <div class="km-person-row">
                    <div class="km-avatar {{ $rec['theme'] }}">{{ $rec['inisial'] }}</div>
                    <div class="km-person-info">
                        <h3>{{ $rec['nama'] }}</h3>
                        <p>{{ $rec['identitas'] }}</p>
                    </div>
                </div>

                {{-- KOTAK PERPINDAHAN (ASAL -> TUJUAN) --}}
                <div class="km-transfer-box">
                    <div class="km-tf-col">
                        <span class="tf-label">{{ $rec['dari_label'] }}</span>
                        <strong class="tf-val">{{ $rec['dari_val'] }}</strong>
                        <span class="tf-sub">{{ $rec['no_sk'] }}</span>
                    </div>

                    <div class="km-tf-arrow {{ $rec['theme'] }}">
                        <i class="fa-solid fa-arrow-right"></i>
                    </div>

                    <div class="km-tf-col">
                        <span class="tf-label">{{ $rec['ke_label'] }}</span>
                        <strong class="tf-val highlight-{{ $rec['theme'] }}">{{ $rec['ke_val'] }}</strong>
                        <span class="tf-sub {{ $rec['ke_sub_color'] }}">{{ $rec['ke_sub'] }}</span>
                    </div>
                </div>

                {{-- FOOTER TOMBOL AKSI --}}
                <div class="km-card-actions">
                    <button type="button"
                            class="btn-km-outline"
                            onclick="openSkPreview('{{ $rec['nama'] }}', '{{ $rec['badge_jenis'] }}', '{{ $rec['no_sk'] }}', '{{ $rec['dari_val'] }}', '{{ $rec['ke_val'] }}', '{{ $rec['tmt'] }}')">
                        Lihat Dokumen SK
                    </button>

                    @if($rec['is_draft'])
                        <form method="POST"
                              action="{{ route('kepegawaian.mutasi.sahkan', $rec['id']) }}"
                              class="km-flex-1"
                              onsubmit="return confirm('Sahkan & terbitkan SK penugasan untuk {{ $rec['nama'] }}?')">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn-km-solid w-full">Sahkan &amp; Terbitkan SK</button>
                        </form>
                    @else
                        <button type="button"
                                class="btn-km-solid"
                                onclick="openMutasiModal('edit', '{{ $rec['id'] }}', '{{ $rec['nama'] }}', '{{ $rec['badge_jenis'] }}', '{{ $rec['dari_val'] }}', '{{ $rec['ke_val'] }}')">
                            {{ $rec['btn_mid'] }}
                        </button>
                    @endif

                    <form method="POST"
                          action="{{ route('kepegawaian.mutasi.destroy', $rec['id']) }}"
                          class="km-flex-1"
                          onsubmit="return confirm('Yakin ingin menjalankan aksi {{ $rec['btn_right'] }} untuk {{ $rec['nama'] }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-km-danger w-full">{{ $rec['btn_right'] }}</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="km-empty-state">
                <i class="fa-solid fa-right-left"></i>
                <p>Tidak ada catatan mutasi atau penugasan PTK yang sesuai dengan filter.</p>
            </div>
        @endforelse
    </section>

    {{-- ==================== 4. PAGINATION FOOTER ==================== --}}
    <div class="km-pagination-footer anim-fade-up" style="--delay: 0.25s;">
        <span class="km-pag-info">
            Menampilkan 1 – {{ count($records) }} dari 16 catatan mutasi &amp; penugasan PTK
        </span>

        <div class="km-pag-buttons">
            <a href="#" class="km-pag-btn active">1</a>
            <a href="#" class="km-pag-btn">2</a>
            <a href="#" class="km-pag-btn">Next</a>
        </div>
    </div>

</div>

{{-- ==================== MODAL CATAT / EDIT MUTASI & PENUGASAN ==================== --}}
<div class="km-modal-backdrop" id="mutasiModal">
    <div class="km-modal-card">
        <div class="km-modal-head">
            <h4 id="mutasiModalTitle">Catat Mutasi / Penugasan PTK</h4>
            <button type="button" class="km-modal-close" onclick="closeMutasiModal()">&times;</button>
        </div>

        <form method="POST" action="{{ route('kepegawaian.mutasi.store') }}" id="mutasiForm">
            @csrf
            <div id="mutasiMethodSpoof"></div>

            <div class="km-form-group">
                <label>Nama PTK</label>
                <input type="text" id="mNamaPtk" name="nama_ptk" list="listPtkDatalist" placeholder="Ketik atau pilih nama PTK..." required>
                <datalist id="listPtkDatalist">
                    @foreach($daftarPtk as $p)
                        <option value="{{ $p->nama_lengkap }}">
                    @endforeach
                </datalist>
            </div>

            <div class="km-form-row-2">
                <div class="km-form-group">
                    <label>Jenis SK / Mutasi</label>
                    <select id="mJenis" name="jenis" required>
                        <option value="MUTASI MASUK">Mutasi Masuk</option>
                        <option value="PENUGASAN TAMBAHAN">Penugasan Tambahan (JTM)</option>
                        <option value="PROMOSI JABATAN">Promosi Jabatan</option>
                        <option value="MUTASI KELUAR">Mutasi Keluar</option>
                    </select>
                </div>

                <div class="km-form-group">
                    <label>Tanggal Berlaku (TMT)</label>
                    <input type="date" id="mTmt" name="tmt" value="{{ date('Y-m-d') }}" required>
                </div>
            </div>

            <div class="km-form-row-2">
                <div class="km-form-group">
                    <label>Instansi / Jabatan Asal</label>
                    <input type="text" id="mAsal" name="asal_unit" placeholder="Misal: SMAN 2 Ciamis" required>
                </div>

                <div class="km-form-group">
                    <label>Penempatan / Jabatan Baru</label>
                    <input type="text" id="mTujuan" name="tujuan_unit" placeholder="Misal: Guru Mapel Kimia" required>
                </div>
            </div>

            <div class="km-form-group">
                <label>Nomor SK (Kosongkan jika masih Draft)</label>
                <input type="text" id="mNoSk" name="no_sk" placeholder="Contoh: 824.3/402-Disdik/2026">
            </div>

            <div class="km-modal-foot">
                <button type="button" class="btn-km-outline" onclick="closeMutasiModal()">Batal</button>
                <button type="submit" class="btn-km-add">Simpan Catatan</button>
            </div>
        </form>
    </div>
</div>

{{-- ==================== MODAL PRATINJAU DOKUMEN SK ==================== --}}
<div class="km-modal-backdrop" id="skPreviewModal">
    <div class="km-modal-card">
        <div class="km-modal-head">
            <h4>Ringkasan Dokumen SK Kepegawaian</h4>
            <button type="button" class="km-modal-close" onclick="closeSkPreview()">&times;</button>
        </div>

        <div class="km-sk-preview-box">
            <div class="sk-prev-row"><span>Nama PTK</span><strong id="prevNama">-</strong></div>
            <div class="sk-prev-row"><span>Kategori</span><strong id="prevJenis">-</strong></div>
            <div class="sk-prev-row"><span>Nomor Surat</span><strong id="prevNoSk">-</strong></div>
            <div class="sk-prev-row"><span>Asal / Sebelumnya</span><strong id="prevAsal">-</strong></div>
            <div class="sk-prev-row"><span>Tujuan / Penempatan</span><strong id="prevTujuan">-</strong></div>
            <div class="sk-prev-row"><span>TMT Berlaku</span><strong id="prevTmt">-</strong></div>
        </div>

        <div class="km-modal-foot">
            <button type="button" class="btn-km-outline" onclick="closeSkPreview()">Tutup</button>
            <button type="button" class="btn-km-add" onclick="window.print()">
                <i class="fa-solid fa-print"></i> Cetak Salinan SK
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const mutasiModal = document.getElementById('mutasiModal');
    const mutasiForm = document.getElementById('mutasiForm');
    const skModal = document.getElementById('skPreviewModal');

    function openMutasiModal(mode, id = '', nama = '', jenis = 'MUTASI MASUK', asal = '', tujuan = '') {
        if (mode === 'create') {
            document.getElementById('mutasiModalTitle').textContent = 'Catat Mutasi / Penugasan PTK Baru';
            mutasiForm.action = "{{ route('kepegawaian.mutasi.store') }}";
            document.getElementById('mutasiMethodSpoof').innerHTML = '';
            document.getElementById('mNamaPtk').value = '';
            document.getElementById('mAsal').value = '';
            document.getElementById('mTujuan').value = '';
        } else {
            document.getElementById('mutasiModalTitle').textContent = 'Perbarui Catatan Mutasi / Penugasan';
            mutasiForm.action = `/web-claver/kepegawaian/mutasi-penugasan/${id}`;
            document.getElementById('mutasiMethodSpoof').innerHTML = '<input type="hidden" name="_method" value="PUT">';
            document.getElementById('mNamaPtk').value = nama;
            document.getElementById('mJenis').value = jenis;
            document.getElementById('mAsal').value = asal;
            document.getElementById('mTujuan').value = tujuan;
        }
        mutasiModal.classList.add('open');
    }

    function closeMutasiModal() {
        mutasiModal.classList.remove('open');
    }

    function openSkPreview(nama, jenis, noSk, asal, tujuan, tmt) {
        document.getElementById('prevNama').textContent = nama;
        document.getElementById('prevJenis').textContent = jenis;
        document.getElementById('prevNoSk').textContent = noSk;
        document.getElementById('prevAsal').textContent = asal;
        document.getElementById('prevTujuan').textContent = tujuan;
        document.getElementById('prevTmt').textContent = tmt;
        skModal.classList.add('open');
    }

    function closeSkPreview() {
        skModal.classList.remove('open');
    }

    mutasiModal?.addEventListener('click', (e) => { if (e.target === mutasiModal) closeMutasiModal(); });
    skModal?.addEventListener('click', (e) => { if (e.target === skModal) closeSkPreview(); });
</script>
@endpush