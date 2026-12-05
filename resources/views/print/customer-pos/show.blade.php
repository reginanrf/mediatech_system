@extends('print.layouts.document')
@php
    $title = 'REGISTRASI CUSTOMER PO';
    $number = 'CPO-'.$customerPo->getKey();
    $back = route('customer-pos.show', $customerPo);
    $audience = 'Arsip internal — bukan PO asli';
    $quotation = $customerPo->quotation;
    $date = $customerPo->received_date?->translatedFormat('d M Y');
    $meta = ['Tanggal dokumen' => $date, 'Status' => $customerPo->statusLabel(), 'Nomor PO customer' => $customerPo->po_number,
        'Quotation' => $quotation?->quotation_number, 'Sales Order' => $customerPo->salesOrder?->so_number ?? 'Belum dibuat'];
    $warnings = [$hasAttachment ? null : 'Lampiran PO asli belum tersedia.'];
    $signatures = ['Dicatat oleh' => $customerPo->creator?->name, 'Diperiksa oleh' => null];
@endphp
@section('actions')
    @if($hasAttachment)<a href="{{ route('customer-pos.attachment', $customerPo) }}" target="_blank" rel="noopener">Buka PO asli</a>@endif
@endsection
@section('content')
    <div class="info-grid">
        @include('print.partials.party', ['heading' => 'Customer / Penerbit PO', 'name' => $quotation?->bill_to_name_snapshot, 'details' => [$quotation?->bill_to_address_snapshot, $quotation?->contact_phone_snapshot, $quotation?->attention_snapshot]])
        <section class="info"><h3>Registrasi dokumen</h3>
            @include('print.partials.fields', ['fields' => ['ID registrasi' => $number, 'Tanggal diterima' => $date, 'Lampiran' => $customerPo->attachment_original_name]])
        </section>
    </div>
    <section class="notes"><h3>Catatan registrasi</h3><p>{{ $customerPo->notes ?: '—' }}</p></section>
    <section class="notes"><h3>Kedudukan dokumen</h3><p>Lembar ini mencatat penerimaan PO customer. Jumlah, harga, dan ketentuan pembelian mengacu pada lampiran PO asli.</p></section>
@endsection
