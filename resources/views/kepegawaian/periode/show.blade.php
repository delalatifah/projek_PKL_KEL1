@extends('layouts.kepegawaian-claver')

@section('title', 'Detail Periode Tugas')
@section('page_title', 'Detail Periode Tugas')
@section('page_subtitle', 'Daftar PTK / Guru yang terdaftar dan diurutkan pada periode tugas terpilih')

@section('content')
<div style="max-width: 1020px; margin: 0 auto;">
    @if(session('success'))
        <div style="margin-bottom: 14px; padding: 12px 16px; border-radius: 10px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: 13px;">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div style="margin-bottom: 14px; padding: 12px 16px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 13px;">
            {{ session('error') }}
        </div>
    @endif

    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px;">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 14px; flex-wrap: wrap;">
            <div>
                <h4 style="margin: 0 0 4px; font-size: 17px; color: #0f172a;">
                    {{ $periodeObj->label ?? ('Periode #' . ($periodeObj->id ?? '')) }}
                </h4>
                <div style="font-size: 12.5px; color: #64748b;">
                    ID Periode: <strong>{{ $periodeObj->id ?? '-' }}</strong>
                    &bull; Total Guru Terdaftar: <strong>{{ count($daftarGuru ?? collect()) }}</strong>
                    @if(!empty($periodeObj->status))
                        &bull; Status: <strong>{{ $periodeObj->status }}</strong>
                    @endif
                </div>
            </div>

            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                <a href="{{ route('kepegawaian.periode.index') }}"
                   style="padding: 8px 14px; border-radius: 10px; border: 1px solid #cbd5e1; background: #ffffff; color: #334155; text-decoration: none; font-size: 12.5px; font-weight: 600;">
                    Kembali ke Periode Tugas
                </a>

                <button type="button"
                        onclick="const box = document.getElementById('formTambahGuruBox'); box.style.display = (box.style.display === 'none' || box.style.display === '') ? 'flex' : 'none';"
                        style="padding: 8px 14px; border-radius: 10px; border: none; background: #0f766e; color: #ffffff; font-size: 12.5px; font-weight: 600; cursor: pointer;">
                    + Tambah Guru ke Periode
                </button>
            </div>
        </div>

        <form id="formTambahGuruBox"
              method="POST"
              action="{{ route('kepegawaian.periode.tambah_guru', $periodeObj->id ?? request()->route('id')) }}"
              style="display: none; gap: 8px; align-items: center; flex-wrap: wrap; margin-bottom: 18px; padding: 12px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;">
            @csrf
            <select name="guru_id" required
                    style="padding: 8px 12px; border-radius: 10px; border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a; font-size: 12.5px; min-width: 260px;">
                <option value="">-- Pilih Guru --</option>
                @forelse($guruTersedia ?? collect() as $gOption)
                    <option value="{{ $gOption->id }}">
                        {{ $gOption->nama_lengkap ?? ('Guru #' . $gOption->id) }}
                        @if(!empty($gOption->nip))
                            ({{ $gOption->nip }})
                        @elseif(!empty($gOption->nuptk))
                            ({{ $gOption->nuptk }})
                        @endif
                    </option>
                @empty
                    <option value="" disabled>Semua guru sudah terdaftar di periode ini</option>
                @endforelse
            </select>

            <button type="submit"
                    style="padding: 8px 14px; border-radius: 10px; border: none; background: #0f766e; color: #ffffff; font-size: 12.5px; font-weight: 600; cursor: pointer;">
                Simpan
            </button>
        </form>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                        <th style="padding: 10px 12px; width: 56px;">No</th>
                        <th style="padding: 10px 12px;">Nama Lengkap Guru</th>
                        <th style="padding: 10px 12px;">NIP / NUPTK</th>
                        <th style="padding: 10px 12px;">Status Kepegawaian</th>
                        <th style="padding: 10px 12px;">Mapel / Jabatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($daftarGuru ?? collect() as $idx => $g)
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 10px 12px;">{{ $idx + 1 }}</td>
                            <td style="padding: 10px 12px; font-weight: 600; color: #0f172a;">
                                {{ $g->nama_lengkap ?? '-' }}
                            </td>
                            <td style="padding: 10px 12px; color: #334155;">
                                {{ $g->nip ?? ($g->nuptk ?? '-') }}
                            </td>
                            <td style="padding: 10px 12px; color: #334155;">
                                {{ $g->status_kepegawaian ?? '-' }}{{ !empty($gOption->pangkat_golongan) ? ' • ' . $g->pangkat_golongan : '' }}
                            </td>
                            <td style="padding: 10px 12px; color: #334155;">
                                {{ !empty($g->mapel) ? 'Guru ' . $g->mapel : ($g->jabatan ?? 'Guru') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding: 20px; text-align: center; color: #64748b;">
                                Belum ada guru yang terdaftar pada periode tugas ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection