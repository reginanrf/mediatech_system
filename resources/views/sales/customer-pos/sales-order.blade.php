@extends('admin.layouts.layout')

@section('title', 'Buat Sales Order')
@section('page_title', 'Buat Sales Order')
@section('page_breadcrumb', 'Sales')

@section('content')
<div class="operations-page mx-auto max-w-3xl space-y-5">
    <a class="text-sm font-semibold text-primary-600" href="{{ route('customer-pos.index') }}">← Customer PO</a>
    <form method="post" action="{{ route('customer-pos.create-sales-order', $customerPo) }}" enctype="multipart/form-data" class="op-form">
            @csrf
            <h2 class="text-lg font-bold text-neutral-900">Buat Sales Order dari {{ $customerPo->po_number }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="text-sm font-semibold text-neutral-700" for="cpo-order-date">Tanggal SO *</label>
                    <input id="cpo-order-date" name="order_date" type="date" required  class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm" value="{{ old('order_date', now()->toDateString()) }}">
                </div>
                <div>
                    <label class="text-sm font-semibold text-neutral-700" for="cpo-delivery-date">Tanggal pengiriman *</label>
                    <input id="cpo-delivery-date" name="delivery_date" type="date" required class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm" value="{{ old('delivery_date') }}">
                </div>
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-shipment">Metode pengiriman *</label>
                <input id="cpo-shipment" name="shipment_method" required maxlength="191" class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm" value="{{ old('shipment_method') }}">
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-ship-name">Ship To (nama)</label>
                <input id="cpo-ship-name" name="ship_to_name" maxlength="191" class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm" value="{{ old('ship_to_name') }}">
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-ship-address">Ship To (alamat)</label>
                <textarea id="cpo-ship-address" name="ship_to_address" rows="2" class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm">{{ old('ship_to_address') }}</textarea>
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-peripheral">Catatan peripheral</label>
                <textarea id="cpo-peripheral" name="peripheral_notes" rows="2" class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm">{{ old('peripheral_notes') }}</textarea>
            </div>

            <div class="flex justify-end gap-2">
                <a href="{{ route('customer-pos.index') }}" class="rounded-lg bg-neutral-100 px-4 py-2 text-sm font-semibold">Batal</a>
                <button type="submit" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700">Buat Sales Order</button>
            </div>
        </form>
</div>
@endsection
