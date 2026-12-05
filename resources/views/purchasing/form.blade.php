@extends('admin.layouts.layout')

@section('title', $draft ? 'Edit Supplier PO' : 'Buat Supplier PO')
@section('page_title', $draft ? 'Edit Supplier PO' : 'Buat Supplier PO')
@section('page_breadcrumb', 'Purchasing')

@section('content')
<div class="operations-page mx-auto max-w-5xl space-y-5">
    <header>
        <a class="text-sm font-semibold text-primary-600" href="{{ route('supplier-pos.index') }}">← Kembali</a>
        <h1 class="ui-page-title mt-3">{{ $draft ? 'Edit Supplier PO' : 'Buat Supplier PO' }}</h1>
    </header>
@unless($draft)
    <form method="get" class="op-form">
        <label>Ambil item Sales Order<select name="sales_order_id"><option value="">Tanpa Sales Order</option>@foreach ($sales as $so)<option value="{{ $so->sales_order_id }}" @selected($source == $so->sales_order_id)>{{ $so->so_number }}</option>@endforeach</select></label>
        <button>Muat item</button>
    </form>
    @endunless
    <form method="post" action="{{ $draft ? route('supplier-pos.draft.update', $draft->id) : route('supplier-pos.store') }}"  class="op-form">
        @csrf
        @if($draft) @method('PUT') @endif
        <input type="hidden" name="sales_order_id" value="{{ $source ?: '' }}">
        <label>Nama supplier<input required name="supplier_name" value="{{ old('supplier_name', $draft?->supplier_name) }}"></label>
        <label>Tanggal PO<input type="date" name="order_date" required value="{{ old('order_date', $draft?->order_date ?? today()->toDateString()) }}"></label>
        <label>Target barang diterima<input type="date" name="requested_delivery_date" value="{{ old('requested_delivery_date', $draft?->requested_delivery_date) }}"></label>
        <label>Catatan pembelian<textarea name="notes">{{ old('notes', $draft?->notes) }}</textarea></label>
        <div id="po-lines"  class="space-y-3">
            @foreach(old('items', $lines->isEmpty() ? [[]] : $lines->map(fn ($line) => (array) $line)->all()) as $i => $line)
                @php $lockedProduct = !empty($line['so_item_id']) ? $lines->firstWhere('so_item_id', $line['so_item_id'])?->so_product_id : null; @endphp
                <div class="grid gap-3 md:grid-cols-4">
                    <input type="hidden" name="items[{{ $i }}][so_item_id]" value="{{ $line['so_item_id'] ?? '' }}">
                    <label>Jenis<select name="items[{{ $i }}][kind]"><option>Barang</option><option @selected(($line['kind'] ?? '') === 'Jasa')>Jasa</option></select></label>
                    <label>Deskripsi barang<input required name="items[{{ $i }}][description]" value="{{ $line['description'] ?? '' }}"></label>
                    <label>Spesifikasi<input name="items[{{ $i }}][specification]" value="{{ $line['specification'] ?? '' }}"></label>
                    <label>Satuan<input name="items[{{ $i }}][unit]" value="{{ $line['unit'] ?? 'Unit' }}"></label>
                    <label>Mapping produk<select name="items[{{ $i }}][product_id]" @disabled($lockedProduct)><option value="">Pilih saat penerimaan</option>@foreach($products as $product)<option value="{{ $product->product_id }}" @selected(($lockedProduct ?? $line['product_id'] ?? '') == $product->product_id)>{{ $product->sku }} · {{ $product->product_name }}</option>@endforeach</select></label>
                    <label>Jumlah<input type="number" required min="1" step="1" name="items[{{ $i }}][quantity]" value="{{ (int) ($line['quantity'] ?? 1) }}"></label>
                    <label>Harga beli satuan<input type="number" min="0" step=".01" required name="items[{{ $i }}][unit_cost]" value="{{ $line['unit_cost'] ?? '' }}"></label>
                    @isset($line['selling_price'])<p>Harga jual SO<br>Rp {{ number_format($line['selling_price'], 0, ',', '.') }}</p>@endisset
                    <button type="button" data-remove-line>Hapus baris</button>
                </div>
            @endforeach
        </div>
        <p class="font-semibold">Total pembelian <output id="po-total" aria-live="polite"></output></p>
        <div><button type="button" id="add-po-line">Tambah baris</button> <button>Simpan draft</button></div>
    </form>
<script>
    const lines = document.getElementById('po-lines');
    let nextLine = lines.children.length;
    document.getElementById('add-po-line').addEventListener('click', () => {
        const row = lines.firstElementChild.cloneNode(true);
        row.querySelector('p')?.remove();
        row.querySelectorAll('input,select').forEach(input => {
            input.disabled = false;
            input.name = input.name.replace(/\[\d+\]/, '[' + nextLine + ']');
            input.value = input.name.endsWith('[quantity]') ? '1' : input.name.endsWith('[kind]') ? 'Barang' : '';
        });
        nextLine++;
        lines.append(row);
        updateTotal();
    });
    function updateTotal() {
        let cents = 0n;
        for (const row of lines.children) {
            const price = row.querySelector('[name$="[unit_cost]"]').value;
            const qty = row.querySelector('[name$="[quantity]"]').value;
            if (!/^\d+(?:\.\d{0,2})?$/.test(price) || !/^\d+$/.test(qty)) continue;
            const [whole, fraction = ''] = price.split('.');
            cents += BigInt(whole + fraction.padEnd(2, '0')) * BigInt(qty);
        }
        document.getElementById('po-total').value = 'Rp ' + (cents / 100n).toLocaleString('id-ID') + ',' + String(cents % 100n).padStart(2, '0');
    }
    updateTotal();
    lines.addEventListener('input', updateTotal);
    lines.addEventListener('click', event => {
        if (event.target.matches('[data-remove-line]') && lines.children.length > 1) { event.target.parentElement.remove(); updateTotal(); }
    });
</script>
</div>
@endsection
