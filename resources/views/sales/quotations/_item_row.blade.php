@php
    $manual = ($item['source'] ?? 'catalog') === 'manual';
    $productId = $item['product_id'] ?? '';
    $productId = is_string($productId) || is_int($productId) ? (string) $productId : '';
    $catalogProduct = $catalogProducts->get($productId);
    $snapshotItem = $snapshotItems->get($productId);
    $unit = $snapshotItem?->unit_snapshot ?? $catalogProduct?->unit;
    $unavailable = $snapshotItem && !$catalogProduct;
@endphp

<div data-quotation-item="{{ $i }}" class="grid gap-3 rounded-lg bg-neutral-50 p-3 md:grid-cols-12">
    <label class="text-xs font-semibold text-neutral-600 md:col-span-2">
        Sumber item
        <select name="items[{{ $i }}][source]" data-item-source
            class="mt-1 w-full rounded border border-neutral-200 bg-white px-2 py-2 text-sm">
            <option value="catalog" @selected(!$manual)>Katalog</option>
            <option value="manual" @selected($manual)>Manual</option>
        </select>
    </label>

    <fieldset data-item-catalog @disabled($manual) @if($manual) hidden @endif
        class="space-y-2 text-xs font-semibold text-neutral-600 md:col-span-5">
        <label class="block">
            Cari produk
            <input type="search" data-product-search autocomplete="off" placeholder="Ketik SKU atau nama produk"
                class="mt-1 w-full rounded border border-neutral-200 bg-white px-2 py-2 text-sm">
        </label>
        <p data-product-search-status role="status" class="font-normal text-neutral-500" hidden></p>
        <div data-product-results role="group" aria-label="Hasil pencarian produk"
            class="max-h-44 overflow-y-auto rounded border border-neutral-200 bg-white" hidden></div>
        <label class="block">
            Produk terpilih
            <select name="items[{{ $i }}][product_id]" data-item-product required
                class="mt-1 w-full rounded border border-neutral-200 bg-white px-2 py-2 text-sm">
                <option value="">Pilih produk</option>
                @if($unavailable)
                    <option value="{{ $productId }}" data-unavailable selected>
                        {{ $snapshotItem->product_code_snapshot }} — {{ $snapshotItem->product_name_snapshot }} (tidak aktif)
                    </option>
                @endif
                @foreach($catalogProducts as $product)
                    <option value="{{ $product->product_id }}" data-price="{{ $product->selling_price }}"
                        data-unit="{{ $product->unit }}" @selected($productId === (string) $product->product_id)>
                        {{ $product->sku }} — {{ $product->product_name }} ({{ $product->product_type->label() }})
                    </option>
                @endforeach
            </select>
        </label>
        <p data-item-unit class="font-normal" @if(!$unit) hidden @endif>Satuan: <span>{{ $unit }}</span></p>
        <p data-product-warning class="font-normal text-red-600" @if(!$unavailable) hidden @endif>
            Produk ini tidak lagi aktif. Pilih produk pengganti untuk menyimpan baris ini.
        </p>
    </fieldset>

    <fieldset data-item-manual @disabled(!$manual) @if(!$manual) hidden @endif
        class="space-y-2 text-xs font-semibold text-neutral-600 md:col-span-5">
        <label class="block">
            Jenis item
            <select name="items[{{ $i }}][kind]" required class="mt-1 w-full rounded border border-neutral-200 bg-white px-2 py-2 text-sm">
                <option value="">Pilih Barang atau Jasa</option>
                <option value="Barang" @selected(($item['kind'] ?? null) === 'Barang')>Barang</option>
                <option value="Jasa" @selected(($item['kind'] ?? null) === 'Jasa')>Jasa</option>
            </select>
        </label>
        <label class="block">
            Nama barang atau jasa
            <input name="items[{{ $i }}][name]" required maxlength="191"
                value="{{ $manual ? ($item['name'] ?? '') : '' }}"
                class="mt-1 w-full rounded border border-neutral-200 bg-white px-2 py-2 text-sm">
        </label>
        <label class="block">
            Satuan
            <input name="items[{{ $i }}][unit]" required maxlength="191"
                value="{{ $manual ? ($item['unit'] ?? '') : '' }}"
                class="mt-1 w-full rounded border border-neutral-200 bg-white px-2 py-2 text-sm">
        </label>
        <p class="font-normal">Barang manual tidak mengubah stok dan harus dipetakan sebelum Goods Issue.</p>
    </fieldset>

    <label class="text-xs font-semibold text-neutral-600 md:col-span-2">
        Qty
        <input type="number" min="1" max="999999999999999" step="1" required name="items[{{ $i }}][quantity]"
            value="{{ $item['quantity'] ?? 1 }}" class="mt-1 w-full rounded border border-neutral-200 px-2 py-2 text-sm">
    </label>
    <label class="text-xs font-semibold text-neutral-600 md:col-span-2">
        Harga satuan
        <input type="text" inputmode="decimal" required name="items[{{ $i }}][unit_price]" data-item-price data-money
            value="{{ $item['unit_price'] ?? '' }}" class="mt-1 w-full rounded border border-neutral-200 px-2 py-2 text-sm">
    </label>
    <div class="flex items-start md:col-span-1">
        <button type="button" data-remove-quotation-item class="rounded border border-red-200 px-2 py-2 text-xs text-red-600">
            Hapus
        </button>
    </div>
</div>
