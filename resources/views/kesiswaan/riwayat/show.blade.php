@extends('layouts.kesiswaan')

@section('title', 'Detail Arsip ' . $card['judul'])
@section('page_title', $card['judul'])
@section('page_subtitle', $card['sub_periode'] . ' • ' . $card['purge_info'])

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_riwayat.css') }}">
@endpush

@section('content')
<div class="rw-main-card">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:18px; flex-wrap:wrap;">
        <div>
            <span class="rw-status-pill {{ $card['status_key'] }}">{{ $card['badge_text'] }}</span>
            <p style="margin:8px 0 0; font-size:13px; color:#64748B;">
                Total Arsip: <strong>{{ $card['total_siswa'] }} Siswa</strong> ({{ $card['jml_l'] }} L • {{ $card['jml_p'] }} P)
            </p>
        </div>

        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('kesiswaan.riwayat.excel', $card['tahun']) }}" class="rw-btn-outline">Export Excel (CSV)</a>
            <a href="{{ route('kesiswaan.riwayat.index') }}" class="rw-btn-solid">Kembali ke Arsip</a>
        </div>
    </div>

    @if($card['status_key'] === 'terhapus')
        <div style="background:#F8FAFC; border:1px solid #E2E8F0; border-radius:12px; padding:16px; margin-bottom:16px;">
            <strong style="display:block; color:#0F172A; margin-bottom:6px;">Log Penghapusan Sistem — Angkatan {{ $card['tahun'] }}</strong>
            <p style="margin:0; font-size:13px; color:#475569;">
                Biodata arsip untuk Angkatan Lulus {{ $card['tahun'] }} telah dibersihkan sesuai kebijakan retensi penyimpanan.
            </p>
        </div>
    @elseif($card['siswa_list']->isNotEmpty())
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                <thead>
                    <tr style="background:#F8FAFC; border-bottom:1px solid #E2E8F0; text-align:left; color:#64748B; font-size:11.5px;">
                        <th style="padding:10px 12px;">NO</th>
                        <th style="padding:10px 12px;">NAMA PESERTA DIDIK</th>
                        <th style="padding:10px 12px;">NIS / NISN</th>
                        <th style="padding:10px 12px;">STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($card['siswa_list'] as $idx => $s)
                        <tr style="border-bottom:1px solid #F1F5F9;">
                            <td style="padding:10px 12px;">{{ $idx + 1 }}</td>
                            <td style="padding:10px 12px; font-weight:700; color:#0F172A;">{{ $s->nama_lengkap }}</td>
                            <td style="padding:10px 12px;">{{ $s->nis ?? '-' }} / {{ $s->nisn ?? '-' }}</td>
                            <td style="padding:10px 12px;">{{ $s->status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p style="color:#64748B; font-size:13px; margin:0;">
            Rekapitulasi Angkatan Lulus {{ $card['tahun'] }} tercatat sebanyak {{ $card['total_siswa'] }} siswa ({{ $card['jml_l'] }} L • {{ $card['jml_p'] }} P). Gunakan tombol <strong>Export Excel (CSV)</strong> untuk mengunduh rekap.
        </p>
    @endif
</div>
@endsection