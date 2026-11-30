<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'Laporan Daily Work - HSSE Manajemen' }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 10mm 14mm 10mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 8.5pt;
            color: #1e293b;
            line-height: 1.35;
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
            font-size: 13.5pt;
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

        /* Ringkasan Filter & Jumlah Data */
        .summary-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 9px;
        }
        .summary-grid td {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 5px 8px;
            vertical-align: top;
        }
        .sum-label {
            font-size: 6.8pt;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
            display: block;
            margin-bottom: 2px;
        }
        .sum-val {
            font-size: 8.5pt;
            font-weight: bold;
            color: #0f172a;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .sum-val-accent {
            font-size: 9.5pt;
            font-weight: bold;
            color: #087c68;
        }

        /* Tabel Data */
        .data-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-top: 2px;
        }
        .data-table thead {
            display: table-header-group;
        }
        .data-table tr {
            page-break-inside: avoid;
        }
        .data-table th {
            background-color: #087c68;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 6px 5px;
            border: 1px solid #065f50;
            text-transform: uppercase;
            font-size: 7.2pt;
            line-height: 1.2;
            vertical-align: middle;
        }
        .data-table td {
            padding: 5px;
            border: 1px solid #cbd5e1;
            font-size: 7.8pt;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .data-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .text-bold { font-weight: bold; }
        .work-desc {
            font-weight: normal;
            font-size: 7pt;
            color: #64748b;
            margin-top: 2px;
            line-height: 1.25;
        }
        .parent-sub {
            font-size: 6.8pt;
            color: #64748b;
            margin-top: 1px;
        }
        .badge-sika {
            display: inline-block;
            padding: 1.5px 5px;
            border-radius: 3px;
            background-color: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            font-size: 7pt;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Header Laporan -->
    <table class="report-header">
        <tr>
            <td style="width: 68%;">
                <div class="org-badge">HSSE MANAJEMEN</div>
                <div class="sys-subtitle">Safe Guard Monitoring System &bull; Project Manajemen Geodipa Unit Dieng 2</div>
                <h1 class="doc-title">{{ $reportTitle ?? 'LAPORAN DAILY WORK' }}</h1>
            </td>
            <td style="width: 32%;" class="print-meta">
                <div>Tanggal Cetak: <strong>{{ $generatedAt ?? now()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i') }} WIB</strong></div>
                <div>Dicetak Oleh: <strong>{{ $userName ?? (auth()->user()->name ?? 'Administrator') }}</strong></div>
            </td>
        </tr>
    </table>

    <!-- Ringkasan Filter & Jumlah Data -->
    <table class="summary-grid">
        <tr>
            <td style="width: 26%;">
                <span class="sum-label">Periode Laporan</span>
                <span class="sum-val">{{ $filterPeriod ?? 'Seluruh Riwayat' }}</span>
            </td>
            <td style="width: 34%;">
                <span class="sum-label">Perusahaan</span>
                <span class="sum-val">{{ $companyLabel ?? 'Semua Perusahaan' }}</span>
            </td>
            <td style="width: 24%;">
                <span class="sum-label">Kategori SIKA</span>
                <span class="sum-val">{{ $sikaLabel ?? 'Semua SIKA' }}</span>
            </td>
            <td style="width: 16%;">
                <span class="sum-label">Total Data</span>
                <span class="sum-val-accent">{{ number_format($totalRecords ?? count($records ?? []), 0, ',', '.') }} Pekerjaan</span>
            </td>
        </tr>
    </table>

    <!-- Tabel Data Daily Work -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">No</th>
                <th style="width: 27%;">Nama Pekerjaan</th>
                <th style="width: 16%;">Perusahaan</th>
                <th style="width: 14%;">SIKA</th>
                <th style="width: 9%;" class="text-center">Tgl Mulai</th>
                <th style="width: 9%;" class="text-center">Tgl Selesai</th>
                <th style="width: 13%;">Lokasi</th>
                <th style="width: 8%;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $index => $item)
                <tr>
                    <td class="text-center" style="color: #64748b;">{{ $index + 1 }}</td>
                    <td class="text-bold">
                        {{ $item->name }}
                        @if(!empty($item->description))
                            <div class="work-desc">{{ $item->description }}</div>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $item->unit }}</strong>
                        @if($item->parent_company_name)
                            <div class="parent-sub">({{ $item->parent_company_name }})</div>
                        @endif
                    </td>
                    <td>
                        @if(!empty($item->sikka))
                            <span class="badge-sika">{{ $item->sikka }}</span>
                        @else
                            <span style="color: #94a3b8;">-</span>
                        @endif
                    </td>
                    <td class="text-center">{{ $item->start_date ? $item->start_date->format('d/m/Y') : '-' }}</td>
                    <td class="text-center">{{ $item->end_date ? $item->end_date->format('d/m/Y') : '-' }}</td>
                    <td>{{ $item->location ?? '-' }}</td>
                    <td class="text-center">{{ $item->status ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 20px; color: #64748b;">
                        Tidak ada data Daily Work yang sesuai dengan kriteria filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->get_font("Helvetica", "normal");
            $size = 7.5;
            $color = array(0.42, 0.48, 0.56);
            $y = $pdf->get_height() - 22;
            $pdf->page_text(28, $y, "Safe Guard Monitoring System | HSSE Manajemen - Project Manajemen Geodipa Unit Dieng 2", $font, $size, $color);
            $pdf->page_text($pdf->get_width() - 125, $y, "Halaman {PAGE_NUM} dari {PAGE_COUNT}", $font, $size, $color);
        }
    </script>
</body>
</html>
