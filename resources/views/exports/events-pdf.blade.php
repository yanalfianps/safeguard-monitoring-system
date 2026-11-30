<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle ?? 'Laporan Daftar Kegiatan & Events HSSE' }}</title>
    @include('exports.partials.pdf-styles')
    <style>
        .section-header {
            margin: 10px 0 6px 0;
            padding-bottom: 3px;
            border-bottom: 1.5px solid #0f766e;
        }
        .section-title {
            font-size: 9.5px;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .section-desc {
            font-size: 7.5px;
            color: #64748b;
            margin-top: 1px;
        }
        .photo-grid-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px;
            margin: 2px -8px 0 -8px;
        }
        .photo-grid-table td {
            width: 50%;
            vertical-align: top;
            padding: 0;
        }
        .photo-card {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #ffffff;
            padding: 7px;
            page-break-inside: avoid;
        }
        .photo-box {
            width: 100%;
            height: 165px;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            text-align: center;
            overflow: hidden;
            margin-bottom: 5px;
        }
        .photo-box img {
            max-width: 100%;
            max-height: 165px;
            display: block;
            margin: 0 auto;
        }
        .photo-placeholder {
            width: 100%;
            height: 95px;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            text-align: center;
            display: table;
            margin-bottom: 5px;
        }
        .photo-placeholder-inner {
            display: table-cell;
            vertical-align: middle;
            color: #64748b;
            font-size: 7.5px;
            font-style: italic;
            padding: 6px;
        }
        .photo-caption-title {
            font-size: 8.5px;
            font-weight: bold;
            color: #0f172a;
            line-height: 1.25;
            margin-bottom: 3px;
        }
        .photo-caption-meta {
            font-size: 7.3px;
            color: #475569;
            line-height: 1.3;
        }
    </style>
