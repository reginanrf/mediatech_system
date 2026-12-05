@extends('print.layouts.document')
@php
    $title = 'SALES ORDER';
    $number = $order->so_number;
    $back = route('sales-orders.index');
    $audience = 'Dokumen customer / pesanan';
    $meta = ['Tanggal dokumen' => $order->order_date?->translatedFormat('d M Y'), 'Status' => $order->status,
        'Quotation' => $order->quotation?->quotation_number ?? $order->reference_number, 'Customer PO' => $order->customerPurchaseOrder?->po_number];
    $warnings = [$order->isCancelled() ? 'DIBATALKAN — Pesanan ini telah dibatalkan.' : null,
        $order->customerPurchaseOrder ? null : 'Referensi Customer PO belum tercatat. Periksa dokumen sumber.'];
    $signatures = ['Bagian Penjualan' => $order->sales_name_snapshot, 'Persetujuan' => null];
@endphp
@section('content')
    <div class="info-grid">
        @include('print.partials.party', ['heading' => 'Sold To / Pemesan', 'name' => $order->sold_to_name_snapshot, 'details' => [$order->sold_to_address_snapshot, $order->contact_phone_snapshot, $order->attention_snapshot]])
        @include('print.partials.party', ['heading' => 'Ship To / Tujuan pengiriman', 'name' => $order->ship_to_name_snapshot, 'details' => [$order->ship_to_address_snapshot]])
    </div>
    <section class="strip">
        @include('print.partials.fields', ['fields' => ['Sales' => $order->sales_name_snapshot, 'Target pengiriman' => $order->delivery_date?->translatedFormat('d M Y'), 'Pengiriman' => $order->shipment_method, 'Pembayaran' => $order->payment_terms_snapshot]])
    </section>
    @include('print.partials.items', ['items' => $order->items])
    @include('print.partials.sales-summary', ['record' => $order, 'noteTitle' => 'Catatan pesanan', 'note' => $order->peripheral_notes, 'totalTitle' => 'TOTAL SALES ORDER'])
@endsection
