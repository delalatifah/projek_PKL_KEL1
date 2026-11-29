
@extends('layouts.admin')

@section('title', 'Detail Berita')
@section('breadcrumb', 'Pages / Berita / Detail')
@section('page_title', 'Detail Berita')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/berita.css') }}">

<style>
    .berita-detail-card {
        background: var(--white);
        border: 1px solid rgba(36, 156, 155, 0.1);
        border-radius: var(--radius);
        padding: 25px;
        max-width: 900px;
        box-shadow: var(--shadow);
    }

    .berita-detail-heading {
        display: flex;
        align-items: center;
        gap: 12px;
        padding-bottom: 20px;
        margin-bottom: 25px;
        border-bottom: 1px solid var(--border);
    }

    .berita-detail-icon {
        width: 45px;
        height: 45px;
        border-radius: 12px;
        background: var(--primary-light);
        color: var(--primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
    }

    .berita-detail-heading h3 {
        color: var(--dark);
        font-size: 17px;
        margin: 0 0 4px;
    }

    .berita-detail-heading p {
        color: var(--text);
        font-size: 12px;
        margin: 0;
    }

    .berita-detail-foto {
        width: 100%;
        max-height: 380px;
        object-fit: cover;
        border-radius: 12px;
        margin-bottom: 25px;
        border: 2px solid var(--primary-light);
    }

    .berita-detail-no-foto {
        width: 100%;
        height: 200px;
        border-radius: 12px;
        background: var(--primary-light);
        color: var(--primary);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 10px;
        margin-bottom: 25px;
    }

    .berita-detail-no-foto i {
        font-size: 40px;
    }

    .berita-detail-no-foto span {
        font-size: 12px;
        font-weight: 600;
    }

    .berita-detail-kategori {
        display: inline-block;
        background: var(--coral-light);
        color: var(--coral);
        padding: 6px 12px;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 700;
        margin-bottom: 15px;
    }

    .berita-detail-judul {
        color: var(--dark);
        font-size: 24px;
        font-weight: 800;
        line-height: 1.4;
        margin: 0 0 15px;
    }

    .berita-detail-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 18px;
        padding-bottom: 20px;
        margin-bottom: 22px;
        border-bottom: 1px solid var(--border);
    }

    .berita-detail-meta span {
        color: var(--text);
        font-size: 12px;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }

    .berita-detail-meta i {
        color: var(--primary);
    }

    .berita-detail-label {
        color: var(--dark);
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 12px;
        display: block;
    }

    .berita-detail-isi {
        color: var(--text);
        font-size: 14px;
        line-height: 1.9;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        background: var(--light);
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 20px;
        min-height: 120px;
    }

    .berita-detail-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 25px;
        padding-top: 20px;
        border-top: 1px solid var(--border);
    }

    .berita-btn-kembali,
    .berita-btn-edit {
        padding: 11px 20px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: var(--transition);
    }

    .berita-btn-kembali {
        background: var(--light);
        color: var(--text);
        border: 1px solid var(--border);
    }

    .berita-btn-kembali:hover {
        background: var(--border);
        color: var(--dark);
    }

    .berita-btn-edit {
        background: var(--primary);
        color: white;
    }

    .berita-btn-edit:hover {
        background: var(--primary-dark);
        color: white;
    }

    @media(max-width: 600px) {
        .berita-detail-card {
            padding: 18px;
        }

        .berita-detail-judul {
            font-size: 20px;
        }

        .berita-detail-actions {
            flex-direction: column;
        }

        .berita-btn-kembali,
        .berita-btn-edit {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')

<div class="berita-detail-card">

    {{-- HEADING --}}
    <div class="berita-detail-heading">
        <div class="berita-detail-icon">
            <i class="fa-solid fa-newspaper"></i>
        </div>

        <div>
            <h3>Informasi Berita</h3>
            <p>Detail lengkap berita sekolah.</p>
        </div>
    </div>

    {{-- FOTO BERITA --}}
    @if($berita->foto)
        <img
            src="{{ asset('storage/' . $berita->foto) }}"
            class="berita-detail-foto"
            alt="Foto {{ $berita->judul }}"
        >
    @else
        <div class="berita-detail-no-foto">
            <i class="fa-solid fa-newspaper"></i>
            <span>Tidak ada foto berita</span>
        </div>
    @endif

    {{-- KATEGORI --}}
    <span class="berita-detail-kategori">
        {{ $berita->kategori ?? 'Umum' }}
    </span>

    {{-- JUDUL --}}
    <h2 class="berita-detail-judul">
        {{ $berita->judul }}
    </h2>

    {{-- INFORMASI TANGGAL --}}
    <div class="berita-detail-meta">
        <span>
            <i class="fa-regular fa-calendar"></i>
            Dibuat:
            {{ $berita->created_at ? $berita->created_at->format('d F Y') : '-' }}
        </span>

        <span>
            <i class="fa-regular fa-clock"></i>
            {{ $berita->created_at ? $berita->created_at->format('H:i') . ' WIB' : '-' }}
        </span>

        @if($berita->updated_at && $berita->updated_at != $berita->created_at)
            <span>
                <i class="fa-solid fa-pen-to-square"></i>
                Diperbarui:
                {{ $berita->updated_at->format('d F Y') }}
            </span>
        @endif
    </div>

    {{-- ISI BERITA --}}
    <span class="berita-detail-label">
        <i class="fa-solid fa-align-left" style="color: var(--primary); margin-right: 6px;"></i>
        Isi Berita
    </span>

    <div class="berita-detail-isi">{{ $berita->isi ?: 'Belum ada isi berita.' }}</div>

    {{-- BUTTON --}}
    <div class="berita-detail-actions">

        <a
            href="{{ route('adminprofile.berita.index') }}"
            class="berita-btn-kembali"
        >
            <i class="fa-solid fa-arrow-left"></i>
            Kembali
        </a>

        <a
            href="{{ route('adminprofile.berita.edit', $berita->id) }}"
            class="berita-btn-edit"
        >
            <i class="fa-solid fa-pen-to-square"></i>
            Edit Berita
        </a>

    </div>

</div>

@endsection

@push('scripts')
    <script src="{{ asset('js/berita.js') }}"></script>
@endpush