<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Services\Finance\OrderProfitQuery;
use App\Support\ReportCsv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfitController extends Controller
{
    public function __invoke(Request $request, OrderProfitQuery $profit): View|StreamedResponse
    {
        $query = $profit->orders()->orderByDesc('s.sales_order_id');
        if ($request->boolean('export')) {
            Gate::authorize('profit.export');

            return ReportCsv::download('profit.csv', ['Sales Order', 'Customer', 'Penjualan', 'Biaya PO', 'Biaya penerimaan', 'Profit estimasi', 'Profit atas penerimaan'],
                $query->cursor()->map(fn ($r) => [$r->so_number, $r->sold_to_name_snapshot, $r->grand_total, $r->purchase_cost, $r->received_cost, $r->estimated_profit, $r->received_profit]));
        }
        $summary = DB::query()->fromSub($profit->orders(), 'o')->selectRaw('SUM(grand_total) AS sales, SUM(purchase_cost) AS purchases, SUM(estimated_profit) AS profit')->first();

        return view('finance.profit', ['orders' => $query->paginate(25), 'summary' => $summary]);
    }
}
