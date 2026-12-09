<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:x="urn:schemas-microsoft-com:office:excel"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            font-family: Calibri, Arial, sans-serif;
            font-size: 11pt;
        }
        th {
            background-color: #0f766e;
            color: #ffffff;
            font-weight: bold;
            border: 1px solid #0f172a;
            padding: 8px;
            text-align: left;
        }
        td {
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
            vertical-align: top;
        }
        .title-row td {
            border: none;
            font-weight: bold;
            font-size: 13pt;
            padding: 4px 0;
        }
        .meta-row td {
            border: none;
            font-size: 10pt;
            color: #334155;
            padding: 2px 0 8px;
        }
        .num-col {
            text-align: center;
            mso-number-format: "\@";
        }
        .text-col {
            mso-number-format: "\@";
        }
    </style>
</head>
<body>
    <table>
        <tr class="title-row">
            <td colspan="5">{{ strtoupper($judulLaporan) }}</td>
        </tr>
        <tr class="meta-row">
            <td colspan="5">Periode: {{ $periode }} | {{ $cakupanText }}</td>
        </tr>
        <thead>
            <tr>
                <th style="width: 45px; text-align: center;">No</th>
                <th style="width: 240px;">Nama Lengkap PTK</th>
                <th style="width: 220px;">NIP / NUPTK</th>
                <th style="width: 180px;">Status / Gol</th>
                <th style="width: 360px;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($barisLaporan as $index => $row)
                <tr>
                    <td class="num-col">{{ $index + 1 }}</td>
                    <td class="text-col">{{ data_get($row, 'nama', '-') }}</td>
                    <td class="text-col">{{ data_get($row, 'identitas', '-') }}</td>
                    <td class="text-col">{{ data_get($row, 'status_gol', '-') }}</td>
                    <td class="text-col">{{ data_get($row, 'keterangan', '-') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center;">Tidak ada data laporan untuk ditampilkan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>