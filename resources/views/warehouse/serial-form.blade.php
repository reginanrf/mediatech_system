@extends('admin.layouts.layout')

@section('title', 'Daftarkan serial')
@section('page_title', 'Daftarkan serial')
@section('page_breadcrumb', 'Warehouse')

@section('content')
<div class="operations-page mx-auto max-w-5xl space-y-5">
    <header>
        <a class="text-sm font-semibold text-primary-600" href="{{ route('goods-receipts.index') }}">← Kembali</a>
        <h1 class="ui-page-title mt-3">{{ 'Daftarkan serial' }}</h1>
    </header>
<p>{{ $receipt->receipt_number }} · {{ (int) $receipt->quantity_received }} unit</p>
<form class="op-form" method="post" action="{{ route('goods-receipts.serials', $receipt->receipt_id) }}">@csrf
<input type="hidden" name="receipt_item_id" value="{{ $receipt->receipt_item_id }}"><label>Nomor serial per baris<textarea name="serial_text" required>{{ old('serial_text') }}</textarea></label><button>Posting stok</button></form>
</div>
@endsection
