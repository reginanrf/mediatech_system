@extends('admin.layouts.layout')

@section('title', 'Pengaturan Aplikasi')
@section('page_title', 'Pengaturan Aplikasi')
@section('page_breadcrumb', 'Administration')

@section('content')
<div class="operations-page space-y-5">
    <header>
        <p class="mb-2 text-xs font-bold text-primary-600">Administration</p>
        <h1 class="ui-page-title">Pengaturan Aplikasi</h1>
            <p class="mt-1.5 max-w-3xl text-xs leading-relaxed text-neutral-500">Atur konfigurasi global yang memengaruhi perhitungan dokumen transaksi.</p>
    </header>
<section class="op-panel"><h2>Pengaturan Pajak</h2><p>Tarif aktif {{ (float) $rate }}%</p>
@can('manage-tax-settings')
<form method="post" action="{{ route('app-settings.update') }}" class="op-form">@csrf @method('PUT')
<label>Tarif PPN (%)<input name="tax_rate" required type="number" min="0" max="100" step=".0001" value="{{ old('tax_rate', (float) $rate) }}"></label>
<button>Simpan pengaturan pajak</button></form>@endcan</section>
</div>
@endsection
