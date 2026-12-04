@extends('admin.layouts.layout')

@section('title', 'Customer PO')
@section('page_title', 'Customer PO')
@section('page_breadcrumb', 'Sales / Customer PO')

@section('content')
{{-- Seluruh interaksi dikelola resources/js/modules/customer-pos.js lewat atribut data-cpo-*. --}}
<div data-cpo-root data-cpo-index-url="{{ route('customer-pos.index') }}" data-cpo-store-url="{{ route('customer-pos.store') }}" class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-primary-500">Sales Management</p>
            <h1 class="mt-1 text-2xl font-bold text-neutral-900">Customer PO</h1>
            <p class="mt-1 text-sm text-neutral-500">PO dari customer sebagai dasar pembuatan Sales Order. Hanya quotation Approved yang dapat diregistrasi.</p>
        </div>
        @can('customer_pos.create')
            <button type="button" data-cpo-open-register class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700">+ Registrasi Customer PO</button>
        @endcan
    </div>

    <p data-cpo-flash class="hidden rounded-lg bg-green-50 p-3 text-sm text-green-700" role="status"></p>

    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white">
        <div class="border-b border-neutral-100 p-4">
            <input data-cpo-search type="search" autocomplete="off" value="{{ request('search') }}" placeholder="Cari No. PO / quotation / customer..."
                   class="w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 sm:w-96">
        </div>
        <div data-cpo-results>
            @include('sales.customer-pos._results', ['pos' => $pos])
        </div>
    </section>

    {{-- Modal registrasi --}}
    <div data-cpo-register-modal class="fixed inset-0 z-[100] hidden items-center justify-center bg-neutral-950/50 p-3 sm:p-6" role="dialog" aria-modal="true">
        <form data-cpo-register-form enctype="multipart/form-data" class="max-h-[90vh] w-full max-w-lg space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
            <h2 class="text-lg font-bold text-neutral-900">Registrasi Customer PO</h2>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-quotation">Quotation (Approved) *</label>
                <select id="cpo-quotation" name="quotation_id" required class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm">
                    <option value="">— Pilih quotation —</option>
                    @foreach($eligible as $q)
                        <option value="{{ $q->quotation_id }}">{{ $q->quotation_number }} — {{ $q->bill_to_name_snapshot }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-number">No. Customer PO *</label>
                <input id="cpo-number" name="po_number" required maxlength="120" class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-date">Tanggal diterima *</label>
                <input id="cpo-date" name="received_date" type="date" required value="{{ now()->toDateString() }}" class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-file">Lampiran dokumen PO * (PDF/JPG/PNG, maks 5 MB)</label>
                <input id="cpo-file" name="attachment" type="file" required accept=".pdf,.jpg,.jpeg,.png" class="mt-1 w-full text-sm">
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-notes">Catatan</label>
                <textarea id="cpo-notes" name="notes" rows="2" maxlength="2000" class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm"></textarea>
            </div>
            <p data-cpo-register-error class="hidden rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert"></p>
            <div class="flex justify-end gap-2">
                <button type="button" data-cpo-close class="rounded-lg bg-neutral-100 px-4 py-2 text-sm font-semibold">Batal</button>
                <button type="submit" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700">Simpan</button>
            </div>
        </form>
    </div>

    {{-- Modal buat SO dari Customer PO --}}
    <div data-cpo-so-modal class="fixed inset-0 z-[100] hidden items-center justify-center bg-neutral-950/50 p-3 sm:p-6" role="dialog" aria-modal="true">
        <form data-cpo-so-form class="max-h-[90vh] w-full max-w-lg space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
            <h2 class="text-lg font-bold text-neutral-900">Buat Sales Order dari <span data-cpo-so-number></span></h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="text-sm font-semibold text-neutral-700" for="cpo-order-date">Tanggal SO *</label>
                    <input id="cpo-order-date" name="order_date" type="date" required value="{{ now()->toDateString() }}" class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-sm font-semibold text-neutral-700" for="cpo-delivery-date">Tanggal pengiriman *</label>
                    <input id="cpo-delivery-date" name="delivery_date" type="date" required class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-shipment">Metode pengiriman *</label>
                <input id="cpo-shipment" name="shipment_method" required maxlength="191" class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-ship-name">Ship To (nama)</label>
                <input id="cpo-ship-name" name="ship_to_name" maxlength="191" class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-ship-address">Ship To (alamat)</label>
                <textarea id="cpo-ship-address" name="ship_to_address" rows="2" class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm"></textarea>
            </div>
            <div>
                <label class="text-sm font-semibold text-neutral-700" for="cpo-peripheral">Catatan peripheral</label>
                <textarea id="cpo-peripheral" name="peripheral_notes" rows="2" class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm"></textarea>
            </div>
            <p data-cpo-so-error class="hidden rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert"></p>
            <div class="flex justify-end gap-2">
                <button type="button" data-cpo-close class="rounded-lg bg-neutral-100 px-4 py-2 text-sm font-semibold">Batal</button>
                <button type="submit" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700">Buat Sales Order</button>
            </div>
        </form>
    </div>
</div>
@endsection