</head>
<body>
    @include('exports.partials.pdf-header', [
        'title' => $reportTitle ?? 'LAPORAN DAFTAR KEGIATAN & EVENTS HSSE',
        'subtitle' => 'Rekapitulasi Pelaksanaan Kegiatan Safeguard & Dokumentasi Lapangan',
        'periodLabel' => $filterPeriod ?? 'Semua Periode',
        'printedAt' => $generatedAt ?? now()->format('d/m/Y H:i'),
        'printedBy' => $userName ?? 'Administrator',
        'totalRows' => $totalRecords ?? $records->count(),
        'filterSummary' => $filterSummary ?? null,
    ])

    <!-- 1. RINGKASAN EKSEKUTIF -->
    <table class="pdf-summary-table">
        <tr>
            <td class="pdf-summary-card" style="width: 25%;">
                <div class="pdf-summary-label">Total Kegiatan</div>
                <div class="pdf-summary-value">{{ number_format($totalRecords ?? 0, 0, ',', '.') }}</div>
                <div class="pdf-summary-sub">Sesuai filter aktif</div>
            </td>
            <td class="pdf-summary-card" style="width: 25%; border-top-color: #16a34a;">
                <div class="pdf-summary-label">Status Selesai</div>
                <div class="pdf-summary-value" style="color: #166534;">{{ number_format($selesaiCount ?? 0, 0, ',', '.') }}</div>
                <div class="pdf-summary-sub">Kegiatan terlaksana</div>
            </td>
            <td class="pdf-summary-card" style="width: 25%; border-top-color: #d97706;">
                <div class="pdf-summary-label">Berlangsung / Rencana</div>
                <div class="pdf-summary-value" style="color: #92400e;">{{ number_format(($berlangsungCount ?? 0) + ($direncanakanCount ?? 0), 0, ',', '.') }}</div>
                <div class="pdf-summary-sub">{{ $berlangsungCount ?? 0 }} berlangsung, {{ $direncanakanCount ?? 0 }} rencana</div>
            </td>
            <td class="pdf-summary-card" style="width: 25%; border-top-color: #0284c7;">
                <div class="pdf-summary-label">Foto / Total Dokumen</div>
                <div class="pdf-summary-value" style="color: #075985;">{{ $photosCount ?? 0 }} / {{ $totalDocsCount ?? 0 }}</div>
                <div class="pdf-summary-sub">Lampiran dokumentasi</div>
            </td>
        </tr>
    </table>

    <!-- 2. TABEL DAFTAR KEGIATAN -->
    <div class="section-header">
        <div class="section-title">I. Daftar Kegiatan &amp; Events</div>
        <div class="section-desc">Seluruh kegiatan HSSE sesuai filter yang diterapkan</div>
    </div>

    <table class="pdf-data-table">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">No</th>
                <th style="width: 14%;">Fungsi</th>
                <th style="width: 27%;">Judul Kegiatan</th>
                <th style="width: 12%;" class="text-center">Tanggal</th>
                <th style="width: 16%;">Perusahaan / Instansi</th>
                <th style="width: 10%;" class="text-center">Status</th>
                <th style="width: 17%;">Dokumentasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $index => $item)
                @php
                    $badgeClass = match($item->status) {
                        'Selesai' => 'pdf-badge-success',
                        'Berlangsung', 'Sedang Berlangsung' => 'pdf-badge-warning',
                        'Dibatalkan' => 'pdf-badge-danger',
                        'Direncanakan' => 'pdf-badge-info',
                        default => 'pdf-badge-neutral',
                    };
                    $docCount = $item->documents_count ?? $item->documents->count();
                    $hasPhoto = !empty($item->pdf_photo_data);
                    $safeguard = $item->safeguard_function ?: 'Health & Safety';
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="fw-bold">{{ $safeguard }}</td>
                    <td>
                        <div class="fw-bold">{{ $item->title }}</div>
                        @if($item->description)
                            <div style="font-size: 7px; color: #64748b; margin-top: 1px;">
                                {{ \Illuminate\Support\Str::limit($item->description, 95) }}
                            </div>
                        @endif
                    </td>
                    <td class="text-center">{{ $item->formatted_date_range }}</td>
                    <td>{{ $item->company ?: $item->unit ?: '-' }}</td>
                    <td class="text-center">
                        <span class="pdf-badge {{ $badgeClass }}">{{ $item->status }}</span>
                    </td>
                    <td>
                        @if($docCount > 0 || $hasPhoto)
                            <div class="fw-bold" style="color: #334155;">
                                {{ max($docCount, $hasPhoto ? 1 : 0) }} Berkas Lampiran
                            </div>
                            <div style="font-size: 7px; color: {{ $hasPhoto ? '#166534' : '#64748b' }};">
                                {{ $hasPhoto ? '• Termasuk Foto' : '• Dokumen Berkas' }}
                            </div>
                            @if($item->documents && $item->documents->isNotEmpty())
                                <div style="font-size: 6.8px; color: #475569; margin-top: 1px;">
                                    @foreach($item->documents->take(2) as $docItem)
                                        <div>- {{ \Illuminate\Support\Str::limit($docItem->file_name ?: $docItem->title, 28) }}</div>
                                    @endforeach
                                    @if($item->documents->count() > 2)
                                        <div>+{{ $item->documents->count() - 2 }} berkas lainnya</div>
                                    @endif
                                </div>
                            @endif
                        @else
                            <span class="text-muted" style="font-style: italic;">Tidak ada berkas</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="pdf-empty-state">
                        Tidak ada data kegiatan events yang sesuai dengan kriteria filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- 3. BAGIAN LAMPIRAN & DOKUMENTASI KEGIATAN -->
    @if($records->isNotEmpty())
        <div style="page-break-before: always;"></div>

        <div class="section-header">
            <div class="section-title">II. Lampiran &amp; Dokumentasi Kegiatan</div>
            <div class="section-desc">Lampiran berkas dan foto dokumentasi kegiatan HSSE</div>
        </div>

        <table class="photo-grid-table">
            @foreach($records->chunk(2) as $row)
                <tr>
                    @foreach($row as $eventItem)
                        @php
                            $badgeClass = match($eventItem->status) {
                                'Selesai' => 'pdf-badge-success',
                                'Berlangsung', 'Sedang Berlangsung' => 'pdf-badge-warning',
                                'Dibatalkan' => 'pdf-badge-danger',
                                'Direncanakan' => 'pdf-badge-info',
                                default => 'pdf-badge-neutral',
                            };
                            $safeguard = $eventItem->safeguard_function ?: 'Health & Safety';
                        @endphp
                        <td>
                            <div class="photo-card">
                                @if(!empty($eventItem->pdf_photo_data))
                                    <div class="photo-box">
                                        <table style="width: 100%; height: 100%; border-collapse: collapse;">
                                            <tr>
                                                <td style="text-align: center; vertical-align: middle; border: none; padding: 0;">
                                                    <img src="{{ $eventItem->pdf_photo_data }}" alt="{{ $eventItem->title }}">
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                @elseif($eventItem->documents && $eventItem->documents->isNotEmpty())
                                    <div class="photo-placeholder">
                                        <div class="photo-placeholder-inner">
                                            <strong>Lampiran Berkas Dokumen ({{ $eventItem->documents->count() }} File):</strong><br>
                                            @foreach($eventItem->documents->take(3) as $d)
                                                <span>&bull; {{ $d->file_name ?: $d->title }}</span><br>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    <div class="photo-placeholder">
                                        <div class="photo-placeholder-inner">
                                            Dokumentasi belum tersedia
                                        </div>
                                    </div>
                                @endif

                                <div class="photo-caption-title">{{ $eventItem->title }}</div>
                                <div class="photo-caption-meta">
                                    <strong>Fungsi:</strong> {{ $safeguard }} &bull;
                                    <strong>Tanggal:</strong> {{ $eventItem->formatted_date_range }} &bull;
                                    <strong>Perusahaan:</strong> {{ $eventItem->company ?: $eventItem->unit ?: '-' }} &bull;
                                    <span class="pdf-badge {{ $badgeClass }}">{{ $eventItem->status }}</span>
                                </div>
                            </div>
                        </td>
                    @endforeach
                    @if($row->count() === 1)
                        <td style="width: 50%;"></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endif

    @include('exports.partials.pdf-footer')
</body>
</html>
