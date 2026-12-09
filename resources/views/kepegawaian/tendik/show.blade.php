@extends('layouts.kepegawaian-claver')

@section('title', 'Detail Data Tendik')
@section('page_title', 'Detail Profil & Berkas Tendik')
@section('page_subtitle', 'Rincian identitas kepegawaian, unit kerja, dan arsip SK')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/guru_form.css') }}">
@endpush

@section('content')
@php
    $hasVal = function ($val) {
        if ($val === null) return false;
        $str = trim((string) $val);
        return $str !== '' && $str !== '-' && strtolower($str) !== 'null';
    };

    $jenisKelaminLabel = $tendik->jenis_kelamin?->nama_jenis_kelamin
        ?? $tendik->jenis_kelamin?->jenis_kelamin
        ?? null;

    $nipNuptkLabel = $hasVal($tendik->nip ?? null)
        ? trim((string) $tendik->nip)
        : ($hasVal($tendik->nuptk ?? null) ? trim((string) $tendik->nuptk) : null);

    $statusVal = $hasVal($tendik->status_kepegawaian ?? null) ? trim((string) $tendik->status_kepegawaian) : null;
    $golVal    = $hasVal($tendik->pangkat_golongan ?? null) ? trim((string) $tendik->pangkat_golongan) : null;
    $statusGolLabel = ($statusVal && $golVal)
        ? "{$statusVal} • {$golVal}"
        : ($statusVal ?? $golVal);

    $tmtLabel = null;
    if ($hasVal($tendik->tmt_pengangkatan ?? null)) {
        try {
            $tmtLabel = \Carbon\Carbon::parse($tendik->tmt_pengangkatan)->translatedFormat('d F Y');
        } catch (\Throwable $e) {
            $tmtLabel = trim((string) $tendik->tmt_pengangkatan);
        }
    }

    $skLabel = $hasVal($tendik->sk_pengangkatan ?? null) ? trim((string) $tendik->sk_pengangkatan) : null;
    $unitTugasLabel = $hasVal($tendik->tugas_tambahan ?? null) ? trim((string) $tendik->tugas_tambahan) : null;
    $jabatanTendikLabel = $hasVal($tendik->jenis_ptk ?? null) ? trim((string) $tendik->jenis_ptk) : null;
    $namaLengkapLabel = $hasVal($tendik->nama_lengkap ?? null) ? trim((string) $tendik->nama_lengkap) : null;
@endphp

<div class="kg-form-card kg-detail-card">
    <div class="kg-form-header">
        <h3>{{ $namaLengkapLabel ?? '-' }}</h3>
        <div style="display:flex; gap:8px;">
            
            <a href="{{ route('kepegawaian.tendik.index') }}" class="kg-btn-back">← Kembali</a>
        </div>
    </div>

    <div class="kg-detail-layout">
        <div>
            <table class="kg-detail-table">
                @if($namaLengkapLabel)
                    <tr>
                        <th>Nama Lengkap</th>
                        <td>{{ $namaLengkapLabel }}</td>
                    </tr>
                @endif
                @if($hasVal($jenisKelaminLabel))
                    <tr>
                        <th>Jenis Kelamin</th>
                        <td>{{ $jenisKelaminLabel }}</td>
                    </tr>
                @endif
                @if($jabatanTendikLabel)
                    <tr>
                        <th>Jabatan Tendik</th>
                        <td>{{ $jabatanTendikLabel }}</td>
                    </tr>
                @endif
                @if($nipNuptkLabel)
                    <tr>
                        <th>NIP / NUPTK</th>
                        <td>{{ $nipNuptkLabel }}</td>
                    </tr>
                @endif
                @if($statusGolLabel)
                    <tr>
                        <th>Status &amp; Golongan</th>
                        <td>{{ $statusGolLabel }}</td>
                    </tr>
                @endif
                @if($unitTugasLabel)
                    <tr>
                        <th>Unit Kerja / Tugas</th>
                        <td>{{ $unitTugasLabel }}</td>
                    </tr>
                @endif
                @if($tmtLabel)
                    <tr>
                        <th>TMT Pengangkatan</th>
                        <td>{{ $tmtLabel }}</td>
                    </tr>
                @endif
                @if($skLabel)
                    <tr>
                        <th>Nomor SK Pengangkatan</th>
                        <td>{{ $skLabel }}</td>
                    </tr>
                @endif
            </table>
        </div>

        @if($hasVal($tendik->foto ?? null))
            @php
                $fileUrl = asset('storage/' . $tendik->foto);
                $ext = strtolower(pathinfo($tendik->foto, PATHINFO_EXTENSION));
            @endphp
            <div class="kg-detail-media">
                @if(in_array($ext, ['jpg', 'jpeg', 'png', 'webp']))
                    <a href="{{ $fileUrl }}" target="_blank" title="Klik untuk memperbesar">
                        <img src="{{ $fileUrl }}" alt="Pas Foto {{ $namaLengkapLabel ?? 'Tendik' }}" class="kg-sk-preview-img">
                    </a>
                @elseif($ext === 'pdf')
                    <iframe src="{{ $fileUrl }}" class="kg-sk-preview-pdf" title="Dokumen SK"></iframe>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection