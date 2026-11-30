<table class="pdf-header-table">
    <tr>
        <td style="width: 65%;">
            <div class="pdf-brand-org">Safe Guard Monitoring System &bull; HSSE Manajemen</div>
            <h1 class="pdf-report-title">{{ $title }}</h1>
            @if(!empty($subtitle))
                <p class="pdf-report-subtitle">{{ $subtitle }}</p>
            @endif
        </td>
        <td style="width: 35%;" class="pdf-meta-box">
            @if(!empty($periodLabel))
                <div><strong>Periode:</strong> {{ $periodLabel }}</div>
            @endif
            <div><strong>Tanggal Cetak:</strong> {{ $printedAt ?? now()->format('d/m/Y H:i') }}</div>
            <div><strong>Pencetak:</strong> {{ $printedBy ?? (auth()->user()->name ?? 'System') }}</div>
            @if(isset($totalRows))
                <div><strong>Total Data:</strong> {{ number_format($totalRows, 0, ',', '.') }}</div>
            @endif
        </td>
    </tr>
</table>

@if(!empty($filterSummary))
    <div class="pdf-filter-strip">
        <strong>Filter Aktif:</strong> {{ $filterSummary }}
    </div>
@endif
