@use('App\Support\Sales\QuotationFormat')
@use('App\Support\Sales\SalesOrderFormat')
@use('App\Enums\SalesOrderStatus')
<div class="max-h-[90vh] overflow-y-auto rounded-2xl bg-white shadow-2xl">
    <div class="flex items-start justify-between border-b border-neutral-200 px-6 py-5">
        <div>
            <h2 class="text-xl font-bold">Detail {{ $order->so_number }}</h2>
            <p class="mt-1 text-sm text-neutral-500">Rincian Sales Order, daftar produk, dan pengiriman.</p>
        </div>
        <button type="button" data-so-modal-close class="rounded-lg px-3 py-2 hover:bg-neutral-100" aria-label="Tutup">✕</button>
    </div>

    <div class="grid gap-5 p-6 text-sm sm:grid-cols-2 lg:grid-cols-3">
        <div><p class="text-neutral-500">Customer</p><p class="font-semibold">{{ $order->sold_to_name_snapshot }}</p></div>
        <div><p class="text-neutral-500">Quotation sumber</p><p class="font-semibold">{{ $order->reference_number ?: '—' }}</p></div>
        <div>
            <p class="text-neutral-500">Customer PO</p>
            @if($order->customerPurchaseOrder)
                @can('customer_pos.read')
                    <a href="{{ route('customer-pos.attachment', $order->customerPurchaseOrder) }}" target="_blank" rel="noopener"
                       class="font-semibold text-primary-600 hover:underline">{{ $order->customerPurchaseOrder->po_number }}</a>
                @else
                    <p class="font-semibold">{{ $order->customerPurchaseOrder->po_number }}</p>
                @endcan
            @else
                <p>—</p>
            @endif
        </div>
        <div><p class="text-neutral-500">Tanggal SO</p><p>{{ $order->order_date?->format('d M Y') }}</p></div>
        <div><p class="text-neutral-500">Dibuat oleh</p><p>{{ $order->creator?->name ?? '—' }}</p></div>
        <div><p class="text-neutral-500">Sales</p><p>{{ $order->sales_name_snapshot }}</p></div>
        <div>
            <p class="text-neutral-500">Status</p>
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ SalesOrderStatus::badgeClasses($order->status) }}">{{ $order->status }}</span>
        </div>
        <div><p class="text-neutral-500">Tanggal pengiriman</p><p>{{ $order->delivery_date?->format('d M Y') }}</p></div>
        <div><p class="text-neutral-500">Metode pengiriman</p><p>{{ $order->shipment_method }}</p></div>
        <div><p class="text-neutral-500">Termin pembayaran</p><p>{{ $order->payment_terms_snapshot ?: 'Sesuai kesepakatan' }}</p></div>
        <div class="sm:col-span-1 lg:col-span-1">
            <p class="text-neutral-500">Sold To</p>
            <p class="font-semibold">{{ $order->sold_to_name_snapshot }}</p>
            <p class="whitespace-pre-line">{{ $order->sold_to_address_snapshot ?: '—' }}</p>
        </div>
        <div class="sm:col-span-1 lg:col-span-2">
            <p class="text-neutral-500">Ship To</p>
            <p class="font-semibold">{{ $order->ship_to_name_snapshot }}</p>
            <p class="whitespace-pre-line">{{ $order->ship_to_address_snapshot ?: '—' }}</p>
        </div>
    </div>

    <div class="px-6 pb-6">
        <h3 class="mb-2 text-sm font-bold text-neutral-800">Produk dalam Sales Order</h3>
        <div class="overflow-x-auto rounded-xl border">
            <table class="min-w-full text-sm">
                <thead class="bg-neutral-50 text-xs uppercase text-neutral-500">
                    <tr>
                        <th class="p-3 text-left">Kode</th>
                        <th class="p-3 text-left">Produk</th>
                        <th class="p-3 text-right">Pesanan</th>
                        <th class="p-3 text-right">Terkirim</th>
                        <th class="p-3 text-right">Sisa</th>
                        <th class="p-3 text-right">Harga jual</th>
                        <th class="p-3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($order->items as $item)
                        <tr class="border-t align-top">
                            <td class="p-3">{{ $item->product_code_snapshot ?: '—' }}</td>
                            <td class="p-3">
                                {{ $item->product_name_snapshot }}
                                @if($item->needsInventoryMapping())
                                    {{-- [RELASI MODUL: Inventory] pemetaan item manual -> PR-INT-04 --}}
                                    <span class="ml-1 rounded bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700">Perlu dipetakan ke Inventory</span>
                                @endif
                            </td>
                            <td class="p-3 text-right">{{ SalesOrderFormat::quantity((string) $item->getRawOriginal('quantity_ordered')) }} {{ $item->unit_snapshot }}</td>
                            <td class="p-3 text-right">{{ SalesOrderFormat::quantity((string) $item->getRawOriginal('quantity_delivered')) }}</td>
                            <td class="p-3 text-right">{{ SalesOrderFormat::quantity($item->remainingQuantity()) }}</td>
                            <td class="p-3 text-right">{{ QuotationFormat::rupiah($item->unit_price) }}</td>
                            <td class="p-3 text-right font-semibold">{{ QuotationFormat::rupiah($item->subtotal) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-3 text-neutral-500">Tidak ada detail produk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($financials)
            {{-- Hanya untuk pemegang profit.read. Biaya NULL = belum diketahui, bukan nol. --}}
            <div class="mt-4 grid gap-3 rounded-xl border border-neutral-200 bg-neutral-50 p-4 text-sm sm:grid-cols-3">
                <div><p class="text-neutral-500">Nilai penjualan</p><p class="font-semibold">{{ QuotationFormat::rupiah($financials['revenue']) }}</p></div>
                <div><p class="text-neutral-500">Harga modal snapshot</p><p class="font-semibold">{{ $financials['cost'] !== null ? QuotationFormat::rupiah($financials['cost']) : 'Biaya belum tersedia' }}</p></div>
                <div><p class="text-neutral-500">Estimasi profit kotor</p><p class="font-semibold">{{ $financials['profit'] !== null ? QuotationFormat::rupiah($financials['profit']) : 'Belum dapat dihitung' }}</p></div>
            </div>
        @endif

        <dl class="mt-4 ml-auto grid max-w-sm grid-cols-2 gap-y-1 text-sm">
            <dt class="text-neutral-500">Sub Total</dt><dd class="text-right">{{ QuotationFormat::rupiah($order->subtotal) }}</dd>
            <dt class="text-neutral-500">Diskon</dt><dd class="text-right">{{ QuotationFormat::rupiah($order->discount_amount) }}</dd>
            <dt class="text-neutral-500">PPN ({{ QuotationFormat::percent($order->tax_rate) }})</dt><dd class="text-right">{{ QuotationFormat::rupiah($order->tax_amount) }}</dd>
            <dt class="text-neutral-500">Biaya Lain-lain</dt><dd class="text-right">{{ QuotationFormat::rupiah($order->other_charges) }}</dd>
            <dt class="font-bold">Grand Total</dt><dd class="text-right text-lg font-bold text-primary-700">{{ QuotationFormat::rupiah($order->grand_total) }}</dd>
        </dl>

        <div class="mt-5">
            <h3 class="mb-2 text-sm font-bold text-neutral-800">Delivery Note</h3>
            @forelse($deliveryNotes as $dn)
                <p class="text-sm text-neutral-700">
                    <span class="font-semibold">{{ $dn->goods_issue_number }}</span> — {{ $dn->status }}
                    ({{ \Illuminate\Support\Carbon::parse($dn->posted_at ?? $dn->created_at)->format('d M Y') }})
                </p>
            @empty
                <p class="text-sm text-neutral-500">Belum ada Delivery Note untuk SO ini.</p>
            @endforelse
            {{-- [RELASI MODUL: Warehouse/Delivery Note] pembuatan DN (butuh Supplier PO, Penerimaan Barang, serial)
                 adalah cakupan modul Warehouse; di sini hanya daftar. --}}
        </div>

        @if($order->peripheral_notes)
            <div class="mt-4 text-sm"><p class="text-neutral-500">Catatan</p><p class="whitespace-pre-line">{{ $order->peripheral_notes }}</p></div>
        @endif

        @if($order->isCancelled())
            <div class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">
                Dibatalkan oleh {{ $order->canceller?->name ?? '—' }} pada {{ $order->cancelled_at?->format('d M Y H:i') ?? '—' }}.
                Alasan: {{ $order->cancellation_reason ?: '—' }}
            </div>
        @elseif($blockedReason)
            <div class="mt-4 rounded-xl bg-neutral-50 p-3 text-sm text-neutral-600">{{ $blockedReason }} Pembatalan biasa dinonaktifkan.</div>
        @endif

        @if($history->isNotEmpty())
            <div class="mt-5">
                <h3 class="mb-2 text-sm font-bold text-neutral-800">Riwayat status</h3>
                <ul class="space-y-1 text-xs text-neutral-600">
                    @foreach($history as $h)
                        <li>{{ \Illuminate\Support\Carbon::parse($h->changed_at)->format('d M Y H:i') }} — {{ $h->old_status }} → {{ $h->new_status }}@if($h->reason) ({{ $h->reason }})@endif</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <div class="flex flex-wrap justify-end gap-2 border-t p-5">
        <a target="_blank" rel="noopener" href="{{ route('sales-orders.print', ['salesOrder' => $order, 'autoprint' => 1]) }}" class="rounded-lg border px-4 py-2 text-sm font-semibold">Print</a>
        {{-- [RELASI MODUL: Warehouse/Delivery Note] tombol "Buat Delivery Note" (Warehouse/Super Admin) belum tersedia. --}}
        @if($canCancel)
            <button type="button" data-so-cancel-url="{{ route('sales-orders.cancel', $order) }}" data-so-number="{{ $order->so_number }}"
                    class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Batalkan SO</button>
        @endif
        <button type="button" data-so-modal-close class="rounded-lg bg-neutral-100 px-5 py-2 text-sm font-semibold">Tutup</button>
    </div>
</div>
