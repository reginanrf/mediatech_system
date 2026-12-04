@use('App\Models\Sales\CustomerPurchaseOrder')
<div class="overflow-hidden">
    <div class="overflow-x-auto" style="scrollbar-gutter: stable;">
        <table class="w-full min-w-[1000px] divide-y divide-neutral-100 text-left text-sm">
            <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wide text-neutral-500">
                <tr>
                    <th class="whitespace-nowrap px-5 py-3">No. Customer PO</th>
                    <th class="whitespace-nowrap px-5 py-3">Quotation</th>
                    <th class="whitespace-nowrap px-5 py-3">Customer</th>
                    <th class="whitespace-nowrap px-5 py-3">Diterima</th>
                    <th class="whitespace-nowrap px-5 py-3">Lampiran</th>
                    <th class="whitespace-nowrap px-5 py-3">Status</th>
                    <th class="whitespace-nowrap px-5 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse($pos as $po)
                    <tr class="hover:bg-neutral-50">
                        <td class="whitespace-nowrap px-5 py-4 font-semibold text-primary-600">{{ $po->po_number }}</td>
                        <td class="whitespace-nowrap px-5 py-4">{{ $po->quotation?->quotation_number ?? '—' }}</td>
                        <td class="whitespace-nowrap px-5 py-4">{{ $po->quotation?->bill_to_name_snapshot ?? '—' }}</td>
                        <td class="whitespace-nowrap px-5 py-4">{{ $po->received_date?->format('d M Y') }}</td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <a href="{{ route('customer-pos.attachment', $po) }}" target="_blank" rel="noopener"
                               class="font-semibold text-primary-600 hover:underline">{{ \Illuminate\Support\Str::limit($po->attachment_original_name, 28) }}</a>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @if($po->salesOrder)
                                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">{{ CustomerPurchaseOrder::STATUS_LINKED }}</span>
                                <span class="ml-1 text-xs text-neutral-500">{{ $po->salesOrder->so_number }}</span>
                            @else
                                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">{{ CustomerPurchaseOrder::STATUS_RECEIVED }}</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @if(!$po->salesOrder && $po->quotation && $po->quotation->status === 'Approved' && !$po->quotation->trashed())
                                @can('sales_orders.create')
                                    <button type="button" data-cpo-so-url="{{ route('customer-pos.create-sales-order', $po) }}"
                                            data-cpo-number="{{ $po->po_number }}"
                                            class="font-semibold text-primary-600 hover:underline">Buat SO</button>
                                @endcan
                            @else
                                <span class="text-neutral-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-12 text-center text-neutral-500">Belum ada Customer PO.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex flex-col gap-3 border-t border-neutral-100 px-4 py-3 text-xs text-neutral-500 sm:flex-row sm:items-center sm:justify-end">
        <div class="flex flex-wrap items-center gap-3">
            <span>Menampilkan <strong class="font-medium text-neutral-700">{{ $pos->firstItem() ?? 0 }}–{{ $pos->lastItem() ?? 0 }}</strong> dari <strong class="font-medium text-neutral-700">{{ $pos->total() }}</strong></span>
            <button type="button" data-cpo-page-url="{{ $pos->previousPageUrl() }}"
                    class="rounded-md border border-neutral-200 px-3 py-1.5 hover:bg-neutral-50 disabled:cursor-not-allowed disabled:opacity-40"
                    {{ $pos->onFirstPage() ? 'disabled' : '' }}>Sebelumnya</button>
            <span class="whitespace-nowrap">Halaman <strong class="font-medium text-neutral-700">{{ $pos->currentPage() }}</strong>/{{ max(1, $pos->lastPage()) }}</span>
            <button type="button" data-cpo-page-url="{{ $pos->nextPageUrl() }}"
                    class="rounded-md border border-neutral-200 px-3 py-1.5 hover:bg-neutral-50 disabled:cursor-not-allowed disabled:opacity-40"
                    {{ !$pos->hasMorePages() ? 'disabled' : '' }}>Berikutnya</button>
        </div>
    </div>
</div>
