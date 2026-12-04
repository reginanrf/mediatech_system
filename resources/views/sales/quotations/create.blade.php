@extends('admin.layouts.layout')
@section('page_title', 'Quotation')
@section('page_breadcrumb', 'Sales & finance')
@section('content')<div class="mx-auto max-w-5xl space-y-5 px-4 py-6 sm:px-6"><div><a href="{{ route('quotations.index') }}" class="text-sm font-semibold text-primary-600">← Quotation</a><h1 class="mt-3 text-2xl font-bold text-neutral-900">Buat Quotation</h1><p class="mt-1 text-sm text-neutral-500">Lengkapi customer, produk, dan ketentuan penawaran.</p></div>@include('sales.quotations._form')</div>@endsection
