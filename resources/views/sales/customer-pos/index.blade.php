@extends('admin.layouts.layout')

@section('title', 'Customer PO')
@section('page_title', 'Customer PO')
@section('page_breadcrumb', 'Sales / Customer PO')

@section('content')
{{-- Seluruh interaksi dikelola resources/js/modules/customer-pos.js lewat atribut data-cpo-*. --}}
<div data-cpo-root data-cpo-index-url="{{ route('customer-pos.index') }}" class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <p class="mb-2 text-xs font-bold text-primary-600">Sales workspace</p>
            <h1 class="ui-page-title">Customer Purchase Order</h1>
            <p class="mt-1.5 max-w-3xl text-xs leading-relaxed text-neutral-500">Catat dokumen PO yang diterima dari customer sebagai bukti persetujuan dan referensi pembuatan Sales Order.</p>
        </div>
        <div class="flex items-center gap-2">
        @can('customer_pos.export')
            <a class="ui-button ui-button-secondary" href="{{ route('customer-pos.index', ['export' => 1, 'search' => request('search')]) }}">Export CSV</a>
        @endcan
        @can('customer_pos.create')
            <a href="{{ route('customer-pos.create') }}" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700">+ Registrasi Customer PO</a>
        @endcan
        </div>
    </div>


    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white">
        <div class="border-b border-neutral-100 p-4">
            <input data-cpo-search type="search" autocomplete="off" value="{{ request('search') }}" placeholder="Cari No. PO / quotation / customer..."
                   class="w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 sm:w-96">
        </div>
        <div data-cpo-results>
            @include('sales.customer-pos._results', ['pos' => $pos])
        </div>
    </section>
</div>
@endsection
