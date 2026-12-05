@extends('admin.layouts.layout')
@section('title', 'Detail Customer PO')
@section('page_title', 'Detail Customer PO')
@section('content')
<div class="operations-page space-y-5">
    <a href="{{ route('customer-pos.index') }}" class="text-primary-700">← Customer PO</a>
    <h1 class="ui-page-title">{{ $customerPo->po_number }}</h1>
    <section class="op-panel">
        <dl class="grid gap-4 sm:grid-cols-2">
            @foreach(['Quotation' => $customerPo->quotation?->quotation_number, 'Customer' => $customerPo->quotation?->bill_to_name_snapshot, 'Tanggal diterima' => $customerPo->received_date?->format('d M Y'), 'Dicatat oleh' => $customerPo->creator?->name, 'Sales Order' => $customerPo->salesOrder?->so_number, 'Catatan' => $customerPo->notes] as $label => $value)
                <div><dt class="text-xs text-neutral-500">{{ $label }}</dt><dd>{{ $value ?? '—' }}</dd></div>
            @endforeach
        </dl>
    </section>
    <a class="op-link" href="{{ route('customer-pos.print', $customerPo) }}" target="_blank" rel="noopener">Cetak registrasi</a>
    <a class="op-link" href="{{ route('customer-pos.attachment', $customerPo) }}" target="_blank" rel="noopener">Buka dokumen PO asli</a>
</div>
@endsection
