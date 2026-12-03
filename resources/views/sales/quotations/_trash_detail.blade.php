@use('App\Support\Sales\QuotationFormat')

<article class="space-y-5 rounded-xl border border-neutral-200 bg-white p-5">
    <header>
        <p class="inline-block rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-800">DI SAMPAH — HANYA BACA</p>
        <h2 class="mt-2 text-2xl font-bold">{{ $quotation->quotation_number }}</h2>
        <p class="text-sm text-neutral-600">Status: {{ $quotation->status }}</p>
    </header>

    <dl class="grid gap-4 text-sm sm:grid-cols-2">
        <div>
            <dt class="text-neutral-500">Customer</dt>
            <dd class="font-semibold">{{ $quotation->bill_to_name_snapshot }}</dd>
            <dd>{{ $quotation->bill_to_address_snapshot ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-neutral-500">Kontak</dt>
            <dd>{{ $quotation->attention_snapshot }}</dd>
            <dd>{{ $quotation->contact_phone_snapshot }}</dd>
        </div>
        <div>
            <dt class="text-neutral-500">Tanggal quotation</dt>
            <dd>{{ $quotation->quotation_date?->format('d M Y') }}</dd>
        </div>
        <div>
            <dt class="text-neutral-500">Berlaku sampai</dt>
            <dd>{{ $quotation->valid_until?->format('d M Y') }}</dd>
        </div>
        <div>
            <dt class="text-neutral-500">Payment terms</dt>
            <dd>{{ $quotation->payment_terms_snapshot }}</dd>
        </div>
        <div>
            <dt class="text-neutral-500">Dibuat oleh</dt>
            <dd>{{ $quotation->creator?->name ?? 'Tidak tersedia' }}</dd>
        </div>
    </dl>

    <dl class="grid gap-3 rounded-lg bg-neutral-50 p-4 text-sm sm:grid-cols-2">
        <div>
            <dt class="text-neutral-500">Tanggal dihapus</dt>
            <dd>{{ $quotation->deleted_at?->format('d M Y H:i') }}</dd>
        </div>
        <div>
            <dt class="text-neutral-500">Dihapus oleh</dt>
            <dd>{{ $quotation->deletedBy?->name ?? 'Tidak tersedia' }}</dd>
        </div>
        <div class="sm:col-span-2">
            <dt class="text-neutral-500">Alasan penghapusan</dt>
            <dd class="whitespace-pre-wrap">{{ $quotation->deletion_reason ?? 'Tidak tersedia' }}</dd>
        </div>
    </dl>

    <section class="overflow-x-auto">
        <h3 class="mb-2 font-semibold">Item quotation</h3>
        <table class="w-full text-left text-sm">
            <thead class="border-y bg-neutral-50 text-neutral-600">
                <tr>
                    <th scope="col" class="p-3">Produk</th>
                    <th scope="col" class="p-3">Qty</th>
                    <th scope="col" class="p-3">Harga</th>
                    <th scope="col" class="p-3">Diskon</th>
                    <th scope="col" class="p-3 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($quotation->items as $item)
                    <tr class="border-b">
                        <td class="p-3">
                            <p class="font-semibold">{{ $item->product_name_snapshot }}</p>
                            <p class="text-xs text-neutral-500">{{ $item->product_code_snapshot }}</p>
                        </td>
                        <td class="p-3">{{ $item->quantity }} {{ $item->unit_snapshot }}</td>
                        <td class="whitespace-nowrap p-3">{{ QuotationFormat::rupiah($item->unit_price) }}</td>
                        <td class="p-3">{{ QuotationFormat::percent($item->discount) }}</td>
                        <td class="whitespace-nowrap p-3 text-right">{{ QuotationFormat::rupiah($item->subtotal) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-3 text-center text-neutral-500">Tidak ada item.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <div class="grid gap-5 text-sm sm:grid-cols-2">
        <section>
            <h3 class="mb-2 font-semibold">Catatan</h3>
            <p class="whitespace-pre-wrap">{{ $quotation->notes ?: '—' }}</p>
        </section>
        <section>
            <h3 class="mb-2 font-semibold">Ringkasan nominal</h3>
            <dl class="space-y-2">
                @foreach(['Subtotal' => 'subtotal', 'Diskon tambahan' => 'discount_amount', 'PPN (' . QuotationFormat::percent($quotation->tax_rate) . ')' => 'tax_amount', 'Biaya tambahan' => 'other_charges'] as $label => $field)
                    <div class="flex justify-between gap-3">
                        <dt class="text-neutral-500">{{ $label }}</dt>
                        <dd>{{ QuotationFormat::rupiah($quotation->$field) }}</dd>
                    </div>
                @endforeach
                <div class="flex justify-between gap-3 border-t pt-2 font-semibold">
                    <dt>Total</dt>
                    <dd>{{ QuotationFormat::rupiah($quotation->grand_total) }}</dd>
                </div>
            </dl>
        </section>
    </div>

    <section>
        <h3 class="mb-2 font-semibold">Riwayat status</h3>
        <ol class="space-y-2 text-sm">
            @forelse($history as $event)
                <li class="border-l-2 border-primary-200 pl-3">
                    <p class="font-semibold">{{ $event->old_status ?: 'Baru' }} → {{ $event->new_status }}</p>
                    <p class="text-xs text-neutral-500">{{ \Illuminate\Support\Carbon::parse($event->changed_at)->format('d M Y H:i') }} · {{ $event->reason }}</p>
                </li>
            @empty
                <li class="text-neutral-500">Belum ada histori status.</li>
            @endforelse
        </ol>
    </section>
</article>
