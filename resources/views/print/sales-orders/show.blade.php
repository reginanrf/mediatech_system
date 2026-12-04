@use('App\Support\Sales\QuotationFormat')
@use('App\Support\Sales\SalesOrderFormat')
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Sales Order {{ $order->so_number }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #20252b; font: 10pt Arial, Helvetica, sans-serif; }
        .toolbar { display: flex; justify-content: flex-end; gap: 8px; margin: 0 0 18px; }
        .toolbar button { border: 0; border-radius: 5px; padding: 9px 15px; background: #173f5f; color: #fff; font-weight: bold; cursor: pointer; }
        .top { display: grid; grid-template-columns: 1.25fr 1fr; gap: 22px; padding-bottom: 14px; border-bottom: 2px solid #222; }
        .brand { display: flex; align-items: flex-start; gap: 14px; }
        .brand img { width: 92px; height: auto; border: 1px solid #d9dee3; padding: 6px; background: #fff; }
        .company h1 { margin: 0 0 6px; font-size: 16pt; }
        .company p { margin: 3px 0; line-height: 1.35; color: #4b5563; font-size: 9pt; }
        .meta-wrap { display: flex; flex-direction: column; align-items: flex-end; }
        .meta-wrap strong.title { font-size: 20pt; margin-bottom: 10px; letter-spacing: 0.5px; }
        .meta { display: grid; grid-template-columns: max-content 12px max-content; gap: 5px 6px; font-size: 9.5pt; }
        .meta span, .meta strong { white-space: nowrap; }
        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin: 16px 0 10px; }
        .panel { background: #f0f2f4; padding: 12px 14px; min-height: 88px; }
        .panel h3 { margin: 0 0 8px; color: #60666d; font-size: 8.5pt; text-transform: uppercase; letter-spacing: 0.4px; }
        .panel p { margin: 3px 0; white-space: pre-line; font-size: 9.5pt; }
        .shipping { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin: 8px 0 4px; font-size: 9.5pt; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        thead { display: table-header-group; }
        th { padding: 9px 8px; background: #173f5f; color: #fff; text-align: left; font-size: 9pt; }
        td { padding: 9px 8px; border-bottom: 1px solid #cfd4d9; vertical-align: top; font-size: 9.5pt; }
        tr { break-inside: avoid; page-break-inside: avoid; }
        .right { text-align: right; white-space: nowrap; }
        .bottom { display: grid; grid-template-columns: 1fr 330px; gap: 18px; margin-top: 14px; align-items: start; break-inside: avoid; page-break-inside: avoid; }
        .notes { min-height: 95px; border-top: 2px solid #333; border-bottom: 2px solid #333; padding: 8px 0; }
        .notes h3 { margin: 0 0 8px; font-size: 9.5pt; }
        .totals { background: #f0f2f4; padding: 9px; font-size: 9.5pt; }
        .total-row { display: flex; justify-content: space-between; gap: 15px; padding: 5px 2px; }
        .grand { margin: 5px -9px -9px; padding: 10px; background: #173f5f; color: #fff; font-weight: bold; font-size: 10pt; }
        .signatures { display: flex; justify-content: space-between; margin-top: 32px; break-inside: avoid; page-break-inside: avoid; }
        .signature { width: 250px; text-align: center; font-size: 9.5pt; }
        .signature .space { height: 55px; }
        .signature .line { border-bottom: 1px solid #333; padding-bottom: 5px; font-weight: bold; min-height: 22px; }
        .signature p { margin: 5px 0 0; font-size: 8.5pt; color: #4b5563; text-align: left; }
        footer { margin-top: 22px; text-align: center; color: #777; font-size: 8pt; }
        @media print {
            .toolbar { display: none !important; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Cetak dokumen</button>
    </div>

    <header class="top">
        <div class="brand">
            <img src="{{ asset('images/meditech-logo-placeholder.svg') }}" alt="Logo PT Meditech Cipta Inovasi">
            <div class="company">
                <h1>PT Meditech Cipta Inovasi</h1>
                <p>Jl. Neo Paloma II Blok S10 No 26 Cluster Garden Ville, Desa Ciakar, Kec. Panongan, Kab. Tangerang, Banten.</p>
                <p>Tel. 021 - 8908 - 8898 · info@meditech.co.id</p>
            </div>
        </div>
        <div class="meta-wrap">
            <strong class="title">SALES ORDER</strong>
            <div class="meta">
                <span>Nomor</span><span>:</span><strong>{{ $order->so_number }}</strong>
                <span>Tanggal</span><span>:</span><strong>{{ $order->order_date?->translatedFormat('d M Y') }}</strong>
                <span>Sales</span><span>:</span><strong>{{ $order->sales_name_snapshot }}</strong>
                <span>Referensi Quotation</span><span>:</span><strong>{{ $order->reference_number ?: '-' }}</strong>
                <span>Pembayaran</span><span>:</span><strong>{{ $order->payment_terms_snapshot ?: 'Sesuai kesepakatan' }}</strong>
            </div>
        </div>
    </header>

    <section class="parties">
        <div class="panel">
            <h3>Kepada (Sold To)</h3>
            <strong>{{ $order->sold_to_name_snapshot }}</strong>
            <p>{{ $order->sold_to_address_snapshot ?: '-' }}</p>
            @if($order->contact_phone_snapshot)<p>Tel. {{ $order->contact_phone_snapshot }}</p>@endif
            @if($order->attention_snapshot)<p>{{ $order->attention_snapshot }}</p>@endif
        </div>
        <div class="panel">
            <h3>Kirim Ke (Ship To)</h3>
            <strong>{{ $order->ship_to_name_snapshot }}</strong>
            <p>{{ $order->ship_to_address_snapshot ?: '-' }}</p>
        </div>
    </section>

    <div class="shipping">
        <span><strong>Tanggal Pengiriman</strong> : {{ $order->delivery_date?->translatedFormat('d M Y') ?? 'Sesuai kesepakatan' }}</span>
        <span><strong>Metode Pengiriman</strong> : {{ $order->shipment_method ?: '—' }}</span>
        <span><strong>Status</strong> : {{ $order->status }}</span>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:5%">No.</th>
                <th style="width:13%">Kode Barang</th>
                <th>Nama Barang</th>
                <th class="right" style="width:11%">Qty</th>
                <th class="right" style="width:15%">Harga Satuan</th>
                <th class="right" style="width:17%">Total Harga</th>
            </tr>
        </thead>
        <tbody>
            @forelse($order->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->product_code_snapshot ?: '—' }}</td>
                    <td>{{ $item->product_name_snapshot }}</td>
                    <td class="right">{{ SalesOrderFormat::quantity((string) ($item->getRawOriginal('quantity_ordered') ?? $item->quantity_ordered)) }} {{ $item->unit_snapshot }}</td>
                    <td class="right">{{ QuotationFormat::rupiah($item->unit_price) }}</td>
                    <td class="right">{{ QuotationFormat::rupiah($item->subtotal) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center">Tidak ada produk.</td></tr>
            @endforelse
        </tbody>
    </table>

    <section class="bottom">
        <div class="notes">
            <h3>Keterangan</h3>
            <div>{{ $order->peripheral_notes ?: '-' }}</div>
        </div>
        <div class="totals">
            <div class="total-row"><span>Subtotal</span><strong>{{ QuotationFormat::rupiah($order->subtotal) }}</strong></div>
            @if((float) $order->discount_amount > 0)
                <div class="total-row"><span>Diskon</span><strong>{{ QuotationFormat::rupiah($order->discount_amount) }}</strong></div>
            @endif
            <div class="total-row"><span>PPN ({{ QuotationFormat::percent($order->tax_rate) }})</span><strong>{{ QuotationFormat::rupiah($order->tax_amount) }}</strong></div>
            @if((float) $order->other_charges > 0)
                <div class="total-row"><span>Biaya Lain-lain</span><strong>{{ QuotationFormat::rupiah($order->other_charges) }}</strong></div>
            @endif
            <div class="total-row grand"><span>Total Sales Order</span><strong>{{ QuotationFormat::rupiah($order->grand_total) }}</strong></div>
        </div>
    </section>

    <section class="signatures">
        <div class="signature">
            <strong>Bagian Penjualan,</strong>
            <div class="space"></div>
            <div class="line">{{ $order->sales_name_snapshot }}</div>
            <p>Tanggal: {{ $order->order_date?->translatedFormat('d M Y') }}</p>
        </div>
        <div class="signature">
            <strong>Disetujui Oleh,</strong>
            <div class="space"></div>
            <div class="line">&nbsp;</div>
            <p>Tanggal: —</p>
        </div>
    </section>

    <footer>Dokumen dibuat melalui Meditech System · PT Meditech Cipta Inovasi</footer>

    <script>
        if (new URLSearchParams(window.location.search).has('autoprint')) {
            window.addEventListener('load', () => window.print());
        }
    </script>
</body>
</html>