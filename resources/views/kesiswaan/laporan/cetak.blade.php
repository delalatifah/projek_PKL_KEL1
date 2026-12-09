<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judulDoc }} - {{ $labelBulan }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #0F172A; margin: 24px; background: #F8FAFC; }
        .sheet { max-width: 960px; margin: 0 auto; background: #FFFFFF; padding: 32px; border: 1px solid #E2E8F0; border-radius: 12px; }
        .no-print { margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
        .btn-print { background: #0F766E; color: #FFFFFF; border: none; padding: 9px 16px; border-radius: 8px; font-weight: 700; cursor: pointer; }
        .btn-back { background: #E2E8F0; color: #1E293B; text-decoration: none; padding: 9px 14px; border-radius: 8px; font-weight: 700; font-size: 13px; }
        .kop { text-align: center; border-bottom: 3px solid #0F766E; padding-bottom: 14px; margin-bottom: 20px; }
        .kop h1 { margin: 0; font-size: 19px; text-transform: uppercase; letter-spacing: 0.5px; }
        .kop p { margin: 4px 0 0; font-size: 12.5px; color: #475569; }
        .doc-title { text-align: center; margin-bottom: 18px; }
        .doc-title h2 { margin: 0; font-size: 15.5px; text-decoration: underline; }
        .doc-title p { margin: 4px 0 0; font-size: 12.5px; color: #475569; }
        .kpi-strip { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 18px; }
        .kpi-box { border: 1px solid #CBD5E1; border-radius: 8px; padding: 10px 12px; background: #F8FAFC; }
        .kpi-box span { display: block; font-size: 11px; color: #64748B; }
        .kpi-box strong { font-size: 15px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 12.5px; }
        th, td { border: 1px solid #CBD5E1; padding: 8px 10px; text-align: left; }
        th { background: #F0FDFA; color: #0F766E; font-weight: 700; }
        .center { text-align: center; }
        .ttd-wrap { margin-top: 34px; display: flex; justify-content: flex-end; }
        .ttd-box { width: 250px; text-align: center; font-size: 12.5px; }
        .ttd-space { height: 64px; }
        @media print {
            body { background: #FFFFFF; margin: 0; }
            .sheet { border: none; border-radius: 0; padding: 0; max-width: 100%; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="no-print">
            <a href="{{ route('kesiswaan.laporan.index', ['bulan' => $bulanReq]) }}" class="btn-back">&larr; Kembali ke Laporan</a>
            <button type="button" onclick="window.print()" class="btn-print">Cetak / Simpan PDF</button>
        </div>

        <div class="kop">
            <h1>SEKOLAH DASAR CLAVER</h1>
            <p>Dokumen Resmi Administrasi &amp; Statistik Kesiswaan • Tahun Ajaran {{ $periodeStr }} ({{ $semLabel }})</p>
        </div>

        <div class="doc-title">
            <h2>{{ $judulDoc }}</h2>
            <p>Periode Bulan: {{ $labelBulan }} • Dicetak: {{ now()->translatedFormat('d F Y') }}</p>
        </div>

        <div class="kpi-strip">
            <div class="kpi-box">
                <span>Total Siswa Aktif</span>
                <strong>{{ $totalSiswa }} Siswa</strong>
            </div>
            <div class="kpi-box">
                <span>Laki-Laki / Perempuan</span>
                <strong>{{ $jmlL }} L / {{ $jmlP }} P</strong>
            </div>
            <div class="kpi-box">
                <span>Jumlah Rombel</span>
                <strong>{{ $jmlRombel }} Kelas (Rata-rata {{ $rataRombel }})</strong>
            </div>
            <div class="kpi-box">
                <span>Penerima PIP &amp; Alumni</span>
                <strong>{{ $penerimaPipCount }} PIP • {{ $alumniCount }} Alumni</strong>
            </div>
        </div>

        @if(($isPaket ?? false) || $jenis === 'rombel' || $jenis === 'lpb')
            <table>
                <thead>
                    <tr>
                        <th class="center" style="width:45px;">No</th>
                        <th>Nama Rombel</th>
                        <th class="center">Tingkat</th>
                        <th>Wali Kelas</th>
                        <th class="center">Jumlah Siswa</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rombelRows as $idx => $r)
                        <tr>
                            <td class="center">{{ $idx + 1 }}</td>
                            <td>{{ $r['nama_kelas'] }}</td>
                            <td class="center">Kelas {{ $r['tingkat'] }}</td>
                            <td>{{ $r['wali_kelas'] }}</td>
                            <td class="center">{{ $r['jumlah'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="center">Belum ada data rombel.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @else
            <table>
                <thead>
                    <tr>
                        <th class="center" style="width:45px;">No</th>
                        <th>Nama Peserta Didik</th>
                        <th class="center">NIS / NISN</th>
                        <th class="center">JK</th>
                        <th>Informasi Tambahan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($siswaAktifCol as $idx => $s)
                        <tr>
                            <td class="center">{{ $idx + 1 }}</td>
                            <td>{{ $s->nama_lengkap }}</td>
                            <td class="center">{{ $s->nis ?? '-' }} / {{ $s->nisn ?? '-' }}</td>
                            <td class="center">{{ $jkMap[$s->id_jenis_kelamin] ?? '-' }}</td>
                            <td>
                                @if($jenis === 'pip')
                                    {{ $s->nomor_kip ?: (!empty($s->layak_pip) ? 'Layak PIP' : 'Non-PIP') }}
                                @elseif($jenis === 'buku_induk')
                                    NIK: {{ $s->nik ?? '-' }} • Wali: {{ $s->nama_ayah ?: ($s->nama_ibu ?: ($s->nama_wali ?: '-')) }}
                                @else
                                    Status: {{ $s->status }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="center">Belum ada data peserta didik.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        <div class="ttd-wrap">
            <div class="ttd-box">
                <p style="margin:0;">Mengetahui,</p>
                <p style="margin:2px 0 0; font-weight:700;">Kepala Sekolah</p>
                <div class="ttd-space"></div>
                <p style="margin:0; font-weight:700; text-decoration:underline;">{{ $kepsek['nama'] }}</p>
                <p style="margin:2px 0 0; font-size:11.5px; color:#475569;">NIP. {{ $kepsek['nip'] }}</p>
            </div>
        </div>
    </div>
</body>
</html>