@extends('admin.layouts.layout')

@section('title', 'Delivery Note')
@section('page_title', 'Delivery Note')
@section('page_breadcrumb', 'Warehouse')

@section('content')
<div class="operations-page space-y-5">
    <header>
        <p class="text-xs font-bold text-primary-600">Warehouse</p>
        <h1 class="ui-page-title">Delivery Note</h1>
        <p class="mt-1 text-sm text-neutral-600">Telusuri penyerahan aktual barang berdasarkan Sales Order.</p>
    </header>
@can('inventory.update')<a class="op-link" href="{{ route('inventory.index', ['action' => 'goods-out']) }}">Buat Delivery Note</a>@endcan
<div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white"><table>
    <thead><tr><th scope="col">Delivery Note</th><th scope="col">Sales Order</th><th scope="col">Tujuan</th><th scope="col">Status</th></tr></thead>
    <tbody>
    @forelse ($notes as $n)
        <tr>
            <td><a href="{{ route('delivery-notes.show', $n->goods_issue_id) }}">{{ $n->goods_issue_number }}</a></td>
            <td>{{ $n->so_number }}</td>
            <td>{{ $n->ship_to_name_snapshot }}</td>
            <td>{{ $n->status }}</td>
        </tr>
    @empty
        <tr><td colspan="4" class="text-neutral-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $notes->links() }}
</div>
@endsection
