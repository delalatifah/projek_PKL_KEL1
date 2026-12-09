@extends('layouts.admin-claver')

@section('title', 'Tahun Ajaran & Kalender Akademik')
@section('page_title', 'Tahun Ajaran & Kalender Akademik')
@section('page_subtitle', 'Tetapkan tahun pelajaran aktif, rentang kalender akademik, dan sinkronisasi lintas modul')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/claver/tahun_ajaran/tahun_ajaran_index.css') }}">
    <style>
        .ta-sync-banner {
            background: #F0FDFA;
            border: 1px solid #99F6E4;
            border-radius: 16px;
            padding: 20px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .ta-sync-eyebrow {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #0F766E;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .ta-sync-title {
            margin: 0 0 4px;
            font-size: 20px;
            font-weight: 800;
            color: #0F172A;
        }
        .ta-sync-sub {
            margin: 0 0 6px;
            font-size: 13px;
            color: #334155;
        }
        .ta-sync-meta {
            margin: 0;
            font-size: 12.5px;
            font-weight: 600;
            color: #0F766E;
        }
        .ta-sync-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 190px;
        }
        .ta-btn-teal {
            background: #0F766E;
            color: #FFFFFF;
            border: 1px solid #0F766E;
            padding: 9px 14px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
        }
        .ta-btn-teal:hover {
            background: #115E59;
            color: #FFFFFF;
        }
        .ta-btn-light {
            background: #FFFFFF;
            color: #0F766E;
            border: 1px solid #CBD5E1;
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
        }
        .ta-btn-light:hover {
            background: #F8FAFC;
        }
        .ta-list-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 20px 24px;
            margin-bottom: 20px;
        }
        .ta-list-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }
        .ta-list-head h2 {
            margin: 0 0 2px;
            font-size: 16px;
            font-weight: 800;
            color: #0F172A;
        }
        .ta-list-head p {
            margin: 0;
            font-size: 12.5px;
            color: #64748B;
        }
        .ta-search-box {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .ta-search-input {
            padding: 8px 12px;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            font-size: 13px;
            min-width: 210px;
            color: #0F172A;
        }
        .ta-table-wrap {
            width: 100%;
            overflow-x: auto;
        }
        .ta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .ta-table th {
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #64748B;
            padding: 10px 12px;
            border-bottom: 1px solid #E2E8F0;
        }
        .ta-table td {
            padding: 14px 12px;
            border-bottom: 1px solid #F1F5F9;
            vertical-align: middle;
            color: #1E293B;
        }
        .ta-badge-aktif {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #DCFCE7;
            color: #15803D;
            font-size: 11.5px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
        }
        .ta-badge-terjadwal {
            display: inline-flex;
            align-items: center;
            background: #FEF3C7;
            color: #B45309;
            font-size: 11.5px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
        }
        .ta-badge-selesai {
            display: inline-flex;
            align-items: center;
            background: #F1F5F9;
            color: #475569;
            font-size: 11.5px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
        }
        .ta-note-amber {
            margin-top: 14px;
            background: #FFFBEB;
            border: 1px solid #FDE68A;
            color: #92400E;
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 12px;
            line-height: 1.5;
        }
        .ta-bottom-grid {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 20px;
        }
        @media (max-width: 900px) {
            .ta-bottom-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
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

    @php
        $tglMulaiAktif   = $taAktif?->tanggal_mulai ? \Carbon\Carbon::parse($taAktif->tanggal_mulai)->translatedFormat('d M Y') : '28 Jul 2026';
        $tglSelesaiAktif = $taAktif?->tanggal_selesai ? \Carbon\Carbon::parse($taAktif->tanggal_selesai)->translatedFormat('d M Y') : '26 Jul 2027';
        $jumlahGtkAktif  = \Illuminate\Support\Facades\Schema::hasTable('guru') ? \Illuminate\Support\Facades\DB::table('guru')->count() : 0;
    @endphp

    {{-- 1. BANNER TAHUN AJARAN AKTIF (SELARAS DENGAN KESISWAAN) --}}
    <section class="ta-sync-banner">
        <div>
            <div class="ta-sync-eyebrow">
                <span class="dot-pulse"></span>
                <span>TAHUN AJARAN AKTIF SAAT INI</span>
            </div>

            <h1 class="ta-sync-title">
                Tahun Pelajaran {{ $taAktif->tahun ?? '2026/2027' }} — Semester {{ $taAktif->semester ?? 'Ganjil' }}
            </h1>

            <p class="ta-sync-sub">
                Periode Efektif: <strong>{{ $tglMulaiAktif }} – {{ $tglSelesaiAktif }}</strong> • Kurikulum Merdeka (Fase A, B, C) • Kepala Sekolah: {{ $kepalaSekolah ?? 'Rani Noviawati' }}
            </p>

            <p class="ta-sync-meta">
                Terhubung dengan {{ $totalRombelAktif ?? 6 }} Rombongan Belajar SD, {{ number_format($totalSiswaAktif ?? 0, 0, ',', '.') }} Peserta Didik Aktif, dan {{ $jumlahGtkAktif }} GTK (Kesiswaan, Kepegawaian &amp; Admin)
            </p>

            <div style="margin-top:12px; max-width:520px;">
                <div style="display:flex; justify-content:space-between; font-size:12px; color:#0F766E; font-weight:600; margin-bottom:4px;">
                    <span>Progres Kalender: Pekan ke-{{ $pekanBerjalan ?? 1 }} dari {{ $totalPekan ?? 23 }} Pekan Efektif</span>
                    <span>{{ $persenPekan ?? 0 }}%</span>
                </div>
                <div style="height:6px; background:#CCFBF1; border-radius:999px; overflow:hidden;">
                    <div style="height:100%; width:{{ $persenPekan ?? 0 }}%; background:#0F766E; border-radius:999px;"></div>
                </div>
            </div>
        </div>

        <div class="ta-sync-actions">
            <a href="{{ route('adminclaver.tahun_ajaran.create') }}" class="ta-btn-teal">
                <i class="fa-solid fa-plus"></i>
                <span>Buat Tahun Ajaran Baru</span>
            </a>

            @if($taAktif)
                <a href="{{ route('adminclaver.tahun_ajaran.pengaturan') }}" class="ta-btn-light">
                    Ubah Pengaturan Semester
                </a>
            @endif
        </div>
    </section>

    {{-- 2. DAFTAR TAHUN PELAJARAN & RIWAYAT SEMESTER --}}
    <section class="ta-list-card">
        <div class="ta-list-head">
            <div>
                <h2>Daftar Tahun Pelajaran &amp; Riwayat Semester SD</h2>
                <p>Hanya satu semester yang dapat berstatus Aktif. Perubahan di sini otomatis tersinkron ke modul Kesiswaan.</p>
            </div>

            <div class="ta-search-box">
                <input type="text" id="taSearchInput" class="ta-search-input" placeholder="Cari tahun pelajaran..." onkeyup="filterTaTable()">
                <button type="button" class="ta-btn-light" onclick="resetTaTable()">Reset</button>
            </div>
        </div>

        <div class="ta-table-wrap">
            <table class="ta-table" id="taDaftarTable">
                <thead>
                    <tr>
                        <th>TAHUN PELAJARAN</th>
                        <th>SEMESTER</th>
                        <th>RENTANG TANGGAL</th>
                        <th>DATA TERKAIT</th>
                        <th>STATUS</th>
                        <th style="text-align:right;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tahunAjaran as $ta)
                        @php
                            $isAktif    = (bool) $ta->is_aktif;
                            $isUpcoming = !$isAktif && $ta->tanggal_mulai && \Carbon\Carbon::parse($ta->tanggal_mulai)->isFuture();
                            $tglMulai   = $ta->tanggal_mulai ? \Carbon\Carbon::parse($ta->tanggal_mulai)->translatedFormat('d M Y') : '-';
                            $tglSelesai = $ta->tanggal_selesai ? \Carbon\Carbon::parse($ta->tanggal_selesai)->translatedFormat('d M Y') : '-';
                            $jmlSiswa   = $ta->jumlah_siswa ?: ($totalSiswaAktif ?? 0);
                            $jmlRombel  = $ta->jumlah_rombel ?: ($totalRombelAktif ?? 0);
                            $semNum     = strtolower((string) $ta->semester) === 'genap' ? '2' : '1';
                        @endphp
                        <tr class="ta-row" data-search="{{ strtolower($ta->tahun . ' ' . $ta->semester) }}">
                            <td>
                                <strong style="color:#0F172A; font-size:13.5px;">TA {{ $ta->tahun }}</strong><br>
                                <span style="font-size:11.5px; color:#64748B;">Semester {{ $ta->semester }}</span>
                            </td>
                            <td style="font-weight:600;">
                                {{ $ta->semester }} ({{ $semNum }})
                            </td>
                            <td>
                                {{ $tglMulai }} – {{ $tglSelesai }}
                            </td>
                            <td style="font-weight:600; color:#334155;">
                                {{ $jmlRombel }} Rombel • {{ number_format($jmlSiswa, 0, ',', '.') }} Siswa
                            </td>
                            <td>
                                @if($isAktif)
                                    <span class="ta-badge-aktif">Aktif &#10003;</span>
                                @elseif($isUpcoming)
                                    <span class="ta-badge-terjadwal">Terjadwal</span>
                                @else
                                    <span class="ta-badge-selesai">Selesai / Arsip</span>
                                @endif
                            </td>
                           <td style="text-align:right;">
    <div style="display:inline-flex; align-items:center; gap:8px;">
        @if(!$isAktif)
            {{-- Jika belum aktif: Hanya tampilkan tombol Aktifkan saja --}}
            <form method="POST" action="{{ route('adminclaver.tahun_ajaran.aktifkan', $ta->id) }}" style="margin:0;">
                @csrf
                @method('PATCH')
                <button type="submit"
                        class="ta-btn-teal"
                        style="padding:6px 12px; font-size:12px;"
                        onclick="return confirm('Aktifkan Tahun Ajaran {{ $ta->tahun }} Semester {{ $ta->semester }}?')">
                    Aktifkan
                </button>
            </form>
        @else
            {{-- Jika sedang aktif: Tampilkan tombol Edit • Kelola --}}
            <a href="{{ route('adminclaver.tahun_ajaran.edit', $ta->id) }}"
               style="color:#0F766E; font-weight:700; font-size:12.5px; text-decoration:none;">
                Edit • Kelola
            </a>
        @endif
    </div>
</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center; padding:28px; color:#64748B;">
                                Belum ada data Tahun Ajaran yang tersimpan. Klik <strong>Buat Tahun Ajaran Baru</strong> untuk menambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="ta-note-amber">
            <strong>Catatan Pengelolaan Tahun Ajaran Baru:</strong> Saat beralih dari Semester Genap ke Tahun Ajaran baru (misal TA 2027/2028 Ganjil), pastikan proses Kelulusan Kelas 6 dan Kenaikan Kelas 1–5 telah dijalankan pada modul Kesiswaan agar perpindahan rombel siswa tercatat rapi.
        </div>
    </section>

    {{-- 3. RINGKASAN & AGENDA AKADEMIK TERDEKAT --}}
    <div class="ta-bottom-grid">
        <section class="ta-list-card" style="margin-bottom:0;">
            <div class="ta-list-head" style="margin-bottom:10px;">
                <div>
                    <h2>Integrasi Data Lintas Modul</h2>
                    <p>Sumber data tunggal Tahun Ajaran untuk Admin, Kesiswaan, dan Kepegawaian</p>
                </div>
            </div>
            <ul style="margin:0; padding-left:18px; color:#334155; font-size:13px; line-height:1.7;">
                <li><strong>Modul Kesiswaan:</strong> Membaca tahun ajaran aktif secara otomatis untuk rekap rombel, kenaikan kelas, mutasi, dan laporan bulanan.</li>
                <li><strong>Modul Kepegawaian:</strong> Menyelaraskan periode tugas wali kelas dan kalender semester berjalan.</li>
                <li><strong>Penguncian Semester Lama:</strong> Semester sebelumnya tetap tersimpan sebagai arsip saat periode baru diaktifkan.</li>
            </ul>
        </section>

        <aside class="side-card" style="margin:0;">
            <div class="side-card-head">
                <h3>Agenda Akademik Terdekat</h3>
                <p>Jadwal evaluasi &amp; akhir semester aktif</p>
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
        </aside>
    </div>

</div>

{{-- MODAL TAMBAH AGENDA KALENDER --}}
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
                            <option value="teal">Hijau / Teal (Ujian &amp; PAS)</option>
                            <option value="blue">Biru (Input Nilai &amp; Rapat)</option>
                            <option value="amber">Kuning / Amber (Rapor &amp; Libur)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:6px;">
                        Keterangan / Peserta
                    </label>
                    <input type="text"
                           name="keterangan"
                           placeholder="Contoh: Seluruh Guru &amp; Wali Kelas • Pukul 08.00 WIB"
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
function filterTaTable() {
    const q = (document.getElementById('taSearchInput')?.value || '').toLowerCase().trim();
    document.querySelectorAll('#taDaftarTable tbody tr.ta-row').forEach(tr => {
        const hay = tr.getAttribute('data-search') || '';
        tr.style.display = (!q || hay.includes(q)) ? '' : 'none';
    });
}

function resetTaTable() {
    const input = document.getElementById('taSearchInput');
    if (input) input.value = '';
    filterTaTable();
}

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