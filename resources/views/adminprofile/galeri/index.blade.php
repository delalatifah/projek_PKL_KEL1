
@extends('layouts.admin')

@section('title', 'Kelola Galeri')
@section('breadcrumb', 'Pages / Galeri')
@section('page_title', 'Kelola Galeri')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/galeri.css') }}">
@endpush

@section('content')

<div class="galeri-page">

    {{-- ALERT BERHASIL --}}
    @if(session('success'))
        <div class="galeri-alert">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif

    {{-- ALERT VALIDASI --}}
    @if($errors->any())
        <div class="galeri-alert galeri-alert-error">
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

    {{-- TOOLBAR --}}
    <div class="galeri-toolbar">

        <div class="galeri-toolbar-info">
        </div>

        <a href="{{ route('adminprofile.galeri.create') }}"
           class="galeri-add">

            <i class="fa-solid fa-plus"></i>
            Tambah Foto

        </a>

    </div>

    {{-- SEARCH --}}
    <div class="galeri-search-wrapper">

        <div class="galeri-search-box">

            <i class="fa-solid fa-magnifying-glass"></i>

            <input
                type="text"
                id="galeriSearchInput"
                placeholder="Cari judul foto galeri..."
            >

        </div>

        <button
            type="button"
            class="galeri-btn-search"
            id="galeriSearchButton"
        >

            <i class="fa-solid fa-search"></i>
            Cari

        </button>

        <button
            type="button"
            class="galeri-btn-reset"
            id="galeriResetButton"
        >

            <i class="fa-solid fa-rotate-left"></i>
            Reset

        </button>

    </div>

    {{-- GRID GALERI --}}
    <div class="galeri-grid" id="galeriGrid">

        @forelse($galeri as $item)

            <div
                class="galeri-card"
                data-search="{{ strtolower($item->judul ?? '') }}"
            >

                {{-- FOTO --}}
                @if(
                    $item->foto &&
                    \Illuminate\Support\Facades\Storage::disk('public')->exists($item->foto)
                )

                    <img
                        src="{{ asset('storage/' . $item->foto) }}"
                        alt="{{ $item->judul ?? 'Foto Galeri' }}"
                        class="galeri-img"
                    >

                @else

                    <div class="galeri-img-placeholder">
                        <i class="fa-solid fa-image"></i>
                    </div>

                @endif

                {{-- BODY CARD --}}
                <div class="galeri-body">

                    {{-- JUDUL --}}
                    <div class="galeri-title">
                        {{ $item->judul ?: 'Tanpa Judul' }}
                    </div>

                    {{-- TANGGAL --}}
                    <div class="galeri-date">

                        <i class="fa-regular fa-calendar"></i>

                        {{ $item->created_at
                            ? $item->created_at->format('d-m-Y')
                            : '-' }}

                    </div>

                    {{-- TOMBOL AKSI --}}
                    <div class="galeri-actions">

                        {{-- EDIT --}}
                        <a
                            href="{{ route('adminprofile.galeri.edit', $item->id) }}"
                            class="galeri-action galeri-edit"
                            title="Edit Galeri"
                        >

                            <i class="fa-solid fa-pen"></i>

                        </a>

                        {{-- HAPUS --}}
                        <form
                            action="{{ route('adminprofile.galeri.destroy', $item->id) }}"
                            method="POST"
                            class="galeri-delete-form"
                            onsubmit="return confirm('Yakin ingin menghapus foto galeri ini?')"
                        >

                            @csrf
                            @method('DELETE')

                            <button
                                type="submit"
                                class="galeri-action galeri-delete"
                                title="Hapus Galeri"
                            >

                                <i class="fa-solid fa-trash"></i>

                            </button>

                        </form>

                    </div>

                </div>

            </div>

        @empty

            <div class="galeri-empty" id="galeriEmpty">

                <i class="fa-solid fa-images"></i>

                <p>Belum ada foto galeri.</p>

            </div>

        @endforelse

    </div>

    {{-- HASIL PENCARIAN KOSONG --}}
    <div
        class="galeri-no-result"
        id="galeriNoResult"
        style="display: none;"
    >

        <i class="fa-solid fa-magnifying-glass"></i>

        <h4>Foto Tidak Ditemukan</h4>

        <p>Judul galeri yang kamu cari tidak tersedia.</p>

    </div>

    {{-- PAGINATION --}}
    <div
        class="galeri-pagination"
        id="galeriPagination"
        style="display: none;"
    >

        <div
            class="galeri-page-info"
            id="galeriPageInfo"
        ></div>

        <div class="galeri-page-buttons">

            <button
                type="button"
                class="galeri-page-btn"
                id="galeriPrev"
            >

                <i class="fa-solid fa-chevron-left"></i>
                Previous

            </button>

            <button
                type="button"
                class="galeri-page-btn"
                id="galeriNext"
            >

                Next
                <i class="fa-solid fa-chevron-right"></i>

            </button>

        </div>

    </div>

