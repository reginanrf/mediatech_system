<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Sales Order</title>
    <style>
        body { font-family: "Segoe UI", sans-serif; color: #171717; margin: 24px; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        p { color: #525252; font-size: 12px; margin: 0 0 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { border-bottom: 1px solid #e5e5e5; text-align: left; padding: 8px; vertical-align: top; }
        th { font-size: 11px; color: #737373; }
        .no-print { margin-bottom: 16px; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <button class="no-print" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    <h1>Daftar Sales Order</h1>
    <p>{{ $orders->count() }} dokumen · dicetak {{ now()->translatedFormat('d M Y H:i') }}</p>
    <table>
        <thead>
            <tr>
                <th>No. SO</th>
                <th>Customer</th>
                <th>Referensi</th>
                <th>Tanggal</th>
                <th>Pengiriman</th>
                <th>Status</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                @php
                    $delivery = $order->deliverySummary();
                @endphp
                <tr>
                    <td>{{ $order->so_number }}</td>
                    <td>{{ $order->sold_to_name_snapshot }}</td>
                    <td>{{ $order->reference_number ?: '—' }}</td>
                    <td>{{ $order->order_date?->format('d M Y') }}</td>
                    <td>{{ \App\Support\Sales\SalesOrderFormat::quantity($delivery['delivered']) }} / {{ \App\Support\Sales\SalesOrderFormat::quantity($delivery['ordered']) }} unit</td>
                    <td>{{ $order->status }}</td>
                    <td>{{ \App\Support\Sales\QuotationFormat::rupiah($order->grand_total) }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Tidak ada Sales Order.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
