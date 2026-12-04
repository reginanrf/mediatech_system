@extends('admin.layouts.layout')

@section('title', 'Aturan Komisi Sales')
@section('page_title', 'Aturan Komisi Sales')
@section('page_breadcrumb', 'Sales incentive')

@section('content')
<div class="operations-page space-y-5">
    <header>
        <p class="text-xs font-bold text-primary-600">Sales incentive</p>
        <h1 class="ui-page-title">Aturan Komisi Sales</h1>
        <p class="mt-1 text-sm text-neutral-600">Kelola aturan komisi dan lihat simulasi per transaksi.</p>
    </header>
@if($editing || auth()->user()->can('commissions.create'))
<details class="op-panel" @if($editing || $errors->any()) open @endif><summary>{{ $editing ? 'Edit aturan' : 'Tambah aturan' }}</summary><form method="post" action="{{ $editing ? route('commissions.update', $editing->rule_id) : route('commissions.store') }}" class="op-form">@csrf @if($editing) @method('PUT') @endif
<label>Nama aturan<input name="rule_name" value="{{ old('rule_name', $editing?->rule_name) }}" required></label>
<label>Basis hitung<select name="basis_type"><option value="sales" @selected(old('basis_type', $editing?->basis_type) === 'sales')>Penjualan</option><option value="gross_profit" @selected(old('basis_type', $editing?->basis_type) === 'gross_profit')>Profit kotor</option></select></label>
<label>Perhitungan<select name="calculation_type"><option value="percentage" @selected(old('calculation_type', $editing?->calculation_type) === 'percentage')>Persentase</option><option value="fixed" @selected(old('calculation_type', $editing?->calculation_type) === 'fixed')>Nominal tetap</option></select></label>
<label>Rentang minimum<input type="number" name="minimum_basis_amount" required min="0" step=".01" value="{{ old('minimum_basis_amount', $editing?->minimum_basis_amount) }}"></label>
<label>Rentang maksimum<input type="number" name="maximum_basis_amount"  min="0" step=".01" value="{{ old('maximum_basis_amount', $editing?->maximum_basis_amount) }}"></label>
<label>Nilai komisi<input type="number" name="commission_value" required min="0" step=".0001" value="{{ old('commission_value', $editing?->commission_value) }}"></label>
<label>Berlaku sejak<input type="date" name="effective_from" required  value="{{ old('effective_from', $editing?->effective_from) }}"></label>
<label>Berlaku sampai<input type="date" name="effective_until" required  value="{{ old('effective_until', $editing?->effective_until) }}"></label>
<label>Prioritas<input type="number" name="priority" required min="0" step="1" value="{{ old('priority', $editing?->priority) }}"></label>
<button>Simpan aturan</button></form></details>@endif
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
            <td>{{ $rule->is_active ? 'Aktif' : 'Nonaktif' }} @can('commissions.update')<a href="{{ route('commissions.index', ['edit' => $rule->rule_id]) }}">Edit</a><form method="post" action="{{ route('commissions.toggle', $rule->rule_id) }}">@csrf @method('PATCH')<button name="active" value="{{ $rule->is_active ? 0 : 1 }}">{{ $rule->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endcan</td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-neutral-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table></div>
<h2>Simulasi per transaksi</h2>
<div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white"><table>
    <thead><tr><th scope="col">Sales Order</th><th scope="col">Sales</th><th scope="col">Penjualan</th><th scope="col">Profit aktual</th><th scope="col">Aturan</th><th scope="col">Estimasi komisi</th></tr></thead>
    <tbody>
    @forelse ($orders as $o)
        <tr>
            <td>{{ $o->so_number }}</td>
            <td>{{ $o->sales_name_snapshot }}</td>
            <td>{{ $o->grand_total === null ? 'Belum tersedia' : 'Rp '.number_format($o->grand_total, 0, ',', '.') }}</td>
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