</div>

@endsection


{{-- JAVASCRIPT --}}
@push('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // ELEMENT HTML
    // ==========================================

    const searchInput = document.getElementById('galeriSearchInput');
    const searchButton = document.getElementById('galeriSearchButton');
    const resetButton = document.getElementById('galeriResetButton');

    const cards = Array.from(
        document.querySelectorAll('.galeri-card')
    );

    const noResult = document.getElementById('galeriNoResult');
    const empty = document.getElementById('galeriEmpty');

    const pagination = document.getElementById('galeriPagination');
    const pageInfo = document.getElementById('galeriPageInfo');

    const prevButton = document.getElementById('galeriPrev');
    const nextButton = document.getElementById('galeriNext');


    // ==========================================
    // PENGATURAN PAGINATION
    // ==========================================

    const perPage = 6;

    let currentPage = 1;

    let filteredCards = [...cards];


    // ==========================================
    // MENAMPILKAN DATA GALERI
    // ==========================================

    function renderCards() {

        const totalData = filteredCards.length;

        const totalPages = Math.ceil(totalData / perPage);

        // Sembunyikan semua card
        cards.forEach(card => {
            card.style.display = 'none';
        });

        // Jika data galeri kosong
        if (empty) {
            empty.style.display = cards.length === 0 ? '' : 'none';
        }

        // Jika hasil pencarian kosong
        if (totalData === 0) {

            noResult.style.display =
                cards.length === 0 ? 'none' : 'flex';

            pagination.style.display = 'none';

            return;
        }

        // Sembunyikan pesan tidak ditemukan
        noResult.style.display = 'none';

        // Pastikan halaman masih tersedia
        currentPage = Math.min(currentPage, totalPages);

        const start = (currentPage - 1) * perPage;

        const end = start + perPage;

        // Ambil data sesuai halaman
        const visibleCards = filteredCards.slice(start, end);

        // Tampilkan card
        visibleCards.forEach(card => {
            card.style.display = '';
        });

        // Tampilkan pagination
        if (totalData > perPage) {

            pagination.style.display = 'flex';

            pageInfo.textContent =
                `Menampilkan ${start + 1}-${Math.min(end, totalData)} dari ${totalData} foto`;

        } else {

            pagination.style.display = 'none';

        }

        // Status tombol pagination
        prevButton.disabled = currentPage === 1;

        nextButton.disabled = currentPage === totalPages;

    }


    // ==========================================
    // FUNGSI PENCARIAN
    // ==========================================

    function searchCards() {

        const keyword = searchInput.value
            .toLowerCase()
            .trim();

        filteredCards = cards.filter(card => {

            const searchText = card.dataset.search || '';

            return searchText.includes(keyword);

        });

        currentPage = 1;

        renderCards();

    }


    // ==========================================
    // TOMBOL CARI
    // ==========================================

    searchButton.addEventListener('click', function () {

        searchCards();

    });


    // ==========================================
    // PENCARIAN OTOMATIS
    // ==========================================

    searchInput.addEventListener('input', function () {

        searchCards();

    });


    // ==========================================
    // PENCARIAN DENGAN ENTER
    // ==========================================

    searchInput.addEventListener('keydown', function (event) {

        if (event.key === 'Enter') {

            event.preventDefault();

            searchCards();

        }

    });


    // ==========================================
    // TOMBOL RESET
    // ==========================================

    resetButton.addEventListener('click', function () {

        searchInput.value = '';

        filteredCards = [...cards];

        currentPage = 1;

        renderCards();

        searchInput.focus();

    });


    // ==========================================
    // TOMBOL PREVIOUS
    // ==========================================

    prevButton.addEventListener('click', function () {

        if (currentPage > 1) {

            currentPage--;

            renderCards();

        }

    });


    // ==========================================
    // TOMBOL NEXT
    // ==========================================

    nextButton.addEventListener('click', function () {

        const totalPages = Math.ceil(
            filteredCards.length / perPage
        );

        if (currentPage < totalPages) {

            currentPage++;

            renderCards();

        }

    });


    // ==========================================
    // TAMPILKAN DATA SAAT HALAMAN DIBUKA
    // ==========================================

    renderCards();

});
</script>

@endpush
