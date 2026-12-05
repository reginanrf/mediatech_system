@extends('admin.layouts.layout')

@section('title', $goodsOut ? 'Buat Delivery Note' : 'Goods In')
@section('page_title', $goodsOut ? 'Buat Delivery Note' : 'Goods In')
@section('page_breadcrumb', 'Warehouse')

@section('content')
<div id="inventory-app" data-done-url="{{ $goodsOut ? route('delivery-notes.index') : route('inventory.index') }}">
    <script type="application/json" id="inventory-bootstrap">@json($inventory)</script>
    <a class="text-sm font-semibold text-primary-600" href="{{ $goodsOut ? route('delivery-notes.index') : route('inventory.index') }}">← Kembali</a>
    <h1 class="ui-page-title my-4">@yield('page_title')</h1>
    @if($delivery)
        <form method="get" class="operations-page my-4">
            <label>Supplier PO / sumber barang<select name="supplier_po_id" onchange="this.form.requestSubmit()">
                @forelse($sources as $po)<option value="{{ $po->supplier_po_id }}" @selected($source?->supplier_po_id == $po->supplier_po_id)>SPO-{{ $po->supplier_po_id }} · {{ $po->supplier_name }}</option>
                @empty<option value="">Belum ada penerimaan tersedia</option>@endforelse
            </select></label>
        </form>
    @endif
    <p id="inventory-feedback"  role="status" hidden></p>
        @unless($goodsOut)
            <section id="goods-in-panel" class="rounded-xl border border-neutral-200 bg-white">
                <form id="goods-in-form" novalidate>
                    <div class="ui-dialog-body grid grid-cols-1 gap-x-[13px] gap-y-[14px] sm:grid-cols-2">
                        <div class="ui-field"><label for="receipt-product">Barang</label><x-ui.select id="receipt-product" name="product_id" required/></div>
                        <div class="ui-field"><label for="receipt-warehouse">Gudang</label><x-ui.select id="receipt-warehouse" name="warehouse_id" required/></div>
                        <div class="ui-field"><label for="receipt-reference">Nomor dokumen penerimaan</label><x-ui.input id="receipt-reference" name="reference" placeholder="Kosongkan untuk nomor otomatis" maxlength="50"/></div>
                        <div class="ui-field"><label for="receipt-quantity">Jumlah diterima</label><x-ui.input type="number" id="receipt-quantity" name="quantity" min="1" max="999999999999999" step="1" placeholder="0" value="1" required/></div>
                        <div class="ui-field"><label for="receipt-serial">Nomor serial (opsional)</label><x-ui.textarea id="receipt-serial" name="serial" rows="1" class="min-h-0" aria-describedby="receipt-serial-hint" placeholder="Kosongkan untuk serial otomatis"/><p id="receipt-serial-hint" class="mt-[5px] text-[11px] text-neutral-500">Pisahkan beberapa serial dengan koma atau baris baru.</p></div>
                        <div class="ui-field"><label for="receipt-notes">Catatan</label><x-ui.input id="receipt-notes" name="notes" placeholder="Keterangan singkat" maxlength="1000"/></div>
                        <p id="receipt-error" role="alert" class="border-l-2 border-error-500 pl-3 sm:col-span-2" hidden></p>
                    </div>
                    <div class="ui-dialog-footer"><a class="ui-button ui-button-secondary" href="{{ $goodsOut ? route('delivery-notes.index') : route('inventory.index') }}">Batal</a><x-ui.button variant="primary" type="submit">Konfirmasi penerimaan</x-ui.button></div>
                </form>
            </section>
        @endunless

        @if($goodsOut)
            <section id="goods-out-panel" class="rounded-xl border border-neutral-200 bg-white">
                <form id="goods-out-form" novalidate>
                    <div class="ui-dialog-body space-y-[14px]">
                        <div class="ui-field"><label for="issue-order">Sales Order *</label><x-ui.select id="issue-order" name="sales_order" required/></div>
                        @can('inventory.export')
                            <x-ui.table-tools target="issue-lines"/>
                        @endcan
                        <div>
                            <x-ui.table caption="Barang Sales Order yang akan dikeluarkan" table-class="inventory-fixed-table min-w-[920px]">
                                <colgroup><col class="w-[64px]"><col class="w-[110px]"><col class="w-[300px]"><col class="w-[120px]"><col class="w-[126px]"><col class="w-[200px]"></colgroup>
                                <thead><tr><th scope="col">Pilih</th><th scope="col">SKU</th><th scope="col">Produk</th><th scope="col">Stok tersedia</th><th scope="col">Qty keluar</th><th scope="col">Gudang</th></tr></thead>
                                <tbody id="issue-lines"></tbody>
                            </x-ui.table>
                            <x-ui.pagination prefix="inventory-issue"/>
                        </div>
                        @if($delivery)
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="ui-field"><label for="issue-recipient">Nama penerima / PIC customer</label><x-ui.input id="issue-recipient" required maxlength="255"/></div>
                            <div class="ui-field"><label for="issue-date">Tanggal penyerahan</label><x-ui.input id="issue-date" type="date" required value="{{ today()->toDateString() }}"/></div>
                        </div>
                        @endif
                        <div class="ui-field"><label for="issue-notes">Catatan pengiriman</label><x-ui.textarea id="issue-notes" name="notes" rows="3" maxlength="1000" placeholder="Nomor surat jalan / catatan"/></div>
                        <p id="issue-error" role="alert" class="border-l-2 border-error-500 pl-3" hidden></p>
                    </div>
                    <div class="ui-dialog-footer"><a class="ui-button ui-button-secondary" href="{{ $goodsOut ? route('delivery-notes.index') : route('inventory.index') }}">Batal</a><x-ui.button variant="primary" type="submit">Periksa &amp; konfirmasi</x-ui.button></div>
                </form>
            </section>

            <x-ui.confirm-modal id="goods-out-confirm-dialog" title="Konfirmasi Goods Out" description="Stok gudang akan berkurang." :confirm-label="'Konfirmasi & keluarkan stok'">
                <div class="inventory-notice break-words">
                    SO <strong id="issue-confirm-order"></strong> · <span id="issue-confirm-customer"></span>
                    <p class="whitespace-pre-wrap">Catatan: <span id="issue-confirm-notes"></span></p>
                </div>
                @can('inventory.export')
                    <x-ui.table-tools target="issue-confirm-rows"/>
                @endcan
                <div class="mt-3">
                    <x-ui.table caption="Rincian konfirmasi Goods Out" table-class="inventory-fixed-table min-w-[520px]">
                        <colgroup><col class="w-[100px]"><col><col class="w-[90px]"><col class="w-[140px]"></colgroup>
                        <thead><tr><th scope="col">SKU</th><th scope="col">Produk</th><th scope="col">Qty</th><th scope="col">Gudang</th></tr></thead>
                        <tbody id="issue-confirm-rows"></tbody>
                    </x-ui.table>
                    <x-ui.pagination prefix="inventory-confirm"/>
                </div>
                <p id="issue-confirm-error" role="alert" class="mt-3 border-l-2 border-error-500 pl-3" hidden></p>
            </x-ui.confirm-modal>
        @endif

    @include('inventory.partials.templates')
</div>
@endsection

@push('scripts')
    @include('inventory.partials.scripts')
@endpush
