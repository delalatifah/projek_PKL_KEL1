@extends('layouts.kesiswaan')

@section('title', 'Arsip TA ' . $ta->tahun)
@section('page_title', 'Arsip Semester: TA ' . $ta->tahun . ' (' . $ta->semester . ')')
@section('page_subtitle', 'Rekapitulasi riwayat rombel dan peserta didik pada periode terkunci')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_tahun_ajaran.css') }}">
@endpush

@section('content')
<div class="ta-subpage-wrap">
    <div class="ta-subpage-nav">
        <a href="{{ route('kesiswaan.tahun_ajaran.index') }}" class="ta-back-link">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Daftar Tahun Ajaran</span>
        </a>
    </div>

    <section class="ta-main-card">
        <div class="ta-card-header">
            <div>
                <h2>Arsip Riwayat Peserta Didik — TA {{ $ta->tahun }} ({{ $ta->semester }})</h2>
                <p>Data bersifat terkunci (read-only) sebagai arsip rapor dan mutasi semester</p>
            </div>
            <span class="ta-badge arsip">Terkunci / Arsip</span>
        </div>

        <div class="ta-table-wrap">
            <table class="ta-table">
                <thead>
                    <tr>
                        <th>NO</th>
                        <th>NAMA PESERTA DIDIK</th>
                        <th>NIS / NISN</th>
                        <th>ROMBEL</th>
                        <th>STATUS</th>
                        <th>DETAIL</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($riwayat as $idx => $rw)
                        <tr>
                            <td style="font-weight:700; color:#64748B;">{{ $riwayat->firstItem() + $idx }}</td>
                            <td style="font-weight:700; color:#0F172A;">{{ $rw->siswa->nama_lengkap ?? '-' }}</td>
                            <td>{{ $rw->siswa->nis ?? '-' }} / {{ $rw->siswa->nisn ?? '-' }}</td>
                            <td>{{ $rw->kelas->nama_kelas ?? '-' }}</td>
                            <td><span class="ta-badge arsip">{{ $rw->status ?? 'Selesai' }}</span></td>
                            <td>
                                @if($rw->siswa)
                                    <a href="{{ route('kesiswaan.siswa.show', $rw->siswa->id) }}" class="ta-link-teal">Lihat F-PD</a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center; padding:32px; color:#94A3B8;">
                                Tidak ada catatan riwayat kelas tersimpan pada periode TA {{ $ta->tahun }} ({{ $ta->semester }}).
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection