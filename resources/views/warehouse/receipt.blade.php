@extends('admin.layouts.layout')
@section('title', 'Detail penerimaan barang')
@section('page_title', 'Detail penerimaan barang')
@section('content')
<div class="operations-page space-y-5">
    <a href="{{ route('goods-receipts.index') }}" class="text-primary-700">← Penerimaan barang</a>
    <a class="op-link" href="{{ route('goods-receipts.print', $receipt) }}" target="_blank" rel="noopener">Cetak penerimaan</a>
    @can('view-delivery-notes')<a class="op-link" href="{{ route('goods-receipts.delivery-notes', $receipt) }}" target="_blank" rel="noopener">Cetak surat jalan terkait</a>@endcan
    <h1 class="ui-page-title">{{ $receipt->receipt_number }}</h1>
    <section class="op-panel">{{ $receipt->receipt_date->format('d M Y') }} · {{ $receipt->warehouse?->warehouse_name }} · {{ $receipt->status->value }}
        <p>{{ $receipt->notes }}</p>
    </section>
    <div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white">
        <table><thead><tr><th>Produk</th><th>Jumlah</th><th>Harga beli/unit</th><th>Nomor serial</th></tr></thead>
        <tbody>@foreach($receipt->items as $item)
            <tr><td>{{ $item->product?->product_name }}</td><td>{{ $item->quantity_received }} {{ $item->unit }}</td>
                <td>Rp {{ number_format($item->unit_cost, 2, ',', '.') }}</td><td>{{ $item->stockMovements->pluck('serial.serial_number')->filter()->join(', ') ?: '—' }}</td></tr>
        @endforeach</tbody></table>
    </div>
</div>
@endsection
