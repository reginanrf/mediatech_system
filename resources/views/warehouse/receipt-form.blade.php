@extends('admin.layouts.layout')

@section('title', 'Catat penerimaan barang')
@section('page_title', 'Catat penerimaan barang')
@section('page_breadcrumb', 'Warehouse')

@section('content')
<div class="operations-page mx-auto max-w-5xl space-y-5">
    <header>
        <a class="text-sm font-semibold text-primary-600" href="{{ route('goods-receipts.index') }}">← Kembali</a>
        <h1 class="ui-page-title mt-3">{{ 'Catat penerimaan barang' }}</h1>
    </header>
@if($orders->isEmpty())
    <p class="op-panel">Belum ada Supplier PO terkirim dengan sisa barang untuk diterima.</p>
@else
    <form method="get" class="op-form">
        <label>Referensi Supplier PO<select name="supplier_po_id">
            @foreach($orders as $order)
                <option value="{{ $order->supplier_po_id }}" @selected($order->supplier_po_id == $selected)>SPO-{{ $order->supplier_po_id }} · {{ $order->supplier_name }}</option>
            @endforeach
        </select></label>
        <button>Muat item</button>
    </form>
    <form method="post" action="{{ route('goods-receipts.order.store') }}" class="op-form">
        @csrf
        <input type="hidden" name="request_key" value="{{ old('request_key', (string) Str::uuid()) }}">
        <input type="hidden" name="supplier_po_id" value="{{ $selected }}">
        <label>Tanggal penerimaan<input type="date" name="receipt_date" required value="{{ old('receipt_date', today()->toDateString()) }}"></label>
        <label>Gudang<select name="warehouse_id" required>
            @foreach($warehouses as $warehouse)<option value="{{ $warehouse->warehouse_id }}" @selected(old('warehouse_id') == $warehouse->warehouse_id)>{{ $warehouse->warehouse_name }}</option>@endforeach
        </select></label>
        <div class="overflow-x-auto"><table><thead><tr><th>Barang</th><th>Mapping produk</th><th>Sisa PO</th><th>Jumlah diterima</th><th>Harga beli/unit</th></tr></thead><tbody>
            @foreach($lines as $line)
                <tr><td>{{ $line->description }}<input type="hidden" name="items[{{ $line->id }}][line_id]" value="{{ $line->id }}"></td>
                    <td><select name="items[{{ $line->id }}][product_id]" aria-label="Mapping {{ $line->description }}">
                        @unless($line->product_id)<option value="">Pilih produk</option>@endunless
                        @foreach($products as $product)
                            @if(! $line->product_id || $line->product_id == $product->product_id)
                                <option value="{{ $product->product_id }}" @selected(old("items.$line->id.product_id", $line->product_id) == $product->product_id)>{{ $product->sku }} · {{ $product->product_name }}</option>
                            @endif
                        @endforeach
                    </select></td>
                    <td>{{ $line->quantity - $line->received }} {{ $line->unit }}</td>
                    <td><input name="items[{{ $line->id }}][quantity]" aria-label="Jumlah {{ $line->description }}" type="number" min="0" max="{{ $line->quantity - $line->received }}" required value="{{ old("items.$line->id.quantity", 0) }}"></td>
                    <td>Rp {{ number_format($line->unit_cost, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody></table></div>
        <label>Catatan pemeriksaan<textarea name="notes">{{ old('notes') }}</textarea></label>
        <p class="text-xs text-neutral-500">Isi 0 untuk barang yang belum diterima. Daftarkan serial setelah menyimpan penerimaan.</p>
        <button>Simpan penerimaan barang</button>
    </form>
@endif
</div>
@endsection
