
@extends('layouts.admin')

@section('title', 'Kelola Ekstrakurikuler')
@section('breadcrumb', 'Pages / Ekstrakurikuler')
@section('page_title', 'Kelola Ekstrakurikuler')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/ekstrakulikuler.css') }}">
@endpush

@section('content')

<div class="eskul-page">

    {{-- ALERT BERHASIL --}}
    @if(session('success'))
        <div class="eskul-alert success">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif

    {{-- ALERT ERROR VALIDASI --}}
    @if($errors->any())
        <div class="eskul-alert error">
            <i class="fa-solid fa-circle-exclamation"></i>

            <div>
                <strong>Terjadi kesalahan!</strong>

                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- HEADER DAN TOMBOL TAMBAH --}}
    <div class="eskul-toolbar">

        <div class="eskul-toolbar-info">
        </div>

        <a href="{{ route('adminprofile.ekstrakurikuler.create') }}"
           class="btn-add-eskul">

            <i class="fa-solid fa-plus"></i>
            Tambah Ekstrakurikuler

        </a>

    </div>

    {{-- TABEL DATA --}}
    <div class="eskul-table-card">

        <div class="eskul-table-heading">
            <h3>Daftar Ekstrakurikuler</h3>
            <p>Informasi kegiatan ekstrakurikuler sekolah.</p>
        </div>

        {{-- PENCARIAN --}}
        <div class="eskul-search-wrapper">

            <div class="eskul-search-box">

                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="text"
                    id="eskulSearchInput"
                    placeholder="Cari nama kegiatan atau deskripsi..."
                >

            </div>

            <button
                type="button"
                id="eskulSearchButton"
                class="eskul-btn-search">

                <i class="fa-solid fa-search"></i>
                Cari

            </button>

            <button
                type="button"
                id="eskulResetButton"
                class="eskul-btn-reset">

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
                        <th>Nama Kegiatan</th>
                        <th>Deskripsi</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                </thead>

                <tbody id="eskulTableBody">

                    @forelse($eskul as $index => $item)

                        <tr class="eskul-data-row">

                            {{-- NOMOR --}}
                            <td>
                                {{ $index + 1 }}
                            </td>

                            {{-- FOTO --}}
                            <td>

                                @if($item->foto)

                                    <img
                                        src="{{ asset('storage/' . $item->foto) }}"
                                        class="table-avatar"
                                        alt="Foto {{ $item->nama }}"
                                    >

                                @else

                                    <div class="table-avatar-placeholder">
                                        <i class="fa-solid fa-futbol"></i>
                                    </div>

                                @endif

                            </td>

                            {{-- NAMA KEGIATAN --}}
                            <td>
                                <strong>{{ $item->nama }}</strong>
                            </td>

                            {{-- DESKRIPSI --}}
                            <td>
                                {{ \Illuminate\Support\Str::limit($item->deskripsi, 50) }}
                            </td>

                            {{-- AKSI --}}
                            <td>

                                <div class="eskul-actions">

                                    {{-- DETAIL --}}
                                    <a
                                        href="{{ route('adminprofile.ekstrakurikuler.show', $item->id) }}"
                                        class="btn-action btn-show"
                                        title="Detail"
                                    >

                                        <i class="fa-solid fa-eye"></i>

                                    </a>

                                    {{-- EDIT --}}
                                    <a
                                        href="{{ route('adminprofile.ekstrakurikuler.edit', $item->id) }}"
                                        class="btn-action btn-edit"
                                        title="Edit"
                                    >

                                        <i class="fa-solid fa-pen"></i>

                                    </a>

                                    {{-- HAPUS --}}
                                    <form
                                        action="{{ route('adminprofile.ekstrakurikuler.destroy', $item->id) }}"
                                        method="POST"
                                        class="form-delete-eskul"
                                        onsubmit="return confirm('Yakin ingin menghapus ekstrakurikuler ini?')"
                                    >

                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="btn-action btn-delete"
                                            title="Hapus"
                                        >

                                            <i class="fa-solid fa-trash"></i>

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        {{-- JIKA DATA KOSONG --}}
                        <tr id="eskulEmptyRow">

                            <td colspan="5">

                                <div class="eskul-empty">

                                    <div class="eskul-empty-icon">
                                        <i class="fa-solid fa-folder-open"></i>
                                    </div>

                                    <h4>Belum Ada Data</h4>

                                    <p>
                                        Belum ada data ekstrakurikuler.
                                        Silakan tambahkan data baru.
                                    </p>

                                </div>

                            </td>

                        </tr>

                    @endforelse

                    {{-- JIKA DATA PENCARIAN TIDAK DITEMUKAN --}}
                    <tr id="eskulNoResult" style="display:none;">

                        <td colspan="5">

                            <div class="eskul-empty">

                                <div class="eskul-empty-icon">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                </div>

                                <h4>Data Tidak Ditemukan</h4>

                                <p>
                                    Nama kegiatan atau deskripsi tidak ditemukan.
                                </p>

                            </div>

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

        {{-- PAGINATION --}}
        <div class="eskul-pagination" id="eskulPagination">

            <span class="eskul-page-info" id="eskulPageInfo">
                Menampilkan data
            </span>

            <div class="eskul-page-buttons">

                <button
                    type="button"
                    id="eskulPrev"
                    class="eskul-page-btn"
                >

                    <i class="fa-solid fa-chevron-left"></i>
                    Previous

                </button>

                <button
                    type="button"
                    id="eskulNext"
                    class="eskul-page-btn"
                >

                    Next
                    <i class="fa-solid fa-chevron-right"></i>

                </button>

            </div>

        </div>

    </div>

