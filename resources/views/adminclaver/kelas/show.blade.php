@extends('layouts.admin-claver')

@section('title', 'Kelola Kelas ' . $kelas->nama_kelas)
@section('page_title', 'Kelola Kelas & Rombel — ' . $kelas->nama_kelas)
@section('page_subtitle', 'Pengaturan wali kelas, ketua kelas, ruang belajar, kapasitas kursi, dan daftar anggota siswa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/gtk/gtk_action.css') }}">
    <style>
        .kl-stat-strip {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }
        .kl-stat-box {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 14px 16px;
        }
        .kl-stat-box span {
            display: block;
            font-size: 12px;
            color: #64748B;
            margin-bottom: 4px;
        }
        .kl-stat-box strong {
            font-size: 17px;
            font-weight: 800;
            color: #0F172A;
        }
        .kl-workspace {
            display: grid;
            grid-template-columns: 380px minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }
        .kl-student-list-box {
            max-height: 290px;
            overflow-y: auto;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 6px;
            background: #F8FAFC;
        }
        .kl-student-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 9px 10px;
            border-radius: 9px;
            cursor: pointer;
            transition: background 0.15s;
        }
        .kl-student-item:hover {
            background: #ECFDF5;
        }
        .kl-student-item label {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            margin: 0;
            font-size: 13px;
            font-weight: 600;
            color: #1E293B;
        }
        .kl-student-item input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #14796B;
        }
        .kl-table-wrap {
            overflow-x: auto;
        }
        .kl-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .kl-table th {
            text-align: left;
            padding: 11px 12px;
            color: #64748B;
            font-size: 12px;
            font-weight: 700;
            border-bottom: 1px solid #E2E8F0;
            background: #F8FAFC;
        }
        .kl-table td {
            padding: 12px;
            border-bottom: 1px solid #F1F5F9;
            vertical-align: middle;
        }
        .kl-badge-ketua {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #FEF3C7;
            color: #B45309;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            margin-left: 6px;
        }
        @media (max-width: 1024px) {
            .kl-workspace { grid-template-columns: 1fr; }
            .kl-stat-strip { grid-template-columns: 1fr; }
        }
    </style>
@endpush

@section('content')
@php
    $anggotaList = $kelas->riwayat_kelas->sortBy(fn($r) => $r->siswa?->nama_lengkap ?? '')->values();
    $jumlahSiswa = $anggotaList->count();
    $jumlahL     = $anggotaList->filter(fn($r) => str_contains(strtolower($r->siswa?->jenis_kelamin?->nama_jenis_kelamin ?? ''), 'laki'))->count();
    $jumlahP     = $anggotaList->filter(fn($r) => str_contains(strtolower($r->siswa?->jenis_kelamin?->nama_jenis_kelamin ?? ''), 'perempuan'))->count();
    $kapasitas   = $kelas->kapasitas ?? 30;
    $sisaKursi   = max(0, $kapasitas - $jumlahSiswa);

    $valRuangan  = $kelas->ruangan ?? $kelas->ruang ?? $kelas->nama_ruang ?? $kelas->lokasi ?? $kelas->kode_ruang ?? '';
    $valWaliId   = $kelas->wali_kelas_id ?? $kelas->guru_id ?? $kelas->id_guru ?? $kelas->id_wali_kelas ?? null;
    $namaWali    = $kelas->wali_kelas?->nama_lengkap
        ?? ($valWaliId ? ($guruList->firstWhere('id', $valWaliId)?->nama_lengkap ?? \App\Models\Guru::find($valWaliId)?->nama_lengkap) : null);

    $ketuaJsonPath = storage_path('app/ketua_kelas.json');
    $ketuaJsonMap  = \Illuminate\Support\Facades\File::exists($ketuaJsonPath)
        ? (json_decode(\Illuminate\Support\Facades\File::get($ketuaJsonPath), true) ?? [])
        : [];

    $valKetuaId   = $kelas->ketua_kelas_id ?? $kelas->ketua_siswa_id ?? $kelas->ketua_id ?? $kelas->id_ketua_kelas ?? $kelas->siswa_ketua_id ?? null;
    $valKetuaNama = $ketuaJsonMap[$kelas->id]
        ?? $kelas->ketua_kelas
        ?? $kelas->nama_ketua_kelas
        ?? $kelas->nama_ketua
        ?? $kelas->ketua
        ?? ($valKetuaId ? ($anggotaList->firstWhere('siswa_id', $valKetuaId)?->siswa?->nama_lengkap ?? \App\Models\Siswa::find($valKetuaId)?->nama_lengkap) : null);
@endphp

