@extends('admin.layouts.layout')

@section('title', 'Profit per Transaksi')
@section('page_title', 'Profit per Transaksi')
@section('page_breadcrumb', 'Sales & procurement analytics')

@section('content')
<div class="operations-page space-y-5">
    <header>
        <p class="text-xs font-bold text-primary-600">Sales & procurement analytics</p>
        <h1 class="ui-page-title">Profit per Transaksi</h1>
        <p class="mt-1 text-sm text-neutral-600">Bandingkan nilai penjualan dengan komitmen pembelian dan biaya penerimaan aktual.</p>
    </header>
<div class="grid gap-3 md:grid-cols-3">@foreach(['Penjualan seluruh SO' => $summary->sales, 'Nilai Supplier PO' => $summary->purchases, 'Profit estimasi SO ber-PO' => $summary->profit] as $label => $value)<section class="op-panel"><p>{{ $label }}</p><h2>{{ $value === null ? 'Belum tersedia' : 'Rp '.number_format($value, 0, ',', '.') }}</h2></section>@endforeach</div>
@can('profit.export')<a class="op-link" href="{{ route('profit.index', ['export' => 1]) }}">Export CSV</a>@endcan
<div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white"><table>
    <thead><tr><th scope="col">Sales Order</th><th scope="col">Customer</th><th scope="col">Penjualan</th><th scope="col">Biaya PO</th><th scope="col">Biaya penerimaan</th><th scope="col">Profit estimasi</th><th scope="col">Profit atas penerimaan</th><th scope="col">Margin estimasi</th></tr></thead>
    <tbody>
    @forelse ($orders as $o)
        <tr>
            <td>{{ $o->so_number }}</td>
            <td>{{ $o->sold_to_name_snapshot }}</td>
            <td>{{ $o->grand_total === null ? 'Belum tersedia' : 'Rp '.number_format($o->grand_total, 0, ',', '.') }}</td>
            <td>{{ $o->purchase_cost === null ? 'Belum tersedia' : 'Rp '.number_format($o->purchase_cost, 0, ',', '.') }}</td>
            <td>{{ $o->received_cost === null ? 'Belum tersedia' : 'Rp '.number_format($o->received_cost, 0, ',', '.') }}</td>
            <td>{{ $o->estimated_profit === null ? 'Belum tersedia' : 'Rp '.number_format($o->estimated_profit, 0, ',', '.') }}</td>
            <td>{{ $o->received_profit === null ? 'Belum tersedia' : 'Rp '.number_format($o->received_profit, 0, ',', '.') }}</td>
            <td>{{ $o->estimated_profit !== null && $o->grand_total > 0 ? number_format(100 * $o->estimated_profit / $o->grand_total, 1, ',', '.').'%' : '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-neutral-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $orders->links() }}
</div>
@endsection
