
@extends('layouts.admin')

@section('title', 'Kelola Prestasi')
@section('breadcrumb', 'Pages / Prestasi')
@section('page_title', 'Kelola Prestasi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/prestasi.css') }}">
@endpush

@section('content')

<div class="prestasi-page">

    {{-- ALERT BERHASIL --}}
    @if(session('success'))
        <div class="prestasi-alert">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif

    {{-- HEADER --}}
    <div class="prestasi-header">
        <div>
            <p>Daftar prestasi yang diraih sekolah.</p>
        </div>

        <a href="{{ route('adminprofile.prestasi.create') }}"
           class="prestasi-btn-add">
            <i class="fa-solid fa-plus"></i>
            Tambah Prestasi
        </a>
    </div>

    {{-- TABEL PRESTASI --}}
    <div class="prestasi-card">
        <div class="prestasi-table-wrapper">

            <table class="prestasi-table">
                <thead>
                    <tr>
                        <th style="width: 65px; text-align: center;">No</th>
                        <th style="width: 120px; text-align: center;">Foto</th>
                        <th style="text-align: center;">Nama Prestasi</th>
                        <th style="width: 150px; text-align: center;">Tanggal</th>
                        <th style="width: 150px; text-align: center;">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($prestasi as $item)
                        <tr>
                            {{-- NOMOR --}}
                            <td style="text-align: center;">
                                {{ $loop->iteration }}
                            </td>

                            {{-- FOTO --}}
                            <td>
                                <div style="display: flex; justify-content: center;">
                                    @if($item->foto)
                                        <img
                                            src="{{ asset('storage/' . $item->foto) }}"
                                            class="prestasi-photo"
                                            alt="{{ $item->nama }}">
                                    @else
                                        <div class="prestasi-photo-placeholder">
                                            <i class="fa-solid fa-trophy"></i>
                                        </div>
                                    @endif
                                </div>
                            </td>

                            {{-- NAMA PRESTASI --}}
                            <td style="text-align: center; font-weight: 600; color: var(--dark);">
                                {{ $item->nama }}
                            </td>

                            {{-- TANGGAL OTOMATIS --}}
                            <td style="text-align: center;">
                                {{ $item->created_at ? $item->created_at->format('d-m-Y') : '-' }}
                            </td>

                            {{-- AKSI --}}
                            <td>
                                <div class="prestasi-actions" style="justify-content: center;">

                                    {{-- DETAIL --}}
                                    <a href="{{ route('adminprofile.prestasi.show', $item->id) }}"
                                       class="prestasi-action prestasi-action-detail"
                                       title="Detail">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>

                                    {{-- EDIT --}}
                                    <a href="{{ route('adminprofile.prestasi.edit', $item->id) }}"
                                       class="prestasi-action prestasi-action-edit"
                                       title="Edit">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>

                                    {{-- HAPUS --}}
                                    <form action="{{ route('adminprofile.prestasi.destroy', $item->id) }}"
                                          method="POST"
                                          class="prestasi-delete-form">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="prestasi-action prestasi-action-delete"
                                                title="Hapus">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>

                    @empty
                        {{-- DATA KOSONG --}}
                        <tr>
                            <td colspan="5" class="prestasi-empty">
                                <div class="prestasi-empty-icon">
                                    <i class="fa-solid fa-trophy"></i>
                                </div>

                                <p>Belum ada data prestasi.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

        </div>
    </div>

</div>

@endsection

@push('scripts')
    <script src="{{ asset('js/prestasi.js') }}"></script>
@endpush
