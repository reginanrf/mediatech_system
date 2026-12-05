@extends('print.layouts.document')
@use('App\Support\Sales\QuotationFormat')
@php
    $title = 'PURCHASE ORDER';
    $number = 'SPO-'.$order->id;
    $audience = 'Dokumen supplier';
    $back = route('supplier-pos.show', $order->id);
    $date = $order->order_date ?? substr($order->created_at, 0, 10);
    $meta = ['Tanggal dokumen' => $date, 'Status' => $order->status, 'Target diterima' => $order->requested_delivery_date];
    $warnings = [match ($order->status) {
        'Draft' => 'DRAFT — Pesanan belum dikirim.', 'Cancelled' => 'DIBATALKAN — Pesanan ini telah dibatalkan.', default => null
    }];
    $signatures = ['Bagian Purchasing' => $order->purchaser, 'Persetujuan' => null];
@endphp
@section('content')
    <div class="info-grid">
        @include('print.partials.party', ['heading' => 'Kepada Supplier', 'name' => $order->supplier_name, 'details' => []])
        <section class="info"><h3>Informasi pemesanan</h3>
            @include('print.partials.fields', ['fields' => ['Target diterima' => $order->requested_delivery_date, 'Purchasing' => $order->purchaser, 'Referensi SO' => $order->so_number ?? 'Pengadaan umum']])
        </section>
    </div>
    @include('print.partials.items')
    @include('print.partials.summary', ['noteTitle' => 'Ketentuan / catatan pembelian', 'note' => $order->notes,
        'totals' => ['Subtotal pembelian' => QuotationFormat::rupiah($total)], 'totalTitle' => 'TOTAL PEMBELIAN', 'total' => QuotationFormat::rupiah($total)])
    <section class="notes"><h3>Pajak dan pembayaran</h3><p>Konfirmasikan ketentuan pajak dan pembayaran dengan supplier.</p></section>
@endsection
