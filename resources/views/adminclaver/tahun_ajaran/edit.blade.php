@extends('layouts.admin-claver')

@section('title', 'Kelola Periode Tahun Ajaran')
@section('page_title', 'Kelola Periode Tahun Ajaran')
@section('page_subtitle', 'Ubah identitas periode, rentang tanggal pembelajaran, dan rekap jumlah siswa/rombel')

@section('content')
<div style="max-width: 780px; margin: 0 auto;">

    <div style="margin-bottom: 16px; display:flex; align-items:center; justify-content:space-between;">
        <a href="{{ route('adminclaver.tahun_ajaran.index') }}"
           style="display:inline-flex; align-items:center; gap:8px; color:#475569; font-weight:600; font-size:13.5px; text-decoration:none;">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Daftar Tahun Ajaran</span>
        </a>

        @if($ta->is_aktif)
            <span style="background:#CCFBF1; color:#0F766E; padding:5px 12px; border-radius:999px; font-size:12px; font-weight:700;">
                ● PERIODE SEDANG AKTIF
            </span>
        @else
            <span style="background:#F1F5F9; color:#475569; padding:5px 12px; border-radius:999px; font-size:12px; font-weight:700;">
                ARSIP / NON-AKTIF
            </span>
        @endif
    </div>

    @if($errors->any())
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px;">
            <strong>Gagal memperbarui periode:</strong>
            <ul style="margin:6px 0 0 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div style="background:#ffffff; border:1px solid #E2E8F0; border-radius:18px; padding:26px; box-shadow:0 4px 20px rgba(15,23,42,0.04);">
        <div style="margin-bottom:20px; padding-bottom:16px; border-bottom:1px solid #F1F5F9;">
            <h2 style="margin:0 0 4px; font-size:18px; font-weight:700; color:#0F172A;">
                Kelola Periode {{ $ta->tahun }} — Semester {{ $ta->semester }}
            </h2>
            <p style="margin:0; font-size:13px; color:#64748B;">Perbarui jadwal mulai dan berakhirnya pembelajaran serta arsip jumlah siswa/rombel pada periode ini.</p>
        </div>

        <form method="POST" action="{{ route('adminclaver.tahun_ajaran.update', $ta->id) }}">
            @csrf
            @method('PUT')

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Tahun Pelajaran <span style="color:#DC2626;">*</span>
                    </label>
                    <input type="text"
                           name="tahun"
                           value="{{ old('tahun', $ta->tahun) }}"
                           required
                           style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px;">
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Semester <span style="color:#DC2626;">*</span>
                    </label>
                    <select name="semester" required style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px; background:#fff;">
                        <option value="Ganjil" {{ old('semester', $ta->semester) === 'Ganjil' ? 'selected' : '' }}>Semester Ganjil</option>
                        <option value="Genap" {{ old('semester', $ta->semester) === 'Genap' ? 'selected' : '' }}>Semester Genap</option>
                    </select>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Tanggal Mulai Pembelajaran <span style="color:#DC2626;">*</span>
                    </label>
                    <input type="date"
                           name="tanggal_mulai"
                           value="{{ old('tanggal_mulai', $ta->tanggal_mulai ? \Carbon\Carbon::parse($ta->tanggal_mulai)->format('Y-m-d') : '') }}"
                           required
                           style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px;">
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Tanggal Selesai / Pembagian Rapor <span style="color:#DC2626;">*</span>
                    </label>
                    <input type="date"
                           name="tanggal_selesai"
                           value="{{ old('tanggal_selesai', $ta->tanggal_selesai ? \Carbon\Carbon::parse($ta->tanggal_selesai)->format('Y-m-d') : '') }}"
                           required
                           style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px;">
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Jumlah Siswa Tercatat
                    </label>
                    <input type="number"
                           name="jumlah_siswa"
                           value="{{ old('jumlah_siswa', $ta->jumlah_siswa ?: $totalSiswaAktif) }}"
                           style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px;">
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Jumlah Rombel / Kelas
                    </label>
                    <input type="number"
                           name="jumlah_rombel"
                           value="{{ old('jumlah_rombel', $ta->jumlah_rombel ?: $totalRombelAktif) }}"
                           style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px;">
                </div>
            </div>

            <div style="background:#F8FAFC; border:1px solid #E2E8F0; border-radius:12px; padding:14px 16px; margin-bottom:22px; display:flex; align-items:center; justify-content:space-between; gap:12px;">
                <div>
                    <strong style="display:block; font-size:13.5px; color:#0F172A;">Jadikan Periode Semester Aktif</strong>
                    <span style="font-size:12.5px; color:#64748B;">Menampilkan periode ini sebagai semester berjalan di seluruh modul sistem.</span>
                </div>
                <input type="checkbox" name="is_aktif" value="1" {{ old('is_aktif', $ta->is_aktif) ? 'checked' : '' }} style="width:18px; height:18px; accent-color:#0F766E; cursor:pointer;">
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding-top:14px; border-top:1px solid #F1F5F9;">
                <div>
                    @if(!$ta->is_aktif)
                        <button type="button"
                                onclick="if(confirm('Yakin ingin menghapus arsip Tahun Ajaran ini?')) document.getElementById('deleteTaForm').submit();"
                                style="padding:10px 16px; border:1px solid #FECACA; background:#FEF2F2; color:#DC2626; font-weight:600; font-size:13px; border-radius:10px; cursor:pointer;">
                            <i class="fa-regular fa-trash-can"></i> Hapus Arsip
                        </button>
                    @endif
                </div>

                <div style="display:flex; gap:10px;">
                    <a href="{{ route('adminclaver.tahun_ajaran.index') }}"
                       style="padding:10px 18px; border:1px solid #CBD5E1; background:#fff; color:#475569; font-weight:600; font-size:13.5px; border-radius:10px; text-decoration:none;">
                        Batal
                    </a>
                    <button type="submit"
                            style="padding:10px 22px; border:none; background:#0F766E; color:#fff; font-weight:600; font-size:13.5px; border-radius:10px; cursor:pointer;">
                        Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>

        @if(!$ta->is_aktif)
            <form id="deleteTaForm" method="POST" action="{{ route('adminclaver.tahun_ajaran.destroy', $ta->id) }}" hidden>
                @csrf
                @method('DELETE')
            </form>
        @endif
    </div>

</div>
@endsection