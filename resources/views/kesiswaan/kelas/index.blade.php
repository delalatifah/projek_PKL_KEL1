@extends('layouts.kesiswaan')

@section('title', 'Mengelola Data Kelas & Rombongan Belajar SD')
@section('page_title', 'Mengelola Data Kelas & Rombongan Belajar SD')
@section('page_subtitle', 'Atur daftar rombel Kelas 1–6, penetapan Guru Kelas (Wali Kelas), kapasitas kursi, dan distribusi anggota rombel')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/kesiswaan/kesiswaan_kelas.css') }}">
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
        $canCreateKelas = \App\Support\RbacHelper::currentUserAllows('kelas', 'create');
        $canUpdateKelas = \App\Support\RbacHelper::currentUserAllows('kelas', 'update');
    @endphp

    <section class="kls-kpi-grid">
        <div class="kls-kpi-card">
            <span class="kls-kpi-label">Total Rombongan Belajar Aktif</span>
            <div class="kls-kpi-bottom">
                <strong>{{ $totalRombel }} Rombel</strong>
                <span class="kls-kpi-tag-teal">{{ $rentangKelas }}</span>
            </div>
        </div>

        <div class="kls-kpi-card">
            <span class="kls-kpi-label">Rata-rata Siswa per Rombel</span>
            <div class="kls-kpi-bottom">
                <strong>{{ $rataRataSiswa }} Siswa</strong>
                <span class="kls-kpi-tag-blue">Ideal (Maks. 32 Dapodik)</span>
            </div>
        </div>

        <div class="kls-kpi-card">
            <span class="kls-kpi-label">Siswa Belum Masuk Rombel</span>
            <div class="kls-kpi-bottom">
                <strong>{{ $belumMasukCount }} Siswa</strong>
                @if($belumMasukCount === 0)
                    <span class="kls-kpi-tag-green">{{ $totalTerpetakan }} / {{ $totalSiswaAktif }} Terpetakan ✓</span>
                @else
                    <span class="kls-kpi-tag-amber">{{ $totalTerpetakan }} / {{ $totalSiswaAktif }} Terpetakan</span>
                @endif
            </div>
        </div>
    </section>

    <section class="kls-toolbar">
        <div class="kls-tabs">
            <a href="{{ route('kesiswaan.kelas.index', ['fase' => 'semua']) }}"
               class="kls-tab-btn {{ $faseFilter === 'semua' ? 'active' : '' }}">
                Semua ({{ $totalRombel }})
            </a>
            <a href="{{ route('kesiswaan.kelas.index', ['fase' => 'fase_a']) }}"
               class="kls-tab-btn {{ $faseFilter === 'fase_a' ? 'active' : '' }}">
                Fase A (Kls 1–2)
            </a>
            <a href="{{ route('kesiswaan.kelas.index', ['fase' => 'fase_b']) }}"
               class="kls-tab-btn {{ $faseFilter === 'fase_b' ? 'active' : '' }}">
                Fase B (Kls 3–4)
            </a>
            <a href="{{ route('kesiswaan.kelas.index', ['fase' => 'fase_c']) }}"
               class="kls-tab-btn {{ $faseFilter === 'fase_c' ? 'active' : '' }}">
                Fase C (Kls 5–6)
            </a>
        </div>

        @if($canCreateKelas)
            <a href="{{ route('kesiswaan.kelas.create') }}" class="kls-btn-add">
                <i class="fa-solid fa-plus"></i>
                <span>Tambah Rombel Baru</span>
            </a>
        @endif
    </section>

    <section class="kls-cards-grid">
        @forelse($primaryRombel as $rmb)
            <article class="kls-card">
                <div>
                    <div class="kls-card-top">
                        <div class="kls-card-identity">
                            <div class="kls-code-box {{ $rmb->tema }}">{{ $rmb->kode_badge }}</div>
                            <div class="kls-card-title">
                                <strong>{{ $rmb->nama_kelas }} — Reguler</strong>
                                <span>{{ $rmb->sub_label }}</span>
                            </div>
                        </div>

                        <span class="kls-fase-badge {{ $rmb->tema }}">{{ $rmb->fase_kode }}</span>
                    </div>

                    <div class="kls-wali-box">
                        <span>Guru Kelas (Wali Kelas)</span>
                        <strong>{{ $rmb->nama_wali }}</strong>
                    </div>

                    <div class="kls-cap-meta">
                        <strong>Kapasitas: {{ $rmb->jml_siswa }} / {{ $rmb->kapasitas }} Siswa</strong>
                        <span>{{ $rmb->jml_laki }} L • {{ $rmb->jml_peremp }} P</span>
                    </div>

                    <div class="kls-progress-track">
                        <div class="kls-progress-fill {{ $rmb->tema }}" style="width: {{ $rmb->persen }}%;"></div>
                    </div>
                </div>

                <div class="kls-card-footer">
                    <a href="{{ route('kesiswaan.kelas.show', $rmb->id) }}" class="kls-link-anggota">
                        Anggota Rombel ›
                    </a>
                    @if($canUpdateKelas)
                        <a href="{{ route('kesiswaan.kelas.edit', $rmb->id) }}" class="kls-link-edit">
                            Edit Kelas
                        </a>
                    @endif
                </div>
            </article>
        @empty
            <div style="grid-column:1 / -1; background:#fff; border:1px solid #E2E8F0; border-radius:16px; padding:32px; text-align:center; color:#94A3B8;">
                Belum ada data rombongan belajar pada kategori fase ini.
            </div>
        @endforelse
    </section>

    @if($secondaryRombel->isNotEmpty())
        @php
            $kodeLainnya = $secondaryRombel->pluck('kode_badge')->implode(', ');
        @endphp
        <section class="kls-summary-panel">
            <div class="kls-summary-header">
                <h3>Ringkasan Rombongan Belajar Lainnya ({{ $kodeLainnya }})</h3>
                <p>Klik salah satu rombel di bawah untuk melihat daftar anggota siswa atau memindahkan siswa antar kelas</p>
            </div>

            <div class="kls-mini-grid">
                @foreach($secondaryRombel as $sec)
                    <a href="{{ route('kesiswaan.kelas.show', $sec->id) }}" class="kls-mini-card">
                        <div class="kls-mini-meta">
                            <strong>{{ $sec->nama_kelas }}</strong>
                            <span>Wali: {{ $sec->nama_wali }} • {{ $sec->jml_siswa }} Siswa</span>
                        </div>
                        <span class="kls-mini-action">Kelola ›</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

@endsection