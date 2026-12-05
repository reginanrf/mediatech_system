@extends('admin.layouts.layout')
@section('title', 'Surat jalan terkait')
@section('page_title', 'Surat jalan terkait')
@section('content')
    <section class="operations-page op-panel space-y-3">
        <h1 class="ui-page-title">Surat jalan untuk {{ $receipt->receipt_number }}</h1>
        @forelse($notes as $note)
            <a class="op-link" href="{{ route('delivery-notes.print', $note->goods_issue_id) }}">{{ $note->goods_issue_number }} · {{ $note->delivery_date }} — Pratinjau cetak</a>
        @empty
            <p>Belum ada Delivery Note berstatus Posted untuk barang yang dipilih dari penerimaan ini.</p>
        @endforelse
        <a class="op-link" href="{{ route('goods-receipts.show', $receipt) }}">Kembali ke penerimaan</a>
    </section>
@endsection
