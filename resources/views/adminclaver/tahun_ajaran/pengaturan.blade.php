@extends('layouts.admin-claver')

@section('title', 'Pengaturan Semester Aktif')
@section('page_title', 'Pengaturan Semester Aktif')
@section('page_subtitle', 'Konfigurasi kalender pekan efektif, kurikulum berjalan, dan kontrol akses nilai rapor')

@section('content')
<div style="max-width: 820px; margin: 0 auto;">

    <div style="margin-bottom: 16px; display:flex; align-items:center; justify-content:space-between;">
        <a href="{{ route('adminclaver.tahun_ajaran.index') }}"
           style="display:inline-flex; align-items:center; gap:8px; color:#475569; font-weight:600; font-size:13.5px; text-decoration:none;">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Tahun Ajaran & Kalender</span>
        </a>

        @if($taAktif)
            <span style="background:#0F766E; color:#ffffff; padding:6px 14px; border-radius:999px; font-size:12px; font-weight:700;">
                Semester Aktif: {{ $taAktif->tahun }} ({{ $taAktif->semester }})
            </span>
        @endif
    </div>

    @if($errors->any())
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px;">
            <strong>Periksa kembali pengaturan Anda:</strong>
            <ul style="margin:6px 0 0 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('adminclaver.tahun_ajaran.pengaturan.update') }}">
        @csrf

        {{-- KARTU 1: STANDAR KURIKULUM & PEKAN EFEKTIF --}}
        <div style="background:#ffffff; border:1px solid #E2E8F0; border-radius:18px; padding:24px; box-shadow:0 4px 20px rgba(15,23,42,0.04); margin-bottom:18px;">
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:18px; padding-bottom:14px; border-bottom:1px solid #F1F5F9;">
                <div style="width:40px; height:40px; border-radius:11px; background:#CCFBF1; color:#0F766E; display:flex; align-items:center; justify-content:center; font-size:17px;">
                    <i class="fa-solid fa-sliders"></i>
                </div>
                <div>
                    <h2 style="margin:0; font-size:16.5px; font-weight:700; color:#0F172A;">Parameter Akademik & Kalender Efektif</h2>
                    <p style="margin:2px 0 0; font-size:12.5px; color:#64748B;">Menentukan perhitungan progres pekan semester dan standar penilaian sekolah.</p>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Kurikulum yang Diterapkan <span style="color:#DC2626;">*</span>
                    </label>
                    <select name="kurikulum" required style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px; background:#fff;">
                        @foreach(['Kurikulum Merdeka', 'Kurikulum 2013 (K-13)', 'Kurikulum Merdeka + K-13'] as $kur)
                            <option value="{{ $kur }}" {{ old('kurikulum', $semConfig['kurikulum'] ?? 'Kurikulum Merdeka') === $kur ? 'selected' : '' }}>
                                {{ $kur }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Target Total Pekan Efektif <span style="color:#DC2626;">*</span>
                    </label>
                    <input type="number"
                           name="total_pekan"
                           min="10"
                           max="30"
                           value="{{ old('total_pekan', $semConfig['total_pekan'] ?? 23) }}"
                           required
                           style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px;">
                    <small style="display:block; margin-top:4px; font-size:11.5px; color:#64748B;">Digunakan untuk menghitung persentase bar progres semester.</small>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Hari Sekolah Efektif <span style="color:#DC2626;">*</span>
                    </label>
                    <select name="hari_efektif" required style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px; background:#fff;">
                        <option value="Senin – Jumat" {{ old('hari_efektif', $semConfig['hari_efektif'] ?? '') === 'Senin – Jumat' ? 'selected' : '' }}>5 Hari Kerja (Senin – Jumat)</option>
                        <option value="Senin – Sabtu" {{ old('hari_efektif', $semConfig['hari_efektif'] ?? '') === 'Senin – Sabtu' ? 'selected' : '' }}>6 Hari Kerja (Senin – Sabtu)</option>
                    </select>
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        KKM / Kriteria Ketuntasan Minimal <span style="color:#DC2626;">*</span>
                    </label>
                    <input type="number"
                           name="kkm_default"
                           min="50"
                           max="100"
                           value="{{ old('kkm_default', $semConfig['kkm_default'] ?? 75) }}"
                           required
                           style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px;">
                </div>
            </div>
        </div>

        {{-- KARTU 2: JADWAL RAPOR & KONTROL INPUT NILAI --}}
        <div style="background:#ffffff; border:1px solid #E2E8F0; border-radius:18px; padding:24px; box-shadow:0 4px 20px rgba(15,23,42,0.04); margin-bottom:20px;">
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:18px; padding-bottom:14px; border-bottom:1px solid #F1F5F9;">
                <div style="width:40px; height:40px; border-radius:11px; background:#DBEAFE; color:#1D4ED8; display:flex; align-items:center; justify-content:center; font-size:17px;">
                    <i class="fa-solid fa-file-signature"></i>
                </div>
                <div>
                    <h2 style="margin:0; font-size:16.5px; font-weight:700; color:#0F172A;">Jadwal Rapor & Kontrol Akses Nilai</h2>
                    <p style="margin:2px 0 0; font-size:12.5px; color:#64748B;">Atur tenggat pengisian nilai oleh guru mata pelajaran serta penguncian rapor.</p>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Batas Akhir Input Nilai Guru
                    </label>
                    <input type="date"
                           name="batas_input_nilai"
                           value="{{ old('batas_input_nilai', $semConfig['batas_input_nilai'] ?? '') }}"
                           style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px;">
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Tanggal Cetak / Pembagian Rapor
                    </label>
                    <input type="date"
                           name="tanggal_rapor"
                           value="{{ old('tanggal_rapor', $semConfig['tanggal_rapor'] ?? '') }}"
                           style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px;">
                </div>
            </div>

            <div style="display:flex; flex-direction:column; gap:10px; margin-bottom:16px;">
                <label style="background:#F8FAFC; border:1px solid #E2E8F0; border-radius:12px; padding:12px 16px; display:flex; align-items:center; justify-content:space-between; cursor:pointer;">
                    <div>
                        <strong style="display:block; font-size:13.5px; color:#0F172A;">Buka Portal Input Nilai Guru</strong>
                        <span style="font-size:12px; color:#64748B;">Mengizinkan guru mata pelajaran dan wali kelas menginput nilai semester berjalan.</span>
                    </div>
                    <input type="checkbox" name="izinkan_input_guru" value="1"
                           {{ old('izinkan_input_guru', $semConfig['izinkan_input_guru'] ?? true) ? 'checked' : '' }}
                           style="width:18px; height:18px; accent-color:#0F766E;">
                </label>

                <label style="background:#FFFBEB; border:1px solid #FDE68A; border-radius:12px; padding:12px 16px; display:flex; align-items:center; justify-content:space-between; cursor:pointer;">
                    <div>
                        <strong style="display:block; font-size:13.5px; color:#92400E;">Kunci Finalisasi Rapor Semester</strong>
                        <span style="font-size:12px; color:#B45309;">Aktifkan jika seluruh nilai telah disahkan kepala sekolah dan tidak boleh diubah lagi.</span>
                    </div>
                    <input type="checkbox" name="kunci_rapor" value="1"
                           {{ old('kunci_rapor', $semConfig['kunci_rapor'] ?? false) ? 'checked' : '' }}
                           style="width:18px; height:18px; accent-color:#D97706;">
                </label>
            </div>

            <div>
                <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                    Catatan / Pengumuman Semester
                </label>
                <input type="text"
                       name="catatan_semester"
                       value="{{ old('catatan_semester', $semConfig['catatan_semester'] ?? '') }}"
                       placeholder="Contoh: Pembagian rapor dilaksanakan pukul 08.00 WIB bersama orang tua/wali."
                       style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px;">
            </div>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:10px;">
            <a href="{{ route('adminclaver.tahun_ajaran.index') }}"
               style="padding:10px 18px; border:1px solid #CBD5E1; background:#fff; color:#475569; font-weight:600; font-size:13.5px; border-radius:10px; text-decoration:none;">
                Batal
            </a>
            <button type="submit"
                    style="padding:10px 22px; border:none; background:#0F766E; color:#fff; font-weight:600; font-size:13.5px; border-radius:10px; cursor:pointer;">
                Simpan Pengaturan Semester
            </button>
        </div>
    </form>

</div>
@endsection