<div class="ga-page-wrap">

    @if(session('error'))
        <div class="ga-alert-error anim-fade-up">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="ga-alert-error anim-fade-up">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div>
                <strong>Periksa kembali isian formulir:</strong>
                <ul>
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- TOP BAR BREADCRUMB & KEMBALI --}}
    <div class="ga-topbar-nav anim-fade-up">
        <div class="ga-breadcrumb">
            <a href="{{ route('adminclaver.kelas.index') }}">Manajemen Data Kelas &amp; Rombel</a>
            <span>/</span>
            <strong>Kelola {{ $kelas->nama_kelas }}</strong>
        </div>

        <div class="ga-top-actions">
            <a href="{{ route('adminclaver.kelas.index') }}" class="btn-ga-back">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali ke Daftar Kelas</span>
            </a>

            <form method="POST"
                  action="{{ route('adminclaver.kelas.destroy', $kelas->id) }}"
                  onsubmit="return confirm('Yakin ingin menghapus permanen rombel {{ $kelas->nama_kelas }}?')"
                  style="display:inline;">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-ga-danger">
                    <i class="fa-regular fa-trash-can"></i>
                    <span>Hapus Rombel</span>
                </button>
            </form>
        </div>
    </div>

    {{-- RINGKASAN STATISTIK ROMBEL (3 KOLOM RAPI) --}}
    <div class="kl-stat-strip anim-fade-up">
        <div class="kl-stat-box">
            <span>Rombel &amp; Ruangan</span>
            <strong>{{ $kelas->nama_kelas }} &bull; {{ $valRuangan ?: 'Gedung Utama' }}</strong>
        </div>
        <div class="kl-stat-box">
            <span>Wali Kelas Pengampu</span>
            <strong style="font-size:15px;">{{ $namaWali ?? 'Belum Ditentukan' }}</strong>
        </div>
        <div class="kl-stat-box">
            <span>Kapasitas Terisi</span>
            <strong>{{ $jumlahSiswa }} / {{ $kapasitas }} Kursi <small style="font-size:12px;color:#14796B;">({{ $jumlahL }} L / {{ $jumlahP }} P)</small></strong>
        </div>
    </div>

    {{-- MAIN WORKSPACE --}}
    <div class="kl-workspace anim-fade-up">

        {{-- KOLOM KIRI --}}
        <div style="display:flex;flex-direction:column;gap:18px;">

            {{-- FORM 1: PENGATURAN KELAS --}}
            <section class="ga-card">
                <div class="ga-card-head">
                    <div class="ga-head-icon purple"><i class="fa-solid fa-sliders"></i></div>
                    <div>
                        <h3>Pengaturan Kelas</h3>
                        <p>Ubah wali kelas, ketua kelas, ruang, dan kapasitas</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('adminclaver.kelas.update', $kelas->id) }}" style="display:flex;flex-direction:column;gap:12px;">
                    @csrf
                    @method('PUT')

                    <div class="ga-grid-2">
                        <div class="ga-field">
                            <label for="tingkat">Tingkat <span class="req">*</span></label>
                            <select id="tingkat" name="tingkat" required>
                                @for($t = 1; $t <= 6; $t++)
                                    <option value="{{ $t }}" {{ (int) old('tingkat', $kelas->tingkat) === $t ? 'selected' : '' }}>Kelas {{ $t }}</option>
                                @endfor
                            </select>
                        </div>

                        <div class="ga-field">
                            <label for="nama_kelas">Nama Kelas <span class="req">*</span></label>
                            <input type="text" id="nama_kelas" name="nama_kelas" value="{{ old('nama_kelas', $kelas->nama_kelas) }}" required>
                        </div>
                    </div>

                    <div class="ga-grid-2">
                        <div class="ga-field">
                            <label for="ruangan">Ruangan</label>
                            <input type="text" id="ruangan" name="ruangan" value="{{ old('ruangan', $valRuangan) }}" placeholder="Gedung Utama • R-02">
                        </div>

                        <div class="ga-field">
                            <label for="kapasitas">Kapasitas Kursi <span class="req">*</span></label>
                            <input type="number" id="kapasitas" name="kapasitas" value="{{ old('kapasitas', $kapasitas) }}" min="1" max="60" required>
                        </div>
                    </div>

                    <div class="ga-field">
                        <label for="wali_kelas_id">Wali Kelas</label>
                        <select id="wali_kelas_id" name="wali_kelas_id">
                            <option value="">-- Belum Ditentukan --</option>
                            @foreach($guruList as $gr)
                                <option value="{{ $gr->id }}" {{ (string) old('wali_kelas_id', $valWaliId) === (string) $gr->id ? 'selected' : '' }}>
                                    {{ $gr->nama_lengkap }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="ga-field">
                        <label for="ketua_kelas">Ketua Kelas</label>
                        <select id="ketua_kelas" name="ketua_kelas">
                            <option value="">-- Belum Dipilih --</option>
                            @foreach($anggotaList as $rw)
                                @php $namaSw = $rw->siswa?->nama_lengkap; @endphp
                                @if($namaSw)
                                    <option value="{{ $namaSw }}" {{ strcasecmp(trim(old('ketua_kelas', $valKetuaNama ?? '')), trim($namaSw)) === 0 ? 'selected' : '' }}>
                                        {{ $namaSw }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="btn-ga-submit" style="width:100%;justify-content:center;margin-top:4px;">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Pengaturan Kelas</span>
                    </button>
                </form>
            </section>

            {{-- FORM 2: TAMBAH SISWA KE ROMBEL --}}
            <section class="ga-card">
                <div class="ga-card-head">
                    <div class="ga-head-icon teal"><i class="fa-solid fa-user-plus"></i></div>
                    <div>
                        <h3>Masukkan Siswa ke Kelas</h3>
                        <p>Sisa kapasitas tersedia: <strong>{{ $sisaKursi }} kursi</strong></p>
                    </div>
                </div>

                @if($siswaTersedia->isEmpty())
                    <p style="font-size:13px;color:#64748B;margin:0;">
                        Semua peserta didik aktif sudah tergabung di rombongan belajar.
                    </p>
                @else
                    <div class="ga-field" style="margin-bottom:10px;">
                        <input type="text" id="filterSiswaTersedia" placeholder="Cari nama atau NIS siswa..." autocomplete="off">
                    </div>

                    <form method="POST" action="{{ route('adminclaver.kelas.anggota.store', $kelas->id) }}">
                        @csrf
                        <div class="kl-student-list-box" id="listSiswaTersedia">
                            @foreach($siswaTersedia as $sw)
                                @php
                                    $jkKode = str_contains(strtolower($sw->jenis_kelamin?->nama_jenis_kelamin ?? ''), 'laki') ? 'L' : 'P';
                                @endphp
                                <div class="kl-student-item" data-search="{{ strtolower($sw->nama_lengkap . ' ' . ($sw->nis ?? '') . ' ' . ($sw->nisn ?? '')) }}">
                                    <label>
                                        <input type="checkbox" name="siswa_ids[]" value="{{ $sw->id }}">
                                        <span>{{ $sw->nama_lengkap }}</span>
                                    </label>
                                    <small style="color:#64748B;font-size:11.5px;">{{ $sw->nis ?: '-' }} &bull; {{ $jkKode }}</small>
                                </div>
                            @endforeach
                        </div>

                        <button type="submit" class="btn-ga-submit" style="width:100%;justify-content:center;margin-top:12px;">
                            <i class="fa-solid fa-plus"></i>
                            <span>Tambahkan Siswa Terpilih</span>
                        </button>
                    </form>
                @endif
            </section>

        </div>

        {{-- KOLOM KANAN: TABEL DAFTAR ANGGOTA ROMBEL --}}
        <section class="ga-card">
            <div class="ga-card-head">
                <div class="ga-head-icon blue"><i class="fa-solid fa-users"></i></div>
                <div>
                    <h3>Daftar Peserta Didik — {{ $kelas->nama_kelas }} ({{ $jumlahSiswa }} Siswa)</h3>
                    <p>Daftar peserta didik aktif yang terdaftar di rombongan belajar ini</p>
                </div>
            </div>

            <div class="kl-table-wrap">
                <table class="kl-table">
                    <thead>
                        <tr>
                            <th style="width:50px;">No</th>
                            <th>Nama Peserta Didik</th>
                            <th>NIS / NISN</th>
                            <th style="width:70px;">L/P</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($anggotaList as $idx => $rw)
                            @php
                                $sw      = $rw->siswa;
                                $isKetua = ($valKetuaNama && $sw && strcasecmp(trim($valKetuaNama), trim($sw->nama_lengkap)) === 0)
                                           || ($valKetuaId && $sw && (int) $valKetuaId === (int) $sw->id);
                                $jkKode  = str_contains(strtolower($sw?->jenis_kelamin?->nama_jenis_kelamin ?? ''), 'laki') ? 'L' : 'P';
                            @endphp
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>
                                    <strong style="color:#0F172A;">{{ $sw?->nama_lengkap ?? '-' }}</strong>
                                    @if($isKetua)
                                        <span class="kl-badge-ketua"><i class="fa-solid fa-crown"></i> Ketua Kelas</span>
                                    @endif
                                </td>
                                <td style="color:#475569;">{{ $sw?->nis ?? $sw?->nisn ?? '-' }}</td>
                                <td>{{ $jkKode }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="padding:36px 16px;text-align:center;color:#94A3B8;">
                                    <i class="fa-solid fa-user-slash" style="font-size:24px;margin-bottom:8px;display:block;"></i>
                                    Belum ada siswa di <strong>{{ $kelas->nama_kelas }}</strong>. Pilih siswa pada panel sebelah kiri untuk memasukkannya ke rombel ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('filterSiswaTersedia');
    const items = document.querySelectorAll('#listSiswaTersedia .kl-student-item');

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            items.forEach(item => {
                const hay = item.dataset.search || '';
                item.style.display = hay.includes(q) ? 'flex' : 'none';
            });
        });
    }
});
</script>
@endpush