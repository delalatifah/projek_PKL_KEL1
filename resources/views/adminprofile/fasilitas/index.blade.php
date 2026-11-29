
@extends('layouts.admin')

@section('title', 'Kelola Fasilitas')
@section('breadcrumb', 'Pages / Fasilitas')
@section('page_title', 'Kelola Fasilitas')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fasilitas.css') }}">
@endpush

@section('content')

<div class="fasilitas-page">

    {{-- ALERT SUKSES --}}
    @if(session('success'))
        <div class="fasilitas-alert">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif

    {{-- TOOLBAR --}}
    <div class="fasilitas-toolbar">

        <div class="fasilitas-toolbar-info">

        </div>

        <a href="{{ route('adminprofile.fasilitas.create') }}"
           class="btn-add-fasilitas">
            <i class="fa-solid fa-plus"></i>
            Tambah Fasilitas
        </a>

    </div>

    {{-- CARD TABEL --}}
    <div class="fasilitas-table-card">

        <div class="fasilitas-table-heading">
            <h3>Data Fasilitas</h3>
            <p>Informasi fasilitas yang tersedia di sekolah.</p>
        </div>

        {{-- SEARCH --}}
        <div class="fasilitas-search-wrapper">

            <div class="fasilitas-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input type="text"
                       id="fasilitasSearchInput"
                       placeholder="Cari nama atau deskripsi fasilitas...">
            </div>

            <button type="button"
                    class="fasilitas-btn-search"
                    id="fasilitasSearchButton">
                <i class="fa-solid fa-search"></i>
                Cari
            </button>

            <button type="button"
                    class="fasilitas-btn-reset"
                    id="fasilitasResetButton">
                <i class="fa-solid fa-rotate-left"></i>
                Reset
            </button>

        </div>

        {{-- TABEL --}}
        <div class="table-responsive">

            <table class="custom-table">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Foto</th>
                        <th>Nama Fasilitas</th>
                        <th>Deskripsi</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                </thead>

                <tbody id="fasilitasTableBody">

                    @forelse($fasilitas as $index => $item)

                        <tr class="fasilitas-data-row"
                            data-search="{{ strtolower($item->nama . ' ' . $item->deskripsi) }}">

                            <td class="fasilitas-row-number">
                                {{ $index + 1 }}
                            </td>

                            {{-- FOTO --}}
                            <td>
                                @if($item->foto)

                                    <img src="{{ asset('storage/' . $item->foto) }}"
                                         class="table-avatar"
                                         style="border-radius: 10px;"
                                         alt="Foto Fasilitas">

                                @else

                                    <div class="table-avatar-placeholder"
                                         style="border-radius: 10px;">
                                        <i class="fa-solid fa-building"></i>
                                    </div>

                                @endif
                            </td>

                            {{-- NAMA --}}
                            <td style="font-weight: 600;">
                                {{ $item->nama }}
                            </td>

                            {{-- DESKRIPSI --}}
                            <td>
                                {{ Str::limit($item->deskripsi, 50) }}
                            </td>

                            {{-- AKSI --}}
                            <td style="text-align: center; white-space: nowrap;">

                                <div class="fasilitas-actions">

                                    {{-- DETAIL --}}
                                    <a href="{{ route('adminprofile.fasilitas.show', $item->id) }}"
                                       class="btn-action btn-show"
                                       title="Lihat Detail">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>

                                    {{-- EDIT --}}
                                    <a href="{{ route('adminprofile.fasilitas.edit', $item->id) }}"
                                       class="btn-action btn-edit"
                                       title="Edit">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>

                                    {{-- HAPUS --}}
                                    <form action="{{ route('adminprofile.fasilitas.destroy', $item->id) }}"
                                          method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus fasilitas ini?');">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn-action btn-delete"
                                                title="Hapus">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr id="fasilitasEmptyRow">
                            <td colspan="5">
                                <div class="fasilitas-empty">
                                    <div class="fasilitas-empty-icon">
                                        <i class="fa-solid fa-building"></i>
                                    </div>
                                    <h4>Belum Ada Data Fasilitas</h4>
                                    <p>Silakan tambahkan data fasilitas sekolah.</p>
                                </div>
                            </td>
                        </tr>

                    @endforelse

                    {{-- HASIL PENCARIAN KOSONG --}}
                    <tr id="fasilitasNoResult" style="display: none;">
                        <td colspan="5">
                            <div class="fasilitas-empty">
                                <div class="fasilitas-empty-icon">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                </div>
                                <h4>Data Tidak Ditemukan</h4>
                                <p>Fasilitas yang kamu cari tidak tersedia.</p>
                            </div>
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>

        {{-- PAGINATION --}}
        <div class="fasilitas-pagination"
             id="fasilitasPagination"
             style="display: none;">

            <div class="fasilitas-page-info"
                 id="fasilitasPageInfo">
            </div>

            <div class="fasilitas-page-buttons">

                <button type="button"
                        class="fasilitas-page-btn"
                        id="fasilitasPrev">
                    <i class="fa-solid fa-chevron-left"></i>
                    Sebelumnya
                </button>

                <button type="button"
                        class="fasilitas-page-btn"
                        id="fasilitasNext">
                    Selanjutnya
                    <i class="fa-solid fa-chevron-right"></i>
                </button>

            </div>

        </div>

    </div>

</div>

@endsection

@push('scripts')

<script src="{{ asset('js/fasilitas.js') }}"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('fasilitasSearchInput');
    const searchButton = document.getElementById('fasilitasSearchButton');
    const resetButton = document.getElementById('fasilitasResetButton');

    const rows = Array.from(document.querySelectorAll('.fasilitas-data-row'));

    const noResult = document.getElementById('fasilitasNoResult');
    const emptyRow = document.getElementById('fasilitasEmptyRow');

    const pagination = document.getElementById('fasilitasPagination');
    const pageInfo = document.getElementById('fasilitasPageInfo');

    const prevButton = document.getElementById('fasilitasPrev');
    const nextButton = document.getElementById('fasilitasNext');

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

        if (totalData === 0) {

            if (noResult) {
                noResult.style.display = rows.length === 0 ? 'none' : '';
            }

            pagination.style.display = 'none';
            return;
        }

        if (noResult) {
            noResult.style.display = 'none';
        }

        const start = (currentPage - 1) * perPage;
        const end = start + perPage;

        const visibleRows = filteredRows.slice(start, end);

        visibleRows.forEach((row, index) => {

            row.style.display = '';

            const numberCell = row.querySelector('.fasilitas-row-number');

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
