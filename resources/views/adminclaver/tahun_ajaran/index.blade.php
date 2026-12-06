@extends('layouts.admin-claver')

@section('title', 'Tahun Ajaran & Kalender Akademik')
@section('page_title', 'Tahun Ajaran & Kalender Akademik')
@section('page_subtitle', 'Konfigurasi periode semester aktif, progres pekan efektif, dan arsip tahun pelajaran')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/tahun_ajaran/tahun_ajaran_index.css') }}">
@endpush

@section('content')
<div class="ta-page">

    {{-- NOTIFIKASI SUKSES / ERROR --}}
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

    @if($errors->any())
        <div style="background:#FEF2F2; border:1px solid #FECACA; color:#B91C1C; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13.5px;">
            <strong>Periksa kembali input Anda:</strong>
            <ul style="margin:6px 0 0 18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ==================== 1. HERO ACTIVE PERIOD BANNER ==================== --}}
    <section class="ta-hero-banner anim-fade-up" style="--delay: 0.04s;">
        <div class="hero-left">
            <div class="active-period-pill">
                <span class="dot-pulse"></span>
                <span>PERIODE AKTIF</span>
            </div>

            <h1>
                Tahun Ajaran {{ $taAktif->tahun ?? '2026/2027' }} — Semester {{ $taAktif->semester ?? 'Ganjil' }}
            </h1>

            <p class="hero-meta">
                Masa Pembelajaran:
                {{ $taAktif?->tanggal_mulai ? \Carbon\Carbon::parse($taAktif->tanggal_mulai)->translatedFormat('d F Y') : '13 Juli 2026' }}
                s.d.
                {{ $taAktif?->tanggal_selesai ? \Carbon\Carbon::parse($taAktif->tanggal_selesai)->translatedFormat('d F Y') : '19 Desember 2026' }}
                • Kepala Sekolah: {{ $kepalaSekolah ?? 'Rani Noviawati' }}
            </p>

            {{-- PROGRES KALENDER SEMESTER --}}
            <div class="hero-progress-wrap">
                <div class="progress-text-row">
                    <span>Progres Kalender Semester: Pekan ke-{{ $pekanBerjalan ?? 1 }} dari {{ $totalPekan ?? 23 }} Pekan Efektif</span>
                    <strong>{{ $persenPekan ?? 0 }}%</strong>
                </div>
                <div class="hero-progress-track">
                    <div class="hero-progress-fill" style="width: {{ $persenPekan ?? 0 }}%;"></div>
                </div>
            </div>
        </div>

        <div class="hero-right-actions">
            <a href="{{ route('adminclaver.tahun_ajaran.create') }}" class="btn-ta-white">
                <i class="fa-solid fa-plus"></i>
                <span>Tahun Ajaran Baru</span>
            </a>

            @if($taAktif)
                <a href="{{ route('adminclaver.tahun_ajaran.pengaturan') }}" class="btn-ta-outline">
                    Pengaturan Semester
                </a>
            @endif
        </div>
    </section>

    {{-- ==================== 2. WORKSPACE 2 KOLOM ==================== --}}
    <div class="ta-workspace">

        {{-- KOLOM KIRI: DAFTAR PERIODE TAHUN PELAJARAN --}}
        <div class="ta-left-column">
            <div class="section-bar anim-fade-up" style="--delay: 0.08s;">
                <h2>Daftar Periode Tahun Pelajaran</h2>
                <span>{{ $tahunAjaran->count() }} Periode Tersimpan</span>
            </div>

            <div class="period-cards-list">
                @forelse($tahunAjaran as $index => $ta)
                    @php
                        $shortYear  = preg_replace('/20(\d{2})\/20(\d{2})/', '$1/$2', $ta->tahun);
                        $isAktif    = (bool) $ta->is_aktif;
                        $isUpcoming = !$isAktif && $ta->tanggal_mulai && \Carbon\Carbon::parse($ta->tanggal_mulai)->isFuture();

                        $cardState  = $isAktif ? 'active' : ($isUpcoming ? 'upcoming' : 'finished');

                        $tglMulai   = $ta->tanggal_mulai ? \Carbon\Carbon::parse($ta->tanggal_mulai)->translatedFormat('d F Y') : '-';
                        $tglSelesai = $ta->tanggal_selesai ? \Carbon\Carbon::parse($ta->tanggal_selesai)->translatedFormat('d F Y') : '-';
                    @endphp

                    <article class="period-card {{ $cardState }} anim-fade-up" style="--delay: {{ 0.12 + ($index * 0.05) }}s;">
                        <div class="pc-top">
                            <div class="pc-left">
                                <div class="year-box {{ $cardState }}">
                                    <strong>{{ $shortYear }}</strong>
                                    <span>{{ strtoupper($ta->semester) }}</span>
                                </div>

                                <div class="pc-title-box">
                                    <div class="title-and-badge">
                                        <h3>Tahun Ajaran {{ $ta->tahun }} — Semester {{ $ta->semester }}</h3>

                                        @if($isAktif)
                                            <span class="state-pill active">Sedang Aktif</span>
                                        @elseif($isUpcoming)
                                            <span class="state-pill upcoming">Akan Datang</span>
                                        @else
                                            <span class="state-pill finished">Selesai</span>
                                        @endif
                                    </div>

                                    <p>
                                        {{ $tglMulai }} – {{ $tglSelesai }} •
                                        {{ $isAktif ? 'Kurikulum Merdeka' : ($isUpcoming ? 'Persiapan Jadwal & Rombel' : 'Arsip Semester ' . $ta->semester) }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="pc-footer">
                            <div class="pc-metrics">
                                @if($isAktif)
                                    <span>Siswa Aktif: <strong>{{ number_format($ta->jumlah_siswa ?: $totalSiswaAktif, 0, ',', '.') }}</strong></span>
                                    <span>Rombel: <strong>{{ $ta->jumlah_rombel ?: $totalRombelAktif }} Kelas</strong></span>
                                    <span>Pembagian Rapor: <strong class="text-teal">{{ $tglSelesai }}</strong></span>
                                @elseif($isUpcoming)
                                    <span>Estimasi Siswa: <strong>{{ number_format($totalSiswaAktif, 0, ',', '.') }}</strong></span>
                                    <span>Rombel: <strong>{{ $ta->jumlah_rombel ?: $totalRombelAktif }} Kelas</strong></span>
                                    <span>Status: <strong class="text-amber">Siap Diaktifkan</strong></span>
                                @else
                                    <span>Total Siswa: <strong>{{ number_format($ta->jumlah_siswa ?: $totalSiswaAktif, 0, ',', '.') }}</strong></span>
                                    <span>Rombel: <strong>{{ $ta->jumlah_rombel ?: $totalRombelAktif }} Kelas</strong></span>
                                    <span>Arsip Nilai: <strong>Terkunci</strong></span>
                                @endif
                            </div>

                            <div class="pc-action" style="display:flex; align-items:center; gap:8px;">
                                @if($isAktif)
                                    <a href="{{ route('adminclaver.tahun_ajaran.edit', $ta->id) }}" class="btn-pc teal">
                                        Kelola
                                    </a>
                                @elseif($isUpcoming)
                                    <form method="POST" action="{{ route('adminclaver.tahun_ajaran.aktifkan', $ta->id) }}" style="margin:0;">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-pc amber"
                                                onclick="return confirm('Aktifkan Tahun Ajaran {{ $ta->tahun }} Semester {{ $ta->semester }}?')">
                                            Aktifkan
                                        </button>
                                    </form>
                                    <a href="{{ route('adminclaver.tahun_ajaran.edit', $ta->id) }}" class="btn-pc neutral">
                                        Edit
                                    </a>
                                @else
                                    <a href="{{ route('adminclaver.tahun_ajaran.edit', $ta->id) }}" class="btn-pc neutral">
                                        Lihat Arsip
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="ta-empty-card">
                        <i class="fa-regular fa-calendar-xmark"></i>
                        <p>Belum ada data Tahun Ajaran yang tersimpan.</p>
                        <a href="{{ route('adminclaver.tahun_ajaran.create') }}" class="btn-pc teal">
                            + Tambah Tahun Ajaran
                        </a>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- KOLOM KANAN: AGENDA AKADEMIK TERDEKAT --}}
        <aside class="ta-right-column anim-fade-up" style="--delay: 0.16s;">

            <div class="side-card">
                <div class="side-card-head">
                    <h3>Agenda Akademik Terdekat</h3>
                    <p>Jadwal evaluasi & akhir semester aktif</p>
                </div>

                <div class="agenda-list">
                    @foreach($agendaList as $ag)
                        @php
                            $tglAg = \Carbon\Carbon::parse($ag['tanggal']);
                            $tema  = $ag['tema'] ?? 'teal';
                        @endphp
                        <div class="agenda-item {{ $tema }}" style="position:relative; padding-right:28px;">
                            <div class="date-badge {{ $tema }}">
                                <strong>{{ $tglAg->format('d') }}</strong>
                                <span>{{ strtoupper($tglAg->translatedFormat('M')) }}</span>
                            </div>
                            <div class="agenda-text">
                                <h4>{{ $ag['judul'] }}</h4>
                                <p>{{ $ag['keterangan'] }}</p>
                            </div>

                            <form method="POST"
                                  action="{{ route('adminclaver.tahun_ajaran.agenda.destroy', $ag['id']) }}"
                                  style="position:absolute; top:10px; right:10px; margin:0;"
                                  onsubmit="return confirm('Hapus agenda {{ $ag['judul'] }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Hapus Agenda" style="border:none; background:none; color:#94A3B8; cursor:pointer; font-size:13px; padding:2px 4px;">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>

                <button type="button"
                        class="btn-add-agenda"
                        id="openAgendaModalBtn"
                        style="width:100%; cursor:pointer;">
                    + Tambah Agenda Kalender
                </button>
            </div>

        </aside>

    </div>

