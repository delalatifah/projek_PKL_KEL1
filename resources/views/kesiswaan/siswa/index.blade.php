@extends('layouts.kesiswaan')

@section('title', 'Mengelola Data Siswa SD (Formulir F-PD)')
@section('page_title', 'Mengelola Data Siswa SD (Formulir F-PD)')
@section('page_subtitle', 'Kelola biodata peserta didik SD, NIK/NISN, data orang tua/wali, rombel Kelas 1–6, dan status PIP')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_siswa.css') }}">
@endpush

@section('content')

    @if(session('success'))
        <div style="background:#F0FDFA; border:1px solid #99F6E4; color:#0F766E; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:10px;">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px; font-weight:600; display:flex; align-items:center; gap:10px;">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @php
        $canCreateSiswa = \App\Support\RbacHelper::currentUserAllows('siswa', 'create');
        $canUpdateSiswa = \App\Support\RbacHelper::currentUserAllows('siswa', 'update');
        $canDeleteSiswa = \App\Support\RbacHelper::currentUserAllows('siswa', 'delete');
    @endphp

    <section class="fpd-kpi-grid">
        <div class="fpd-kpi-card">
            <span class="fpd-kpi-label">Total Peserta Didik SD Aktif</span>
            <div class="fpd-kpi-bottom">
                <strong>{{ number_format($totalAktif, 0, ',', '.') }} Siswa</strong>
                <span class="fpd-kpi-tag-teal">{{ $totalLaki }} L • {{ $totalPeremp }} P</span>
            </div>
        </div>

        <div class="fpd-kpi-card">
            <span class="fpd-kpi-label">Kelengkapan Data F-PD & NISN</span>
            <div class="fpd-kpi-bottom">
                <strong>{{ number_format($totalValidFpd, 0, ',', '.') }} Valid</strong>
                <span class="fpd-kpi-pill-amber">{{ $perluNikCount }} Perlu NIK</span>
            </div>
        </div>

        <div class="fpd-kpi-card">
            <span class="fpd-kpi-label">Penerima Program Indonesia Pintar (PIP)</span>
            <div class="fpd-kpi-bottom">
                <strong>{{ number_format($totalPip, 0, ',', '.') }} Siswa</strong>
                <span class="fpd-kpi-tag-blue">Terverifikasi DTKS</span>
            </div>
        </div>
    </section>

    <section class="fpd-main-card">
        <form method="GET" action="{{ route('kesiswaan.siswa.index') }}" class="fpd-toolbar" id="fpdFilterForm">
            <div class="fpd-filter-group">
                <div class="fpd-search-box">
                    <input type="text"
                           name="q"
                           value="{{ request('q') }}"
                           placeholder="Cari nama siswa, NISN, atau NIK..."
                           onchange="document.getElementById('fpdFilterForm').submit()">
                </div>

                <select name="kelas_id" class="fpd-select" onchange="document.getElementById('fpdFilterForm').submit()">
                    <option value="">Semua Rombel</option>
                    @foreach($kelasList as $kls)
                        @php
                            $namaOpsiKelas = trim((string) ($kls->nama_kelas ?? ''));
                        @endphp
                        @if($namaOpsiKelas !== '' && !is_numeric($namaOpsiKelas))
                            <option value="{{ $kls->id }}" {{ (string) request('kelas_id') === (string) $kls->id ? 'selected' : '' }}>
                                {{ $namaOpsiKelas }}
                            </option>
                        @endif
                    @endforeach
                </select>

                <select name="status_fpd" class="fpd-select" onchange="document.getElementById('fpdFilterForm').submit()">
                    <option value="">Status F-PD</option>
                    <option value="lengkap" {{ request('status_fpd') === 'lengkap' ? 'selected' : '' }}>Lengkap ✓</option>
                    <option value="kurang_nik" {{ request('status_fpd') === 'kurang_nik' ? 'selected' : '' }}>Kurang NIK</option>
                    <option value="tanpa_nisn" {{ request('status_fpd') === 'tanpa_nisn' ? 'selected' : '' }}>Proses NISN</option>
                </select>

                <select name="sort" class="fpd-select" onchange="document.getElementById('fpdFilterForm').submit()">
                    <option value="nama_asc" {{ request('sort', 'nama_asc') === 'nama_asc' ? 'selected' : '' }}>Urutkan: Nama A–Z</option>
                    <option value="nama_desc" {{ request('sort') === 'nama_desc' ? 'selected' : '' }}>Urutkan: Nama Z–A</option>
                    <option value="nis_asc" {{ request('sort') === 'nis_asc' ? 'selected' : '' }}>Urutkan: Nomor Induk (NIS)</option>
                    <option value="terbaru" {{ request('sort') === 'terbaru' ? 'selected' : '' }}>Urutkan: Terbaru</option>
                </select>
            </div>

            @if($canCreateSiswa)
                <a href="{{ route('kesiswaan.siswa.create') }}" class="fpd-btn-add">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambah Siswa (F-PD)</span>
                </a>
            @endif
        </form>

        <div class="fpd-table-wrap">
            <table class="fpd-table">
                <thead>
                    <tr>
                        <th>NAMA PESERTA DIDIK</th>
                        <th>NISN / NIS</th>
                        <th>ROMBEL</th>
                        <th>ORANG TUA / WALI</th>
                        <th>VALIDASI F-PD</th>
                        <th>AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $avatarThemes = ['teal', 'pink', 'amber', 'blue', 'indigo'];
                        $rombelThemes = ['indigo', 'teal', 'blue'];
                    @endphp

                    @forelse($siswaList as $idx => $s)
                        @php
                            $namaSiswa = trim((string) ($s->nama_lengkap ?? 'Peserta Didik'));
                            $words     = preg_split('/\s+/', $namaSiswa);
                            $inisial   = strtoupper(substr($words[0] ?? 'S', 0, 1) . substr($words[1] ?? ($words[0] ?? 'D'), 0, 1));
                            $avColor   = $avatarThemes[$idx % count($avatarThemes)];

                            $jkLabel   = $jkMap[$s->id_jenis_kelamin] ?? '-';
                            $ttl       = trim(($s->tempat_lahir ?? '') . (!empty($s->tanggal_lahir) ? ', ' . $s->tanggal_lahir->translatedFormat('d M Y') : ''), ', ');

                            $hasNisn   = !empty($s->nisn);
                            $hasNik    = !empty($s->nik);

                            $riwayatAktif = $taId
                                ? ($s->riwayat_kelas->firstWhere('tahun_ajaran_id', $taId) ?? $s->riwayat_kelas->sortByDesc('id')->first())
                                : $s->riwayat_kelas->sortByDesc('id')->first();

                            $kelasObj = $riwayatAktif?->kelas;
                            $rawKelas = trim((string) ($kelasObj?->nama_kelas ?? ''));

                            // Cegah angka / nilai bujur/lintang tampil sebagai nama rombel
                            if ($rawKelas === '' || is_numeric($rawKelas)) {
                                $namaKls  = null;
                                $klsTheme = 'gray';
                            } else {
                                $namaKls  = $rawKelas;
                                $klsTheme = $rombelThemes[($kelasObj->id ?? 0) % count($rombelThemes)];
                            }

                            $waliNama  = $s->nama_ayah ?: ($s->nama_ibu ?: ($s->nama_wali ?: 'Belum diisi'));
                            $rawHp     = trim((string) ($s->no_hp ?: ($s->telepon ?: '')));
                            $waliHp    = ($rawHp !== '' && !is_numeric($rawHp) || preg_match('/^0\d{7,15}$/', $rawHp)) ? $rawHp : '-';
                        @endphp

                        <tr>
                            <td>
                                <div class="fpd-student-cell">
                                    <div class="fpd-avatar {{ $avColor }}">{{ $inisial }}</div>
                                    <div class="fpd-student-meta">
                                        <strong>{{ $namaSiswa }}</strong>
                                        <span>{{ $jkLabel }}@if($ttl) • {{ $ttl }}@endif</span>
                                    </div>
                                </div>
                            </td>

                            <td class="fpd-nisn-col">
                                <strong class="{{ $hasNisn ? '' : 'proses' }}">
                                    {{ $hasNisn ? $s->nisn : 'Proses NISN' }}
                                </strong>
                                <span>NIS: {{ $s->nis ?: '-' }}</span>
                            </td>

                            <td>
                                <span class="fpd-rombel-pill {{ $klsTheme }}">
                                    {{ $namaKls ?: 'Belum Plotting' }}
                                </span>
                            </td>

                            <td class="fpd-parent-col">
                                <strong>{{ $waliNama }}</strong>
                                <span>{{ $waliHp }}</span>
                            </td>

                            <td>
                                @if($hasNik)
                                    <span class="fpd-valid-pill ok">Lengkap ✓</span>
                                @else
                                    <span class="fpd-valid-pill warn">Kurang NIK</span>
                                @endif
                            </td>

                            <td>
                                <div class="fpd-actions">
                                    <a href="{{ route('kesiswaan.siswa.show', $s->id) }}">F-PD</a>

                                    @if($canUpdateSiswa)
                                        <span class="sep">•</span>
                                        <a href="{{ route('kesiswaan.siswa.edit', $s->id) }}">Edit</a>
                                    @endif

                                    @if($canDeleteSiswa)
                                        <span class="sep">•</span>
                                        <form method="POST"
                                              action="{{ route('kesiswaan.siswa.destroy', $s->id) }}"
                                              style="display:inline; margin:0;"
                                              onsubmit="return confirm('Hapus data peserta didik {{ $namaSiswa }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center; padding:32px; color:#94A3B8;">
                                Tidak ada data peserta didik yang sesuai dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="fpd-footer">
            <div class="fpd-footer-info">
                Menampilkan {{ $siswaList->firstItem() ?? 0 }} – {{ $siswaList->lastItem() ?? 0 }} dari {{ number_format($siswaList->total(), 0, ',', '.') }} peserta didik SD aktif
            </div>

            @if($siswaList->hasPages())
                <div class="fpd-pagination">
                    @foreach($siswaList->getUrlRange(max(1, $siswaList->currentPage() - 2), min($siswaList->lastPage(), $siswaList->currentPage() + 2)) as $page => $url)
                        <a href="{{ $url }}" class="fpd-page-btn {{ $page == $siswaList->currentPage() ? 'active' : '' }}">
                            {{ $page }}
                        </a>
                    @endforeach

                    @if($siswaList->hasMorePages())
                        <a href="{{ $siswaList->nextPageUrl() }}" class="fpd-page-btn">Next</a>
                    @else
                        <span class="fpd-page-btn disabled">Next</span>
                    @endif
                </div>
            @endif
        </div>
    </section>

@endsection