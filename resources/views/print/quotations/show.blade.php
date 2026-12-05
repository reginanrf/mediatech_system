@extends('print.layouts.document')
@php
    $title = 'QUOTATION / PENAWARAN';
    $number = $quotation->quotation_number;
    $back = route('quotations.show', $quotation);
    $audience = 'Dokumen customer';
    $valid = $quotation->valid_until?->translatedFormat('d M Y');
    $sales = $quotation->salesperson?->name ?? $quotation->creator?->name;
    $meta = ['Tanggal dokumen' => $quotation->quotation_date?->translatedFormat('d M Y'), 'Status' => $quotation->status, 'Berlaku sampai' => $valid];
    $warnings = [$quotation->status !== 'Approved' ? 'BELUM FINAL — Penawaran belum disetujui.' : null];
    $signatures = ['Bagian Penjualan' => $sales, 'Persetujuan' => $approver];
@endphp
@section('content')
    <div class="info-grid">
        @include('print.partials.party', ['heading' => 'Kepada', 'name' => $quotation->bill_to_name_snapshot, 'details' => [$quotation->bill_to_address_snapshot, $quotation->contact_phone_snapshot, $quotation->attention_snapshot]])
        <section class="info">
            <h3>Informasi penawaran</h3>
            @include('print.partials.fields', ['fields' => ['Sales' => $sales, 'Pembayaran' => $quotation->payment_terms_snapshot, 'Masa berlaku' => $valid]])
        </section>
    </div>
    @include('print.partials.items', ['items' => $quotation->items])
    @include('print.partials.sales-summary', ['record' => $quotation, 'noteTitle' => 'Catatan / ketentuan', 'note' => $quotation->notes, 'totalTitle' => 'TOTAL PENAWARAN'])
@endsection
