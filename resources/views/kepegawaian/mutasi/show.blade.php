@extends('layouts.kepegawaian-claver')

@section('title', 'Pratinjau Surat SK Mutasi / Penugasan')
@section('page_title', 'Pratinjau Dokumen SK')
@section('page_subtitle', 'Tinjau tampilan surat keputusan sebelum dicetak atau disimpan sebagai PDF')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/mutasi_index.css') }}">
    <style>
        .sk-toolbar {
            max-width: 820px;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .sk-toolbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn-sk-action {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 15px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-sk-action:hover {
            background: #f8fafc;
            border-color: #94a3b8;
        }
        .btn-sk-print {
            background: #0f766e;
            border-color: #0f766e;
            color: #ffffff;
        }
        .btn-sk-print:hover {
            background: #115e59;
            border-color: #115e59;
        }

        .sk-paper {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 36px 44px;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.05);
            font-family: "Times New Roman", Times, Georgia, serif;
            line-height: 1.65;
        }
        .sk-kop {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            border-bottom: 3px double #0f172a;
            padding-bottom: 14px;
            margin-bottom: 22px;
        }
        .sk-kop-text {
            text-align: center;
            flex: 1;
        }
        .sk-kop-instansi {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            margin: 0;
        }
        .sk-kop-sekolah {
            font-size: 19px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 2px 0;
        }
        .sk-kop-alamat {
            font-size: 12px;
            color: #334155;
            margin: 0;
        }
        .sk-judul-surat {
            text-align: center;
            margin-bottom: 22px;
        }
        .sk-judul-surat h2 {
            margin: 0 0 4px;
            font-size: 16px;
            font-weight: 700;
            text-transform: uppercase;
            text-decoration: underline;
        }
        .sk-judul-surat .sk-nomor {
            font-size: 13.5px;
            font-weight: 600;
        }

        .sk-table-data {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0 18px;
            font-size: 14px;
        }
        .sk-table-data td {
            padding: 5px 6px;
            vertical-align: top;
        }
        .sk-table-data td.sk-label {
            width: 210px;
        }
        .sk-table-data td.sk-sep {
            width: 16px;
            text-align: center;
        }

        .sk-ttd-wrap {
            margin-top: 34px;
            display: flex;
            justify-content: flex-end;
        }
        .sk-ttd-box {
            width: 265px;
            text-align: center;
            font-size: 13.5px;
        }
        .sk-ttd-space {
            height: 68px;
        }
        .sk-ttd-nama {
            font-weight: 700;
            text-decoration: underline;
            margin: 0;
        }

        @media print {
            .no-print,
            header,
            nav,
            aside,
            .sidebar,
            .topbar,
            .navbar {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .kpg-mutasi-page {
                padding: 0 !important;
                margin: 0 !important;
            }
            .sk-paper {
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 12px 18px !important;
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }
            @page {
                size: A4 portrait;
                margin: 15mm;
            }
        }
    </style>
@endpush

@section('content')
@php
    $jenisSurat = strtoupper((string) ($mutasi->jenis ?? ($mutasi->jenis_aksi ?? 'MUTASI / PENUGASAN PTK')));
    $nomorSurat = $mutasi->no_sk ?? ('DRAFT-SK/' . str_pad((string) ($mutasi->id ?? 0), 3, '0', STR_PAD_LEFT));
    $asalUnit   = $mutasi->asal_unit ?? ($mutasi->instansi_asal ?? '-');
    $tujuanUnit = $mutasi->tujuan_unit ?? ($mutasi->penempatan_baru ?? '-');
    $tmtText    = !empty($mutasi->tmt)
        ? \Carbon\Carbon::parse($mutasi->tmt)->translatedFormat('d F Y')
        : '-';
    $tglSurat   = !empty($mutasi->updated_at)
        ? \Carbon\Carbon::parse($mutasi->updated_at)->translatedFormat('d F Y')
        : now()->translatedFormat('d F Y');
    $statusSurat = strtoupper((string) ($mutasi->status ?? 'draft'));

    $namaKepsek = $namaKepalaSekolah
        ?? ($kepalaSekolah->nama_lengkap ?? ($kepalaSekolah->nama ?? 'Kepala Sekolah'));
    $nipKepsek = $nipKepalaSekolah
        ?? ($kepalaSekolah->nip ?? ($kepalaSekolah->nuptk ?? null));
@endphp

<div class="kpg-mutasi-page">
    <div class="sk-toolbar no-print">
        <a href="{{ route('kepegawaian.mutasi.index') }}" class="btn-sk-action">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Mutasi</span>
        </a>

        <div class="sk-toolbar-actions">
            <button type="button" onclick="window.print()" class="btn-sk-action btn-sk-print">
                <i class="fa-solid fa-file-pdf"></i>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>

    <article class="sk-paper">
        <header class="sk-kop">
            <div class="sk-kop-text">
                <p class="sk-kop-instansi">Sistem Informasi Kepegawaian Claver</p>
                <h3 class="sk-kop-sekolah">Surat Keputusan Kepegawaian</h3>
                <p class="sk-kop-alamat">Dokumen Resmi Administrasi PTK • Status: <strong>{{ $statusSurat }}</strong></p>
            </div>
        </header>

        <div class="sk-judul-surat">
            <h2>Surat Keputusan {{ $jenisSurat }}</h2>
            <div class="sk-nomor">Nomor: {{ $nomorSurat }}</div>
        </div>

        <p>
            Yang bertanda tangan di bawah ini menerangkan dan menetapkan keputusan kepegawaian terkait
            <strong>{{ $jenisSurat }}</strong> bagi Pegawai / Pendidik dan Tenaga Kependidikan berikut:
        </p>

        <table class="sk-table-data">
            <tr>
                <td class="sk-label">Nama Lengkap PTK</td>
                <td class="sk-sep">:</td>
                <td><strong>{{ $mutasi->nama_ptk ?? '-' }}</strong></td>
            </tr>
            <tr>
                <td class="sk-label">Identitas (NIP/NUPTK/Status)</td>
                <td class="sk-sep">:</td>
                <td>{{ $mutasi->identitas ?? '-' }}</td>
            </tr>
            <tr>
                <td class="sk-label">Jenis Keputusan</td>
                <td class="sk-sep">:</td>
                <td>{{ $jenisSurat }}</td>
            </tr>
            <tr>
                <td class="sk-label">Asal / Jabatan Sebelumnya</td>
                <td class="sk-sep">:</td>
                <td>{{ $asalUnit }}</td>
            </tr>
            <tr>
                <td class="sk-label">Tujuan / Penempatan Baru</td>
                <td class="sk-sep">:</td>
                <td><strong>{{ $tujuanUnit }}</strong></td>
            </tr>
            <tr>
                <td class="sk-label">Terhitung Mulai Tanggal (TMT)</td>
                <td class="sk-sep">:</td>
                <td><strong>{{ $tmtText }}</strong></td>
            </tr>
            <tr>
                <td class="sk-label">Keterangan / Catatan</td>
                <td class="sk-sep">:</td>
                <td>{{ $mutasi->keterangan ?? '-' }}</td>
            </tr>
        </table>

        <p>
            Keputusan ini berlaku sejak tanggal ditetapkan sebagaimana tercantum pada TMT di atas, dengan ketentuan
            apabila di kemudian hari terdapat kekeliruan akan dilakukan perbaikan sebagaimana mestinya.
        </p>

        <div class="sk-ttd-wrap">
            <div class="sk-ttd-box">
                <p style="margin: 0;">Ditetapkan pada: {{ $tglSurat }}</p>
                <p style="margin: 2px 0 0;">Mengetahui / Mengesahkan,</p>
                <p style="margin: 2px 0 0; font-weight: 600;">Kepala Sekolah</p>
                <div class="sk-ttd-space"></div>
                <p class="sk-ttd-nama">{{ $namaKepsek }}</p>
                @if(!empty($nipKepsek))
                    <p style="margin: 2px 0 0; font-size: 12.5px; color: #1e293b;">NIP/NUPTK: {{ $nipKepsek }}</p>
                @endif
                <p style="margin: 2px 0 0; font-size: 12px; color: #475569;">No. SK: {{ $nomorSurat }}</p>
            </div>
        </div>
    </article>
</div>
@endsection