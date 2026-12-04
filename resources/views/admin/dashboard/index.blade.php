@extends('admin.layouts.layout')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard')
@section('page_breadcrumb', 'Workspace')

@section('content')
<div class="operations-page space-y-6">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div><p class="text-xs font-bold text-primary-600">Ringkasan untuk {{ auth()->user()->roles->pluck('role_name')->join(', ') }}</p>
            <h1 class="ui-page-title">Selamat datang, {{ auth()->user()->name }}.</h1>
            <p class="mt-1 text-sm text-neutral-600">Aktivitas operasional Meditech · {{ now('Asia/Jakarta')->locale('id')->translatedFormat('j F Y') }}</p>
        </div>
        @can('dashboard.export')<a class="op-link" href="{{ route('dashboard', ['export' => 1]) }}">Export report</a>@endcan
    </header>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as [$label, $value, $route, $money, $icon])
            <a class="op-panel hover:border-primary-200" href="{{ route($route) }}">
                <span class="flex items-center justify-between gap-2 text-sm font-semibold text-neutral-600">{{ $label }}
                    <svg class="size-8 rounded-lg bg-primary-50 p-2 text-primary-600" fill="none" stroke="currentColor" stroke-width="1.8"><use href="#{{ $icon }}"/></svg>
                </span>
                <strong class="mt-2 block text-[clamp(1.2rem,1.6vw,1.8rem)] text-neutral-900">{{ $money ? 'Rp ' : '' }}{{ number_format($value, 0, ',', '.') }}</strong>
            </a>
        @endforeach
    </div>
    <div class="grid gap-4 lg:grid-cols-3">
        @if($series)
        <section class="op-panel lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div><h2>Ringkasan penjualan</h2><p class="text-xs text-neutral-500">Nilai quotation approved &amp; sales order</p></div>
                <nav aria-label="Periode grafik" class="flex gap-1 text-xs">@foreach([6, 12] as $period)
                    <a href="{{ route('dashboard', ['months' => $period]) }}" class="rounded-md px-2 py-1 {{ $months === $period ? 'bg-primary-50 font-bold text-primary-700' : 'text-neutral-500' }}">{{ $period }} bulan</a>
                @endforeach</nav>
            </div>
            @php $maximum = max(1, collect($series)->flatten()->max()); @endphp
            <div class="mt-6 flex gap-1 overflow-x-auto" role="img" aria-label="Grafik penjualan {{ $months }} bulan">
                @foreach(array_keys(reset($series)) as $month)
                    <div class="min-w-7 flex-1 text-center">
                        <div class="flex h-36 items-end justify-center gap-0.5 border-b border-neutral-200">
                            @foreach($series as $label => $values)
                                <div class="w-3 max-w-[35%] rounded-t {{ $label === 'Sales Order' ? 'bg-primary-600' : 'bg-secondary-500' }}"
                                    style="height: {{ round(100 * $values[$month] / $maximum, 2) }}%" title="{{ $label }} · {{ $month }} ? Rp {{ number_format($values[$month], 0, ',', '.') }}"></div>
                            @endforeach
                        </div>
                        <span class="mt-1 block text-[10px] text-neutral-600">{{ explode(' ', $month)[0] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="mt-3 flex flex-wrap gap-4 text-xs">@foreach($series as $label => $values)
                <span><i class="mr-1 inline-block size-2 rounded-full {{ $label === 'Sales Order' ? 'bg-primary-600' : 'bg-secondary-500' }}"></i>{{ $label }}</span>
            @endforeach</div>
        </section>
        @endif
        <section class="op-panel"><h2>Perlu tindakan</h2>
            @forelse($actions as [$count, $label, $route])
                <a href="{{ route($route) }}" class="mt-3 flex items-center gap-3 rounded-lg border border-neutral-100 p-3 text-sm hover:bg-primary-50"><strong class="text-primary-700">{{ $count }}</strong>{{ $label }}</a>
            @empty<p class="mt-3 text-sm text-neutral-500">Tidak ada tindakan tertunda.</p>@endforelse
        </section>
    </div>
    @if($recent->isNotEmpty())
    <section class="op-panel"><h2>Transaksi terbaru</h2><div class="mt-3 overflow-x-auto"><table>
        <thead><tr><th>Referensi</th><th>Customer</th><th>Tanggal</th><th>Nilai</th><th>Status</th></tr></thead>
        <tbody>@foreach($recent as $r)<tr><td><a href="{{ route($r->route, ['search' => $r->reference]) }}">{{ $r->reference }}</a></td><td>{{ $r->customer }}</td><td>{{ $r->date }}</td><td>Rp {{ number_format($r->grand_total, 0, ',', '.') }}</td><td>{{ $r->status }}</td></tr>@endforeach</tbody>
    </table></div></section>
    @endif
    <section class="op-panel"><h2>Akses cepat</h2><div class="mt-3 flex flex-wrap gap-2">
        @foreach([['quotations.create', 'quotations.create', 'Buat quotation'], ['invoices.create', 'invoices.create', 'Buat invoice'], ['inventory.read', 'goods-receipts.index', 'Penerimaan Barang'], ['payments.create', 'payments.create', 'Catat payment'], ['petty_cash.create', 'petty-cash.create', 'Cash out'], ['master_data.read', 'master-data.index', 'Master data'], ['cms.read', 'cms.pages.index', 'CMS Content']] as [$permission, $route, $label])
            @can($permission)<a href="{{ route($route) }}" class="rounded-lg border border-primary-100 px-3 py-2 text-xs font-semibold text-primary-700 hover:bg-primary-50">{{ $label }}</a>@endcan
        @endforeach
    </div></section>
</div>
@endsection
