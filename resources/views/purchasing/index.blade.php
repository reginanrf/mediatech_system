@extends('admin.layouts.layout')

@section('title', 'Supplier Purchase Order')
@section('page_title', 'Supplier Purchase Order')
@section('page_breadcrumb', 'Purchasing')

@section('content')
<div class="operations-page space-y-5">
    <header>
        <p class="text-xs font-bold text-primary-600">Purchasing workspace</p>
        <h1 class="ui-page-title">Supplier Purchase Order</h1>
        <p class="mt-1 text-sm text-neutral-600">Buat dokumen pemesanan dengan nama supplier yang diinput langsung. Referensi Sales Order bersifat opsional dan dapat digunakan untuk mengambil item, quantity, serta harga jual sebagai pembanding harga beli.</p>
    </header>
@can('supplier_pos.create')
    <a class="op-link" href="{{ route('supplier-pos.create') }}">+ Buat Supplier PO</a>
@endcan
<form method="get" class="flex flex-wrap items-center gap-2">
    <input name="search" aria-label="Cari Supplier PO" placeholder="Cari PO, supplier, atau SO" value="{{ request('search') }}">
    <select name="status" aria-label="Status"><option value="">Semua status</option>@foreach(['Draft','Sent','Partially Received','Completed','Cancelled'] as $status)<option @selected(request('status') === $status)>{{ $status }}</option>@endforeach</select>
    <button>Cari</button>
    @can('supplier_pos.export')<button name="export" value="1">Export CSV</button>@endcan
</form>
<div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white"><table>
    <thead><tr><th scope="col">No. Supplier PO</th><th scope="col">Supplier</th><th scope="col">Referensi SO</th><th scope="col">Tanggal PO</th><th scope="col">Target diterima</th><th scope="col">Total pembelian</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
    @forelse ($orders as $po)
        <tr>
            <td>SPO-{{ $po->id }}</td>
            <td>{{ $po->supplier_name }}</td>
            <td>{{ $po->so_number ?? '—' }}</td>
            <td>{{ $po->order_date ?? substr($po->created_at, 0, 10) }}</td><td>{{ $po->requested_delivery_date ?? '—' }}</td><td>Rp {{ number_format($po->total, 0, ',', '.') }}</td><td>{{ $po->status }}</td>
            <td><a href="{{ route('supplier-pos.show', $po->id) }}">Detail</a> <a class="op-link" href="{{ route('supplier-pos.print', $po->id) }}" target="_blank" rel="noopener">Cetak</a></td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-neutral-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $orders->links() }}
</div>
@endsection
