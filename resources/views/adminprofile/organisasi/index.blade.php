
@extends('layouts.admin')

@section('title', 'Kelola Organisasi')
@section('breadcrumb', 'Pages / Organisasi')
@section('page_title', 'Kelola Organisasi')

@section('content')

<div class="organisasi-page">

    {{-- ALERT SUKSES --}}
    @if(session('success'))
        <div class="alert-success">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif

    {{-- HEADER --}}
    <div class="page-header">

        <div class="page-header-info">
        </div>

        <a href="{{ route('adminprofile.organisasi.create') }}" class="btn-add">
            <i class="fa-solid fa-plus"></i>
            Tambah Pengurus
        </a>

    </div>

    {{-- CARD TABEL --}}
    <div class="floating-card">

        <div class="card-header">

            <div>
                <h3>Daftar Pengurus</h3>
                <p>Informasi pengurus organisasi sekolah.</p>
            </div>

            <span class="total-data" id="organisasiTotal">
                {{ $organisasi->count() }} Data
            </span>

        </div>

        {{-- SEARCH --}}
        <div class="organisasi-search-wrapper">

            <div class="organisasi-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input type="text"
                       id="organisasiSearchInput"
                       placeholder="Cari nama atau jabatan pengurus...">
            </div>

            <button type="button"
                    class="organisasi-btn-search"
                    id="organisasiSearchButton">
                <i class="fa-solid fa-search"></i>
                Cari
            </button>

            <button type="button"
                    class="organisasi-btn-reset"
                    id="organisasiResetButton">
                <i class="fa-solid fa-rotate-left"></i>
                Reset
            </button>

        </div>

        {{-- TABEL --}}
        <div class="table-wrapper">

            <table class="data-table">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Foto</th>
                        <th>Nama</th>
                        <th>Jabatan</th>
                        <th>Urutan</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($organisasi as $index => $item)

                        <tr class="organisasi-data-row"
                            data-search="{{ strtolower($item->nama . ' ' . $item->jabatan) }}">

                            <td class="organisasi-row-number">
                                {{ $index + 1 }}
                            </td>

                            {{-- FOTO --}}
                            <td>
                                @if($item->foto)

                                    <img
                                        src="{{ asset('storage/' . $item->foto) }}"
                                        alt="Foto {{ $item->nama }}"
                                        class="table-photo"
                                    >

                                @else

                                    <div class="photo-placeholder">
                                        <i class="fa-solid fa-user"></i>
                                    </div>

                                @endif
                            </td>

                            {{-- NAMA --}}
                            <td class="name-cell">
                                {{ $item->nama }}
                            </td>

                            {{-- JABATAN --}}
                            <td>
                                {{ $item->jabatan }}
                            </td>

                            {{-- URUTAN --}}
                            <td>
                                {{ $item->urutan }}
                            </td>

                            {{-- AKSI --}}
                            <td class="text-center">

                                <div class="action-buttons">

                                    {{-- EDIT --}}
                                    <a
                                        href="{{ route('adminprofile.organisasi.edit', $item->id) }}"
                                        class="btn-edit"
                                        title="Edit"
                                    >
                                        <i class="fa-solid fa-pen"></i>
                                    </a>

                                    {{-- HAPUS --}}
                                    <form
                                        action="{{ route('adminprofile.organisasi.destroy', $item->id) }}"
                                        method="POST"
                                        onsubmit="return confirmDelete(event)"
                                    >

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn-delete"
                                                title="Hapus">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr id="organisasiEmptyRow">
                            <td colspan="6" class="empty-data">
                                <i class="fa-solid fa-folder-open"></i>
                                <h3>Belum Ada Data</h3>
                                <p>Silakan tambahkan data pengurus organisasi sekolah.</p>
                            </td>
                        </tr>

                    @endforelse

                    {{-- HASIL PENCARIAN KOSONG --}}
                    <tr id="organisasiNoResult" style="display: none;">
                        <td colspan="6" class="empty-data">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <h3>Data Tidak Ditemukan</h3>
                            <p>Nama atau jabatan yang kamu cari tidak tersedia.</p>
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>

        {{-- PAGINATION --}}
        <div class="organisasi-pagination"
             id="organisasiPagination"
             style="display: none;">

            <div class="organisasi-page-info" id="organisasiPageInfo"></div>

            <div class="organisasi-page-buttons">

                <button type="button"
                        class="organisasi-page-btn"
                        id="organisasiPrev">
                    <i class="fa-solid fa-chevron-left"></i>
                    Sebelumnya
                </button>

                <button type="button"
                        class="organisasi-page-btn"
                        id="organisasiNext">
                    Selanjutnya
                    <i class="fa-solid fa-chevron-right"></i>
                </button>

            </div>

        </div>

    </div>

</div>

@endsection

