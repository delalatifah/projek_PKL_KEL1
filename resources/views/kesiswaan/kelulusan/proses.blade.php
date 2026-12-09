@extends('layouts.kesiswaan')

@section('title', 'Proses Kelulusan Kelas VI SD')
@section('page_title', 'Pengesahan Kelulusan Siswa Kelas VI SD')
@section('page_subtitle', 'Centang siswa Kelas VI yang dinyatakan lulus, lengkapi Nomor Seri Ijazah & Sekolah Lanjutan (SMP/MTs)')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_kelulusan.css') }}">
@endpush

@section('content')
<div class="kl-center-card">
    @if ($errors->any())
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:12px 16px; border-radius:10px; margin-bottom:16px; font-size:13px;">
            <ul style="margin:0; padding-left:18px;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Filter Rombel Kelas VI --}}
    <form method="GET" action="{{ route('kesiswaan.kelulusan.proses') }}" style="margin-bottom:18px; display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <label style="font-size:13px; font-weight:700; color:#334155;">Filter Rombel Kelas VI:</label>
        <select name="kelas_id" class="kl-select" onchange="this.form.submit()">
            <option value="0">Semua Rombel Kelas VI ({{ $calonList->count() }} Siswa)</option>
            @foreach($kelas6List as $kls)
                <option value="{{ $kls->id }}" {{ $selectedKelasId === (int) $kls->id ? 'selected' : '' }}>
                    {{ $kls->nama_kelas }}
                </option>
            @endforeach
        </select>
    </form>

    <form method="POST" action="{{ route('kesiswaan.kelulusan.proses.store') }}">
        @csrf

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:14px; background:#F8FAFC; border:1px solid #E2E8F0; border-radius:14px; padding:16px; margin-bottom:18px;">
            <div>
                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Tanggal Kelulusan / Pengesahan *</label>
                <input type="date" name="tanggal_lulus" value="{{ old('tanggal_lulus', date('Y-m-d')) }}" required
                       style="width:100%; padding:9px 12px; border:1px solid #CBD5E1; border-radius:9px;">
            </div>
            <div>
                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:5px;">Tahun Angkatan Lulus *</label>
                <input type="text" name="tahun_lulus" maxlength="4" value="{{ old('tahun_lulus', date('Y')) }}" required
                       style="width:100%; padding:9px 12px; border:1px solid #CBD5E1; border-radius:9px;">
            </div>
        </div>

        <div class="kl-table-wrap" style="margin-bottom:20px;">
            <table class="kl-table" style="min-width:740px;">
                <thead>
                    <tr>
                        <th style="width:42px;"><input type="checkbox" id="checkAllLulus" checked onclick="toggleAllLulus(this)"></th>
                        <th>PESERTA DIDIK KELAS VI</th>
                        <th>NOMOR SERI IJAZAH</th>
                        <th style="text-align:left;">SEKOLAH LANJUTAN (SMP / MTs)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($calonList as $sw)
                        <tr>
                            <td>
                                <input type="checkbox" name="lulus_ids[]" value="{{ $sw['siswa_id'] }}" class="chk-lulus" checked>
                            </td>
                            <td>
                                <strong style="display:block; color:#0F172A;">{{ $sw['nama_lengkap'] }}</strong>
                                <span style="font-size:11.5px; color:#64748B;">NISN: {{ $sw['nisn'] }} • {{ $sw['nama_kelas'] }}</span>
                            </td>
                            <td>
                                <input type="text" name="no_ijazah[{{ $sw['siswa_id'] }}]"
                                       value="{{ old('no_ijazah.' . $sw['siswa_id'], 'DN-02/D-SD/K13/' . str_pad((string) (491800 + $sw['siswa_id']), 7, '0', STR_PAD_LEFT)) }}"
                                       style="width:100%; padding:7px 10px; border:1px solid #CBD5E1; border-radius:8px; font-size:12.5px;">
                            </td>
                            <td style="text-align:left;">
                                <input type="text" name="sekolah_lanjutan[{{ $sw['siswa_id'] }}]"
                                       value="{{ old('sekolah_lanjutan.' . $sw['siswa_id'], $sw['sekolah_lanjutan']) }}"
                                       placeholder="Contoh: SMPN 1 Panjalu"
                                       style="width:100%; padding:7px 10px; border:1px solid #CBD5E1; border-radius:8px; font-size:12.5px;">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align:center; padding:28px; color:#94A3B8;">
                                Tidak ada calon lulusan aktif di Kelas VI saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            @if($calonList->isNotEmpty())
                <button type="submit" class="kl-btn-primary">
                    Sahkan Kelulusan &amp; Terbitkan Arsip Alumni
                </button>
            @endif
            <a href="{{ route('kesiswaan.kelulusan.index') }}"
               style="padding:10px 18px; border-radius:11px; background:#F1F5F9; color:#334155; text-decoration:none; font-size:13px; font-weight:700;">
                Kembali
            </a>
        </div>
    </form>
</div>

@push('scripts')
<script>
function toggleAllLulus(source) {
    document.querySelectorAll('.chk-lulus').forEach(cb => cb.checked = source.checked);
}
</script>
@endpush
@endsection