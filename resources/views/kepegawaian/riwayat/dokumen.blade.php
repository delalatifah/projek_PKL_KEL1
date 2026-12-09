@extends('layouts.kepegawaian-claver')

@section('title', 'Arsip Dokumen Riwayat')
@section('page_title', 'Arsip Dokumen Riwayat')
@section('page_subtitle', 'Rincian dokumen kepegawaian / sertifikasi PTK')

@section('content')
<div style="max-width: 720px; margin: 0 auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; padding: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px;">
        <h4 style="margin: 0;">{{ $item->judul }}</h4>
        <a href="{{ route('kepegawaian.riwayat.index') }}"
           style="flex: 0 0 auto; padding: 8px 14px; border-radius: 10px; border: 1px solid #d1d5db; color: #374151; text-decoration: none; font-size: 13px; font-weight: 600;">
            Kembali
        </a>
    </div>

    <p style="margin: 6px 0; font-size: 13.5px;"><strong>Nama PTK:</strong> {{ $item->nama_ptk }} ({{ $item->identitas ?? '-' }})</p>
    <p style="margin: 6px 0; font-size: 13.5px;"><strong>Kategori:</strong> {{ $item->badge_label }}</p>
    <p style="margin: 6px 0; font-size: 13.5px;"><strong>Periode / TMT:</strong> {{ $item->periode_label ?? '-' }}</p>
    <p style="margin: 6px 0; font-size: 13.5px;"><strong>Keterangan / No. SK:</strong> {{ $item->subjudul ?? '-' }}</p>
    <p style="margin: 14px 0 0; font-size: 13px; color: #6b7280;">
        Berkas fisik belum diunggah pada catatan ini. Anda dapat mengunggah berkas SK melalui menu <strong>+ Tambah Riwayat SK</strong>.
    </p>
</div>
@endsection