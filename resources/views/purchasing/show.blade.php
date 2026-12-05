@extends('admin.layouts.layout')

@section('title', 'Dokumen Supplier PO')
@section('page_title', 'Dokumen Supplier PO')
@section('page_breadcrumb', 'Purchasing')

@section('content')
<div class="operations-page space-y-5">
    <header>
        <p class="text-xs font-bold text-primary-600">Purchasing</p>
        <h1 class="ui-page-title">Dokumen Supplier PO</h1>
        <p class="mt-1 text-sm text-neutral-600">Rincian pemesanan barang kepada supplier.</p>
    </header>
<section class="op-panel"><h2>SPO-{{ $order->id }}</h2><p>{{ $order->supplier_name }} · {{ $order->status }}</p><p>Tanggal PO {{ $order->order_date ?? substr($order->created_at, 0, 10) }} · Target diterima {{ $order->requested_delivery_date ?? '—' }}</p><p>{{ $order->notes }}</p></section>
<div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white"><table>
    <thead><tr><th scope="col">Barang</th><th scope="col">Jumlah</th><th scope="col">Harga beli satuan</th><th scope="col">Jumlah diterima</th></tr></thead>
    <tbody>
    @forelse ($items as $item)
        <tr>
            <td>{{ $item->description }}<div class="text-xs text-neutral-500">{{ $item->specification }}</div></td>
            <td>{{ $item->quantity }} {{ $item->unit }}</td>
            <td>{{ $item->unit_cost === null ? 'Belum tersedia' : 'Rp '.number_format($item->unit_cost, 0, ',', '.') }}</td>
            <td>{{ $item->received }}</td>
        </tr>
    @empty
        <tr><td colspan="4" class="text-neutral-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table></div>
<div class="flex gap-3 print:hidden"><a class="op-link" href="{{ route('supplier-pos.print', $order->id) }}" target="_blank" rel="noopener">Cetak / PDF</a>
@can('supplier_pos.update')
@if($order->status === 'Draft')<a class="op-link" href="{{ route('supplier-pos.edit', $order->id) }}">Edit draft</a>@endif
<form method="post" action="{{ route('supplier-pos.update', $order->id) }}">@csrf @method('PATCH')
@if($order->status === 'Draft')<button name="status" value="Sent">Tandai terkirim</button>@endif
@if(in_array($order->status, ['Draft','Sent']))<button name="status" value="Cancelled">Batalkan</button>@endif
</form>@endcan</div>
</div>
@endsection
