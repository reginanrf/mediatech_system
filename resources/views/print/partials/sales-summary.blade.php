@use('App\Support\Sales\QuotationFormat')
@include('print.partials.summary', [
    'totals' => [
        'Subtotal' => QuotationFormat::rupiah($record->subtotal),
        'Diskon' => QuotationFormat::rupiah($record->discount_amount),
        ($taxLabel ?? 'PPN').' ('.QuotationFormat::percent($record->tax_rate).')' => QuotationFormat::rupiah($record->tax_amount),
        'Biaya lain' => QuotationFormat::rupiah($record->other_charges),
    ],
    'total' => QuotationFormat::rupiah($record->grand_total),
])