@push('styles')
<style>

/* =========================================
   STYLE ORGANISASI
========================================= */

.organisasi-page {
    width: 100%;
    animation: organisasiFade .4s ease;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
    animation: organisasiSlide .5s ease;
}

.page-header h2 {
    font-size: 20px;
    font-weight: 800;
    color: var(--dark);
    margin-bottom: 5px;
}

.page-header p {
    font-size: 13px;
    color: var(--text);
}

.btn-add {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    background: var(--primary);
    color: white;
    text-decoration: none;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    transition: .3s;
    box-shadow: 0 5px 15px rgba(36,156,155,.2);
}

.btn-add:hover {
    background: var(--primary-dark);
    color: white;
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(36,156,155,.3);
}

/* CARD */

.floating-card {
    width: 100%;
    background: var(--white);
    padding: 25px;
    border-radius: 16px;
    border: 1px solid rgba(36,156,155,.1);
    box-shadow: 0 10px 35px rgba(25,47,55,.07);
    animation: organisasiFade .6s ease;
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
}

.card-header h3 {
    font-size: 17px;
    font-weight: 800;
    color: var(--dark);
    margin-bottom: 5px;
}

.card-header p {
    font-size: 12px;
    color: var(--text);
}

.total-data {
    background: var(--primary-light);
    color: var(--primary-dark);
    padding: 8px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

/* SEARCH */

.organisasi-search-wrapper {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.organisasi-search-box {
    display: flex;
    align-items: center;
    gap: 10px;
    background: var(--white);
    border: 1px solid rgba(36,156,155,.2);
    border-radius: 10px;
    padding: 0 13px;
    height: 42px;
    flex: 1;
    max-width: 400px;
    transition: .3s;
}

.organisasi-search-box:focus-within {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(36,156,155,.1);
    transform: translateY(-1px);
}

.organisasi-search-box i {
    color: var(--primary);
    font-size: 14px;
}

.organisasi-search-box input {
    width: 100%;
    border: none;
    outline: none;
    background: transparent;
    color: var(--dark);
    font-size: 12px;
    font-family: inherit;
}

.organisasi-search-box input::placeholder {
    color: #a0b2b4;
}

.organisasi-btn-search,
.organisasi-btn-reset {
    height: 42px;
    padding: 0 17px;
    border: none;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    cursor: pointer;
    transition: .3s;
}

.organisasi-btn-search {
    background: var(--primary);
    color: white;
}

.organisasi-btn-search:hover {
    background: var(--primary-dark);
    transform: translateY(-2px);
}

.organisasi-btn-reset {
    background: var(--coral-light);
    color: var(--coral);
}

.organisasi-btn-reset:hover {
    background: var(--coral);
    color: white;
    transform: translateY(-2px);
}

/* TABLE */

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    min-width: 650px;
}

.data-table th {
    padding: 15px;
    background: var(--primary-light);
    color: var(--primary-dark);
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
}

.data-table td {
    padding: 15px;
    border-bottom: 1px solid #edf0f0;
    color: var(--text);
    font-size: 13px;
    vertical-align: middle;
}

.data-table tbody tr {
    transition: .25s;
}

.data-table tbody tr:hover {
    background: rgba(36,156,155,.04);
}

.table-photo,
.photo-placeholder {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid var(--primary-light);
}

.photo-placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--primary-light);
    color: var(--primary);
    font-size: 18px;
}

.name-cell {
    font-weight: 700;
    color: var(--dark) !important;
}

.text-center {
    text-align: center;
}

/* ACTION */

.action-buttons {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
}

.action-buttons form {
    margin: 0;
    display: inline-flex;
}

.btn-edit,
.btn-delete {
    width: 35px;
    height: 35px;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    border: none;
    border-radius: 8px;
    color: white;
    text-decoration: none;
    cursor: pointer;
    transition: .3s;
}

.btn-edit {
    background: #f59e0b;
}

.btn-delete {
    background: var(--coral);
}

.btn-edit:hover,
.btn-delete:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 12px rgba(0,0,0,.12);
    color: white;
}

/* EMPTY */

.empty-data {
    text-align: center;
    padding: 45px 15px !important;
}

.empty-data i {
    font-size: 35px;
    color: var(--primary);
    margin-bottom: 12px;
}

.empty-data h3 {
    color: var(--dark);
    margin-bottom: 5px;
}

.empty-data p {
    font-size: 12px;
    color: var(--text);
}

/* ALERT */

.alert-success {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 15px;
    background: var(--primary-light);
    border: 1px solid var(--primary);
    color: var(--primary-dark);
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 13px;
    font-weight: 600;
    animation: organisasiFade .4s ease;
}

/* PAGINATION */

.organisasi-pagination {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid rgba(36,156,155,.12);
}

