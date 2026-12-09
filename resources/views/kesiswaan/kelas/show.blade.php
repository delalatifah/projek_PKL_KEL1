@extends('layouts.kesiswaan')

@section('title', 'Anggota Rombel ' . $kelas->nama_kelas)
@section('page_title', 'Anggota Rombongan Belajar: ' . $kelas->nama_kelas)
@section('page_subtitle', 'Kelola daftar peserta didik yang terdaftar di rombel ini atau pindahkan siswa dari kelas lain')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_kelas.css') }}">
@endpush

@section('content')
<div class="kls-subpage-wrap">

    <div class="kls-subpage-nav">
        <a href="{{ route('kesiswaan.kelas.index') }}" class="kls-back-link">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Daftar Rombel</span>
        </a>

        <a href="{{ route('kesiswaan.kelas.edit', $kelas->id) }}" class="kls-back-link">
            <i class="fa-solid fa-pen"></i>
            <span>Edit Pengaturan Kelas</span>
        </a>
    </div>

    @if(session('success'))
        <div style="background:#F0FDFA; border:1px solid #99F6E4; color:#0F766E; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:10px;">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @php
        $kodeHero  = strtoupper(substr(preg_replace('/^kelas\s*/i', '', trim($kelas->nama_kelas)) ?: 'KLS', 0, 4));
        $kapasitas = max(1, (int) ($kelas->kapasitas ?? 32));
        $jmlSiswa  = $anggotaList->count();
        $persen    = min(100, round(($jmlSiswa / $kapasitas) * 100));
    @endphp

    {{-- HERO BANNER INFORMASI ROMBEL --}}
    <section class="kls-hero-card">
        <div class="kls-hero-left">
            <div class="kls-hero-avatar">{{ $kodeHero }}</div>
            <div class="kls-hero-info">
                <h2>{{ $kelas->nama_kelas }} — Reguler</h2>
                <div class="kls-hero-meta">
                    <span><i class="fa-solid fa-door-open" style="color:#0F766E;"></i> {{ $kelas->ruangan ?? 'Ruang ' . $kelas->nama_kelas }}</span>
                    <span>•</span>
                    <span><i class="fa-regular fa-calendar" style="color:#0F766E;"></i> {{ $taAktif->tahun ?? '2026/2027' }} {{ $taAktif->semester ?? 'Ganjil' }}</span>
                </div>
            </div>
        </div>

        <div class="kls-hero-stats">
            <div class="kls-cap-meta">
                <strong>Terisi: {{ $jmlSiswa }} / {{ $kapasitas }} Siswa</strong>
                <span>{{ $persen }}%</span>
            </div>
            <div class="kls-progress-track" style="margin-bottom:0;">
                <div class="kls-progress-fill teal" style="width: {{ $persen }}%;"></div>
            </div>
        </div>
    </section>

    {{-- FORM PLOTTING / PINDAH SISWA KE ROMBEL INI --}}
    <section class="kls-panel" style="margin-bottom: 18px;">
        <div class="kls-panel-header" style="margin-bottom: 14px; padding-bottom: 12px;">
            <div class="kls-panel-icon">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <div>
                <h2>Plotting / Pindahkan Siswa ke {{ $kelas->nama_kelas }}</h2>
                <p>Siswa yang dipilih akan langsung terdaftar sebagai anggota aktif rombel ini</p>
            </div>
        </div>

        <form method="POST" action="{{ route('kesiswaan.kelas.anggota.store', $kelas->id) }}"
              style="display:flex; gap:10px; flex-wrap:wrap;">
            @csrf
            <select name="siswa_id" required class="kls-select" style="flex:1; min-width:260px;">
                <option value="">-- Pilih Peserta Didik Aktif --</option>
                @foreach($kandidatSiswa as $ks)
                    <option value="{{ $ks->id }}">
                        {{ $ks->nama_lengkap }} (NIS: {{ $ks->nis ?: '-' }} • NISN: {{ $ks->nisn ?: 'Proses' }})
                    </option>
                @endforeach
            </select>

            <button type="submit" class="kls-btn-add">
                <i class="fa-solid fa-plus"></i>
                <span>Masukkan ke Rombel</span>
            </button>
        </form>
    </section>

    {{-- TABEL DAFTAR ANGGOTA ROMBEL --}}
    <section class="kls-panel">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; margin-bottom:16px;">
            <div>
                <h3 style="margin:0 0 2px; font-size:16px; font-weight:800; color:#0F172A;">Daftar Anggota Rombel</h3>
                <p style="margin:0; font-size:12px; color:#64748B;">Total {{ $jmlSiswa }} peserta didik aktif terdaftar pada rombel ini</p>
            </div>
            <span class="kls-fase-badge teal" style="padding:6px 12px; font-size:11.5px;">
                {{ $taAktif ? "{$taAktif->tahun} {$taAktif->semester}" : 'Tahun Ajaran Aktif' }}
            </span>
        </div>

        <div class="kls-member-table-wrap">
            <table class="kls-member-table">
                <thead>
                    <tr>
                        <th style="width:52px;">NO</th>
                        <th>NAMA PESERTA DIDIK</th>
                        <th>NISN / NIS</th>
                        <th>JENIS KELAMIN</th>
                        <th>AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($anggotaList as $idx => $rw)
                        @php
                            $s       = $rw->siswa;
                            $words   = preg_split('/\s+/', trim($s->nama_lengkap ?? 'S'));
                            $inisial = strtoupper(substr($words[0] ?? 'S', 0, 1) . substr($words[1] ?? ($words[0] ?? 'D'), 0, 1));
                        @endphp
                        <tr>
                            <td style="font-weight:700; color:#64748B;">{{ $idx + 1 }}</td>
                            <td>
                                <div class="kls-student-row">
                                    <div class="kls-student-init">{{ $inisial }}</div>
                                    <div>
                                        <strong style="display:block; color:#0F172A; font-size:13.5px;">{{ $s->nama_lengkap }}</strong>
                                        <span style="font-size:11.5px; color:#64748B;">{{ $s->tempat_lahir ?: '-' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <strong style="display:block; font-size:13px; color:#0F172A;">{{ $s->nisn ?: 'Proses NISN' }}</strong>
                                <span style="font-size:11.5px; color:#64748B;">NIS: {{ $s->nis ?: '-' }}</span>
                            </td>
                            <td style="font-size:13px; font-weight:600; color:#334155;">
                                {{ $jkMap[$s->id_jenis_kelamin] ?? '-' }}
                            </td>
                            <td>
                                <div class="kls-row-actions">
                                    <a href="{{ route('kesiswaan.siswa.show', $s->id) }}">Lihat F-PD</a>
                                    <span style="color:#CBD5E1;">•</span>
                                    <form method="POST"
                                          action="{{ route('kesiswaan.kelas.anggota.destroy', [$kelas->id, $rw->id]) }}"
                                          style="display:inline; margin:0;"
                                          onsubmit="return confirm('Keluarkan {{ $s->nama_lengkap }} dari rombel {{ $kelas->nama_kelas }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit">Keluarkan</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center; padding:32px; color:#94A3B8;">
                                Belum ada peserta didik yang dimasukkan ke rombel {{ $kelas->nama_kelas }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection