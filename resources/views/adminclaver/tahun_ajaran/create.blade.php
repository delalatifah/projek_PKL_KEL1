@extends('layouts.admin-claver')

@section('title', 'Tambah Tahun Ajaran Baru')
@section('page_title', 'Tambah Tahun Ajaran Baru')
@section('page_subtitle', 'Buat periode semester berikutnya secara berurutan')

@section('content')
@php
    $defaultNext = $nextPeriode ?? [
        'tahun'           => (date('Y') + 1) . '/' . (date('Y') + 2),
        'semester'        => 'Ganjil',
        'tanggal_mulai'   => (date('Y') + 1) . '-07-12',
        'tanggal_selesai' => (date('Y') + 1) . '-12-18',
    ];
    $daftarTahunValid = $allowedYears ?? [$defaultNext['tahun']];
@endphp

<div style="max-width: 780px; margin: 0 auto;">

    <div style="margin-bottom: 16px;">
        <a href="{{ route('adminclaver.tahun_ajaran.index') }}"
           style="display:inline-flex; align-items:center; gap:8px; color:#475569; font-weight:600; font-size:13.5px; text-decoration:none;">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Daftar Tahun Ajaran</span>
        </a>
    </div>

    @if($errors->any())
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px;">
            <strong>Gagal menyimpan tahun ajaran:</strong>
            <ul style="margin:6px 0 0 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div style="background:#ffffff; border:1px solid #E2E8F0; border-radius:18px; padding:26px; box-shadow:0 4px 20px rgba(15,23,42,0.04);">
        <div style="margin-bottom:20px; padding-bottom:16px; border-bottom:1px solid #F1F5F9;">
            <h2 style="margin:0 0 4px; font-size:18px; font-weight:700; color:#0F172A;">Formulir Periode Tahun Pelajaran Berikutnya</h2>
            <p style="margin:0; font-size:13px; color:#64748B;">
                Sistem otomatis mengunci pilihan ke periode berikutnya setelah
                <strong>{{ $taTerbaru ? "{$taTerbaru->tahun} ({$taTerbaru->semester})" : 'periode awal' }}</strong>.
            </p>
        </div>

        <form method="POST" action="{{ route('adminclaver.tahun_ajaran.store') }}">
            @csrf

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Tahun Pelajaran Berikutnya <span style="color:#DC2626;">*</span>
                    </label>
                    <select name="tahun" id="selectTahunBerikutnya" required
                            style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px; font-weight:600; color:#0F172A; background:#F8FAFC;">
                        @foreach($daftarTahunValid as $thn)
                            <option value="{{ $thn }}" {{ old('tahun', $defaultNext['tahun']) === $thn ? 'selected' : '' }}>
                                {{ $thn }}
                            </option>
                        @endforeach
                    </select>
                    <small style="display:block; margin-top:5px; font-size:11.5px; color:#64748B;">
                        <i class="fa-solid fa-lock"></i> Terkunci hanya ke tahun pelajaran berikutnya.
                    </small>
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Semester <span style="color:#DC2626;">*</span>
                    </label>
                    <select name="semester" id="selectSemesterBerikutnya" required
                            style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px; background:#fff;">
                        @if($taTerbaru && strcasecmp($taTerbaru->semester, 'Ganjil') === 0)
                            <option value="Genap" {{ old('semester', $defaultNext['semester']) === 'Genap' ? 'selected' : '' }}>Semester Genap</option>
                            <option value="Ganjil" {{ old('semester', $defaultNext['semester']) === 'Ganjil' ? 'selected' : '' }}>Semester Ganjil</option>
                        @else
                            <option value="Ganjil" selected>Semester Ganjil</option>
                        @endif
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
                           id="inputTglMulai"
                           value="{{ old('tanggal_mulai', $defaultNext['tanggal_mulai']) }}"
                           required
                           style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px;">
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Tanggal Selesai / Pembagian Rapor <span style="color:#DC2626;">*</span>
                    </label>
                    <input type="date"
                           name="tanggal_selesai"
                           id="inputTglSelesai"
                           value="{{ old('tanggal_selesai', $defaultNext['tanggal_selesai']) }}"
                           required
                           style="width:100%; padding:10px 14px; border:1px solid #CBD5E1; border-radius:10px; font-size:14px;">
                </div>
            </div>

            <div style="background:#F8FAFC; border:1px solid #E2E8F0; border-radius:12px; padding:14px 16px; margin-bottom:22px; display:flex; align-items:center; justify-content:space-between; gap:12px;">
                <div>
                    <strong style="display:block; font-size:13.5px; color:#0F172A;">Langsung Aktifkan Periode Ini</strong>
                    <span style="font-size:12.5px; color:#64748B;">Jika dicentang, periode yang sedang aktif sebelumnya otomatis dinonaktifkan.</span>
                </div>
                <input type="checkbox" name="is_aktif" value="1" {{ old('is_aktif') ? 'checked' : '' }} style="width:18px; height:18px; accent-color:#0F766E; cursor:pointer;">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; padding-top:14px; border-top:1px solid #F1F5F9;">
                <a href="{{ route('adminclaver.tahun_ajaran.index') }}"
                   style="padding:10px 18px; border:1px solid #CBD5E1; background:#fff; color:#475569; font-weight:600; font-size:13.5px; border-radius:10px; text-decoration:none;">
                    Batal
                </a>
                <button type="submit"
                        style="padding:10px 22px; border:none; background:#0F766E; color:#fff; font-weight:600; font-size:13.5px; border-radius:10px; cursor:pointer;">
                    Simpan Tahun Ajaran
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectTahun    = document.getElementById('selectTahunBerikutnya');
    const selectSemester = document.getElementById('selectSemesterBerikutnya');
    const inputMulai     = document.getElementById('inputTglMulai');
    const inputSelesai   = document.getElementById('inputTglSelesai');

    function syncTanggalOtomatis() {
        const tahunVal = selectTahun?.value || '';
        const parts    = tahunVal.split('/');
        if (parts.length !== 2) return;

        const tahunAwal  = parts[0].trim();
        const tahunAkhir = parts[1].trim();
        const sem        = selectSemester?.value;

        if (sem === 'Genap') {
            inputMulai.value   = `${tahunAkhir}-01-04`;
            inputSelesai.value = `${tahunAkhir}-06-19`;
        } else {
            inputMulai.value   = `${tahunAwal}-07-12`;
            inputSelesai.value = `${tahunAwal}-12-18`;
        }
    }

    selectTahun?.addEventListener('change', function () {
        const tahunTerbaru = @json($taTerbaru->tahun ?? '');
        if (this.value !== tahunTerbaru && selectSemester) {
            selectSemester.value = 'Ganjil';
        }
        syncTanggalOtomatis();
    });

    selectSemester?.addEventListener('change', syncTanggalOtomatis);
});
</script>
@endpush