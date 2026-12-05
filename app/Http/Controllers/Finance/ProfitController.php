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
        $query = $profit->orders()->when($request->filled('search'), function ($query) use ($request) {
            $term = '%'.$request->string('search').'%';
            $query->where(fn ($q) => $q->where('s.so_number', 'like', $term)->orWhere('s.sold_to_name_snapshot', 'like', $term));
        });
        if ($request->boolean('export')) {
            Gate::authorize('profit.export');

            return ReportCsv::download('profit.csv', ['Sales Order', 'Customer', 'Penjualan', 'Biaya PO', 'Biaya penerimaan', 'Profit estimasi', 'Profit atas penerimaan'],
                $query->cursor()->map(fn ($r) => [$r->so_number, $r->sold_to_name_snapshot, $r->revenue, $r->purchase_cost, $r->received_cost, $r->estimated_profit, $r->received_profit]));
        }
        $summary = DB::query()->fromSub(clone $query, 'o')->selectRaw('SUM(revenue) AS sales, SUM(purchase_cost) AS purchases, SUM(estimated_profit) AS profit')->first();

        return view('finance.profit', ['orders' => $query->orderByDesc('s.sales_order_id')->paginate(25)->withQueryString(), 'summary' => $summary]);
    }
}