.organisasi-page-info {
    color: var(--text);
    font-size: 11px;
    font-weight: 500;
}

.organisasi-page-buttons {
    display: flex;
    align-items: center;
    gap: 7px;
}

.organisasi-page-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 7px 11px;
    min-height: 30px;
    border: 1px solid rgba(36,156,155,.2);
    border-radius: 7px;
    background: var(--white);
    color: var(--primary-dark);
    font-size: 10px;
    font-weight: 700;
    cursor: pointer;
    transition: .3s;
}

.organisasi-page-btn:hover:not(:disabled) {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(36,156,155,.15);
}

.organisasi-page-btn:disabled {
    opacity: .4;
    cursor: not-allowed;
    background: #f3f7f7;
}

/* ANIMASI */

@keyframes organisasiFade {
    from {
        opacity: 0;
        transform: translateY(12px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes organisasiSlide {
    from {
        opacity: 0;
        transform: translateY(-12px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* RESPONSIVE */

@media(max-width: 700px) {

    .page-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .floating-card {
        padding: 15px;
    }

    .card-header {
        gap: 10px;
    }

    .organisasi-search-wrapper {
        align-items: stretch;
    }

    .organisasi-search-box {
        max-width: none;
        flex-basis: 100%;
    }

    .organisasi-btn-search,
    .organisasi-btn-reset {
        flex: 1;
    }

    .organisasi-pagination {
        align-items: flex-start;
        flex-direction: column;
    }

    .organisasi-page-buttons {
        width: 100%;
        justify-content: space-between;
    }
}

</style>
@endpush

@push('scripts')
<script>

function confirmDelete(event) {

    const yakin = confirm('Yakin ingin menghapus data pengurus ini?');

    if (!yakin) {
        event.preventDefault();
        return false;
    }

    return true;
}

document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('organisasiSearchInput');
    const searchButton = document.getElementById('organisasiSearchButton');
    const resetButton = document.getElementById('organisasiResetButton');

    const rows = Array.from(document.querySelectorAll('.organisasi-data-row'));

    const emptyRow = document.getElementById('organisasiEmptyRow');
    const noResult = document.getElementById('organisasiNoResult');

    const pagination = document.getElementById('organisasiPagination');
    const pageInfo = document.getElementById('organisasiPageInfo');

    const prevButton = document.getElementById('organisasiPrev');
    const nextButton = document.getElementById('organisasiNext');

    const totalLabel = document.getElementById('organisasiTotal');

    const perPage = 10;

    let currentPage = 1;
    let filteredRows = [...rows];

    function renderTable() {

        const totalData = filteredRows.length;
        const totalPages = Math.ceil(totalData / perPage);

        rows.forEach(row => {
            row.style.display = 'none';
        });

        if (emptyRow) {
            emptyRow.style.display = rows.length === 0 ? '' : 'none';
        }

        totalLabel.textContent = totalData + ' Data';

        if (totalData === 0) {

            noResult.style.display = rows.length === 0 ? 'none' : '';

            pagination.style.display = 'none';

            return;
        }

        noResult.style.display = 'none';

        const start = (currentPage - 1) * perPage;
        const end = start + perPage;

        const visibleRows = filteredRows.slice(start, end);

        visibleRows.forEach((row, index) => {

            row.style.display = '';

            const numberCell = row.querySelector('.organisasi-row-number');

            if (numberCell) {
                numberCell.textContent = start + index + 1;
            }

        });

        if (totalData > perPage) {

            pagination.style.display = 'flex';

            pageInfo.textContent =
                `Menampilkan ${start + 1}-${Math.min(end, totalData)} dari ${totalData} data`;

        } else {

            pagination.style.display = 'none';

        }

        prevButton.disabled = currentPage === 1;
        nextButton.disabled = currentPage === totalPages;

    }

    function searchData() {

        const keyword = searchInput.value.toLowerCase().trim();

        filteredRows = rows.filter(row => {

            const searchText = row.dataset.search || '';

            return searchText.includes(keyword);

        });

        currentPage = 1;

        renderTable();

    }

    searchInput.addEventListener('input', searchData);

    searchButton.addEventListener('click', searchData);

    searchInput.addEventListener('keydown', function (event) {

        if (event.key === 'Enter') {
            event.preventDefault();
            searchData();
        }

    });

    resetButton.addEventListener('click', function () {

        searchInput.value = '';

        filteredRows = [...rows];

        currentPage = 1;

        renderTable();

    });

    prevButton.addEventListener('click', function () {

        if (currentPage > 1) {
            currentPage--;
            renderTable();
        }

    });

    nextButton.addEventListener('click', function () {

        const totalPages = Math.ceil(filteredRows.length / perPage);

        if (currentPage < totalPages) {
            currentPage++;
            renderTable();
        }

    });

    renderTable();

});

</script>
@endpush
