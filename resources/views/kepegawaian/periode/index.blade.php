@extends('layouts.kepegawaian-claver')

@section('title', 'Mengelola Periode Tugas & SK Semester')
@section('page_title', 'Mengelola Periode Tugas & SK Semester')
@section('page_subtitle', 'Atur periode pembagian tugas mengajar, SK tugas tambahan PTK, dan status berlakunya')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/periode_index.css') }}">
@endpush

@section('content')
<div class="kpg-periode-page">

    @if(session('success'))
        <div class="kp-alert-success anim-fade-up">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- ==================== 1. BANNER PERIODE AKTIF ==================== --}}
    <section class="kp-active-banner anim-fade-up" style="--delay: 0.04s;">
        <div class="kp-banner-left">
            <div class="kp-banner-meta-top">
                <span class="kp-badge-aktif">PERIODE AKTIF</span>
                <span class="kp-sk-number">No. SK: {{ $periodeAktif['no_sk'] }}</span>
            </div>

            <h2 class="kp-banner-title">{{ $periodeAktif['judul'] }}</h2>

            <p class="kp-banner-desc">
                Masa Berlaku: {{ $periodeAktif['masa_berlaku'] }} &bull; {{ $periodeAktif['ringkasan_ptk'] }}
            </p>
        </div>

        <div class="kp-banner-actions">
            <a href="{{ route('kepegawaian.guru.index') }}" class="btn-kp-outline">
                Atur Penugasan PTK
            </a>
            <button type="button" class="btn-kp-solid" onclick="openPeriodeModal('create')">
                <i class="fa-solid fa-plus"></i>
                <span>Periode Tugas Baru</span>
            </button>
        </div>
    </section>

    {{-- ==================== 2. TABEL DAFTAR PERIODE PENUGASAN ==================== --}}
    <section class="kp-table-card anim-fade-up" style="--delay: 0.10s;">
        <div class="kp-card-header">
            <div>
                <h3>Daftar Periode Penugasan &amp; SK Pembagian Tugas</h3>
                <p>Hanya satu periode yang dapat diaktifkan sebagai acuan penugasan PTK dan beban mengajar (JTM)</p>
            </div>

            <form method="GET" action="{{ route('kepegawaian.periode.index') }}" class="kp-search-form">
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari tahun ajaran / nomor SK..."
                       autocomplete="off">
            </form>
        </div>

        <div class="table-responsive">
            <table class="kp-table">
                <thead>
                    <tr>
                        <th>PERIODE &amp; SEMESTER</th>
                        <th>NOMOR SK TUGAS</th>
                        <th>RENTANG TANGGAL</th>
                        <th class="text-center">STATUS</th>
                        <th class="text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($daftarPeriode as $row)
                        <tr>
                            <td>
                                <div class="kp-col-title">{{ $row['judul'] }}</div>
                                <div class="kp-col-sub {{ $row['status'] === 'aktif' ? 'text-teal' : '' }}">
                                    {{ $row['sub_info'] }}
                                </div>
                            </td>

                            <td>
                                <span class="kp-sk-cell {{ $row['status'] === 'terjadwal' ? 'muted' : ($row['status'] === 'aktif' ? 'bold' : '') }}">
                                    {{ $row['no_sk'] }}
                                </span>
                            </td>

                            <td class="kp-date-cell">
                                {{ $row['rentang'] }}
                            </td>

                            <td class="text-center">
                                @if($row['status'] === 'terjadwal')
                                    <span class="kp-status-pill amber">Terjadwal</span>
                                @elseif($row['status'] === 'aktif')
                                    <span class="kp-status-pill green">Aktif ✓</span>
                                @else
                                    <span class="kp-status-pill gray">Selesai / Arsip</span>
                                @endif
                            </td>

                            <td class="text-right">
                                <div class="kp-action-group">
                                    @if($row['status'] === 'terjadwal')
                                        <form method="POST"
                                              action="{{ route('kepegawaian.periode.aktifkan', $row['id']) }}"
                                              style="display:inline;"
                                              onsubmit="return confirm('Aktifkan {{ $row['judul'] }} sebagai periode aktif sekarang?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-kp-activate">Aktifkan</button>
                                        </form>

                                        <button type="button"
                                                class="kp-link-action"
                                                onclick="openEditPeriode('{{ $row['id'] }}', '{{ $row['tahun'] }}', '{{ $row['semester'] }}', '{{ $row['no_sk'] }}')">
                                            Edit
                                        </button>
                                    @elseif($row['status'] === 'aktif')
                                        <a href="{{ route('kepegawaian.guru.index') }}" class="kp-link-action">Detail SK</a>
                                        <button type="button"
                                                class="kp-link-action"
                                                onclick="openEditPeriode('{{ $row['id'] }}', '{{ $row['tahun'] }}', '{{ $row['semester'] }}', '{{ $row['no_sk'] }}')">
                                            Edit
                                        </button>
                                    @else
                                        <a href="{{ route('kepegawaian.guru.index') }}" class="kp-link-action">Lihat Arsip SK</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="kp-empty-row">
                                Tidak ada data periode tugas yang sesuai dengan pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- FOOTER PAGINATION --}}
        <div class="kp-table-footer">
            <span class="kp-footer-count">
                Menampilkan {{ count($daftarPeriode) }} periode tugas kepegawaian
            </span>

            <div class="kp-pag-buttons">
                <a href="#" class="kp-pag-btn active">1</a>
                <a href="#" class="kp-pag-btn">Next</a>
            </div>
        </div>
    </section>

