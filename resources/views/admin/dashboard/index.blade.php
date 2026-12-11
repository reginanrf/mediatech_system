@extends('admin.layouts.layout')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard')
@section('page_breadcrumb', 'Workspace')

@section('content')
@php
    $hour = now('Asia/Jakarta')->hour;
    $greeting = match (true) {
        $hour < 11 => 'Selamat pagi',
        $hour < 15 => 'Selamat siang',
        $hour < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };
@endphp
<div class="operations-page dashboard-page space-y-[18px]">
    <header class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div><p class="text-xs font-bold text-primary-600">Ringkasan untuk {{ auth()->user()->roles->pluck('role_name')->join(', ') }}</p>
            <h1 class="mt-2 text-[25px] leading-[1.5] font-[760] tracking-[-0.8px] text-neutral-900">{{ $greeting }}, {{ Str::before(auth()->user()->name, ' ') }}.</h1>
            <p class="mt-1.5 text-xs text-neutral-500">Berikut ringkasan aktivitas operasional Meditech hari ini, {{ now('Asia/Jakarta')->locale('id')->translatedFormat('j F Y') }}.</p>
        </div>
        @can('dashboard.export')<a class="ui-button ui-button-secondary print:hidden" href="{{ route('dashboard', ['export' => 1]) }}"><svg class="ui-icon"><use href="#i-download"/></svg>Export report</a>@endcan
    </header>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as [$label, $value, $route, $money, $icon, $hint])
            <a class="dashboard-card hover:border-primary-200" href="{{ route($route) }}">
                <span class="flex items-center justify-between gap-2 text-[11px] font-semibold text-neutral-500">{{ $label }}
                    <svg class="size-8 rounded-lg p-2 {{ $route === 'inventory.index' ? 'bg-red-50 text-red-700' : ($money && $route === 'invoices.index' ? 'bg-amber-50 text-amber-700' : 'bg-primary-50 text-primary-600') }}" fill="none" stroke="currentColor" stroke-width="1.8"><use href="#{{ $icon }}"/></svg>
                </span>
                <strong class="mt-3 block text-[25px] font-[760] tracking-[-0.7px] text-neutral-900">{{ $money ? 'Rp ' : '' }}{{ $money && $value >= 1000000 ? number_format($value / 1000000, 1, ',', '.').' jt' : number_format($value, 0, ',', '.') }}{{ $route === 'inventory.index' ? ' SKU' : '' }}</strong>
                <span class="mt-1 block text-[11px] text-neutral-500">{{ $hint }}</span>
            </a>
        @endforeach
    </div>
    <div class="grid gap-4 lg:grid-cols-[3fr_2fr]">
        @if($series)
            @php
                $label = array_key_first($series);
                $monthsSeries = $series[$label];
                $maximum = max(1, max($monthsSeries));
            @endphp
            <section class="dashboard-panel">
                <header class="dashboard-panel-head">
                    <div><h2>Ringkasan penjualan</h2><p>Nilai {{ $label }} · {{ $months }} bulan terakhir</p></div>
                    <form><select name="months" aria-label="Periode grafik" onchange="this.form.requestSubmit()">@foreach([6,12] as $period)<option value="{{ $period }}" @selected($months === $period)>{{ $period }} bulan</option>@endforeach</select></form>
                </header>
                <div class="p-[18px]"><strong class="text-[23px] tracking-tight">Rp {{ number_format(array_sum($monthsSeries), 0, ',', '.') }}</strong>
                    <div class="mt-3 flex items-end justify-between gap-1 border-b border-neutral-100 pb-2" role="img" aria-label="Grafik {{ $label }} {{ $months }} bulan">
                        @foreach($monthsSeries as $month => $value)
                            <div class="min-w-0 flex-1 text-center" title="{{ $month }} · Rp {{ number_format($value, 0, ',', '.') }}">
                                <div class="flex h-[108px] items-end justify-center"><span class="block w-8 max-w-[65%] rounded-t-[5px] {{ $loop->last ? 'bg-primary-600' : 'bg-[#b5bce6]' }}" style="height: {{ $value / $maximum * 100 }}%"></span></div>
                                <span class="mt-2 block text-[10px]">{{ explode(' ', $month)[0] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
        <section class="dashboard-panel"><header class="dashboard-panel-head"><div><h2>Perlu tindakan</h2><p>Item yang membutuhkan tindak lanjut</p></div><span class="rounded-md bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-700">{{ count($actions) }} item</span></header>
            <div class="divide-y divide-neutral-100 px-[18px] py-2">
                @forelse($actions as [$count, $label, $route])
                    <a href="{{ route($route) }}" class="flex items-start gap-3 py-3 text-xs">
                        <i class="mt-1.5 size-2 shrink-0 rounded-full {{ $route === 'inventory.index' ? 'bg-red-600' : ($route === 'payments.index' ? 'bg-primary-600' : 'bg-secondary-500') }}"></i>
                        <span class="flex-1"><strong>{{ $count }} {{ $label }}</strong><span class="mt-1 block text-[11px] text-neutral-500">{{ ['inventory.index'=>'Inventory monitoring','quotations.index'=>'Sales workspace','payments.index'=>'Finance workspace'][$route] }}</span></span>
                        <b class="self-center text-primary-600">{{ $route === 'quotations.index' ? 'Review' : 'Lihat' }}</b>
                    </a>
                @empty<p class="py-4 text-xs text-neutral-500">Tidak ada tindakan tertunda.</p>@endforelse
            </div>
        </section>
    </div>
    <div class="grid gap-4 lg:grid-cols-[1.2fr_1fr]">
        <section class="dashboard-panel"><header class="dashboard-panel-head"><div><h2>Transaksi terbaru</h2><p>Aktivitas transaksi lintas modul sesuai hak akses</p></div></header>
            @can('dashboard.export')<div class="flex justify-end gap-2 p-2 print:hidden"><a class="ui-button ui-button-secondary ui-button-sm" href="{{ route('dashboard', ['export'=>'transactions']) }}">Ekspor Excel/CSV</a><button class="ui-button ui-button-secondary ui-button-sm" onclick="window.print()">Cetak / Simpan PDF</button></div>@endcan
            <div class="overflow-x-auto"><table class="min-w-[680px]"><thead><tr><th>Referensi</th><th>Customer / Keterangan</th><th>Tanggal</th><th>Nilai</th><th>Status</th></tr></thead>
                <tbody>@forelse($recent as $r)<tr><td><a href="{{ route($r->route, ['search'=>$r->reference]) }}">{{ $r->reference }}</a></td><td>{{ $r->customer }}</td><td class="whitespace-nowrap">{{ $r->date }}</td><td class="whitespace-nowrap">Rp {{ number_format($r->grand_total, 0, ',', '.') }}</td><td><span class="ui-status">{{ $r->status }}</span></td></tr>@empty<tr><td colspan="5">Belum ada transaksi.</td></tr>@endforelse</tbody>
            </table></div>
        </section>
        <section class="dashboard-panel"><header class="dashboard-panel-head"><div><h2>Akses cepat</h2><p>Pintasan aktivitas yang umum dilakukan</p></div></header>
            <div class="grid grid-cols-2 gap-2.5 p-[18px] sm:grid-cols-3">
                @foreach([['quotations.create','quotations.create','Buat quotation','Penawaran baru','i-quotation'],['invoices.create','invoices.create','Buat invoice','Tagihan customer','i-invoice'],['inventory.read','goods-receipts.index','Penerimaan Barang','Operasional Warehouse','i-gin'],['payments.create','payments.create','Catat payment','Penerimaan dana','i-payment'],['petty_cash.create','petty-cash.create','Cash out','Kas kecil','i-swap'],['master-data','master-data.index','Master data','Data referensi','i-database'],['cms.read','cms.pages.index','CMS Content','Konten website','i-cms']] as [$permission,$route,$label,$description,$icon])
                    @if($permission === 'master-data' ? \App\Support\MasterDataAccess::visible(auth()->user()) : auth()->user()?->can($permission))<a href="{{ route($route) }}" class="rounded-lg border border-[#e8eaf0] px-3 py-4 hover:border-primary-200"><svg class="ui-icon mb-2 text-primary-600"><use href="#{{ $icon }}"/></svg><strong class="block text-xs">{{ $label }}</strong><span class="mt-1 block text-[11px] text-neutral-500">{{ $description }}</span></a>@endif
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection
