<div class="flex max-h-[90vh] flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
    <div class="flex items-start justify-between border-b border-neutral-200 px-6 py-5">
        <div><h2 class="text-xl font-bold text-neutral-900">{{ isset($quotation) ? 'Edit quotation Draft' : 'Buat quotation' }}</h2><p class="mt-1 text-sm text-neutral-500">Lengkapi informasi penawaran dan produk.</p></div>
        <button type="button" data-modal-close class="rounded-lg px-3 py-2 text-neutral-500 hover:bg-neutral-100" aria-label="Tutup">✕</button>
    </div>
    <div class="overflow-y-auto p-6">@include('sales.quotations._form')</div>
</div>
