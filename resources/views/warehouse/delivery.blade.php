@extends('admin.layouts.layout')

@section('title', 'Surat Jalan')
@section('page_title', 'Surat Jalan')
@section('page_breadcrumb', 'Warehouse')

@section('content')
<div class="operations-page space-y-5">
    <header>
        <p class="text-xs font-bold text-primary-600">Warehouse</p>
        <h1 class="ui-page-title">Surat Jalan</h1>
        <p class="mt-1 text-sm text-neutral-600">Dokumen pengiriman barang.</p>
    </header>
<section class="op-panel"><h2>{{ $note->goods_issue_number }}</h2><p>{{ $note->so_number }} · {{ $note->ship_to_name_snapshot }}</p><p>{{ $note->ship_to_address_snapshot }}</p><p>Tanggal penyerahan {{ $note->delivery_date ?? substr($note->posted_at, 0, 10) }} · Penerima {{ $note->recipient ?? '—' }}</p><p>{{ $note->notes }}</p></section>
<div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white"><table>
    <thead><tr><th scope="col">Barang</th><th scope="col">Sumber penerimaan</th><th scope="col">Serial</th><th scope="col">Gudang</th><th scope="col">Jumlah</th><th scope="col">Satuan</th></tr></thead>
    <tbody>
    @forelse ($items as $item)
        <tr>
            <td>{{ $item->product_name_snapshot }}</td>
            <td>{{ $item->receipt_number ?? '-' }} @if($item->supplier_po_id)(SPO-{{ $item->supplier_po_id }})@endif</td>
            <td>{{ $serials->get($item->goods_issue_item_id, collect())->pluck('serial_number')->join(', ') ?: '-' }}</td>
            <td>{{ $item->warehouse_name }}</td>
            <td>{{ $item->quantity_issued }}</td>
            <td>{{ $item->unit }}</td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-neutral-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table></div>
@if($note->status === 'Posted')<a class="op-link" href="{{ route('delivery-notes.print', $note->goods_issue_id) }}" target="_blank" rel="noopener">Cetak surat jalan</a>@endif
</div>
@endsection
