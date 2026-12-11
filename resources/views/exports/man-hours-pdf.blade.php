<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle ?? 'LAPORAN RIWAYAT MAN HOURS & MANPOWER' }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 8mm 14mm 8mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 8.5pt;
            color: #1e293b;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }

        /* Header Laporan */
        .report-header {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.5px solid #087c68;
            margin-bottom: 8px;
        }
        .report-header td {
            vertical-align: bottom;
            padding-bottom: 6px;
        }
        .org-badge {
            font-size: 8pt;
            font-weight: bold;
            color: #087c68;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .sys-subtitle {
            font-size: 8pt;
            color: #475569;
            margin-bottom: 4px;
        }
        .doc-title {
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin: 0;
        }
        .print-meta {
            text-align: right;
            font-size: 7.5pt;
            color: #475569;
            line-height: 1.45;
        }
        .print-meta strong {
            color: #0f172a;
        }

        /* Info & Ringkasan Periode */
        .summary-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .summary-grid td {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 5px 8px;
            vertical-align: middle;
        }
        .sum-label {
            font-size: 7pt;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
            display: block;
            margin-bottom: 1px;
        }
        .sum-val {
            font-size: 9.5pt;
            font-weight: bold;
            color: #0f172a;
        }
        .sum-val-accent {
            font-size: 10pt;
            font-weight: bold;
            color: #087c68;
        }

        /* Tabel Data Proporsional Tanpa Terpotong */
        @php
            $headers = !empty($companyHeaders) && is_array($companyHeaders)
                ? $companyHeaders
                : ['GDE (Only)', 'KODIPA', 'JOTRE (Only)', 'ADP', 'SOKKO', 'BISMO', 'WCP', 'TDP', 'PJSE', 'Rentokil', 'PMC', 'Bhumi Phala'];
            $colCount = count($headers);
            $isDense = $colCount > 14;
            $isVeryDense = $colCount > 18;
            $thFont = $isVeryDense ? '5.4pt' : ($isDense ? '6pt' : '6.8pt');
            $tdFont = $isVeryDense ? '6pt' : ($isDense ? '6.5pt' : '7.2pt');
            $cellPad = $isVeryDense ? '3px 1.5px' : ($isDense ? '3.5px 2px' : '4px 3px');
            $companyWidthPct = $colCount > 0 ? round(73 / $colCount, 2) : 6;
        @endphp

        .data-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-top: 2px;
        }
        .data-table thead {
            display: table-header-group;
        }
        .data-table tfoot {
            display: table-row-group;
        }
        .data-table tr {
            page-break-inside: avoid;
        }
        .data-table th {
            background-color: #087c68;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
            padding: {{ $cellPad }};
            border: 1px solid #065f50;
            font-size: {{ $thFont }};
            line-height: 1.15;
            word-wrap: break-word;
            overflow-wrap: break-word;
            vertical-align: middle;
        }
        .data-table td {
            padding: {{ $cellPad }};
            border: 1px solid #cbd5e1;
            font-size: {{ $tdFont }};
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .data-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .data-table tfoot td {
            background-color: #ecfdf5;
            border-top: 2px solid #087c68;
            font-weight: bold;
            color: #0f172a;
            padding: 4.5px 3px;
            font-size: {{ $tdFont }};
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .text-teal { color: #087c68; }
        .text-muted { color: #64748b; }
        .num-zero { color: #94a3b8; }
    </style>
</head>
<body>
    <!-- Header Laporan -->
    <table class="report-header">
        <tr>
            <td style="width: 68%;">
                <div class="org-badge">HSSE MANAJEMEN</div>
                <div class="sys-subtitle">Safe Guard Monitoring System &bull; Project Manajemen Geodipa Unit Dieng 2</div>
                <h1 class="doc-title">{{ $reportTitle ?? 'LAPORAN RIWAYAT MAN HOURS & MANPOWER' }}</h1>
            </td>
            <td style="width: 32%;" class="print-meta">
                <div>Tanggal Cetak: <strong>{{ $generatedAt ?? now()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i') }} WIB</strong></div>
                <div>Dicetak Oleh: <strong>{{ $userName ?? (auth()->user()->name ?? 'Administrator') }}</strong></div>
                <div>Perusahaan / Filter: <strong>{{ $unitFilter ?? 'Semua Perusahaan' }}</strong></div>
            </td>
        </tr>
    </table>

    <!-- Ringkasan Periode, Total Pekerja, & Total Man Hours -->
    <table class="summary-grid">
        <tr>
            <td style="width: 34%;">
                <span class="sum-label">Periode Laporan</span>
                <span class="sum-val">{{ $periodLabel ?? 'Semua Periode' }}</span>
            </td>
            <td style="width: 22%;">
                <span class="sum-label">Jumlah Hari Tercatat</span>
                <span class="sum-val">{{ number_format(count($historyRows ?? []), 0, ',', '.') }} Hari</span>
            </td>
            <td style="width: 22%;">
                <span class="sum-label">Total Pekerja (Periode)</span>
                <span class="sum-val">{{ number_format($totalWorkers ?? 0, 0, ',', '.') }} Orang</span>
            </td>
            <td style="width: 22%;">
                <span class="sum-label">Total Man Hours (Periode)</span>
                <span class="sum-val-accent">{{ number_format($totalManHours ?? 0, 0, ',', '.') }} Jam</span>
            </td>
        </tr>
    </table>

    <!-- Ringkasan GDE & Non-GDE -->
    <table class="summary-grid" style="margin-top: -4px;">
        <tr>
            <td style="width: 25%;">
                <span class="sum-label">Total Man Hours (GDE)</span>
                <span class="sum-val-accent">{{ number_format($totalManHoursGde ?? 0, 0, ',', '.') }} Jam</span>
            </td>
            <td style="width: 25%;">
                <span class="sum-label">Total Man Hours (Non-GDE)</span>
                <span class="sum-val-accent">{{ number_format($totalManHoursNonGde ?? 0, 0, ',', '.') }} Jam</span>
            </td>
            <td style="width: 25%;">
                <span class="sum-label">Total Pekerja (GDE)</span>
                <span class="sum-val">{{ number_format($totalWorkersGde ?? 0, 0, ',', '.') }} Orang</span>
            </td>
            <td style="width: 25%;">
                <span class="sum-label">Total Pekerja (Non-GDE)</span>
                <span class="sum-val">{{ number_format($totalWorkersNonGde ?? 0, 0, ',', '.') }} Orang</span>
            </td>
        </tr>
    </table>

    <!-- Tabel Data Riwayat Man Hours & Manpower -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 2.5%;">No</th>
                <th style="width: 6.5%;">Tanggal</th>
                @foreach($headers as $cHeader)
                    <th style="width: {{ $companyWidthPct }}%;">{{ $cHeader }}</th>
                @endforeach
                <th style="width: 5.5%;">Total Pekerja (Org)</th>
                <th style="width: 4.5%;">Jam Kerja</th>
                <th style="width: 8%;">Total Man Hours (Jam)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($historyRows as $index => $row)
                <tr>
                    <td class="text-center text-muted">{{ $index + 1 }}</td>
                    <td class="text-center text-bold">{{ $row['date_formatted'] }}</td>
                    @foreach($headers as $cHeader)
                        @php $wVal = (int) ($row['units'][$cHeader] ?? 0); @endphp
                        <td class="text-center {{ $wVal === 0 ? 'num-zero' : '' }}">
                            {{ number_format($wVal, 0, ',', '.') }}
                        </td>
                    @endforeach
                    <td class="text-right text-bold">{{ number_format($row['total_workers'] ?? 0, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($row['hours_per_worker'] ?? 8, 1, ',', '.') }}</td>
                    <td class="text-right text-bold text-teal">{{ number_format($row['total_man_hours'] ?? 0, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) + 5 }}" class="text-center" style="padding: 18px; color: #64748b;">
                        Tidak ada data Man Hours &amp; Manpower pada periode yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if(count($historyRows ?? []) > 0)
            <tfoot>
                <tr>
                    <td colspan="{{ count($headers) + 2 }}" class="text-right">TOTAL KESELURUHAN PERIODE ({{ strtoupper($periodLabel ?? 'SEMUA PERIODE') }}):</td>
                    <td class="text-right">{{ number_format($totalWorkers ?? 0, 0, ',', '.') }} Org</td>
                    <td class="text-right">-</td>
                    <td class="text-right text-teal">{{ number_format($totalManHours ?? 0, 0, ',', '.') }} Jam</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->get_font("Helvetica", "normal");
            $size = 7.5;
            $color = array(0.42, 0.48, 0.56);
            $y = $pdf->get_height() - 22;
            $pdf->page_text(24, $y, "Safe Guard Monitoring System | HSSE Manajemen - Project Manajemen Geodipa Unit Dieng 2", $font, $size, $color);
            $pdf->page_text($pdf->get_width() - 120, $y, "Halaman {PAGE_NUM} dari {PAGE_COUNT}", $font, $size, $color);
        }
    </script>
</body>
</html>
