<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $record['is_lulus'] ? 'Arsip Ijazah & Kelulusan' : 'Surat Keterangan Lulus (SKL)' }} — {{ $record['nama_lengkap'] }}</title>
    <style>
        body { font-family: 'Times New Roman', serif; color: #111; margin: 36px auto; max-width: 720px; line-height: 1.6; padding: 0 18px; }
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 24px;
            padding: 12px 16px;
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 15px;
            background: #FFFFFF;
            color: #334155;
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
        }
        .btn-back:hover { background: #F1F5F9; }
        .btn-print {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            background: #0F766E;
            color: #FFFFFF;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-print:hover { background: #0D5E58; }
        .kop { text-align: center; border-bottom: 3px double #111; padding-bottom: 12px; margin-bottom: 24px; }
        .kop h2 { margin: 0; font-size: 18px; text-transform: uppercase; }
        .kop p { margin: 2px 0; font-size: 13px; }
        .judul { text-align: center; margin-bottom: 22px; }
        .judul h3 { margin: 0; text-decoration: underline; font-size: 16px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin: 14px 0; }
        td { padding: 5px 4px; vertical-align: top; }
        .ttd { margin-top: 42px; float: right; width: 270px; text-align: left; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 20px auto; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <a href="{{ route('kesiswaan.kelulusan.index') }}" class="btn-back">
            &larr; Kembali ke Kelulusan &amp; Alumni
        </a>

        <div style="display:flex; gap:8px;">
            <a href="{{ route('kesiswaan.kelulusan.show', $record['id']) }}" class="btn-back">
                Edit / Detail
            </a>
            <button onclick="window.print()" class="btn-print">
                Cetak Dokumen (PDF)
            </button>
        </div>
    </div>

    <div class="kop">
        <h2>Pemerintah Kabupaten • Dinas Pendidikan</h2>
        <h2>Sekolah Dasar (SD) Claver</h2>
        <p>{{ $record['ta_label'] }} • Kurikulum Merdeka Sekolah Dasar</p>
    </div>

    <div class="judul">
        <h3>{{ $record['is_lulus'] ? 'Surat Keterangan Telah Lulus & Arsip Ijazah' : 'Surat Keterangan Lulus (SKL) Sementara' }}</h3>
        <p style="margin:4px 0; font-size:13px;">Nomor Seri Ijazah / SKL: {{ $record['no_ijazah'] ?: '421.2/SKL-SD/' . $record['tahun_lulus'] }}</p>
    </div>

    <p>Yang bertanda tangan di bawah ini Kepala Sekolah Dasar Claver menerangkan bahwa:</p>

    <table>
        <tr><td style="width:200px;">Nama Peserta Didik</td><td>: <strong>{{ $record['nama_lengkap'] }}</strong></td></tr>
        <tr><td>NIS / NISN</td><td>: {{ $siswa->nis ?? '-' }} / {{ $record['nisn'] }}</td></tr>
        <tr><td>Tempat, Tanggal Lahir</td><td>: {{ $siswa->tempat_lahir ?? '-' }}, {{ !empty($siswa->tanggal_lahir) ? \Carbon\Carbon::parse($siswa->tanggal_lahir)->translatedFormat('d F Y') : '-' }}</td></tr>
        <tr><td>Rombongan Belajar Asal</td><td>: {{ $record['nama_kelas'] }}</td></tr>
        <tr><td>Status Kelulusan</td><td>: <strong>{{ $record['is_lulus'] ? 'LULUS / TAMAT BELAJAR SD' : 'CALON LULUSAN KELAS VI' }}</strong></td></tr>
        <tr><td>Tanggal Kelulusan</td><td>: {{ \Carbon\Carbon::parse($record['tanggal_lulus'])->translatedFormat('d F Y') }}</td></tr>
        <tr><td>Sekolah Lanjutan Tujuan</td><td>: {{ $record['sekolah_lanjutan'] }}</td></tr>
    </table>

    <p>Demikian surat keterangan ini dibuat dengan sebenar-benarnya untuk dipergunakan sebagai syarat pendaftaran ke jenjang pendidikan menengah pertama (SMP/MTs) maupun keperluan administrasi lainnya.</p>

    <div class="ttd">
        <p>Ciamis, {{ \Carbon\Carbon::parse($record['tanggal_lulus'])->translatedFormat('d F Y') }}<br>Kepala Sekolah,</p>
        <br><br><br>
        <p>
            <strong><u>{{ $kepsek['nama'] ?? '___________________________' }}</u></strong><br>
            NIP. {{ $kepsek['nip'] ?? '..............................' }}
        </p>
    </div>
</body>
</html>