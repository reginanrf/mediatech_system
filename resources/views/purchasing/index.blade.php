@extends('admin.layouts.layout')

@section('title', 'Supplier Purchase Order')
@section('page_title', 'Supplier Purchase Order')
@section('page_breadcrumb', 'Purchasing')

@section('content')
<div class="operations-page space-y-5">
    <header>
        <p class="text-xs font-bold text-primary-600">Purchasing</p>
        <h1 class="ui-page-title">Supplier Purchase Order</h1>
        <p class="mt-1 text-sm text-neutral-600">Kelola pesanan pembelian dan penerimaan dari supplier.</p>
    </header>
@if($draft || auth()->user()->can('supplier_pos.create'))
<details class="op-panel" @if($draft || $source || $errors->any()) open @endif>
    <summary>{{ $draft ? 'Edit draft SPO-'.$draft->id : 'Buat Supplier PO' }}</summary>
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
        <div id="po-lines" class="space-y-3">
            @foreach(old('items', $lines->isEmpty() ? [[]] : $lines->map(fn ($line) => (array) $line)->all()) as $i => $line)
                <div class="grid gap-3 md:grid-cols-4">
                    <input type="hidden" name="items[{{ $i }}][so_item_id]" value="{{ $line['so_item_id'] ?? '' }}">
                    <label>Jenis<select name="items[{{ $i }}][kind]"><option>Barang</option><option @selected(($line['kind'] ?? '') === 'Jasa')>Jasa</option></select></label>
                    <label>Deskripsi barang<input required name="items[{{ $i }}][description]" value="{{ $line['description'] ?? '' }}"></label>
                    <label>Jumlah<input type="number" required min="1" step="1" name="items[{{ $i }}][quantity]" value="{{ (int) ($line['quantity'] ?? 1) }}"></label>
                    <label>Harga beli satuan<input type="number" min="0" step=".01" required name="items[{{ $i }}][unit_cost]" value="{{ $line['unit_cost'] ?? '' }}"></label>
                    @isset($line['selling_price'])<p>Harga jual SO<br>Rp {{ number_format($line['selling_price'], 0, ',', '.') }}</p>@endisset
                    <button type="button" data-remove-line>Hapus baris</button>
                </div>
            @endforeach
        </div>
        <div><button type="button" id="add-po-line">Tambah baris</button> <button>Simpan draft</button></div>
    </form>
</details>
<script>
    const lines = document.getElementById('po-lines');
    let nextLine = lines.children.length;
    document.getElementById('add-po-line').addEventListener('click', () => {
        const row = lines.firstElementChild.cloneNode(true);
        row.querySelector('p')?.remove();
        row.querySelectorAll('input,select').forEach(input => {
            input.name = input.name.replace(/\[\d+\]/, '[' + nextLine + ']');
            input.value = input.name.endsWith('[quantity]') ? '1' : input.tagName === 'SELECT' ? 'Barang' : '';
        });
        nextLine++;
        lines.append(row);
    });
    lines.addEventListener('click', event => {
        if (event.target.matches('[data-remove-line]') && lines.children.length > 1) event.target.parentElement.remove();
    });
</script>
@endif
<div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white"><table>
    <thead><tr><th scope="col">No. Supplier PO</th><th scope="col">Supplier</th><th scope="col">Referensi SO</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
    <tbody>
    @forelse ($orders as $po)
        <tr>
            <td>SPO-{{ $po->id }}</td>
            <td>{{ $po->supplier_name }}</td>
            <td>{{ $po->so_number ?? '—' }}</td>
            <td>{{ $po->status }}</td>
            <td><a href="{{ route('supplier-pos.show', $po->id) }}">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-neutral-500">Belum ada data.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $orders->links() }}
</div>
@endsection
