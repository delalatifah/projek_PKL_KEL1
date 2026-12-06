@extends('layouts.kepegawaian-claver')

@section('title', 'Riwayat Kepegawaian & Jejak Karir PTK')
@section('page_title', 'Riwayat Kepegawaian & Jejak Karir PTK')
@section('page_subtitle', 'Telusuri rekam jejak pangkat/golongan, kenaikan gaji berkala (KGB), sertifikasi, dan arsip SK PTK')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/riwayat_index.css') }}">
@endpush

@section('content')
<div class="kpg-riwayat-page">

    @if(session('success'))
        <div class="kr-alert-success anim-fade-up">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="kr-split-layout">

        {{-- ==================== PANEL KIRI: PILIH PROFIL PTK ==================== --}}
        <aside class="kr-left-panel anim-fade-up" style="--delay: 0.04s;">
            <div class="kr-left-head">
                <h3>Pilih Profil PTK</h3>
                <p>Klik nama PTK untuk melihat lini masa karir</p>
            </div>

            <form method="GET" action="{{ route('kepegawaian.riwayat.index') }}" class="kr-search-box">
                <input type="hidden" name="role" value="{{ $roleFilter }}">
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari nama atau NIP / NUPTK..."
                       autocomplete="off">
            </form>

            <div class="kr-role-pills">
                <a href="{{ route('kepegawaian.riwayat.index', ['role' => 'semua', 'search' => request('search')]) }}"
                   class="kr-rpill {{ $roleFilter === 'semua' ? 'active' : '' }}">
                    Semua
                </a>
                <a href="{{ route('kepegawaian.riwayat.index', ['role' => 'guru', 'search' => request('search')]) }}"
                   class="kr-rpill {{ $roleFilter === 'guru' ? 'active' : '' }}">
                    Guru ({{ $totalGuru }})
                </a>
                <a href="{{ route('kepegawaian.riwayat.index', ['role' => 'tendik', 'search' => request('search')]) }}"
                   class="kr-rpill {{ $roleFilter === 'tendik' ? 'active' : '' }}">
                    Tendik ({{ $totalTendik }})
                </a>
            </div>

            <div class="kr-ptk-list">
                @forelse($filteredProfil as $profil)
                    @php
                        $isSelected = $profil['id'] === $ptkAktif['id'];
                    @endphp
                    <a href="{{ route('kepegawaian.riwayat.index', ['ptk_id' => $profil['id'], 'role' => $roleFilter, 'search' => request('search')]) }}"
                       class="kr-ptk-item {{ $isSelected ? 'selected' : '' }}">
                        <div class="kr-ptk-avatar {{ $isSelected ? 'solid-teal' : $profil['theme'] }}">
                            {{ $profil['inisial'] }}
                        </div>
                        <div class="kr-ptk-meta">
                            <strong>{{ $profil['nama'] }}</strong>
                            <span class="{{ $isSelected ? 'text-teal' : '' }}">{{ $profil['jabatan_sub'] }}</span>
                        </div>
                        @if($isSelected)
                            <i class="fa-solid fa-chevron-right kr-arrow-active"></i>
                        @endif
                    </a>
                @empty
                    <div class="kr-empty-left">Data PTK tidak ditemukan.</div>
                @endforelse
            </div>

            <div class="kr-left-footer">
                <span>Menampilkan {{ count($filteredProfil) }} dari {{ $totalPtk }} PTK</span>
                <a href="{{ route('kepegawaian.guru.index') }}">Lihat Semua &rsaquo;</a>
            </div>
        </aside>

        {{-- ==================== PANEL KANAN: DETAIL KARIR & TIMELINE SK ==================== --}}
        <section class="kr-right-panel anim-fade-up" style="--delay: 0.10s;">
            {{-- HEADER PROFIL PTK TERPILIH --}}
            <div class="kr-profile-banner">
                <div class="kr-pb-left">
                    <div class="kr-pb-avatar">{{ $ptkAktif['inisial'] }}</div>
                    <div class="kr-pb-info">
                        <h2>{{ $ptkAktif['nama'] }}</h2>
                        <p>{{ $ptkAktif['identitas'] }}</p>
                        <div class="kr-pb-badges">
                            <span class="pb-badge green">{{ $ptkAktif['badge_status'] }}</span>
                            <span class="pb-badge blue">{{ $ptkAktif['badge_pangkat'] }}</span>
                        </div>
                    </div>
                </div>

                <button type="button" class="btn-kr-add-sk" onclick="openRiwayatModal()">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambah Riwayat SK</span>
                </button>
            </div>

            {{-- TAB FILTER TIMELINE --}}
            <div class="kr-timeline-tabs">
                <a href="{{ route('kepegawaian.riwayat.index', ['ptk_id' => $ptkAktif['id'], 'role' => $roleFilter, 'tab' => 'semua']) }}"
                   class="kr-ttab {{ $tab === 'semua' ? 'active' : '' }}">
                    Semua (6)
                </a>
                <a href="{{ route('kepegawaian.riwayat.index', ['ptk_id' => $ptkAktif['id'], 'role' => $roleFilter, 'tab' => 'kepangkatan']) }}"
                   class="kr-ttab {{ $tab === 'kepangkatan' ? 'active' : '' }}">
                    Kepangkatan
                </a>
                <a href="{{ route('kepegawaian.riwayat.index', ['ptk_id' => $ptkAktif['id'], 'role' => $roleFilter, 'tab' => 'kgb']) }}"
                   class="kr-ttab {{ $tab === 'kgb' ? 'active' : '' }}">
                    Gaji Berkala (KGB)
                </a>
                <a href="{{ route('kepegawaian.riwayat.index', ['ptk_id' => $ptkAktif['id'], 'role' => $roleFilter, 'tab' => 'sertifikasi']) }}"
                   class="kr-ttab {{ $tab === 'sertifikasi' ? 'active' : '' }}">
                    Sertifikasi &amp; Diklat
                </a>
            </div>

            {{-- LINI MASA VERTIKAL RIWAYAT SK --}}
            <div class="kr-timeline-wrapper">
                @foreach($timeline as $item)
                    <div class="kr-timeline-row">
                        <div class="kr-tl-marker">
                            <span class="kr-tl-dot {{ $item['theme'] }}"></span>
                        </div>

                        <div class="kr-tl-card {{ $item['is_latest'] ? 'latest-highlight' : '' }}">
                            <div class="kr-tl-card-top">
                                <span class="kr-tl-badge {{ $item['theme'] }}">{{ $item['badge'] }}</span>
                                <span class="kr-tl-date {{ $item['is_latest'] ? 'text-teal' : '' }}">{{ $item['tmt_label'] }}</span>
                            </div>

                            <h4 class="kr-tl-title">{{ $item['judul'] }}</h4>

                            <div class="kr-tl-card-bottom">
                                <p class="kr-tl-desc">{{ $item['keterangan'] }}</p>
                                <button type="button"
                                        class="kr-tl-link"
                                        onclick="openSkViewer('{{ $ptkAktif['nama'] }}', '{{ $item['badge'] }}', '{{ $item['judul'] }}', '{{ $item['tmt_label'] }}', '{{ $item['keterangan'] }}')">
                                    {{ $item['aksi_label'] }}
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- FOOTER PANEL KANAN --}}
            <div class="kr-right-footer">
                <span>Menampilkan {{ count($timeline) }} dari 6 riwayat kepegawaian &amp; arsip SK digital</span>
                <button type="button" class="kr-drh-link" onclick="window.print()">
                    Cetak Daftar Riwayat Hidup (DRH) &rsaquo;
                </button>
            </div>
        </section>

    </div>