</div>

{{-- ==================== MODAL TAMBAH AGENDA KALENDER ==================== --}}
<div id="agendaModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.52); backdrop-filter:blur(2px); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#ffffff; width:100%; max-width:450px; border-radius:16px; box-shadow:0 20px 45px rgba(15,23,42,0.18); overflow:hidden;">
        <div style="padding:18px 22px; border-bottom:1px solid #E2E8F0; display:flex; align-items:center; justify-content:space-between;">
            <h3 style="margin:0; font-size:16px; font-weight:700; color:#0F172A;">Tambah Agenda Kalender Akademik</h3>
            <button type="button" id="closeAgendaModalBtn" style="border:none; background:none; font-size:22px; line-height:1; color:#64748B; cursor:pointer;">&times;</button>
        </div>

        <form method="POST" action="{{ route('adminclaver.tahun_ajaran.agenda.store') }}">
            @csrf
            <div style="padding:20px 22px; display:flex; flex-direction:column; gap:14px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Judul Kegiatan / Evaluasi <span style="color:#DC2626;">*</span>
                    </label>
                    <input type="text"
                           name="judul"
                           required
                           placeholder="Contoh: Rapat Pleno Kenaikan Kelas"
                           style="width:100%; padding:10px 12px; border:1px solid #CBD5E1; border-radius:10px; font-size:13.5px;">
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                            Tanggal Pelaksanaan <span style="color:#DC2626;">*</span>
                        </label>
                        <input type="date"
                               name="tanggal"
                               value="{{ date('Y-m-d') }}"
                               required
                               style="width:100%; padding:10px 12px; border:1px solid #CBD5E1; border-radius:10px; font-size:13.5px;">
                    </div>

                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                            Kategori Warna
                        </label>
                        <select name="tema" style="width:100%; padding:10px 12px; border:1px solid #CBD5E1; border-radius:10px; font-size:13.5px; background:#fff;">
                            <option value="teal">Hijau / Teal (Ujian & PAS)</option>
                            <option value="blue">Biru (Input Nilai & Rapat)</option>
                            <option value="amber">Kuning / Amber (Rapor & Libur)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Keterangan / Peserta
                    </label>
                    <input type="text"
                           name="keterangan"
                           placeholder="Contoh: Seluruh Guru & Wali Kelas • Pukul 08.00 WIB"
                           style="width:100%; padding:10px 12px; border:1px solid #CBD5E1; border-radius:10px; font-size:13.5px;">
                </div>
            </div>

            <div style="padding:14px 22px; background:#F8FAFC; border-top:1px solid #E2E8F0; display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" id="cancelAgendaModalBtn" style="padding:9px 16px; border:1px solid #CBD5E1; background:#fff; color:#475569; font-weight:600; font-size:13px; border-radius:10px; cursor:pointer;">
                    Batal
                </button>
                <button type="submit" style="padding:9px 18px; border:none; background:#0F766E; color:#fff; font-weight:600; font-size:13px; border-radius:10px; cursor:pointer;">
                    Simpan Agenda
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal     = document.getElementById('agendaModal');
    const openBtn   = document.getElementById('openAgendaModalBtn');
    const closeBtn  = document.getElementById('closeAgendaModalBtn');
    const cancelBtn = document.getElementById('cancelAgendaModalBtn');

    openBtn?.addEventListener('click', () => {
        if (modal) modal.style.display = 'flex';
    });

    [closeBtn, cancelBtn].forEach(btn => {
        btn?.addEventListener('click', () => {
            if (modal) modal.style.display = 'none';
        });
    });

    modal?.addEventListener('click', (e) => {
        if (e.target === modal) modal.style.display = 'none';
    });
});
</script>
@endpush