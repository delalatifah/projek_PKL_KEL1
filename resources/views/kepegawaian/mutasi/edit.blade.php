@extends('layouts.kepegawaian-claver')

@section('title', 'Edit Mutasi / Penugasan PTK')
@section('page_title', 'Edit Mutasi / Penugasan PTK')
@section('page_subtitle', 'Perbarui data mutasi, penugasan tambahan, atau nomor SK PTK')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kepegawaian/mutasi_index.css') }}">
    <style>
        .km-form-card .km-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .km-form-card .btn-km-back,
        .km-form-card .btn-km-cancel {
            flex: 0 0 auto;
            width: auto;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 10px;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #374151;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
        }
        .km-form-card .btn-km-back:hover,
        .km-form-card .btn-km-cancel:hover {
            background: #f9fafb;
            border-color: #9ca3af;
        }
        .km-form-card .km-modal-foot {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
        }
    </style>
@endpush

@section('content')
<div class="kpg-mutasi-page">

    @if($errors->any())
        <div class="km-alert-danger anim-fade-up" style="margin-bottom: 14px; padding: 12px 16px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b;">
            <ul style="margin: 0; padding-left: 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $listPtk = $daftarPtk ?? ($daftarGuru ?? collect());
        $jenisVal = strtoupper(old('jenis', $mutasi->jenis ?? ($mutasi->jenis_aksi ?? 'MUTASI MASUK')));
        $asalVal = old('asal_unit', $mutasi->asal_unit ?? ($mutasi->instansi_asal ?? ''));
        $tujuanVal = old('tujuan_unit', $mutasi->tujuan_unit ?? ($mutasi->penempatan_baru ?? ''));
    @endphp

    <div class="km-modal-card km-form-card" style="max-width: 760px; margin: 0 auto;">
        <div class="km-modal-head">
            <h4>Edit Catatan Mutasi / Penugasan PTK</h4>
            <a href="{{ route('kepegawaian.mutasi.index') }}" class="btn-km-back">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali</span>
            </a>
        </div>

        <form method="POST" action="{{ route('kepegawaian.mutasi.update', $mutasi->id) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="km-form-group">
                <label>Nama PTK</label>
                <input type="text" name="nama_ptk" value="{{ old('nama_ptk', $mutasi->nama_ptk ?? '') }}"
                       list="listPtkDatalist" placeholder="Ketik atau pilih nama PTK..." required>
                <datalist id="listPtkDatalist">
                    @foreach($listPtk as $p)
                        <option value="{{ $p->nama_lengkap }}">
                    @endforeach
                </datalist>
            </div>

            <div class="km-form-row-2">
                <div class="km-form-group">
                    <label>Jenis SK / Mutasi</label>
                    <select name="jenis" required>
                        <option value="MUTASI MASUK" {{ $jenisVal === 'MUTASI MASUK' ? 'selected' : '' }}>Mutasi Masuk</option>
                        <option value="PENUGASAN TAMBAHAN" {{ in_array($jenisVal, ['PENUGASAN TAMBAHAN', 'PENUGASAN', 'ROTASI']) ? 'selected' : '' }}>Penugasan Tambahan (JTM)</option>
                        <option value="PROMOSI JABATAN" {{ in_array($jenisVal, ['PROMOSI JABATAN', 'PROMOSI']) ? 'selected' : '' }}>Promosi Jabatan</option>
                        <option value="MUTASI KELUAR" {{ $jenisVal === 'MUTASI KELUAR' ? 'selected' : '' }}>Mutasi Keluar</option>
                    </select>
                </div>

                <div class="km-form-group">
                    <label>Tanggal Berlaku (TMT)</label>
                    <input type="date" name="tmt" value="{{ old('tmt', $mutasi->tmt ?? '') }}" required>
                </div>
            </div>

            <div class="km-form-row-2">
                <div class="km-form-group">
                    <label>Instansi / Jabatan Asal</label>
                    <input type="text" name="asal_unit" value="{{ $asalVal }}"
                           placeholder="Misal: SMAN 1 Ciamis" required>
                </div>

                <div class="km-form-group">
                    <label>Penempatan / Jabatan Baru</label>
                    <input type="text" name="tujuan_unit" value="{{ $tujuanVal }}"
                           placeholder="Misal: Guru Mapel Matematika" required>
                </div>
            </div>

            <div class="km-form-row-2">
                <div class="km-form-group">
                    <label>Nomor SK</label>
                    <input type="text" name="no_sk" value="{{ old('no_sk', $mutasi->no_sk ?? '') }}"
                           placeholder="Contoh: 824.3/402-Disdik/2026">
                </div>

                <div class="km-form-group">
                    <label>Keterangan / Beban Jam</label>
                    <input type="text" name="keterangan" value="{{ old('keterangan', $mutasi->keterangan ?? '') }}"
                           placeholder="Contoh: Total Menjadi 24 JTM">
                </div>
            </div>

            <div class="km-modal-foot">
                <a href="{{ route('kepegawaian.mutasi.index') }}" class="btn-km-cancel">Batal</a>
                <button type="submit" class="btn-km-add">Simpan Perubahan</button>
            </div>
        </form>
    </div>

</div>
@endsection