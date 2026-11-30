<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle ?? 'Laporan Rekapitulasi Insiden & Kejadian HSSE' }}</title>
    @include('exports.partials.pdf-styles')
</head>
<body>
    @include('exports.partials.pdf-header', [
        'title' => $reportTitle ?? 'LAPORAN REKAPITULASI INSIDEN & KEJADIAN HSSE',
        'subtitle' => 'Pencatatan Klasifikasi Area, Kategori Umum, Kategori EBTKE, dan Status Investigasi',
        'periodLabel' => $periodLabel ?? 'Semua Periode',
        'printedAt' => $generatedAt ?? now()->format('d/m/Y H:i'),
        'printedBy' => $userName ?? 'Administrator',
        'totalRows' => $totalRecords ?? $records->count(),
        'filterSummary' => $filterSummary ?? null,
    ])

    <table class="pdf-summary-table">
        <tr>
            <td class="pdf-summary-card" style="width: 25%;">
                <div class="pdf-summary-label">Total Insiden</div>
                <div class="pdf-summary-value">{{ number_format($totalRecords ?? 0, 0, ',', '.') }}</div>
                <div class="pdf-summary-sub">Sesuai filter aktif</div>
            </td>
            <td class="pdf-summary-card" style="width: 25%; border-top-color: #ea580c;">
                <div class="pdf-summary-label">Panas Bumi / Non-Panas Bumi</div>
                <div class="pdf-summary-value" style="color: #9a3412;">{{ $panasBumiCount ?? 0 }} / {{ $nonPanasBumiCount ?? 0 }}</div>
                <div class="pdf-summary-sub">Distribusi klasifikasi area</div>
            </td>
            <td class="pdf-summary-card" style="width: 25%; border-top-color: #16a34a;">
                <div class="pdf-summary-label">Final / Preliminary</div>
                <div class="pdf-summary-value" style="color: #166534;">{{ $finalCount ?? 0 }} / {{ $preliminaryCount ?? 0 }}</div>
                <div class="pdf-summary-sub">Status laporan insiden</div>
            </td>
            <td class="pdf-summary-card" style="width: 25%; border-top-color: #dc2626;">
                <div class="pdf-summary-label">Total Hari Hilang (LWD)</div>
                <div class="pdf-summary-value" style="color: #991b1b;">{{ number_format($totalLwd ?? 0, 0, ',', '.') }}</div>
                <div class="pdf-summary-sub">Akumulasi Lost Workdays</div>
            </td>
        </tr>
    </table>

    <table class="pdf-data-table">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">No</th>
                <th style="width: 13%;">No. Laporan</th>
                <th style="width: 11%;" class="text-center">Tanggal/Waktu</th>
                <th style="width: 25%;">Judul Insiden</th>
                <th style="width: 15%;">Unit / Lokasi</th>
                <th style="width: 19%;">Kategori (Umum &amp; EBTKE)</th>
                <th style="width: 5%;" class="text-center">LWD</th>
                <th style="width: 8%;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $index => $item)
                @php
                    $rawStatus = $item->status_laporan ?? $item->status ?? 'Preliminary';
                    $statClass = match($rawStatus) {
                        'Final', 'Selesai', 'Closed' => 'pdf-badge-success',
                        'Preliminary', 'On Progress', 'Dalam Investigasi', 'Investigasi' => 'pdf-badge-warning',
                        default => 'pdf-badge-danger',
                    };
                    $katUmum = is_array($item->kategori_umum) ? implode(', ', $item->kategori_umum) : ($item->kategori_umum ?? '');
                    $katEbtke = is_array($item->kategori_ebtke) ? implode(', ', $item->kategori_ebtke) : ($item->kategori_ebtke ?? '');
                    $katCombined = trim(implode(' | ', array_filter([$katUmum, $katEbtke]))) ?: '-';
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="fw-bold" style="color: #b91c1c;">
                        {{ $item->nomor_insiden ?? $item->incident_code ?? '-' }}
                        <div style="font-size: 6.8px; color: #64748b; font-weight: normal; margin-top: 2px;">
                            {{ $item->klasifikasi_area ?? 'Kecelakaan Panas Bumi' }}
                        </div>
                    </td>
                    <td class="text-center">
                        @if($item->hari)
                            <div style="font-size: 6.8px; color: #475569; font-weight: bold;">{{ $item->hari }}</div>
                        @endif
                        {{ $item->tanggal_waktu ? $item->tanggal_waktu->format('d/m/Y H:i') : ($item->incident_date ? $item->incident_date->format('d/m/Y H:i') : '-') }}
                    </td>
                    <td>
                        <div class="fw-bold">{{ $item->title ?? '-' }}</div>
                        @if(!empty($item->penanggung_jawab))
                            <div style="font-size: 6.8px; color: #64748b; margin-top: 2px;">PIC: {{ $item->penanggung_jawab }}</div>
                        @endif
                    </td>
                    <td>{{ $item->komponen_terkait ?? $item->unit ?? '-' }} - {{ $item->lokasi_kejadian ?? $item->location ?? '-' }}</td>
                    <td>{{ $katCombined }}</td>
                    <td class="text-center fw-bold">{{ $item->jumlah_hari_hilang ?? $item->lost_workdays ?? 0 }}</td>
                    <td class="text-center"><span class="pdf-badge {{ $statClass }}">{{ $rawStatus }}</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="pdf-empty-state">
                        Tidak ada data insiden yang sesuai dengan kriteria filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @include('exports.partials.pdf-footer')
</body>
</html>
