@use('App\Support\Sales\QuotationFormat')
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Penawaran {{ $quotation->quotation_number }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #20252b; font: 10pt Arial, Helvetica, sans-serif; }
        .toolbar { display: flex; justify-content: flex-end; gap: 8px; margin: 0 0 18px; }
        .toolbar button { border: 0; border-radius: 5px; padding: 9px 15px; background: #173f5f; color: #fff; cursor: pointer; }
        .top { display: grid; grid-template-columns: 1.2fr 1fr; gap: 22px; padding-bottom: 14px; border-bottom: 3px solid #222; }
        .company h1 { margin: 0 0 6px; font-size: 19pt; }
        .company p, .meta p { margin: 3px 0; line-height: 1.35; }
        .meta { display: grid; grid-template-columns: 125px 12px 1fr; align-content: start; gap: 5px 4px; }
        .meta strong.title { grid-column: 1 / -1; text-align: right; font-size: 20pt; margin-bottom: 5px; }
        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin: 16px 0; }
        .panel { background: #f0f2f4; padding: 12px; min-height: 86px; }
        .panel h3 { margin: 0 0 9px; color: #60666d; font-size: 9pt; text-transform: uppercase; }
        .panel p { margin: 4px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        thead { display: table-header-group; }
        tfoot { display: table-footer-group; }
        th { padding: 9px 8px; background: #173f5f; color: #fff; text-align: left; font-size: 9pt; }
        td { padding: 9px 8px; border-bottom: 1px solid #cfd4d9; vertical-align: top; }
        tr { break-inside: avoid; page-break-inside: avoid; }
        .right { text-align: right; white-space: nowrap; }
        .bottom { display: grid; grid-template-columns: 1fr 330px; gap: 18px; margin-top: 14px; align-items: start; }
        .notes { min-height: 95px; border-top: 2px solid #333; border-bottom: 2px solid #333; padding: 8px 0; }
        .notes h3 { margin: 0 0 8px; font-size: 10pt; }
        .totals { background: #f0f2f4; padding: 9px; }
        .total-row { display: flex; justify-content: space-between; gap: 15px; padding: 6px 2px; }
        .grand { margin: 5px -9px -9px; padding: 10px; background: #173f5f; color: #fff; font-weight: bold; }
        .signature { margin: 28px 0 0 auto; width: 260px; text-align: center; break-inside: avoid; page-break-inside: avoid; }
        .signature .space { height: 55px; }
        .signature .line { border-bottom: 1px solid #333; padding-bottom: 5px; font-weight: bold; }
        footer { margin-top: 22px; text-align: center; color: #777; font-size: 8pt; }
        @media print {
            .toolbar { display: none !important; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            a { color: inherit; text-decoration: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <header class="top">
        <div class="company">
            <h1>PT Meditech Cipta Inovasi</h1>
            <p>Jl. Neo Paloma II Blok S10 No 26 Cluster Garden Ville, Desa Ciakar, Kec. Panongan, Kab. Tangerang, Banten.</p>
            <p>Tel. 021 - 8908 - 8898 · info@meditech.co.id</p>
        </div>
        <div class="meta">
            <strong class="title">PENAWARAN</strong>
            <span>Nomor</span><span>:</span><strong>{{ $quotation->quotation_number }}</strong>
            <span>Tanggal</span><span>:</span><strong>{{ $quotation->quotation_date?->translatedFormat('d M Y') }}</strong>
            <span>Berlaku sampai</span><span>:</span><strong>{{ $quotation->valid_until?->translatedFormat('d M Y') }}</strong>
            <span>Pembayaran</span><span>:</span><strong>{{ $quotation->payment_terms_snapshot ?: 'Sesuai kesepakatan' }}</strong>
        </div>
    </header>

    <section class="parties">
        <div class="panel">
            <h3>Kepada</h3>
            <strong>{{ $quotation->bill_to_name_snapshot }}</strong>
            <p>{{ $quotation->bill_to_address_snapshot ?: '-' }}</p>
            @if($quotation->contact_phone_snapshot)<p>Tel. {{ $quotation->contact_phone_snapshot }}</p>@endif
            @if($quotation->attention_snapshot)<p>{{ $quotation->attention_snapshot }}</p>@endif
        </div>
        <div class="panel">
            <h3>Informasi penawaran</h3>
            <p>Sales: <strong>{{ $quotation->salesperson?->name ?? $quotation->creator?->name ?? '-' }}</strong></p>
            <p>Masa berlaku: <strong>{{ $quotation->valid_until?->translatedFormat('d M Y') }}</strong></p>
            <p>Status: <strong>{{ $quotation->status }}</strong></p>
        </div>
    </section>

    <table>
        <thead>
            <tr>
                <th style="width:5%">No.</th>
                <th style="width:13%">Kode Barang</th>
                <th>Nama Barang</th>
                <th class="right" style="width:9%">Kts.</th>
                <th class="right" style="width:15%">@Harga</th>
                <th class="right" style="width:9%">Diskon</th>
                <th class="right" style="width:17%">Total Harga</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quotation->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->product_code_snapshot }}</td>
                    <td>{{ $item->product_name_snapshot }}</td>
                    <td class="right">{{ $item->quantity }} {{ $item->unit_snapshot }}</td>
                    <td class="right">{{ QuotationFormat::rupiah($item->unit_price) }}</td>
                    <td class="right">{{ QuotationFormat::percent($item->discount) }}</td>
                    <td class="right">{{ QuotationFormat::rupiah($item->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <section class="bottom">
        <div class="notes">
            <h3>Keterangan</h3>
            <div>{{ $quotation->notes ?: '-' }}</div>
        </div>
        <div class="totals">
            <div class="total-row"><span>Sub Total</span><strong>{{ QuotationFormat::rupiah($quotation->subtotal) }}</strong></div>
            <div class="total-row"><span>Diskon</span><strong>{{ QuotationFormat::rupiah($quotation->discount_amount) }}</strong></div>
            <div class="total-row"><span>PPN ({{ QuotationFormat::percent($quotation->tax_rate) }})</span><strong>{{ QuotationFormat::rupiah($quotation->tax_amount) }}</strong></div>
            <div class="total-row"><span>Biaya Lain-lain</span><strong>{{ QuotationFormat::rupiah($quotation->other_charges) }}</strong></div>
            <div class="total-row grand"><span>Total Penawaran</span><strong>{{ QuotationFormat::rupiah($quotation->grand_total) }}</strong></div>
        </div>
    </section>

    <section class="signature">
        <strong>Bagian Penjualan,</strong>
        <div class="space"></div>
        <div class="line">{{ $quotation->salesperson?->name ?? $quotation->creator?->name ?? '-' }}</div>
        <p>Tanggal: {{ $quotation->quotation_date?->translatedFormat('d M Y') }}</p>
    </section>

    <footer>Dokumen dibuat melalui Meditech System · PT Meditech Cipta Inovasi</footer>

    <script>
        if (new URLSearchParams(window.location.search).has('autoprint')) {
            window.addEventListener('load', () => window.print());
        }
    </script>
</body>
</html>