</div>

{{-- ==================== MODAL TAMBAH RIWAYAT SK BARU ==================== --}}
<div class="kr-modal-backdrop" id="riwayatModal">
    <div class="kr-modal-card">
        <div class="kr-modal-head">
            <h4>Tambah Arsip Riwayat SK — {{ $ptkAktif['nama'] }}</h4>
            <button type="button" class="kr-modal-close" onclick="closeRiwayatModal()">&times;</button>
        </div>

        <form method="POST" action="{{ route('kepegawaian.riwayat.store') }}">
            @csrf
            <input type="hidden" name="ptk_id" value="{{ $ptkAktif['id'] }}">

            <div class="kr-form-row-2">
                <div class="kr-form-group">
                    <label>Jenis Riwayat SK</label>
                    <select name="jenis_riwayat" required>
                        <option value="Kenaikan Pangkat">Kenaikan Pangkat / Golongan</option>
                        <option value="Kenaikan Gaji Berkala">Kenaikan Gaji Berkala (KGB)</option>
                        <option value="Tugas Tambahan">SK Tugas Tambahan / Wali Kelas</option>
                        <option value="Sertifikasi Pendidik">Sertifikasi Pendidik / Diklat</option>
                    </select>
                </div>

                <div class="kr-form-group">
                    <label>Tanggal TMT / Lulus</label>
                    <input type="date" name="tmt" value="{{ date('Y-m-d') }}" required>
                </div>
            </div>

            <div class="kr-form-group">
                <label>Uraian Pangkat / Jabatan / Sertifikat</label>
                <input type="text" name="judul_sk" placeholder="Misal: Pembina — Golongan Ruang IV/a" required>
            </div>

            <div class="kr-form-group">
                <label>Nomor SK &amp; Pejabat Penetap</label>
                <input type="text" name="nomor_sk" placeholder="Misal: 823.4/112-BKD/2025 • Gubernur Jawa Barat" required>
            </div>

            <div class="kr-modal-foot">
                <button type="button" class="btn-kr-outline" onclick="closeRiwayatModal()">Batal</button>
                <button type="submit" class="btn-kr-add-sk">Simpan Riwayat SK</button>
            </div>
        </form>
    </div>
