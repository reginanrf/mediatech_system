@extends('admin.layouts.layout')

@section('title', 'Detail Petty Cash')
@section('page_title', 'Detail Petty Cash')
@section('page_breadcrumb', 'Finance')

@section('content')
<div class="operations-page space-y-5">
    <header>
        <p class="text-xs font-bold text-primary-600">Finance</p>
        <h1 class="ui-page-title">Detail Petty Cash</h1>
        <p class="mt-1 text-sm text-neutral-600">Rincian transaksi kas kecil.</p>
    </header>
<section class="op-panel"><h2>{{ $tx->transaction_number }}</h2><p>{{ $tx->transaction_date->format('d/m/Y') }} · {{ $tx->status->value }}</p><dl class="mt-4 grid gap-3 md:grid-cols-2">
@php $outflow = \App\Support\MoneyDisplay::isOutflow($tx->transaction_type->value); @endphp
@foreach (['Jenis' => $tx->transaction_type->value, 'Kategori' => $tx->category, 'Deskripsi' => $tx->description, 'Jumlah' => \App\Support\MoneyDisplay::signed($tx->amount, $outflow), 'Metode' => $tx->payment_method, 'Dicatat oleh' => $tx->recordedBy?->name] as $label => $value)
<div><dt>{{ $label }}</dt><dd class="font-semibold">{{ $value }}</dd></div>@endforeach</dl>
@if($tx->proof_file_path)
    <p class="mt-4"><a class="op-link" href="{{ route('petty-cash.proof', $tx) }}" target="_blank" rel="noopener">Lihat atau unduh bukti</a></p>
@endif
</section>
@if($tx->status->value === 'Draft')
@can('petty_cash.update')<a class="op-link" href="{{ route('petty-cash.edit', $tx) }}">Edit</a>@endcan
@can('petty_cash.soft_delete')<form class="op-form" method="post" action="{{ route('petty-cash.destroy', $tx) }}">@csrf @method('DELETE')<label>Alasan penghapusan<input name="reason" required></label><button>Pindahkan ke sampah</button></form>@endcan
@endif
@if(in_array($tx->status->value, ['Draft', 'Pending Approval']) && auth()->user()->can('petty_cash.approve') && auth()->user()->can('petty_cash.post'))
<form method="post" action="{{ route('petty-cash.post', $tx) }}">@csrf<button>Posting ke cash flow</button></form>
@endif
<a class="op-link"  href="{{ route('petty-cash.index') }}">Kembali ke Petty Cash</a>
</div>
@endsection
