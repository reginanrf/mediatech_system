<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogService;
use App\Services\Finance\OrderProfitQuery;
use App\Support\ReportCsv;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommissionController extends Controller
{
    public function index(Request $request, OrderProfitQuery $profit): View|StreamedResponse
    {
        $rules = DB::table('commission_rules')->orderByDesc('priority')->orderByDesc('minimum_basis_amount')->orderBy('rule_id')->get();
        $query = $profit->orders(true)
            ->when(! $request->user()->can('commissions.read_all'), fn ($q) => $q->where(fn ($own) => $own->where('s.salesperson_user_id', $request->user()->getKey())->orWhere('s.created_by', $request->user()->getKey())))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->where(fn ($q) => $q->where('s.so_number', 'like', $term)->orWhere('s.sales_name_snapshot', 'like', $term));
            })->orderByDesc('s.sales_order_id');
        $export = $request->boolean('export');
        if ($export) {
            Gate::authorize('commissions.export');
        }
        $orders = $export ? $query->get() : $query->paginate(25)->withQueryString();
        $today = now('Asia/Jakarta')->toDateString();
        foreach ($orders as $order) {
            $order->rule = null;
            $order->commission = null;
            if ($order->status === 'Cancelled') {
                $order->rule = 'SO dibatalkan';
                $order->commission = 0;

                continue;
            }
            foreach ($rules as $rule) {
                $basis = $rule->basis_type === 'sales' ? $order->revenue : $order->received_profit;
                if (! $rule->is_active || $basis === null || $today < $rule->effective_from || $today > $rule->effective_until) {
                    continue;
                }
                $amount = BigDecimal::of((string) $basis);
                if ($amount->isLessThan($rule->minimum_basis_amount) || ($rule->maximum_basis_amount !== null && $amount->isGreaterThan($rule->maximum_basis_amount))) {
                    continue;
                }
                $order->rule = $rule->rule_name;
                $order->commission = $rule->calculation_type === 'percentage' ? $amount->multipliedBy($rule->commission_value)->dividedBy(100, 0, RoundingMode::HalfUp) : $rule->commission_value;
                break;
            }
        }

        if ($export) {
            return ReportCsv::download('simulasi-komisi.csv', ['Sales Order', 'Sales', 'Penjualan', 'Profit aktual', 'Aturan', 'Estimasi komisi'],
                $orders->map(fn ($o) => [$o->so_number, $o->sales_name_snapshot, $o->revenue, $o->received_profit, $o->rule, (string) $o->commission]));
        }

        return view('finance.commissions', compact('rules', 'orders'));
    }

    public function form(?int $id = null): View
    {
        $editing = $id === null ? null : DB::table('commission_rules')->where('rule_id', $id)->firstOrFail();

        return view('finance.commission-form', compact('editing'));
    }

    public function save(Request $request, AuditLogService $audit, ?int $id = null): RedirectResponse
    {
        $data = $request->validate([
            'rule_name' => ['required', 'string', 'max:191'], 'basis_type' => ['required', Rule::in(['sales', 'gross_profit'])],
            'minimum_basis_amount' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999999999'],
            'maximum_basis_amount' => ['nullable', 'numeric', 'decimal:0,2', 'gte:minimum_basis_amount', 'max:9999999999999999'],
            'calculation_type' => ['required', Rule::in(['percentage', 'fixed'])],
            'commission_value' => ['required', 'numeric', 'decimal:0,4', 'between:0,'.($request->input('calculation_type') === 'percentage' ? 100 : '99999999999999')],
            'effective_from' => ['required', 'date'], 'effective_until' => ['required', 'date', 'after_or_equal:effective_from'],
            'priority' => ['required', 'integer', 'between:0,9999'],
        ]);
        DB::transaction(function () use ($data, $request, $audit, $id) {
            if ($id !== null) {
                $previous = DB::table('commission_rules')->where('rule_id', $id)->lockForUpdate()->first();
                abort_if(! $previous, 404);
                DB::table('commission_rules')->where('rule_id', $id)->update($data + ['updated_at' => now()]);
                $audit->record($request->user(), 'UPDATE', 'COMMISSION_RULES', $id, 'Aturan komisi diperbarui.', (array) $previous, $data);
            } else {
                $id = DB::table('commission_rules')->insertGetId($data + ['created_by' => $request->user()->getKey(), 'created_at' => now(), 'updated_at' => now()], 'rule_id');
                $audit->record($request->user(), 'CREATE', 'COMMISSION_RULES', $id, 'Aturan komisi ditambahkan.', [], $data);
            }
        });

        return redirect()->route('commissions.index');
    }

    public function toggle(Request $request, int $id, AuditLogService $audit): RedirectResponse
    {
        $active = $request->validate(['active' => ['required', 'boolean']])['active'];
        DB::transaction(function () use ($id, $active, $audit, $request) {
            $rule = DB::table('commission_rules')->where('rule_id', $id)->lockForUpdate()->first();
            abort_if(! $rule, 404);
            DB::table('commission_rules')->where('rule_id', $id)->update(['is_active' => $active, 'updated_at' => now()]);
            $audit->record($request->user(), 'UPDATE', 'COMMISSION_RULES', $id, 'Status aturan diperbarui.', ['active' => $rule->is_active], ['active' => $active]);
        });

        return back();
    }
}
