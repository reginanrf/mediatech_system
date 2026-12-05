@extends('admin.layouts.layout')

@section('title', 'Aturan Komisi Sales')
@section('page_title', 'Aturan Komisi Sales')
@section('page_breadcrumb', 'Sales incentive')

@section('content')
<div class="operations-page space-y-5">
    <header>
        <p class="text-xs font-bold text-primary-600">Sales incentive</p>
        <h1 class="ui-page-title">Aturan Komisi Sales</h1>
        <p class="mt-1 text-sm text-neutral-600">Lihat aturan komisi dan simulasi berdasarkan transaksi Sales Order. Sales hanya dapat melihat simulasi transaksinya sendiri dan tidak dapat mengubah aturan.</p>
    </header>
@can('commissions.create')
    <a class="op-link" href="{{ route('commissions.create') }}">+ Tambah aturan</a>
@endcan
<div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white"><table>
    <thead><tr><th scope="col">Aturan</th><th scope="col">Basis</th><th scope="col">Rentang</th><th scope="col">Nilai</th><th scope="col">Periode</th><th scope="col">Prioritas</th><th scope="col">Status</th></tr></thead>
    <tbody>
    @forelse ($rules as $rule)
        <tr>
            <td>{{ $rule->rule_name }}</td>
            <td>{{ $rule->basis_type }}</td>
            <td>{{ $rule->minimum_basis_amount }} · {{ $rule->maximum_basis_amount ?? '—' }}</td>
            <td>{{ $rule->commission_value }} {{ $rule->calculation_type === 'percentage' ? '%' : 'Rp' }}</td>
            <td>{{ $rule->effective_from }} · {{ $rule->effective_until }}</td>
            <td>{{ $rule->priority }}</td>
            <td>{{ $rule->is_active ? 'Aktif' : 'Nonaktif' }} @can('commissions.update')<a href="{{ route('commissions.edit', $rule->rule_id) }}">Edit</a><form method="post" action="{{ route('commissions.toggle', $rule->rule_id) }}">@csrf @method('PATCH')<button name="active" value="{{ $rule->is_active ? 0 : 1 }}">{{ $rule->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endcan</td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-neutral-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table></div>
<h2>Simulasi per transaksi</h2>
<form method="get" class="flex flex-wrap gap-2">
    <input type="search" name="search" aria-label="Cari SO atau sales" placeholder="Cari SO atau sales" value="{{ request('search') }}"><button>Cari</button>
    @can('commissions.export')<button name="export" value="1">Export CSV</button>@endcan
</form>
<div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white"><table>
    <thead><tr><th scope="col">Sales Order</th><th scope="col">Sales</th><th scope="col">Penjualan</th><th scope="col">Profit aktual</th><th scope="col">Aturan</th><th scope="col">Estimasi komisi</th></tr></thead>
    <tbody>
    @forelse ($orders as $o)
        <tr>
            <td>{{ $o->so_number }}</td>
            <td>{{ $o->sales_name_snapshot }}</td>
            <td>{{ $o->revenue === null ? 'Belum tersedia' : 'Rp '.number_format($o->revenue, 0, ',', '.') }}</td>
            <td>{{ $o->received_profit === null ? 'Belum tersedia' : 'Rp '.number_format($o->received_profit, 0, ',', '.') }}</td>
            <td>{{ $o->rule ?? '—' }}</td>
            <td>{{ $o->commission !== null ? 'Rp '.number_format((float) (string) $o->commission, 0, ',', '.') : '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-neutral-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $orders->links() }}
</div>
@endsection