</div>

@endsection


{{-- JAVASCRIPT --}}
@push('scripts')

    <script src="{{ asset('js/ekstrakurikuler.js') }}"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            // ==========================================
            // ELEMENT HTML
            // ==========================================

            const input = document.getElementById('eskulSearchInput');

            const searchButton = document.getElementById('eskulSearchButton');

            const resetButton = document.getElementById('eskulResetButton');

            const rows = Array.from(
                document.querySelectorAll('.eskul-data-row')
            );

            const noResult = document.getElementById('eskulNoResult');

            const pagination = document.getElementById('eskulPagination');

            const prevButton = document.getElementById('eskulPrev');

            const nextButton = document.getElementById('eskulNext');

            const pageInfo = document.getElementById('eskulPageInfo');


            // ==========================================
            // PENGATURAN PAGINATION
            // ==========================================

            const perPage = 10;

            let currentPage = 1;

            let filteredRows = [...rows];


            // ==========================================
            // MENAMPILKAN PAGINATION
            // ==========================================

            function renderPagination() {

                const totalData = filteredRows.length;

                const totalPages = Math.ceil(totalData / perPage);

                // Sembunyikan semua baris terlebih dahulu
                rows.forEach(row => {
                    row.style.display = 'none';
                });

                // Jika data tidak ditemukan
                if (totalData === 0) {

                    if (noResult) {
                        noResult.style.display =
                            rows.length > 0 ? '' : 'none';
                    }

                    pagination.style.display = 'none';

                    return;
                }

                // Sembunyikan pesan tidak ditemukan
                if (noResult) {
                    noResult.style.display = 'none';
                }

                // Pastikan halaman tidak melebihi jumlah halaman
                currentPage = Math.min(currentPage, totalPages);

                const start = (currentPage - 1) * perPage;

                const end = start + perPage;

                // Tampilkan data sesuai halaman
                filteredRows.slice(start, end).forEach(row => {
                    row.style.display = '';
                });

                // Tampilkan pagination jika data lebih dari 10
                pagination.style.display =
                    totalData > perPage ? 'flex' : 'none';

                // Informasi jumlah data
                pageInfo.textContent =
                    `Menampilkan ${start + 1}-${Math.min(end, totalData)} dari ${totalData} kegiatan`;

                // Status tombol
                prevButton.disabled = currentPage === 1;

                nextButton.disabled = currentPage === totalPages;

            }


            // ==========================================
            // FUNGSI PENCARIAN
            // ==========================================

            function searchEskul() {

                const keyword = input.value.trim().toLowerCase();

                filteredRows = rows.filter(row =>
                    row.innerText.toLowerCase().includes(keyword)
                );

                currentPage = 1;

                renderPagination();

            }


            // ==========================================
            // TOMBOL CARI
            // ==========================================

            searchButton.addEventListener('click', searchEskul);


            // ==========================================
            // PENCARIAN OTOMATIS
            // ==========================================

            input.addEventListener('input', searchEskul);


            // ==========================================
            // PENCARIAN DENGAN ENTER
            // ==========================================

            input.addEventListener('keydown', function (event) {

                if (event.key === 'Enter') {

                    event.preventDefault();

                    searchEskul();

                }

            });


            // ==========================================
            // TOMBOL RESET
            // ==========================================

            resetButton.addEventListener('click', function () {

                input.value = '';

                filteredRows = [...rows];

                currentPage = 1;

                renderPagination();

                input.focus();

            });


            // ==========================================
            // TOMBOL PREVIOUS
            // ==========================================

            prevButton.addEventListener('click', function () {

                if (currentPage > 1) {

                    currentPage--;

                    renderPagination();

                }

            });


            // ==========================================
            // TOMBOL NEXT
            // ==========================================

            nextButton.addEventListener('click', function () {

                const totalPages = Math.ceil(
                    filteredRows.length / perPage
                );

                if (currentPage < totalPages) {

                    currentPage++;

                    renderPagination();

                }

            });


            // ==========================================
            // TAMPILKAN DATA SAAT HALAMAN DIBUKA
            // ==========================================

            renderPagination();

        });
    </script>

@endpush
