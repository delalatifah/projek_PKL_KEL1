@extends('layouts.kepegawaian-claver')

@section('title', 'Daftar Riwayat Hidup (DRH)')
@section('page_title', 'Daftar Riwayat Hidup (DRH)')
@section('page_subtitle', 'Rekapitulasi riwayat kepegawaian dan arsip SK PTK')

@section('content')
<div style="max-width: 820px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px; flex-wrap: wrap;">
        <h4 style="margin: 0; font-size: 16px;">Daftar Riwayat Hidup (DRH)</h4>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('kepegawaian.riwayat.index', ['ptk' => $key]) }}"
               style="padding: 8px 14px; border-radius: 10px; border: 1px solid #cbd5e1; color: #334155; text-decoration: none; font-size: 12.5px; font-weight: 600;">
                Kembali
            </a>
            <button type="button" onclick="window.print()"
                    style="padding: 8px 14px; border-radius: 10px; border: none; background: #0f766e; color: #ffffff; font-size: 12.5px; font-weight: 600; cursor: pointer;">
                Cetak DRH
            </button>
        </div>
    </div>

    @if($profil)
        <div style="margin-bottom: 18px; padding: 14px; border-radius: 12px; background: #f8fafc; font-size: 13px;">
            <div><strong>Nama:</strong> {{ $profil['nama'] }}</div>
            <div><strong>NIP / NUPTK:</strong> {{ $profil['nip'] }}</div>
            <div><strong>Jabatan / Status:</strong> {{ $profil['jabatan'] }} &bull; {{ $profil['status_peg'] }}</div>
        </div>
    @endif

    <table style="width: 100%; border-collapse: collapse; font-size: 12.5px;">
        <thead>
            <tr style="border-bottom: 1px solid #e2e8f0; text-align: left;">
                <th style="padding: 8px;">Jenis</th>
                <th style="padding: 8px;">Uraian Riwayat / SK</th>
                <th style="padding: 8px;">Periode / TMT</th>
            </tr>
        </thead>
        <tbody>
            @forelse($riwayat as $row)
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="padding: 8px; font-weight: 600;">{{ $row->badge_label }}</td>
                    <td style="padding: 8px;">
                        <div style="font-weight: 600;">{{ $row->judul }}</div>
                        @if(!empty($row->subjudul))
                            <div style="color: #64748b; font-size: 11.5px;">{{ $row->subjudul }}</div>
                        @endif
                    </td>
                    <td style="padding: 8px; color: #64748b;">{{ $row->periode_label ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="padding: 16px; text-align: center; color: #64748b;">Belum ada riwayat tercatat.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection