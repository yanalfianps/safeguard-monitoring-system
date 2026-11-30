<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle ?? 'Laporan Pemantauan Gas Well Pad (Gas Monitoring)' }}</title>
    @include('exports.partials.pdf-styles')
</head>
<body>
    @include('exports.partials.pdf-header', [
        'title' => $reportTitle ?? 'LAPORAN PEMANTAUAN GAS WELL PAD (GAS MONITORING)',
        'subtitle' => 'Hasil Pengukuran Gas (CO, O2, H2S, LEL) dan Tekanan (Pressure) Area Well Pad',
        'periodLabel' => $periodLabel ?? 'Semua Periode',
        'printedAt' => $generatedAt ?? now()->format('d/m/Y H:i'),
        'printedBy' => $userName ?? 'Administrator',
        'totalRows' => $totalRecords ?? $records->count(),
        'filterSummary' => $filterSummary ?? null,
    ])

    <table class="pdf-summary-table">
        <tr>
            <td class="pdf-summary-card" style="width: 25%;">
                <div class="pdf-summary-label">Total Pengukuran</div>
                <div class="pdf-summary-value">{{ number_format($totalRecords ?? 0, 0, ',', '.') }}</div>
                <div class="pdf-summary-sub">Rekord sesuai filter</div>
            </td>
            <td class="pdf-summary-card" style="width: 25%; border-top-color: #16a34a;">
                <div class="pdf-summary-label">Status Sesuai</div>
                <div class="pdf-summary-value" style="color: #166534;">{{ number_format($sesuaiCount ?? 0, 0, ',', '.') }}</div>
                <div class="pdf-summary-sub">Dalam ambang batas aman</div>
            </td>
            <td class="pdf-summary-card" style="width: 25%; border-top-color: #dc2626;">
                <div class="pdf-summary-label">Status Tidak Sesuai</div>
                <div class="pdf-summary-value" style="color: #991b1b;">{{ number_format($tidakSesuaiCount ?? 0, 0, ',', '.') }}</div>
                <div class="pdf-summary-sub">Melebihi ambang batas</div>
            </td>
            <td class="pdf-summary-card" style="width: 25%; border-top-color: #0284c7;">
                <div class="pdf-summary-label">Well Pad Tercatat</div>
                <div class="pdf-summary-value" style="color: #075985;">{{ number_format($wellPadCount ?? 0, 0, ',', '.') }}</div>
                <div class="pdf-summary-sub">Lokasi aktif pada laporan</div>
            </td>
        </tr>
    </table>

    <table class="pdf-data-table">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">No</th>
                <th style="width: 9%;" class="text-center">Tanggal</th>
                <th style="width: 12%;">Well Pad</th>
                <th style="width: 8%;" class="text-right">CO (ppm)</th>
                <th style="width: 8%;" class="text-right">O₂ (%)</th>
                <th style="width: 8%;" class="text-right">H₂S (ppm)</th>
                <th style="width: 8%;" class="text-right">LEL (%)</th>
                <th style="width: 9%;" class="text-right">Press (Psi)</th>
                <th style="width: 10%;" class="text-center">Status</th>
                <th style="width: 11%;">Petugas</th>
                <th style="width: 13%;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center">{{ $item->measurement_date ? $item->measurement_date->format('d/m/Y') : '-' }}</td>
                    <td class="fw-bold">{{ $item->well_pad }}</td>
                    <td class="text-right">{{ $item->co_level !== null ? rtrim(rtrim(number_format($item->co_level, 1, '.', ','), '0'), '.') : '-' }}</td>
                    <td class="text-right">{{ $item->o2_level !== null ? rtrim(rtrim(number_format($item->o2_level, 1, '.', ','), '0'), '.') : '-' }}</td>
                    <td class="text-right">{{ $item->h2s_level !== null ? rtrim(rtrim(number_format($item->h2s_level, 1, '.', ','), '0'), '.') : '-' }}</td>
                    <td class="text-right">{{ $item->lel_level !== null ? rtrim(rtrim(number_format($item->lel_level, 1, '.', ','), '0'), '.') : '-' }}</td>
                    <td class="text-right">{{ $item->pressure !== null ? rtrim(rtrim(number_format($item->pressure, 1, '.', ','), '0'), '.') : '-' }}</td>
                    <td class="text-center">
                        @if(($item->overall_status ?? '') === 'Tidak Sesuai')
                            <span class="pdf-badge pdf-badge-danger">Tidak Sesuai</span>
                        @elseif(($item->overall_status ?? '') === 'Sesuai')
                            <span class="pdf-badge pdf-badge-success">Sesuai</span>
                        @else
                            <span class="pdf-badge pdf-badge-neutral">-</span>
                        @endif
                    </td>
                    <td>{{ $item->recorded_by ?? '-' }}</td>
                    <td>{{ $item->formatted_notes ?? ($item->notes ?? '-') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="pdf-empty-state">
                        Tidak ada data pemantauan gas yang sesuai dengan kriteria filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @include('exports.partials.pdf-footer')
</body>
</html>
