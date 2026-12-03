@use('App\Support\Sales\QuotationFormat')
@php
    $editing = isset($quotation);
    $sourceQuotation = $sourceQuotation ?? null;
    $catalogProducts = $products->keyBy('product_id');
    $documentItems = ($quotation ?? $sourceQuotation)?->items ?? collect();
    $snapshotItems = $documentItems->whereNotNull('product_id')->keyBy('product_id');

    /*
    |--------------------------------------------------------------------------
    | Initial quotation items
    |--------------------------------------------------------------------------
    | Priority:
    | 1. Old input after validation failure
    | 2. Existing quotation items (edit)
    | 3. Source quotation items (revision)
    | 4. One empty item (create)
    */

    $initialItems = old('items') ?? $documentItems->map(fn ($item) => [
        'source' => $item->product_id === null ? 'manual' : 'catalog',
        'product_id' => $item->product_id,
        'kind' => $item->item_kind_snapshot,
        'name' => $item->product_name_snapshot,
        'unit' => $item->unit_snapshot,
        'quantity' => $item->quantity,
        'unit_price' => $item->unit_price,
    ])->all();

    if (!is_array($initialItems) || $initialItems === []) {
        $initialItems = [[]];
    }
@endphp

<form
    method="POST"
    action="{{ $editing ? route('quotations.update', $quotation) : route('quotations.store') }}"
    class="space-y-6"
    id="quotation-form"
    data-quotation-items-form
>
    @csrf

    @if($editing)
        @method('PUT')
    @endif

    {{-- Customer and quotation information --}}
    <div class="grid gap-4 rounded-xl border border-neutral-200 bg-white p-5 md:grid-cols-2">

        <label class="text-sm font-semibold text-neutral-700">
            Customer *

            <select
                required
                name="customer_id"
                class="mt-2 w-full rounded-lg border border-neutral-200 px-3 py-2 font-normal"
            >
                <option value="">Pilih customer</option>

                @foreach($customers as $customer)
                    <option
                        value="{{ $customer->customer_id }}"
                        @selected(old(
                            'customer_id',
                            $quotation->customer_id ?? $sourceQuotation->customer_id ?? ''
                        ) == $customer->customer_id)
                    >
                        {{ $customer->customer_code }} — {{ $customer->name }}
                    </option>
                @endforeach
            </select>
        </label>

        <label class="text-sm font-semibold text-neutral-700">
            Attention

            <input
                type="text"
                name="attention"
                value="{{ old(
                    'attention',
                    $quotation->attention_snapshot ?? $sourceQuotation->attention_snapshot ?? ''
                ) }}"
                class="mt-2 w-full rounded-lg border border-neutral-200 px-3 py-2 font-normal"
            >
        </label>

        <label class="text-sm font-semibold text-neutral-700">
            Tanggal quotation *

            <input
                type="date"
                required
                name="quotation_date"
                value="{{ old(
                    'quotation_date',
                    isset($quotation)
                        ? $quotation->quotation_date->format('Y-m-d')
                        : now()->format('Y-m-d')
                ) }}"
                class="mt-2 w-full rounded-lg border border-neutral-200 px-3 py-2 font-normal"
            >
        </label>

        <label class="text-sm font-semibold text-neutral-700">
            Berlaku sampai *

            <input
                type="date"
                required
                name="valid_until"
                value="{{ old(
                    'valid_until',
                    isset($quotation)
                        ? $quotation->valid_until->format('Y-m-d')
                        : now()->addDays(30)->format('Y-m-d')
                ) }}"
                class="mt-2 w-full rounded-lg border border-neutral-200 px-3 py-2 font-normal"
            >
        </label>

        <label class="text-sm font-semibold text-neutral-700 md:col-span-2">
            Payment terms *

            <input
                type="text"
                required
                name="payment_terms"
                value="{{ old(
                    'payment_terms',
                    $quotation->payment_terms_snapshot
                        ?? $sourceQuotation->payment_terms_snapshot
                        ?? 'Sesuai kesepakatan'
                ) }}"
                class="mt-2 w-full rounded-lg border border-neutral-200 px-3 py-2 font-normal"
            >
        </label>

    </div>

    {{-- Product items --}}
    <div class="rounded-xl border border-neutral-200 bg-white p-5">

        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-bold text-neutral-900">
                Barang dan jasa quotation
            </h2>

            <button
                type="button"
                data-add-quotation-item
                class="rounded-lg border border-primary-200 px-3 py-2 text-sm font-semibold text-primary-600"
            >
                + Tambah item
            </button>
        </div>

        <div data-quotation-items class="space-y-3">
            @foreach($initialItems as $i => $item)
                @include('sales.quotations._item_row', ['i' => $i, 'item' => $item])
            @endforeach
        </div>
        <p data-quotation-items-status role="status" class="mt-2 text-sm text-red-600"></p>
        <template data-quotation-item-template>
            @include('sales.quotations._item_row', ['i' => '__INDEX__', 'item' => []])
        </template>
        <p class="mt-2 text-xs text-neutral-600">Biaya modal untuk item baru belum tersedia hingga ada sumber Supplier PO.</p>
    </div>

    {{-- Additional financial information --}}
    <div class="grid gap-4 rounded-xl border border-neutral-200 bg-white p-5 md:grid-cols-3">

        <div class="text-sm text-neutral-700 md:col-span-3">
            <p class="font-semibold">PPN: {{ QuotationFormat::percent($quotationTaxRate) }}</p>
            <p>Tarif mengikuti Company Document Settings dan diterapkan saat Draft disimpan.</p>
        </div>

        <label class="text-sm font-semibold text-neutral-700 md:col-span-3">
            Catatan

            <textarea
                name="notes"
                rows="3"
                class="mt-2 w-full rounded-lg border border-neutral-200 px-3 py-2 font-normal"
            >{{ old('notes', $quotation->notes ?? $sourceQuotation->notes ?? '') }}</textarea>
        </label>

    </div>

    {{-- Source quotation reference --}}
    @if($sourceQuotation)
        <input
            type="hidden"
            name="created_from_quotation_id"
            value="{{ $sourceQuotation->quotation_id }}"
        >
    @endif

    {{-- Form actions --}}
    <div class="flex justify-end gap-3">

        <a
            href="{{ route('quotations.index') }}"
            class="rounded-lg border border-neutral-200 px-4 py-2 text-sm font-semibold"
        >
            Batal
        </a>

        <button
            type="submit"
            class="rounded-lg bg-primary-500 px-5 py-2 text-sm font-semibold text-white"
        >
            {{ $editing ? 'Simpan perubahan' : 'Simpan Draft' }}
        </button>

    </div>

</form>
