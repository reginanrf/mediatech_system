@use('App\Support\Sales\QuotationFormat')
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Quotation - Meditech</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; }
        body { font: 10pt Arial, sans-serif; color: #20252b; }
        h1 { margin: 0 0 5px; font-size: 20pt; }
        .muted { color: #69727b; font-size: 9pt; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #173f5f; padding-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        thead { display: table-header-group; }
        th { background: #173f5f; color: #fff; text-align: left; padding: 9px 7px; }
        td { border-bottom: 1px solid #d9dee3; padding: 8px 7px; }
        tr { break-inside: avoid; page-break-inside: avoid; }
        .right { text-align: right; }
        .toolbar { margin-bottom: 15px; text-align: right; }
        button { border: 0; border-radius: 5px; padding: 9px 15px; background: #173f5f; color: #fff; }
        @media print { .toolbar { display: none; } body { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
    </style>
</head>
<body>
    <div class="toolbar"><button onclick="window.print()">Cetak / Simpan PDF</button></div>
    <header class="header">
        <div>
            <h1>Laporan Quotation</h1>
            <div class="muted">PT Meditech Cipta Inovasi · Meditech System</div>
        </div>
        <div class="muted" style="text-align:right">
            Dicetak: {{ $printedAt->translatedFormat('d M Y H:i') }}<br>
            @if($filters['search']) Pencarian: {{ $filters['search'] }}<br>@endif
            @if($filters['status']) Status: {{ $filters['status'] }}@else Status: Semua status @endif
        </div>
    </header>

    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>No. Quotation</th>
                <th>Customer</th>
                <th>Sales</th>
                <th>Tanggal</th>
                <th>Valid sampai</th>
                <th class="right">Total (termasuk PPN)</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($quotations as $index => $quotation)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $quotation->quotation_number }}</td>
                    <td>{{ $quotation->bill_to_name_snapshot }}</td>
                    <td>{{ $quotation->salesperson?->name ?? $quotation->creator?->name ?? '-' }}</td>
                    <td>{{ $quotation->quotation_date?->format('d-m-Y') }}</td>
                    <td>{{ $quotation->valid_until?->format('d-m-Y') }}</td>
                    <td class="right">{{ QuotationFormat::rupiah($quotation->grand_total) }}</td>
                    <td>{{ $quotation->status }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;padding:20px">Tidak ada data quotation.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="muted">Jumlah quotation: {{ $quotations->count() }} · Total nilai penawaran: {{ QuotationFormat::rupiah($reportTotal) }}</p>

    <script>
        (() => {
            const params = new URLSearchParams(window.location.search);
            if (!params.has('autoprint')) return;

            // Wait until the report is fully laid out before opening the native print dialog.
            window.addEventListener('load', () => {
                window.setTimeout(() => window.print(), 300);
            });
        })();
    </script>

</body>
</html>
