@use('App\Support\Sales\QuotationFormat')
@use('App\Support\Sales\SalesOrderFormat')
<table class="doc-table">
    <colgroup><col style="width:5%"><col style="width:13%"><col style="width:32%"><col style="width:13%"><col style="width:18%"><col style="width:19%"></colgroup>
    <thead><tr><th>No.</th><th>Kode</th><th>Barang / jasa dan spesifikasi</th><th class="num">Qty / satuan</th><th class="num">Harga satuan</th><th class="num">Jumlah</th></tr></thead>
    <tbody>
        @forelse($items as $item)
            @php
                $quantity = $item instanceof \App\Models\Sales\QuotationItem
                    ? $item->getRawOriginal('quantity')
                    : ($item->quantity_ordered ?? $item->quantity);
            @endphp
            <tr>
                <td>{{ $loop->iteration }}</td><td>{{ $item->product_code_snapshot ?? '—' }}</td>
                <td>{{ $item->product_name_snapshot ?? $item->description }}
                    @if(!empty($item->specification))<div class="spec">{{ $item->specification }}</div>@endif
                    @if(($item->discount ?? 0) > 0)<div class="spec">Diskon {{ QuotationFormat::percent($item->discount) }}</div>
                    @elseif(($item->discount_amount ?? 0) > 0)<div class="spec">Diskon {{ QuotationFormat::rupiah($item->discount_amount) }}</div>@endif
                </td>
                <td class="num">{{ SalesOrderFormat::quantity((string) $quantity) }} {{ $item->unit_snapshot ?? $item->unit ?? '' }}</td>
                <td class="num">{{ QuotationFormat::rupiah($item->unit_price) }}</td>
                <td class="num">{{ QuotationFormat::rupiah($item->subtotal) }}</td>
            </tr>
        @empty
            <tr><td colspan="6">Rincian barang belum tersedia.</td></tr>
        @endforelse
    </tbody>
</table>
