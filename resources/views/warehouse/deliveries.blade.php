@extends('admin.layouts.layout')

@section('title', 'Delivery Note')
@section('page_title', 'Delivery Note')
@section('page_breadcrumb', 'Warehouse')

@section('content')
<div class="operations-page space-y-5">
    <header>
        <p class="text-xs font-bold text-primary-600">Dokumen penyerahan barang</p>
        <h1 class="ui-page-title">Customer Delivery Note</h1>
        <p class="mt-1 text-sm text-neutral-600">Pilih Supplier PO sebagai sumber barang, tentukan Sales Order/customer tujuan, lalu catat quantity dan serial aktual yang diserahkan.</p>
    </header>
@can('inventory.update')@can('inventory.post')<a class="op-link" href="{{ route('delivery-notes.create') }}">Buat Delivery Note</a>@endcan
@endcan
<form method="get" class="flex flex-wrap gap-2">
    <input type="search" name="search" value="{{ request('search') }}" aria-label="Cari surat jalan, SO, atau penerima" placeholder="Cari surat jalan, SO, atau penerima">
    <button>Cari</button>
    @canany(['inventory.export', 'delivery_notes.export'])<button name="export" value="1">Export CSV</button>@endcanany
</form>
<div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white"><table>
    <thead><tr><th scope="col">Delivery Note</th><th scope="col">Sales Order</th><th scope="col">Tanggal</th><th scope="col">Penerima</th><th scope="col">Tujuan</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
    @forelse ($notes as $n)
        <tr>
            <td><a href="{{ route('delivery-notes.show', $n->goods_issue_id) }}">{{ $n->goods_issue_number }}</a></td>
            <td>{{ $n->so_number }}</td>
            <td>{{ $n->delivery_date ?? substr($n->posted_at, 0, 10) }}</td><td>{{ $n->recipient ?? '—' }}</td><td>{{ $n->ship_to_name_snapshot }}</td>
            <td>{{ $n->status }}</td>
            <td>@if($n->status === 'Posted')<a class="op-link" href="{{ route('delivery-notes.print', $n->goods_issue_id) }}" target="_blank" rel="noopener">Cetak</a>@endif</td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-neutral-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $notes->links() }}
</div>
@endsection