</div>

{{-- ==================== MODAL TAMBAH / EDIT PERIODE TUGAS ==================== --}}
<div class="kp-modal-backdrop" id="periodeModal">
    <div class="kp-modal-card">
        <div class="kp-modal-head">
            <h4 id="periodeModalTitle">Tambah Periode Tugas Baru</h4>
            <button type="button" class="kp-modal-close" onclick="closePeriodeModal()">&times;</button>
        </div>

        <form method="POST" action="{{ route('kepegawaian.periode.store') }}" id="periodeForm">
            @csrf
            <div id="periodeMethodSpoof"></div>

            <div class="kp-form-group">
                <label for="inputTahunAjaran">Tahun Ajaran</label>
                <input type="text" id="inputTahunAjaran" name="tahun" placeholder="Contoh: 2026/2027" required>
            </div>

            <div class="kp-form-group">
                <label for="inputSemester">Semester</label>
                <select id="inputSemester" name="semester" required>
                    <option value="Ganjil">Semester Ganjil</option>
                    <option value="Genap">Semester Genap</option>
                </select>
            </div>

            <div class="kp-form-group">
                <label for="inputNomorSk">Nomor SK Pembagian Tugas (Opsional)</label>
                <input type="text" id="inputNomorSk" name="no_sk" placeholder="Contoh: 421.3/118-SMAN1/VII/2026">
            </div>

            <label class="kp-checkbox-row" id="aktifCheckRow">
                <input type="checkbox" name="is_aktif" value="1">
                <span>Langsung jadikan sebagai Periode Tugas Aktif</span>
            </label>

            <div class="kp-modal-foot">
                <button type="button" class="btn-kp-outline" onclick="closePeriodeModal()">Batal</button>
                <button type="submit" class="btn-kp-solid">Simpan Periode</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const modal = document.getElementById('periodeModal');
    const form = document.getElementById('periodeForm');
    const titleEl = document.getElementById('periodeModalTitle');
    const methodSpoof = document.getElementById('periodeMethodSpoof');
    const aktifRow = document.getElementById('aktifCheckRow');

    function openPeriodeModal(mode) {
        if (mode === 'create') {
            titleEl.textContent = 'Tambah Periode Tugas Baru';
            form.action = "{{ route('kepegawaian.periode.store') }}";
            methodSpoof.innerHTML = '';
            document.getElementById('inputTahunAjaran').value = '';
            document.getElementById('inputSemester').value = 'Ganjil';
            document.getElementById('inputNomorSk').value = '';
            aktifRow.style.display = 'flex';
        }
        modal.classList.add('open');
    }

    function openEditPeriode(id, tahun, semester, noSk) {
        titleEl.textContent = 'Edit Periode Tugas & SK';
        form.action = `/web-claver/kepegawaian/periode-tugas/${id}`;
        methodSpoof.innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('inputTahunAjaran').value = tahun;
        document.getElementById('inputSemester').value = semester;
        document.getElementById('inputNomorSk').value = noSk === 'Menunggu Penomoran SK' ? '' : noSk;
        aktifRow.style.display = 'none';
        modal.classList.add('open');
    }

    function closePeriodeModal() {
        modal.classList.remove('open');
    }

    modal?.addEventListener('click', function (e) {
        if (e.target === modal) closePeriodeModal();
    });
</script>
@endpush