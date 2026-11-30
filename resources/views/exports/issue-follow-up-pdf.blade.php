<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle ?? 'Laporan Temuan & Tindak Lanjut (Issue & Follow Up)' }}</title>
    @include('exports.partials.pdf-styles')
</head>
<body>
    @include('exports.partials.pdf-header', [
        'title' => $reportTitle ?? 'LAPORAN TEMUAN & TINDAK LANJUT (ISSUE & FOLLOW UP)',
        'subtitle' => 'Monitoring Penyelesaian Temuan & Rekomendasi HSSE',
        'periodLabel' => $periodLabel ?? 'Semua Periode',
        'printedAt' => $generatedAt ?? now()->format('d/m/Y H:i'),
        'printedBy' => $userName ?? 'Administrator',
        'totalRows' => $totalRecords ?? $records->count(),
        'filterSummary' => $filterSummary ?? null,
    ])

    <table class="pdf-summary-table">
        <tr>
            <td class="pdf-summary-card" style="width: 25%;">
                <div class="pdf-summary-label">Total Temuan</div>
                <div class="pdf-summary-value">{{ number_format($totalRecords ?? 0, 0, ',', '.') }}</div>
                <div class="pdf-summary-sub">Sesuai filter aktif</div>
            </td>
            <td class="pdf-summary-card" style="width: 25%; border-top-color: #dc2626;">
                <div class="pdf-summary-label">Status Open</div>
                <div class="pdf-summary-value" style="color: #991b1b;">{{ number_format($openCount ?? 0, 0, ',', '.') }}</div>
                <div class="pdf-summary-sub">Belum selesai ditindaklanjuti</div>
            </td>
            <td class="pdf-summary-card" style="width: 25%; border-top-color: #16a34a;">
                <div class="pdf-summary-label">Status Closed</div>
                <div class="pdf-summary-value" style="color: #166534;">{{ number_format($closedCount ?? 0, 0, ',', '.') }}</div>
                <div class="pdf-summary-sub">Sudah selesai ditindaklanjuti</div>
            </td>
            <td class="pdf-summary-card" style="width: 25%; border-top-color: #0284c7;">
                <div class="pdf-summary-label">Tingkat Penyelesaian</div>
                <div class="pdf-summary-value" style="color: #075985;">{{ number_format($closureRate ?? 0, 1, ',', '.') }}%</div>
                <div class="pdf-summary-sub">Rasio Closed terhadap Total</div>
            </td>
        </tr>
    </table>

    <table class="pdf-data-table">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">No</th>
                <th style="width: 13%;">Fungsi</th>
                <th style="width: 21%;">Judul Temuan</th>
                <th style="width: 13%;">Lokasi</th>
                <th style="width: 10%;" class="text-center">Tanggal</th>
                <th style="width: 21%;">Deskripsi</th>
                <th style="width: 10%;">Sumber</th>
                <th style="width: 8%;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $index => $item)
                @php
                    $isClosed = in_array(strtolower((string) $item->status), ['closed', 'close'], true);
                    $statClass = $isClosed ? 'pdf-badge-success' : 'pdf-badge-danger';
                    $statText = $isClosed ? 'Closed' : 'Open';
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="fw-bold">{{ $item->division_label ?? $item->hsse_division ?? '-' }}</td>
                    <td class="fw-bold">{{ $item->title }}</td>
                    <td>{{ $item->location ?: '-' }}</td>
                    <td class="text-center">{{ $item->reported_date ? $item->reported_date->format('d/m/Y') : '-' }}</td>
                    <td>{{ $item->description ?: '-' }}</td>
                    <td>{{ $item->category ?: '-' }}</td>
                    <td class="text-center">
                        <span class="pdf-badge {{ $statClass }}">{{ $statText }}</span>
                        @if($isClosed && $item->closed_date)
                            <div style="font-size: 6.8px; color: #475569; margin-top: 2px;">{{ $item->closed_date->format('d/m/Y') }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="pdf-empty-state">
                        Tidak ada data Issue &amp; Follow Up yang sesuai dengan kriteria filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @include('exports.partials.pdf-footer')
</body>
</html>
