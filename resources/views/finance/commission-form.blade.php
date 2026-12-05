@extends('admin.layouts.layout')

@section('title', $editing ? 'Edit aturan komisi' : 'Tambah aturan komisi')
@section('page_title', $editing ? 'Edit aturan komisi' : 'Tambah aturan komisi')
@section('page_breadcrumb', 'Sales incentive')

@section('content')
<div class="operations-page mx-auto max-w-5xl space-y-5">
    <header>
        <a class="text-sm font-semibold text-primary-600" href="{{ route('commissions.index') }}">← Kembali</a>
        <h1 class="ui-page-title mt-3">{{ $editing ? 'Edit aturan komisi' : 'Tambah aturan komisi' }}</h1>
    </header>
<form method="post" action="{{ $editing ? route('commissions.update', $editing->rule_id) : route('commissions.store') }}" class="op-form">@csrf @if($editing) @method('PUT') @endif
<label>Nama aturan<input name="rule_name" value="{{ old('rule_name', $editing?->rule_name) }}" required></label>
<label>Basis hitung<select name="basis_type"><option value="sales" @selected(old('basis_type', $editing?->basis_type) === 'sales')>Penjualan</option><option value="gross_profit" @selected(old('basis_type', $editing?->basis_type) === 'gross_profit')>Profit kotor</option></select></label>
<label>Perhitungan<select name="calculation_type"><option value="percentage" @selected(old('calculation_type', $editing?->calculation_type) === 'percentage')>Persentase</option><option value="fixed" @selected(old('calculation_type', $editing?->calculation_type) === 'fixed')>Nominal tetap</option></select></label>
<label>Rentang minimum<input type="number" name="minimum_basis_amount" required min="0" step=".01" value="{{ old('minimum_basis_amount', $editing?->minimum_basis_amount) }}"></label>
<label>Rentang maksimum<input type="number" name="maximum_basis_amount"  min="0" step=".01" value="{{ old('maximum_basis_amount', $editing?->maximum_basis_amount) }}"></label>
<label>Nilai komisi<input type="number" name="commission_value" required min="0" step=".0001" value="{{ old('commission_value', $editing?->commission_value) }}"></label>
<label>Berlaku sejak<input type="date" name="effective_from" required  value="{{ old('effective_from', $editing?->effective_from) }}"></label>
<label>Berlaku sampai<input type="date" name="effective_until" required  value="{{ old('effective_until', $editing?->effective_until) }}"></label>
<label>Prioritas<input type="number" name="priority" required min="0" step="1" value="{{ old('priority', $editing?->priority) }}"></label>
<button>Simpan aturan</button></form>
</div>
@endsection
