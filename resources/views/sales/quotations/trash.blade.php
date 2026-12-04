@extends('admin.layouts.layout')
@section('page_title', 'Quotation')
@section('page_breadcrumb', 'Sales & finance')
@section('content')
    <div class="mx-auto max-w-6xl space-y-5 px-4 py-6">
        <div>
            <a href="{{ route('quotations.index') }}" class="text-sm font-semibold text-primary-600">← Quotation</a>
            <h1 class="mt-2 text-2xl font-bold">Sampah Quotation</h1>
            <p class="text-sm text-neutral-500">Draft di Sampah dapat dipulihkan kapan saja.</p>
        </div>
        <div class="overflow-x-auto rounded-xl border bg-white">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-neutral-50 text-xs uppercase text-neutral-500">
                    <tr>
                        <th class="p-4">Nomor</th>
                        <th class="p-4">Customer</th>
                        <th class="p-4">Tanggal dihapus</th>
                        <th class="p-4">Dihapus oleh</th>
                        <th class="p-4">Alasan</th>
                        <th class="p-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($quotations as $q)
                        <tr class="border-t">
                            <td class="p-4 font-semibold">{{ $q->quotation_number }}</td>
                            <td class="p-4">{{ $q->bill_to_name_snapshot }}</td>
                            <td class="p-4">{{ $q->deleted_at?->format('d M Y H:i') }}</td>
                            <td class="p-4">{{ $q->deletedBy?->name ?? 'Tidak tersedia' }}</td>
                            <td class="p-4">{{ $q->deletion_reason ?? 'Tidak tersedia' }}</td>
                            <td class="p-4">
                                <div class="flex flex-wrap items-center gap-3">
                                    <a href="{{ route('quotations.show', $q) }}" class="font-semibold text-primary-600 hover:underline">Detail</a>
                                    @include('sales.quotations._recover_action', ['quotation' => $q])
                                    @if($q->status !== 'Draft')
                                        <span class="text-xs text-neutral-500">Perlu pemeriksaan</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-10 text-center text-neutral-500">Sampah kosong.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $quotations->links() }}</div>
        </div>
    </div>
@endsection
