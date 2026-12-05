<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\DecideQuotationRequest;
use App\Http\Requests\Sales\StoreQuotationRequest;
use App\Http\Requests\Sales\UpdateQuotationRequest;
use App\Models\CRM\Customer;
use App\Models\Inventory\Product;
use App\Models\Sales\Quotation;
use App\Services\Sales\QuotationService;
use Brick\Math\BigDecimal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuotationController extends Controller
{
    public function __construct(private readonly QuotationService $service) {}

    /**
     * Query bersama untuk tabel, CSV, dan laporan PDF.
     * Total yang ditampilkan/diekspor selalu grand_total (termasuk PPN).
     */
    private function filteredQuotations(Request $request)
    {
        $query = Quotation::query()
            ->with(['customer', 'creator', 'salesperson'])
            ->notDeleted();

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('quotation_number', 'like', "%{$search}%")
                    ->orWhere('bill_to_name_snapshot', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return $query->latest('quotation_id');
    }

    public function index(Request $request): View
    {
        // Opsi jumlah baris mengikuti kontrol "Tampilkan" pada prototype.
        $allowedPerPage = [10, 25, 50, 100];
        $requestedPerPage = (int) $request->input('per_page', 10);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true)
            ? $requestedPerPage
            : 10;

        $quotations = $this->filteredQuotations($request)
            ->paginate($perPage)
            ->withQueryString();

        if ($request->ajax()) {
            return view('sales.quotations._results', compact('quotations'));
        }

        $summary = [
            'total' => Quotation::notDeleted()->count(),
            'draft' => Quotation::notDeleted()->where('status', 'Draft')->count(),
            'pending' => Quotation::notDeleted()->where('status', 'Pending Approval')->count(),
            'approved' => Quotation::notDeleted()
                ->where('status', 'Approved')
                ->whereMonth('quotation_date', now()->month)
                ->whereYear('quotation_date', now()->year)
                ->count(),
        ];

        return view('sales.quotations.index', compact('quotations', 'summary', 'perPage'));
    }

    private function safeCsvCell(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[\s]*[=+@\-\t\r]/u', $value) ? "'".$value : $value;
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = $this->filteredQuotations($request);
        $filename = 'quotation-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, [
                'No. Quotation',
                'Customer',
                'Tanggal',
                'Valid sampai',
                'Total',
                'Status',
            ]);

            foreach ($query->cursor() as $quotation) {
                fputcsv($output, [
                    $this->safeCsvCell($quotation->quotation_number),
                    $this->safeCsvCell($quotation->bill_to_name_snapshot),
                    $quotation->quotation_date?->format('d-m-Y'),
                    $quotation->valid_until?->format('d-m-Y'),
                    (string) $quotation->grand_total,
                    $quotation->status,
                ]);
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function exportPdf(Request $request): View
    {
        $quotations = $this->filteredQuotations($request)->get();
        $total = $quotations->reduce(
            fn (BigDecimal $sum, Quotation $quotation) => $sum->plus($quotation->grand_total),
            BigDecimal::zero()
        );

        return view('print.quotations.index', [
            'quotations' => $quotations,
            'reportTotal' => (string) $total,
            'filters' => [
                'search' => $request->input('search'),
                'status' => $request->input('status'),
            ],
            'printedAt' => now(),
        ]);
    }

    public function create(Request $request): View
    {
        $view = $request->ajax() ? 'sales.quotations._modal_form' : 'sales.quotations.create';

        return view($view, [
            'customers' => Customer::active()->orderBy('name')->get(),
            'products' => Product::active()->orderBy('product_name')->get(),
            'quotationTaxRate' => $this->service->quotationTaxRate(),
            'sourceQuotation' => $request->filled('from')
                ? Quotation::with('items')->findOrFail($request->integer('from'))
                : null,
        ]);
    }

    public function store(StoreQuotationRequest $request): RedirectResponse|JsonResponse
    {
        $q = $this->service->create($request->validated(), $request->user());
        if ($request->ajax()) {
            return response()->json(['message' => 'Quotation berhasil disimpan sebagai Draft.', 'id' => $q->quotation_id]);
        }

        return redirect()->route('quotations.show', $q)
            ->with('success', 'Quotation berhasil disimpan sebagai Draft.');
    }

    public function show(Request $request, Quotation $quotation): View
    {
        $relations = ['customer', 'creator', 'salesperson', 'items', 'createdFrom', 'salesOrder'];
        if ($quotation->trashed()) {
            $relations[] = 'deletedBy';
        }
        $quotation->load($relations);

        $history = DB::table('transaction_status_history')
            ->where('entity_name', 'QUOTATIONS')
            ->where('entity_id', (string) $quotation->quotation_id)
            ->orderBy('changed_at')
            ->get();

        return view($request->ajax() ? 'sales.quotations._modal_detail' : 'sales.quotations.show', compact('quotation', 'history'));
    }

    public function edit(Request $request, Quotation $quotation): View
    {
        abort_unless($quotation->status === 'Draft' && ! $quotation->deleted_at, 404);

        return view($request->ajax() ? 'sales.quotations._modal_form' : 'sales.quotations.edit', [
            'quotation' => $quotation->load('items'),
            'customers' => Customer::active()->orderBy('name')->get(),
            'products' => Product::active()->orderBy('product_name')->get(),
            'quotationTaxRate' => $quotation->tax_rate,
        ]);
    }

    public function update(UpdateQuotationRequest $request, Quotation $quotation): RedirectResponse|JsonResponse
    {
        $q = $this->service->updateDraft($quotation, $request->validated(), $request->user());
        if ($request->ajax()) {
            return response()->json(['message' => 'Draft quotation diperbarui.', 'id' => $q->quotation_id]);
        }

        return redirect()->route('quotations.show', $q)
            ->with('success', 'Draft quotation diperbarui.');
    }

    public function submit(Request $request, Quotation $quotation): RedirectResponse
    {
        abort_unless($request->user()->can('quotations.update'), 403);
        $this->service->submit($quotation, $request->user());

        return back()->with('success', 'Quotation diajukan untuk approval.');
    }

    public function decide(DecideQuotationRequest $request, Quotation $quotation): RedirectResponse
    {
        $this->service->decide(
            $quotation,
            $request->validated('decision'),
            $request->validated('reason'),
            $request->user()
        );

        return back()->with('success', 'Keputusan quotation berhasil disimpan.');
    }

    public function convert(Request $request, Quotation $quotation): RedirectResponse
    {
        abort_unless($request->user()->can('sales_orders.create'), 403);

        $data = $request->validate([
            'order_date' => ['required', 'date'],
            'delivery_date' => ['required', 'date', 'after_or_equal:order_date'],
            'shipment_method' => ['required', 'string', 'max:191'],
            'ship_to_name' => ['nullable', 'string', 'max:191'],
            'ship_to_address' => ['nullable', 'string'],
            'peripheral_notes' => ['nullable', 'string'],
        ]);

        $so = $this->service->convertToSalesOrder($quotation, $data, $request->user());
        $message = 'Sales Order '.$so->so_number.' berhasil dibuat.';
        if ($so->items->contains(fn ($item) => $item->product_id === null && $item->item_kind_snapshot === 'Barang')) {
            $message .= ' Barang manual perlu dipetakan ke produk Inventory sebelum Goods Issue.';
        }

        return redirect()->route('quotations.show', $quotation)
            ->with('success', $message);
    }

    public function destroy(Request $request, Quotation $quotation): RedirectResponse
    {
        abort_unless($request->user()->can('quotations.soft_delete'), 403);
        $data = $request->validate([
            'deletion_reason' => ['required', 'string', 'max:2000'],
        ]);

        $this->service->softDelete($quotation, $data['deletion_reason'], $request->user());

        return redirect()->route('quotations.index')
            ->with('success', 'Quotation dipindahkan ke Sampah.');
    }

    public function trash(Request $request): View
    {
        $quotations = Quotation::with(['customer', 'deletedBy'])
            ->onlyTrashed()
            ->latest('deleted_at')
            ->paginate(10)
            ->withQueryString();

        return view('sales.quotations.trash', compact('quotations'));
    }

    public function restore(Request $request, Quotation $quotation): RedirectResponse|Response
    {
        $actor = $request->user();
        abort_unless($actor->can('quotations.restore'), 403);
        $this->service->restore($quotation, $actor);

        if (! $actor->can('quotations.read')) {
            return response('Quotation berhasil dipulihkan.', 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return redirect()->route('quotations.index')
            ->with('quotation_recovery_success', "Quotation {$quotation->quotation_number} berhasil dipulihkan ke daftar aktif.");
    }

    public function print(Quotation $quotation): View
    {
        abort_if($quotation->trashed(), 404);

        $quotation->load(['customer', 'creator', 'salesperson', 'items']);

        $approver = $quotation->status === 'Approved'
            ? DB::table('transaction_status_history as h')->join('users as u', 'u.user_id', '=', 'h.changed_by')
                ->where('h.entity_name', 'QUOTATIONS')->where('h.entity_id', (string) $quotation->getKey())
                ->where('h.new_status', 'Approved')->latest('h.status_history_id')->value('u.name')
            : null;

        return view('print.quotations.show', compact('quotation', 'approver'));
    }
}
