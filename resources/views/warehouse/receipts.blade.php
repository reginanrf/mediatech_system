@extends('admin.layouts.layout')

@section('title', 'Penerimaan Barang')
@section('page_title', 'Penerimaan Barang')
@section('page_breadcrumb', 'Warehouse')

@section('content')
<div class="operations-page space-y-5">
    <header>
        <p class="text-xs font-bold text-primary-600">Warehouse</p>
        <h1 class="ui-page-title">Penerimaan Barang</h1>
        <p class="mt-1 text-sm text-neutral-600">Catat penerimaan aktual per item Supplier PO, gudang, dan nomor serial.</p>
    </header>
@can('inventory.create')
@can('inventory.post')
<details class="op-panel" @if($errors->any()) open @endif><summary>Catat penerimaan</summary>
<form method="post" class="op-form" action="{{ route('goods-receipts.store') }}">@csrf
<input type="hidden" name="request_key" value="{{ old('request_key', (string) Str::uuid()) }}">
<label>Item Supplier PO<select required name="supplier_po_item_id"><option value="">Pilih item</option>@foreach($lines as $line)<option value="{{ $line->id }}" @selected(old('supplier_po_item_id') == $line->id)>SPO-{{ $line->supplier_po_id }} · {{ $line->supplier_name }} · {{ $line->description }} (sisa {{ $line->quantity - $line->received }})</option>@endforeach</select></label>
<label>Mapping produk<select required name="product_id">@foreach($products as $product)<option value="{{ $product->product_id }}" @selected(old('product_id') == $product->product_id)>{{ $product->sku }} · {{ $product->product_name }}</option>@endforeach</select></label>
<label>Gudang<select required name="warehouse_id">@foreach($warehouses as $warehouse)<option value="{{ $warehouse->warehouse_id }}" @selected(old('warehouse_id') == $warehouse->warehouse_id)>{{ $warehouse->warehouse_name }}</option>@endforeach</select></label>
<label>Jumlah aktual<input type="number" name="quantity" min="1" required value="{{ old('quantity', 1) }}"></label>
<label>Nomor serial (satu per baris)<textarea name="serial_text">{{ old('serial_text') }}</textarea></label>
<div class="flex flex-wrap gap-2"><button>Posting penerimaan</button><button name="await_serials" value="1">Simpan sambil menunggu serial</button></div>
</form></details>
@endcan
@endcan
<div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white"><table>
    <thead><tr><th scope="col">No. penerimaan</th><th scope="col">Supplier PO</th><th scope="col">Supplier</th><th scope="col">Gudang</th><th scope="col">Tanggal</th><th scope="col">Barang</th><th scope="col">Jumlah</th><th scope="col">Status</th></tr></thead>
    <tbody>
    @forelse ($receipts as $r)
        <tr>
            <td>{{ $r->receipt_number }}</td>
            <td>{{ $r->po ? 'SPO-'.$r->po : '—' }}</td>
            <td>{{ $r->supplier_name ?? '—' }}</td>
            <td>{{ $r->warehouse_name }}</td>
            <td>{{ $r->receipt_date }}</td>
            <td>{{ $r->product_name }}</td>
            <td>{{ $r->quantity_received }}</td>
            <td>{{ $r->status }}
                @if($r->status === 'Draft' && $r->po)
                    @can('inventory.post')<details><summary>Daftarkan serial</summary><form method="post" action="{{ route('goods-receipts.serials', $r->receipt_id) }}">@csrf<label>Nomor serial per baris<textarea name="serial_text" required></textarea></label><button>Posting stok</button></form></details>@endcan
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-neutral-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $receipts->links() }}
</div>
@endsection
