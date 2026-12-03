@use('App\Support\Sales\QuotationFormat')
@use('App\Support\Sales\SalesOrderFormat')
@use('App\Enums\SalesOrderStatus')
<div class="overflow-hidden">
    <div class="overflow-x-auto" style="scrollbar-gutter: stable;">
        <table class="w-full min-w-[1150px] divide-y divide-neutral-100 text-left text-sm">
            <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wide text-neutral-500">
                <tr>
                    <th class="whitespace-nowrap px-5 py-3">No. Sales Order</th>
                    <th class="whitespace-nowrap px-5 py-3">Customer</th>
                    <th class="whitespace-nowrap px-5 py-3">Basis quotation</th>
                    <th class="whitespace-nowrap px-5 py-3">Customer PO</th>
                    <th class="whitespace-nowrap px-5 py-3">Produk</th>
                    <th class="whitespace-nowrap px-5 py-3">Tanggal</th>
                    <th class="whitespace-nowrap px-5 py-3">Total</th>
                    <th class="whitespace-nowrap px-5 py-3">Pengiriman</th>
                    <th class="whitespace-nowrap px-5 py-3">Status</th>
                    <th class="whitespace-nowrap px-5 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse($orders as $order)
                    @php($delivery = $order->deliverySummary())
                    <tr class="hover:bg-neutral-50">
                        <td class="whitespace-nowrap px-5 py-4 font-semibold text-primary-600">{{ $order->so_number }}</td>
                        <td class="whitespace-nowrap px-5 py-4">{{ $order->sold_to_name_snapshot }}</td>
                        <td class="whitespace-nowrap px-5 py-4">{{ $order->reference_number ?: '—' }}</td>
                        <td class="whitespace-nowrap px-5 py-4">{{ $order->customerPurchaseOrder?->po_number ?? '—' }}</td>
                        <td class="min-w-[220px] max-w-[320px] px-5 py-4">{{ $order->productSummary() ?: 'Item belum tersedia' }}</td>
                        <td class="whitespace-nowrap px-5 py-4">{{ $order->order_date?->format('d M Y') }}</td>
                        <td class="whitespace-nowrap px-5 py-4 font-semibold">{{ QuotationFormat::rupiah($order->grand_total) }}</td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @if(\Brick\Math\BigDecimal::of($delivery['ordered'])->isPositive())
                                {{ SalesOrderFormat::quantity($delivery['delivered']) }} / {{ SalesOrderFormat::quantity($delivery['ordered']) }} unit
                            @else
                                —
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ SalesOrderStatus::badgeClasses($order->status) }}">{{ $order->status }}</span>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <button type="button" data-so-detail-url="{{ route('sales-orders.show', $order) }}" class="font-semibold text-primary-600 hover:underline">Detail</button>
                            <a class="ml-3 font-semibold text-primary-600 hover:underline"
                               href="{{ route('sales-orders.print', ['salesOrder' => $order, 'autoprint' => 1]) }}"
                               target="_blank" rel="noopener">Print</a>
                            {{-- [RELASI MODUL: Warehouse/Delivery Note] Tombol "Delivery Note" (role Warehouse/Super Admin,
                                 SO belum Completed/Cancelled & masih ada sisa item stok) -> rute modul Warehouse belum ada. --}}
                            @if($cancelable[$order->sales_order_id] ?? false)
                                <button type="button" data-so-cancel-url="{{ route('sales-orders.cancel', $order) }}"
                                        data-so-number="{{ $order->so_number }}"
                                        class="ml-3 font-semibold text-red-600 hover:underline">Batalkan</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="px-5 py-12 text-center text-neutral-500">Tidak ada Sales Order.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex flex-col gap-3 border-t border-neutral-100 px-4 py-3 text-xs text-neutral-500 sm:flex-row sm:items-center sm:justify-end">
        <div class="flex flex-wrap items-center gap-3">
            <span>
                Menampilkan <strong class="font-medium text-neutral-700">{{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }}</strong>
                dari <strong class="font-medium text-neutral-700">{{ $orders->total() }}</strong>
            </span>

            <label for="so-per-page" class="whitespace-nowrap">Tampilkan</label>
            <select id="so-per-page" data-so-per-page-select
                    class="rounded-md border border-neutral-200 bg-white px-2 py-1.5 text-xs text-neutral-700 outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-100">
                @foreach([10, 25, 50, 100] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 10) === $size)>{{ $size }}</option>
                @endforeach
            </select>

            <button type="button" data-so-page-url="{{ $orders->previousPageUrl() }}"
                    class="rounded-md border border-neutral-200 px-3 py-1.5 hover:bg-neutral-50 disabled:cursor-not-allowed disabled:opacity-40"
                    {{ $orders->onFirstPage() ? 'disabled' : '' }}>Sebelumnya</button>

            <span class="whitespace-nowrap">
                Halaman <strong class="font-medium text-neutral-700">{{ $orders->currentPage() }}</strong>/{{ max(1, $orders->lastPage()) }}
            </span>

            <button type="button" data-so-page-url="{{ $orders->nextPageUrl() }}"
                    class="rounded-md border border-neutral-200 px-3 py-1.5 hover:bg-neutral-50 disabled:cursor-not-allowed disabled:opacity-40"
                    {{ !$orders->hasMorePages() ? 'disabled' : '' }}>Berikutnya</button>
        </div>
    </div>
</div>
