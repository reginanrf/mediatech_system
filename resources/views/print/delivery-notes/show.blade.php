@extends('print.layouts.document')
@use('App\Support\Sales\SalesOrderFormat')
@php
    $title = 'DELIVERY NOTE / SURAT JALAN';
    $number = $note->goods_issue_number;
    $audience = 'Dokumen customer — bukti penyerahan';
    $back = route('delivery-notes.show', $note->goods_issue_id);
    $date = $note->delivery_date ?? substr((string) $note->posted_at, 0, 10);
    $meta = ['Tanggal dokumen' => $date, 'Status' => $note->status, 'Sales Order' => $note->so_number];
    $signatures = ['Diserahkan oleh (Warehouse)' => $note->issuer, 'Diterima oleh customer' => $note->recipient];
@endphp
@section('content')
    <div class="info-grid">
        @include('print.partials.party', ['heading' => 'Tujuan pengiriman', 'name' => $note->ship_to_name_snapshot, 'details' => [$note->ship_to_address_snapshot, $note->contact_phone_snapshot]])
        <section class="info"><h3>Informasi penyerahan</h3>
            @include('print.partials.fields', ['fields' => ['Customer' => $note->sold_to_name_snapshot, 'Penerima' => $note->recipient, 'Tanggal serah' => $date]])
        </section>
    </div>
    <table class="doc-table">
        <colgroup><col style="width:5%"><col style="width:14%"><col style="width:28%"><col style="width:13%"><col style="width:40%"></colgroup>
        <thead><tr><th>No.</th><th>Kode</th><th>Nama barang</th><th class="num">Qty diserahkan</th><th>Serial number</th></tr></thead>
        <tbody>
            @foreach($items as $item)
                @php
                    $index = $loop->iteration;
                    $chunks = $serials->get($item->goods_issue_item_id, collect())->pluck('serial_number')->chunk(12);
                @endphp
                @foreach($chunks->isEmpty() ? [collect()] : $chunks as $chunk)
                    <tr><td>{{ $loop->first ? $index : '' }}</td><td>{{ $item->product_code_snapshot ?: '—' }}</td>
                        <td>{{ $item->product_name_snapshot }}@unless($loop->first)<div class="spec">Serial lanjutan</div>@endunless</td>
                        <td class="num">{{ $loop->first ? SalesOrderFormat::quantity((string) $item->quantity_issued).' '.$item->unit : '—' }}</td>
                        <td class="serials">@forelse($chunk as $serial)<span>{{ $serial }}</span>@empty — @endforelse</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
    @include('print.partials.summary', ['noteTitle' => 'Catatan penyerahan', 'note' => $note->notes, 'totals' => ['Baris barang' => $items->count()],
        'totalTitle' => 'TOTAL DISERAHKAN', 'total' => $items->groupBy('unit')->map(fn ($rows, $unit) => SalesOrderFormat::quantity(number_format($rows->sum('quantity_issued'), 3, '.', '')).' '.$unit)->join(' / ')])
@endsection
