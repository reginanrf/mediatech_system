@extends('print.layouts.document')
@use('App\Support\Sales\QuotationFormat')
@php
    $title = ($companySettings?->invoice_title && $companySettings->invoice_title !== 'INVOICE') ? $companySettings->invoice_title : 'INVOICE / TAGIHAN';
    $number = $invoice->invoice_number;
    $back = route('invoices.show', $invoice);
    $audience = 'Dokumen customer';
    $due = $invoice->due_date?->translatedFormat('d M Y');
    $meta = ['Tanggal dokumen' => $invoice->invoice_date?->translatedFormat('d M Y'), 'Status' => $invoice->getRawOriginal('status'), 'Sales Order' => $invoice->salesOrder?->so_number, 'Jatuh tempo' => $due];
    $termin = $invoice->invoice_type === 'Termin';
    $historical = $invoice->items->isEmpty() || ($termin && $invoice->installment_percent === null);
    $warnings = [$historical ? 'HISTORIS — Rincian tagihan perlu direkonsiliasi sebelum penerbitan.' : null];
    $signatures = [($companySettings?->signature_label ?: 'Bagian Finance') => $invoice->createdBy?->name];
@endphp
@section('content')
    <div class="info-grid">
        @include('print.partials.party', ['heading' => 'Bill To / Ditagihkan kepada', 'name' => $invoice->bill_to_snapshot, 'details' => [$invoice->bill_to_address_snapshot, $invoice->contact_phone_snapshot, $invoice->attention_snapshot]])
        <section class="info"><h3>Informasi penagihan</h3>
            @include('print.partials.fields', ['fields' => ['Jenis tagihan' => $invoice->invoice_type, 'Jatuh tempo' => $due, 'Pembayaran tervalidasi' => QuotationFormat::rupiah(number_format($paidAmount, 2, '.', '')), 'Sisa tagihan' => QuotationFormat::rupiah(number_format($remainingAmount, 2, '.', ''))]])
        </section>
    </div>
    <section class="strip">@include('print.partials.fields', ['fields' => ['Ship To' => $invoice->ship_to_snapshot, 'Alamat kirim' => $invoice->ship_to_address_snapshot, 'Referensi' => $invoice->reference_number, 'Pembayaran' => $invoice->payment_terms_snapshot]])</section>
    @if($historical)
        @if($invoice->items->isNotEmpty())
            <h3 class="caption">Dasar perhitungan termin historis</h3>
            @include('print.partials.items', ['items' => $invoice->items])
        @endif
        @include('print.partials.summary', ['noteTitle' => 'Catatan', 'note' => $invoice->notes, 'totals' => [], 'totalTitle' => 'NOMINAL HISTORIS', 'total' => QuotationFormat::rupiah($invoice->grand_total)])
    @else
        <h3 class="caption">{{ $termin ? 'Dasar perhitungan termin — bukan quantity yang ditagih' : 'Rincian barang yang ditagih' }}</h3>
        @include('print.partials.items', ['items' => $invoice->items])
        @if($termin)
            <section class="strip">@include('print.partials.fields', ['fields' => ['Termin' => QuotationFormat::percent($invoice->installment_percent), 'Subtotal SO' => $invoice->salesOrder ? QuotationFormat::rupiah($invoice->salesOrder->subtotal) : null]])</section>
        @endif
        @include('print.partials.sales-summary', ['record' => $invoice, 'noteTitle' => 'Ketentuan pembayaran', 'note' => $invoice->notes, 'totalTitle' => 'TOTAL INVOICE', 'taxLabel' => preg_replace('/\s*\([^)]*%\)\s*$/', '', $companySettings?->default_tax_label ?: 'PPN')])
    @endif
    @if($companySettings?->footer_notes)<div class="notes"><p>{{ $companySettings->footer_notes }}</p></div>@endif
@endsection
