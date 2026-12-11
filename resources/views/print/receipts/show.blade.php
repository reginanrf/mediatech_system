@extends('print.layouts.document')
@use('App\Support\Sales\QuotationFormat')
@php
    $title = 'PENERIMAAN BARANG';
    $number = $receipt->receipt_number;
    $back = route('goods-receipts.show', $receipt);
    $audience = 'Dokumen internal gudang';
    $meta = ['Tanggal dokumen' => $receipt->receipt_date?->translatedFormat('d M Y'), 'Status' => $receipt->status->value, 'Gudang' => $receipt->warehouse?->warehouse_name];
    $signatures = ['Diterima oleh (Warehouse)' => null, 'Diperiksa oleh' => null];
@endphp
@section('content')
    <table class="doc-table">
        <thead><tr><th>Produk</th><th class="num">Qty diterima</th><th class="num">Harga beli / unit</th><th>Nomor serial</th></tr></thead>
        <tbody>
            @foreach($receipt->items as $item)
                @php
                    $chunks = $item->stockMovements->pluck('serial.serial_number')->filter()->chunk(12);
                @endphp
                @foreach($chunks->isEmpty() ? [collect()] : $chunks as $chunk)
                    <tr><td>{{ $item->product?->product_name }}@unless($loop->first)<div class="spec">Serial lanjutan</div>@endunless</td>
                        <td class="num">{{ $loop->first ? $item->quantity_received.' '.$item->unit : '—' }}</td>
                        <td class="num">{{ $loop->first ? QuotationFormat::rupiah($item->unit_cost) : '—' }}</td>
                        <td class="serials">@forelse($chunk as $serial)<span>{{ $serial }}</span>@empty — @endforelse</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
    <section class="notes"><h3>Catatan penerimaan</h3><p>{{ $receipt->notes ?: '—' }}</p></section>
@endsection
