<style>
    @page {
        size: a4 landscape;
        margin: 12mm 11mm 16mm 11mm;
    }

    * {
        box-sizing: border-box;
    }

    body {
        font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
        font-size: 8.5px;
        color: #1e293b;
        margin: 0;
        padding: 0;
        line-height: 1.35;
    }

    /* Header */
    .pdf-header-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 8px;
        border-bottom: 2px solid #0f766e;
        padding-bottom: 6px;
    }

    .pdf-header-table td {
        vertical-align: top;
        padding: 0 0 6px 0;
    }

    .pdf-brand-org {
        font-size: 9px;
        font-weight: bold;
        color: #0f766e;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        margin-bottom: 2px;
    }

    .pdf-report-title {
        font-size: 14px;
        font-weight: bold;
        color: #0f172a;
        margin: 0 0 2px 0;
        text-transform: uppercase;
    }

    .pdf-report-subtitle {
        font-size: 8.5px;
        color: #475569;
        margin: 0;
    }

    .pdf-meta-box {
        text-align: right;
        font-size: 8px;
        color: #334155;
        line-height: 1.45;
    }

    .pdf-meta-box strong {
        color: #0f172a;
    }

    /* Filter strip */
    .pdf-filter-strip {
        background-color: #f8fafc;
        border: 1px solid #cbd5e1;
        border-left: 3px solid #0f766e;
        padding: 5px 8px;
        margin-bottom: 8px;
        font-size: 8px;
        color: #334155;
    }

    .pdf-filter-strip strong {
        color: #0f172a;
    }

    /* Summary Cards */
    .pdf-summary-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 6px 0;
        margin: 0 -6px 9px -6px;
    }

    .pdf-summary-card {
        background-color: #f8fafc;
        border: 1px solid #cbd5e1;
        border-top: 2.5px solid #0f766e;
        padding: 5px 8px;
        text-align: left;
        vertical-align: top;
    }

    .pdf-summary-label {
        font-size: 7.2px;
        text-transform: uppercase;
        color: #64748b;
        font-weight: bold;
        margin-bottom: 2px;
    }

    .pdf-summary-value {
        font-size: 12px;
        font-weight: bold;
        color: #0f172a;
    }

    .pdf-summary-sub {
        font-size: 7px;
        color: #64748b;
        margin-top: 1px;
    }

    /* Data Table */
    .pdf-data-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        margin-bottom: 10px;
    }

    .pdf-data-table thead {
        display: table-header-group;
    }

    .pdf-data-table tr {
        page-break-inside: avoid;
    }

    .pdf-data-table th {
        background-color: #0f766e;
        color: #ffffff;
        font-weight: bold;
        font-size: 7.8px;
        text-transform: uppercase;
        padding: 5px 5px;
        border: 1px solid #0d625b;
        text-align: left;
        vertical-align: middle;
        word-wrap: break-word;
    }

    .pdf-data-table td {
        padding: 4.5px 5px;
        border: 1px solid #cbd5e1;
        font-size: 7.8px;
        color: #1e293b;
        vertical-align: top;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }

    .pdf-data-table tbody tr:nth-child(even) {
        background-color: #f8fafc;
    }

    .pdf-data-table tfoot td {
        background-color: #ecfdf5;
        font-weight: bold;
        color: #0f172a;
        border: 1px solid #94a3b8;
        padding: 5px;
    }

    .text-center { text-align: center !important; }
    .text-right { text-align: right !important; }
    .text-left { text-align: left !important; }
    .fw-bold { font-weight: bold; }
    .text-muted { color: #64748b; }

    /* Badges */
    .pdf-badge {
        display: inline-block;
        padding: 1.5px 5px;
        border-radius: 3px;
        font-size: 7px;
        font-weight: bold;
        text-transform: uppercase;
        border: 1px solid transparent;
    }

    .pdf-badge-success { background-color: #dcfce7; color: #166534; border-color: #86efac; }
    .pdf-badge-warning { background-color: #fef9c3; color: #854d0e; border-color: #fde047; }
    .pdf-badge-danger  { background-color: #fee2e2; color: #991b1b; border-color: #fca5a5; }
    .pdf-badge-info    { background-color: #e0f2fe; color: #075985; border-color: #7dd3fc; }
    .pdf-badge-neutral { background-color: #f1f5f9; color: #334155; border-color: #cbd5e1; }

    .pdf-empty-state {
        text-align: center;
        padding: 20px;
        color: #64748b;
        font-style: italic;
        border: 1px solid #cbd5e1;
        background-color: #f8fafc;
    }
</style>
