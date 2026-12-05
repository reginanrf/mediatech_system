@extends('admin.layouts.layout')
@section('title', 'Pencarian')
@section('page_title', 'Pencarian')
@section('content')
<div class="operations-page space-y-4">
    <h1 class="ui-page-title">Hasil pencarian</h1>
    <form class="flex gap-2" method="get"><input name="q" required maxlength="120" aria-label="Cari data" value="{{ $term }}"><button>Cari</button></form>
    <ul class="op-panel divide-y divide-neutral-100">
        @forelse($results as $result)
            <li class="py-3"><a class="font-semibold text-primary-700" href="{{ $result['url'] }}">{{ $result['number'] }}</a> · {{ $result['label'] }}</li>
        @empty
            <li>Tidak ditemukan transaksi untuk “{{ $term }}”.</li>
        @endforelse
    </ul>
</div>
@endsection
