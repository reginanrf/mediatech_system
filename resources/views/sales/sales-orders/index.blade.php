@extends('admin.layouts.layout')

@section('title', 'Sales Order')
@section('page_title', 'Sales Order')
@section('page_breadcrumb', 'Sales / Sales Order')

@section('content')
{{-- Seluruh interaksi dikelola resources/js/modules/sales-orders.js lewat atribut data-so-*. --}}
<div data-so-root data-so-index-url="{{ route('sales-orders.index') }}" data-so-per-page="{{ $perPage }}" class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-primary-500">Sales Management</p>
            <h1 class="mt-1 text-2xl font-bold text-neutral-900">Sales Order</h1>
            <p class="mt-1 text-sm text-neutral-500">
                Pesanan dari quotation yang disetujui. Produk tersimpan sebagai snapshot; penyerahan barang dibuat
                melalui Delivery Note oleh Warehouse.
            </p>
        </div>
        @can('quotations.read')
            <a href="{{ route('quotations.index') }}" class="rounded-lg border border-neutral-200 bg-white px-4 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-50">Lihat quotation</a>
        @endcan
    </div>

    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white">
        <div class="border-b border-neutral-100 p-4">
            <form data-so-filter-form method="GET" action="{{ route('sales-orders.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <input data-so-search type="search" name="search" value="{{ request('search') }}" autocomplete="off"
                       placeholder="Cari SO / customer..."
                       class="w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100 sm:w-96">
                <select data-so-status name="status" class="rounded-lg border border-neutral-200 px-3 py-2 text-sm outline-none focus:border-primary-500">
                    <option value="">Semua status</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-neutral-800 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-700">Filter</button>
            </form>
        </div>

        <div class="flex items-center justify-between px-4 py-2 text-xs text-neutral-500">
            <span data-so-feedback aria-live="polite">Data diperbarui berdasarkan filter.</span>
            <span data-so-loading class="hidden font-semibold text-primary-600">Memuat...</span>
        </div>

        <div data-so-results>
            @include('sales.sales-orders._results', ['orders' => $orders, 'cancelable' => $cancelable])
        </div>
    </section>

    {{-- Modal detail (popup, bukan halaman baru). Isi dimuat dari rute sales-orders.show. --}}
    <div data-so-modal class="fixed inset-0 z-[100] hidden items-center justify-center bg-neutral-950/50 p-3 sm:p-6" role="dialog" aria-modal="true">
        <div data-so-modal-content class="w-full max-w-4xl"></div>
    </div>

    {{-- Modal pembatalan --}}
    <div data-so-cancel-modal class="fixed inset-0 z-[110] hidden items-center justify-center bg-neutral-950/50 p-3 sm:p-6" role="dialog" aria-modal="true">
        <form data-so-cancel-form class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-2xl">
            <div>
                <h2 class="text-lg font-bold text-neutral-900">Konfirmasi pembatalan <span data-so-cancel-number></span></h2>
                <p class="mt-1 text-sm text-neutral-500">SO akan berstatus Cancelled dan tetap dipertahankan dalam histori. Quotation dan produk tidak dihapus.</p>
            </div>
            <div>
                <label for="so-cancel-reason" class="text-sm font-semibold text-neutral-700">Alasan pembatalan *</label>
                <textarea id="so-cancel-reason" name="reason" rows="3" required maxlength="2000"
                          placeholder="Contoh: SO duplikat / salah customer"
                          class="mt-1 w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-100"></textarea>
            </div>
            <p data-so-cancel-error class="hidden rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert"></p>
            <div class="flex justify-end gap-2">
                <button type="button" data-so-cancel-close class="rounded-lg bg-neutral-100 px-4 py-2 text-sm font-semibold">Kembali</button>
                <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Batalkan Sales Order</button>
            </div>
        </form>
    </div>
</div>
@endsection