</div>

{{-- ==================== MODAL PRATINJAU ARSIP SK DIGITAL ==================== --}}
<div class="kr-modal-backdrop" id="skViewerModal">
    <div class="kr-modal-card">
        <div class="kr-modal-head">
            <h4>Pratinjau Arsip SK Digital</h4>
            <button type="button" class="kr-modal-close" onclick="closeSkViewer()">&times;</button>
        </div>

        <div class="kr-sk-box">
            <div class="sk-row"><span>Nama PTK</span><strong id="vPtk">-</strong></div>
            <div class="sk-row"><span>Kategori SK</span><strong id="vJenis">-</strong></div>
            <div class="sk-row"><span>Uraian SK</span><strong id="vJudul">-</strong></div>
            <div class="sk-row"><span>Tanggal Berlaku</span><strong id="vTmt">-</strong></div>
            <div class="sk-row"><span>Nomor &amp; Keterangan</span><strong id="vKet">-</strong></div>
        </div>

        <div class="kr-modal-foot">
            <button type="button" class="btn-kr-outline" onclick="closeSkViewer()">Tutup</button>
            <button type="button" class="btn-kr-add-sk" onclick="window.print()">
                <i class="fa-solid fa-print"></i> Cetak Dokumen PDF
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const rModal = document.getElementById('riwayatModal');
    const vModal = document.getElementById('skViewerModal');

    function openRiwayatModal() { rModal.classList.add('open'); }
    function closeRiwayatModal() { rModal.classList.remove('open'); }

    function openSkViewer(ptk, jenis, judul, tmt, ket) {
        document.getElementById('vPtk').textContent = ptk;
        document.getElementById('vJenis').textContent = jenis;
        document.getElementById('vJudul').textContent = judul;
        document.getElementById('vTmt').textContent = tmt;
        document.getElementById('vKet').textContent = ket;
        vModal.classList.add('open');
    }
    function closeSkViewer() { vModal.classList.remove('open'); }

    rModal?.addEventListener('click', (e) => { if (e.target === rModal) closeRiwayatModal(); });
    vModal?.addEventListener('click', (e) => { if (e.target === vModal) closeSkViewer(); });
</script>
@endpush