@extends('admin.layouts.layout')

@section('title', 'Penerimaan Barang')
@section('page_title', 'Penerimaan Barang')
@section('page_breadcrumb', 'Warehouse')

@section('content')
<div class="operations-page space-y-5">
    <header>
        <p class="text-xs font-bold text-primary-600">Warehouse · Inbound operations</p>
        <h1 class="ui-page-title">Penerimaan Barang</h1>
        <p class="mt-1 text-sm text-neutral-600">Warehouse menerima dan memeriksa barang berdasarkan Supplier PO, mencatat quantity aktual, melakukan mapping Product, serta mendaftarkan serial number sebelum stok tersedia.</p>
    </header>
@can('inventory.create')
@can('inventory.post')
<a class="op-link" href="{{ route('goods-receipts.create') }}">+ Catat penerimaan</a>
@endcan
@endcan
<form method="get" class="flex flex-wrap gap-2">
    <input type="search" name="search" value="{{ request('search') }}" aria-label="Cari penerimaan, produk, atau supplier" placeholder="Cari penerimaan, produk, atau supplier">
    <button>Cari</button>
    @can('inventory.export')<button name="export" value="1">Export CSV</button>@endcan
</form>
<div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white"><table>
    <thead><tr><th scope="col">No. penerimaan</th><th scope="col">Supplier PO</th><th scope="col">Supplier</th><th scope="col">Gudang</th><th scope="col">Tanggal</th><th scope="col">Barang</th><th scope="col">Jumlah</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
    @forelse ($receipts as $r)
        <tr>
            <td><a href="{{ route('goods-receipts.show', $r->receipt_id) }}">{{ $r->receipt_number }}</a></td>
            <td>{{ $r->po ? 'SPO-'.$r->po : '—' }}</td>
            <td>{{ $r->supplier_name ?? '—' }}</td>
            <td>{{ $r->warehouse_name }}</td>
            <td>{{ $r->receipt_date }}</td>
            <td>{{ $r->product_name }}</td>
            <td>{{ $r->quantity_received }}</td>
            <td>{{ $r->status }}
                @if($r->status === 'Draft' && $r->po && ! $r->stocked)
                    @can('inventory.post')<a href="{{ route('goods-receipts.serials.edit', ['id' => $r->receipt_id, 'item' => $r->receipt_item_id]) }}">Daftarkan serial</a>@endcan
                @endif
            </td>
            <td><div class="flex flex-wrap gap-2"><a class="op-link" href="{{ route('goods-receipts.print', $r->receipt_id) }}" target="_blank" rel="noopener">Cetak penerimaan</a>
                @can('view-delivery-notes')<a class="op-link" href="{{ route('goods-receipts.delivery-notes', ['id' => $r->receipt_id, 'item' => $r->receipt_item_id]) }}" target="_blank" rel="noopener">Surat jalan terkait</a>@endcan
            </div></td>
        </tr>
    @empty
        <tr><td colspan="9" class="text-neutral-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $receipts->links() }}
</div>
@endsection
