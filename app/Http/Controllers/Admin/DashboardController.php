<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Inventory\InventoryQueryService;
use App\Services\Sales\InvoiceQueryService;
use App\Support\ReportCsv;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function __invoke(Request $request, InvoiceQueryService $invoices, InventoryQueryService $inventory): View|StreamedResponse
    {
        $user = $request->user();
        $months = $request->integer('months') === 12 ? 12 : 6;
        $cards = $actions = $series = [];
        $recent = collect();
        $orders = DB::table('sales_orders')->where('status', '<>', 'Cancelled');
        $quotes = DB::table('quotations')->whereNull('deleted_at');
        if ($user->can('sales_orders.read')) {
            $cards[] = ['Total penjualan', (clone $orders)->sum('grand_total'), 'sales-orders.index', true, 'i-trend'];
            $series['Sales Order'] = $this->monthly(clone $orders, 'order_date', $months);
            $recent = $this->recent(clone $orders, 'so_number', 'sold_to_name_snapshot', 'order_date', 'sales-orders.index');
        }
        if ($user->can('invoices.read')) {
            $summary = $invoices->summary();
            $cards[] = ['Outstanding invoice', $summary['outstanding_total'], 'invoices.index', true, 'i-invoice'];
            $recent = $recent->concat($this->recent(DB::table('invoices'), 'invoice_number', 'bill_to_snapshot', 'invoice_date', 'invoices.index'));
        }
        if ($user->can('quotations.read')) {
            $count = (clone $quotes)->where('status', 'Pending Approval')->count();
            $cards[] = ['Quotation pending', $count, 'quotations.index', false, 'i-quotation'];
            $actions[] = [$count, 'quotation menunggu persetujuan', 'quotations.index'];
            $series['Quotation approved'] = $this->monthly((clone $quotes)->where('status', 'Approved'), 'quotation_date', $months);
            $recent = $recent->concat($this->recent($quotes, 'quotation_number', 'bill_to_name_snapshot', 'quotation_date', 'quotations.index'));
        }
        if ($user->can('inventory.read')) {
            $low = $inventory->summary()['low'];
            $cards[] = ['Stok perlu perhatian', $low, 'inventory.index', false, 'i-inventory'];
            $actions[] = [$low, 'SKU di bawah stok minimum', 'inventory.index'];
        }
        if ($user->can('payments.read')) {
            $actions[] = [DB::table('payments')->where('status', 'Pending Validation')->count(), 'pembayaran perlu validasi', 'payments.index'];
        }
        if ($request->boolean('export')) {
            Gate::authorize('dashboard.export');

            return ReportCsv::download('dashboard.csv', ['Indikator', 'Nilai'], array_map(fn ($card) => array_slice($card, 0, 2), $cards));
        }

        return view('admin.dashboard.index', ['cards' => $cards, 'recent' => $recent->sortByDesc('date')->take(6),
            'actions' => array_filter($actions, fn ($a) => $a[0] > 0), 'months' => $months, 'series' => $series]);
    }

    private function recent(Builder $query, string $number, string $customer, string $date, string $route): Collection
    {
        return $query->select("$number as reference", "$customer as customer", "$date as date", 'grand_total', 'status')
            ->orderByDesc($date)->orderByDesc($number)->limit(6)->get()->each(fn ($row) => $row->route = $route);
    }

    private function monthly(Builder $query, string $date, int $months): array
    {
        $end = now('Asia/Jakarta')->startOfMonth();
        $start = $end->copy()->subMonths($months - 1);
        $month = DB::getDriverName() === 'sqlite' ? "strftime('%Y-%m', $date)" : "DATE_FORMAT($date, '%Y-%m')";
        $values = $query->whereBetween($date, [$start->toDateString(), $end->copy()->endOfMonth()->toDateString()])
            ->selectRaw("$month as period, SUM(grand_total) as total")->groupByRaw($month)->pluck('total', 'period');
        $result = [];
        for ($cursor = $start->copy(); $cursor <= $end; $cursor->addMonth()) {
            $result[$cursor->locale('id')->translatedFormat('M Y')] = (float) ($values[$cursor->format('Y-m')] ?? 0);
        }

        return $result;
    }
}
