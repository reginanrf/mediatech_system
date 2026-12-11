<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\CashTransaction;
use App\Services\Finance\CashFlowQueryService;
use App\Support\MoneyDisplay;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashFlowController extends Controller
{
    public function __construct(private readonly CashFlowQueryService $cashFlow) {}

    public function index(Request $request): View
    {
        $filters = $request->only([
            'search',
            'type',
            'source',
            'status',
            'month',
            'per_page',
        ]);

        $transactions = $this->cashFlow->paginate($filters);
        $summary = $this->cashFlow->summary($filters);
        $months = $this->cashFlow->monthsWithData();

        return view('finance.cash-flow.index', [
            'transactions' => $transactions,
            'summary' => $summary,
            'months' => $months,
            'filters' => $filters,
        ]);
    }

    public function show(CashTransaction $cashTransaction): View
    {
        $cashTransaction->load(['bankAccount', 'recordedBy', 'payment', 'pettyCash']);

        return view('finance.cash-flow.detail', [
            'tx' => $cashTransaction,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->only([
            'search',
            'type',
            'source',
            'status',
            'month',
        ]);

        $query = $this->cashFlow->exportRows($filters);

        $filename = 'cash-flow-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');

            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, [
                'No. Transaksi',
                'Tanggal',
                'Jenis',
                'Sumber',
                'Kategori',
                'Keterangan',
                'Referensi',
                'Nominal (Rp)',
                'Status',
                'Dicatat Oleh',
                'Rekening Bank',
            ]);

            $query->chunkById(500, function ($rows) use ($output) {
                foreach ($rows as $row) {
                    $type = $row->transaction_type?->value ?? (string) $row->transaction_type;
                    $source = $row->source_type?->value ?? (string) $row->source_type;
                    $ref = match ($source) {
                        'PAYMENT' => $row->payment?->payment_number ?: ($row->payment_id ? 'PAY-'.$row->payment_id : ''),
                        'PETTY_CASH' => $row->pettyCash?->transaction_number ?: ($row->petty_cash_id ? 'PC-'.$row->petty_cash_id : ''),
                        default => '',
                    };

                    fputcsv($output, [
                        $row->transaction_number,
                        $row->transaction_date?->format('d M Y') ?? '',
                        $type,
                        $source,
                        $row->category,
                        $row->description,
                        $ref,
                        MoneyDisplay::signed($row->amount, MoneyDisplay::isOutflow($type)),
                        $row->status?->value ?? $row->status ?? '',
                        $row->recordedBy?->name ?? '',
                        $row->bankAccount?->account_code ?? '',
                    ]);
                }
            }, 'cash_transaction_id', 'cash_transaction_id');

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
