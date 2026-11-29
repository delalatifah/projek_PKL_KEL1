
@extends('layouts.admin')

@section('title', 'Kelola Berita')
@section('breadcrumb', 'Pages / Berita')
@section('page_title', 'Kelola Berita')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/berita.css') }}">
@endpush

@section('content')

@if(session('success'))
    <div class="berita-alert">
        <i class="fa-solid fa-circle-check"></i>
        {{ session('success') }}
    </div>
@endif

<div class="berita-header">
    <p>Daftar berita dan artikel sekolah.</p>

    <a href="{{ route('adminprofile.berita.create') }}" class="berita-btn-tambah">
        <i class="fa-solid fa-plus"></i>
        Tambah Berita
    </a>
</div>

{{-- PENCARIAN --}}
<div class="berita-search-wrapper">
    <div class="berita-search-box">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input
            type="text"
            id="beritaSearchInput"
            placeholder="Cari judul, kategori, atau tanggal berita..."
        >
    </div>

    <button type="button" id="beritaSearchButton" class="berita-btn-search">
        <i class="fa-solid fa-search"></i>
        Cari
    </button>

    <button type="button" id="beritaResetButton" class="berita-btn-reset">
        <i class="fa-solid fa-rotate-left"></i>
        Reset
    </button>
</div>

{{-- TABEL BERITA --}}
<div class="berita-table-card table-responsive">
    <table class="custom-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Foto</th>
                <th>Judul</th>
                <th>Kategori</th>
                <th>Tanggal</th>
                <th style="text-align:center;">Aksi</th>
            </tr>
        </thead>

        <tbody id="beritaTableBody">
            @forelse($berita as $index => $item)
                <tr class="berita-data-row">
                    <td>{{ $index + 1 }}</td>

                    <td>
                        @if($item->foto)
                            <img
                                src="{{ asset('storage/' . $item->foto) }}"
                                class="berita-foto"
                                alt="Foto Berita"
                            >
                        @else
                            <div class="berita-foto-placeholder">
                                <i class="fa-solid fa-newspaper"></i>
                            </div>
                        @endif
                    </td>

                    <td class="berita-judul">
                        {{ Str::limit($item->judul, 40) }}
                    </td>

                    <td>
                        <span class="berita-badge">
                            {{ $item->kategori ?? 'Umum' }}
                        </span>
                    </td>

                    <td>
                        <span class="berita-tanggal">
                            {{ $item->created_at ? $item->created_at->format('d M Y') : '-' }}
                        </span>
                    </td>

                    <td>
                        <div class="berita-aksi">
                            <a
                                href="{{ route('adminprofile.berita.show', $item->id) }}"
                                class="btn-action berita-btn-detail"
                                title="Lihat Detail"
                            >
                                <i class="fa-solid fa-eye"></i>
                            </a>

                            <a
                                href="{{ route('adminprofile.berita.edit', $item->id) }}"
                                class="btn-action btn-edit"
                                title="Edit Berita"
                            >
                                <i class="fa-solid fa-pen"></i>
                            </a>

                            <form
                                action="{{ route('adminprofile.berita.destroy', $item->id) }}"
                                method="POST"
                                onsubmit="return confirm('Yakin ingin menghapus berita ini?');"
                            >
                                @csrf
                                @method('DELETE')

                                <button
                                    type="submit"
                                    class="btn-action btn-delete"
                                    title="Hapus Berita"
                                >
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr id="beritaEmptyRow">
                    <td colspan="6" class="berita-empty">
                        <i class="fa-solid fa-newspaper"></i>
                        Belum ada data berita.
                    </td>
                </tr>
            @endforelse

            <tr id="beritaNoResult" style="display:none;">
                <td colspan="6" class="berita-empty">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Berita tidak ditemukan.
                </td>
            </tr>
        </tbody>
    </table>

    {{-- PAGINATION --}}
    <div class="berita-pagination" id="beritaPagination">
        <span class="berita-page-info" id="beritaPageInfo">
            Menampilkan data
        </span>

        <div class="berita-page-buttons">
            <button type="button" id="beritaPrev" class="berita-page-btn">
                <i class="fa-solid fa-chevron-left"></i>
                Previous
            </button>

            <button type="button" id="beritaNext" class="berita-page-btn">
                Next
                <i class="fa-solid fa-chevron-right"></i>
            </button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
    <script src="{{ asset('js/berita.js') }}"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.getElementById('beritaSearchInput');
            const searchButton = document.getElementById('beritaSearchButton');
            const resetButton = document.getElementById('beritaResetButton');

            const rows = Array.from(document.querySelectorAll('.berita-data-row'));
            const noResult = document.getElementById('beritaNoResult');
            const pagination = document.getElementById('beritaPagination');

            const prevButton = document.getElementById('beritaPrev');
            const nextButton = document.getElementById('beritaNext');
            const pageInfo = document.getElementById('beritaPageInfo');

            const perPage = 10;
            let currentPage = 1;
            let filteredRows = [...rows];

            function renderPagination() {
                const totalData = filteredRows.length;
                const totalPages = Math.ceil(totalData / perPage);

                if (totalData === 0) {
                    rows.forEach(row => row.style.display = 'none');

                    if (noResult) {
                        noResult.style.display = rows.length > 0 ? '' : 'none';
                    }

                    pagination.style.display = 'none';
                    return;
                }

                if (noResult) {
                    noResult.style.display = 'none';
                }

                currentPage = Math.min(currentPage, totalPages);

                rows.forEach(row => row.style.display = 'none');

                const start = (currentPage - 1) * perPage;
                const end = start + perPage;

                filteredRows.slice(start, end).forEach(row => {
                    row.style.display = '';
                });

                pagination.style.display = totalData > perPage ? 'flex' : 'none';

                pageInfo.textContent =
                    `Menampilkan ${start + 1}-${Math.min(end, totalData)} dari ${totalData} berita`;

                prevButton.disabled = currentPage === 1;
                nextButton.disabled = currentPage === totalPages;
            }

            function searchBerita() {
                const keyword = input.value.trim().toLowerCase();

                filteredRows = rows.filter(row =>
                    row.innerText.toLowerCase().includes(keyword)
                );

                currentPage = 1;
                renderPagination();
            }

            searchButton.addEventListener('click', searchBerita);

            input.addEventListener('input', searchBerita);

            input.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    searchBerita();
                }
            });

            resetButton.addEventListener('click', function () {
                input.value = '';
                filteredRows = [...rows];
                currentPage = 1;
                renderPagination();
                input.focus();
            });

            prevButton.addEventListener('click', function () {
                if (currentPage > 1) {
                    currentPage--;
                    renderPagination();
                }
            });

            nextButton.addEventListener('click', function () {
                const totalPages = Math.ceil(filteredRows.length / perPage);

                if (currentPage < totalPages) {
                    currentPage++;
                    renderPagination();
                }
            });

            renderPagination();
        });
    </script>
@endpush
