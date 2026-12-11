@use('App\Support\Sales\QuotationFormat')
<div class="overflow-hidden">
    <div class="overflow-x-auto" style="scrollbar-gutter: stable;">
        <table class="w-full min-w-[1050px] divide-y divide-neutral-100 text-left text-sm">
            <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wide text-neutral-500">
                <tr>
                    <th class="whitespace-nowrap px-5 py-3">No. Quotation</th>
                    <th class="whitespace-nowrap px-5 py-3">Customer</th>
                    <th class="whitespace-nowrap px-5 py-3">Tanggal</th>
                    <th class="whitespace-nowrap px-5 py-3">Valid sampai</th>
                    <th class="whitespace-nowrap px-5 py-3">Total</th>
                    <th class="whitespace-nowrap px-5 py-3">Status</th>
                    <th class="whitespace-nowrap px-5 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse($quotations as $q)
                    <tr class="hover:bg-neutral-50">
                        <td class="whitespace-nowrap px-5 py-4 font-semibold text-primary-600">
                            {{ $q->quotation_number }}
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">{{ $q->bill_to_name_snapshot }}</td>
                        <td class="whitespace-nowrap px-5 py-4">{{ $q->quotation_date?->format('d M Y') }}</td>
                        <td class="whitespace-nowrap px-5 py-4">{{ $q->valid_until?->format('d M Y') }}</td>
                        <td class="whitespace-nowrap px-5 py-4 font-semibold">
                            {{ QuotationFormat::rupiah($q->grand_total) }}
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <span class="rounded-full px-3 py-1 text-xs font-semibold whitespace-nowrap
                                {{ $q->status === 'Approved'
                                    ? 'bg-emerald-50 text-emerald-700'
                                    : ($q->status === 'Rejected'
                                        ? 'bg-red-50 text-red-700'
                                        : ($q->status === 'Draft'
                                            ? 'bg-neutral-100 text-neutral-700'
                                            : 'bg-amber-50 text-amber-700')) }}">
                                {{ $q->status }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <button type="button" data-modal-url="{{ route('quotations.show', $q) }}" class="font-semibold text-primary-600 hover:underline">Detail</button>
                            @if($q->status === 'Draft')
                                <a href="{{ route('quotations.edit', $q) }}" class="font-semibold text-primary-600 hover:underline">Edit</a>
                            @endif
                            @if($q->status === 'Pending Approval')
                                @php
                                    $canReview = auth()->user()->can('quotations.approve')
                                        && ((int) $q->created_by !== (int) auth()->id() || auth()->user()->isSuperAdmin());
                                    $reviewHint = auth()->user()->can('quotations.approve')
                                        ? 'Pembuat quotation tidak dapat menyetujui dokumennya sendiri. Minta Manager atau Super Admin lain untuk melakukan Review.'
                                        : 'Review quotation hanya dapat dilakukan oleh Manager atau Super Admin yang bukan pembuat dokumen.';
                                @endphp
                                @if($canReview)
                                    <button type="button" data-modal-url="{{ route('quotations.show', $q) }}" class="font-semibold text-primary-600 hover:underline">Review</button>
                                @else
                                    <button type="button" class="font-semibold text-primary-600 hover:underline" data-action-denied="{{ $reviewHint }}">Review</button>
                                @endif
                            @endif
                            <a class="font-semibold text-primary-600 hover:underline"
                               href="{{ route('quotations.print', $q) }}"
                               target="_blank" rel="noopener">Print</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-neutral-500">
                            Tidak ada quotation yang sesuai dengan pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @php
        $firstItem = $quotations->firstItem() ?? 0;
        $lastItem = $quotations->lastItem() ?? 0;
        $totalItems = $quotations->total();
        $currentPage = $quotations->currentPage();
        $lastPage = max(1, $quotations->lastPage());
    @endphp

    <div class="flex flex-col gap-3 border-t border-neutral-100 px-4 py-3 text-xs text-neutral-500 sm:flex-row sm:items-center sm:justify-end">
        <div class="flex flex-wrap items-center gap-3">
            <span>
                Menampilkan <strong class="font-medium text-neutral-700">{{ $firstItem }}–{{ $lastItem }}</strong>
                dari <strong class="font-medium text-neutral-700">{{ $totalItems }}</strong>
            </span>

            <label for="quotation-per-page" class="whitespace-nowrap">Tampilkan</label>
            <select id="quotation-per-page"
                    class="rounded-md border border-neutral-200 bg-white px-2 py-1.5 text-xs text-neutral-700 outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-100">
                @foreach([10, 25, 50, 100] as $size)
                    <option value="{{ $size }}" @selected((int) request('per_page', 10) === $size)>{{ $size }}</option>
                @endforeach
            </select>

            <button type="button" data-page-url="{{ $quotations->previousPageUrl() }}"
                    class="quotation-page-button rounded-md border border-neutral-200 px-3 py-1.5 hover:bg-neutral-50 disabled:cursor-not-allowed disabled:opacity-40"
                    {{ $quotations->onFirstPage() ? 'disabled' : '' }}>
                Sebelumnya
            </button>

            <span class="whitespace-nowrap">
                Halaman <strong class="font-medium text-neutral-700">{{ $currentPage }}</strong>/{{ $lastPage }}
            </span>

            <button type="button" data-page-url="{{ $quotations->nextPageUrl() }}"
                    class="quotation-page-button rounded-md border border-neutral-200 px-3 py-1.5 hover:bg-neutral-50 disabled:cursor-not-allowed disabled:opacity-40"
                    {{ !$quotations->hasMorePages() ? 'disabled' : '' }}>
                Berikutnya
            </button>
        </div>
    </div>
</div>
