<?php

namespace App\Http\Controllers\Finance;

use App\Enums\PettyCashStatus;
use App\Enums\PettyCashType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\PostPettyCashRequest;
use App\Http\Requests\Finance\StorePettyCashRequest;
use App\Http\Requests\Finance\UpdatePettyCashRequest;
use App\Models\Finance\BankAccount;
use App\Models\Finance\CashTransaction;
use App\Models\Finance\PettyCashTransaction;
use App\Services\Audit\AuditLogService;
use App\Services\Finance\PettyCashQueryService;
use App\Support\ReportCsv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PettyCashController extends Controller
{
    public function __construct(private readonly PettyCashQueryService $pettyCash) {}

    public function index(Request $request): View
    {
        $filters = $request->only([
            'search',
            'type',
            'status',
            'month',
            'per_page',
        ]);

        $transactions = $this->pettyCash->paginate($filters);
        $summary = $this->pettyCash->summary($filters);
        $months = $this->pettyCash->monthsWithData();

        return view('finance.petty-cash.index', [
            'transactions' => $transactions,
            'summary' => $summary,
            'months' => $months,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        $bankAccounts = BankAccount::active()->notDeleted()->orderBy('account_code')->get();

        return view('finance.petty-cash.create', [
            'bankAccounts' => $bankAccounts,
        ]);
    }

    public function store(StorePettyCashRequest $request): RedirectResponse
    {
        $data = $this->attributes($request);
        DB::transaction(function () use ($data, $request) {
            $tx = PettyCashTransaction::create($data + [
                'transaction_number' => (string) Str::uuid(), 'recorded_by' => $request->user()->getKey(),
                'status' => PettyCashStatus::DRAFT, 'created_at' => now(), 'updated_at' => now(), 'proof_file_path' => '',
            ]);
            $tx->update(['transaction_number' => 'PC-'.now()->year.'-'.str_pad($tx->getKey(), 5, '0', STR_PAD_LEFT)]);
            app(AuditLogService::class)->record($request->user(), 'CREATE', 'PETTY_CASH', $tx->getKey(), 'Draft petty cash dibuat.');
        });

        return redirect()->route('petty-cash.index')->with('success', 'Transaksi petty cash berhasil dibuat.');
    }

    private function attributes(StorePettyCashRequest|UpdatePettyCashRequest $request): array
    {
        $data = $request->safe()->except('proof');
        if ($request->hasFile('proof')) {
            $path = $request->file('proof')->store('petty-cash-proofs', 'local');
            abort_if(! $path, 500, 'Bukti transaksi gagal disimpan.');
            $data['proof_file_path'] = $path;
        }

        return $data;
    }

    private function draft(string $id, string $operation): PettyCashTransaction
    {
        $tx = PettyCashTransaction::notDeleted()->lockForUpdate()->findOrFail($id);
        $minutes = DB::table('operation_policies')->where('policy_code', $operation)->where('is_active', true)->value('grace_period_minutes') ?? 120;
        if ($tx->status !== PettyCashStatus::DRAFT || ! $tx->created_at || $tx->created_at->addMinutes($minutes)->isPast()) {
            throw ValidationException::withMessages(['status' => 'Perubahan hanya tersedia untuk draft selama masa koreksi.']);
        }

        return $tx;
    }

    public function show(string $id): View
    {
        $tx = PettyCashTransaction::with(['bankAccount', 'recordedBy', 'approvedBy'])
            ->notDeleted()
            ->findOrFail($id);

        return view('finance.petty-cash.show', [
            'tx' => $tx,
        ]);
    }

    public function proof(string $id)
    {
        $tx = PettyCashTransaction::notDeleted()->findOrFail($id);
        $path = (string) $tx->proof_file_path;
        abort_unless($path !== '' && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    public function edit(string $id): View
    {
        $tx = PettyCashTransaction::notDeleted()->findOrFail($id);

        return view('finance.petty-cash.edit', [
            'bankAccounts' => BankAccount::active()->notDeleted()->orderBy('account_code')->get(),
            'tx' => $tx,
        ]);
    }

    public function update(UpdatePettyCashRequest $request, string $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $tx = $this->draft($id, 'PETTY_CASH_EDIT');
            $before = $tx->toArray();
            $tx->update($this->attributes($request) + ['updated_at' => now()]);
            app(AuditLogService::class)->record($request->user(), 'UPDATE', 'PETTY_CASH', $id, 'Draft petty cash diperbarui.', $before, $tx->toArray());
        });

        return redirect()->route('petty-cash.index')
            ->with('success', 'Transaksi petty cash berhasil diperbarui.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:1000']])['reason'];
        DB::transaction(function () use ($request, $id, $reason) {
            $tx = $this->draft($id, 'PETTY_CASH_SOFT_DELETE');
            $tx->update(['deleted_at' => now(), 'deleted_by' => $request->user()->getKey(), 'deletion_reason' => $reason]);
            app(AuditLogService::class)->record($request->user(), 'SOFT_DELETE', 'PETTY_CASH', $id, 'Draft dipindah ke sampah.', reason: $reason);
        });

        return redirect()->route('petty-cash.index')
            ->with('success', 'Transaksi petty cash berhasil dihapus sementara.');
    }

    public function post(PostPettyCashRequest $request, string $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $tx = PettyCashTransaction::notDeleted()->lockForUpdate()->findOrFail($id);
            if ($tx->status === PettyCashStatus::POSTED) {
                return;
            }
            if (! in_array($tx->status, [PettyCashStatus::DRAFT, PettyCashStatus::PENDING_APPROVAL], true)) {
                throw ValidationException::withMessages(['status' => 'Status transaksi tidak dapat diposting.']);
            }
            CashTransaction::create(['transaction_number' => 'CF-'.$tx->transaction_number, 'transaction_date' => $tx->transaction_date,
                'transaction_type' => $tx->transaction_type === PettyCashType::PEMASUKAN ? 'Cash In' : 'Cash Out', 'source_type' => 'PETTY_CASH',
                'category' => $tx->category, 'description' => $tx->description, 'amount' => $tx->amount, 'bank_account_id' => $tx->bank_account_id,
                'petty_cash_id' => $tx->getKey(), 'recorded_by' => $request->user()->getKey(), 'status' => 'Posted']);
            $tx->update(['status' => PettyCashStatus::POSTED, 'posted_at' => now(), 'approved_at' => now(), 'approved_by' => $request->user()->getKey()]);
            app(AuditLogService::class)->record($request->user(), 'POST', 'PETTY_CASH', $id, 'Petty cash diposting ke cash flow.');
        });

        return redirect()->route('petty-cash.index')
            ->with('success', 'Transaksi petty cash berhasil diposting.');
    }

    public function trash(Request $request): View
    {
        $filters = $request->only([
            'search',
            'per_page',
        ]);

        $transactions = $this->pettyCash->trashPaginate($filters);
        $summary = $this->pettyCash->trashSummary();

        return view('finance.petty-cash.trash', [
            'transactions' => $transactions,
            'summary' => $summary,
            'filters' => $filters,
        ]);
    }

    public function restore(Request $request, string $id): RedirectResponse
    {
        DB::transaction(function () use ($id, $request) {
            $tx = PettyCashTransaction::query()->deleted()->lockForUpdate()->findOrFail($id);
            if ($tx->deleted_at === null || $tx->deleted_at->copy()->addDays($this->retention('PETTY_CASH_RESTORE'))->isPast()) {
                throw ValidationException::withMessages(['status' => 'Masa pemulihan sudah berakhir.']);
            }
            $tx->update(['deleted_at' => null, 'deleted_by' => null, 'deletion_reason' => null]);
            app(AuditLogService::class)->record($request->user(), 'RESTORE', 'PETTY_CASH', $id, 'Petty cash dipulihkan.');
        });

        return redirect()->route('petty-cash.index')
            ->with('success', 'Transaksi petty cash berhasil dipulihkan.');
    }

    public function permanentDelete(Request $request, string $id): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:1000']])['reason'];
        DB::transaction(function () use ($id, $request, $reason) {
            $tx = PettyCashTransaction::query()->deleted()->lockForUpdate()->findOrFail($id);
            $status = $tx->status instanceof PettyCashStatus ? $tx->status : PettyCashStatus::tryFrom((string) $tx->status);
            $retentionPassed = $tx->deleted_at !== null
                && $tx->deleted_at->copy()->addDays($this->retention('PETTY_CASH_PERMANENT_DELETE'))->isPast();
            if ($status !== PettyCashStatus::DRAFT || ! $retentionPassed) {
                throw ValidationException::withMessages(['status' => 'Hanya draft yang melewati masa penyimpanan dapat dihapus permanen.']);
            }
            if (CashTransaction::query()->where('petty_cash_id', $tx->getKey())->exists()) {
                throw ValidationException::withMessages(['status' => 'Transaksi masih tercatat di cash flow dan tidak dapat dihapus permanen.']);
            }
            app(AuditLogService::class)->record($request->user(), 'DELETE', 'PETTY_CASH', $id, 'Draft dihapus permanen.', $tx->toArray(), [], $reason);
            $tx->delete();
        });

        return redirect()->route('petty-cash.trash')
            ->with('success', 'Transaksi petty cash berhasil dihapus permanen.');
    }

    private function retention(string $policy): int
    {
        return (int) (DB::table('operation_policies')->where('policy_code', $policy)->where('is_active', true)->value('retention_days') ?? 10);
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->pettyCash->exportRows($request->only(['type', 'status', 'search', 'month']))->cursor()
            ->map(fn ($tx) => [$tx->transaction_number, $tx->transaction_date?->toDateString(), $tx->transaction_type->value, $tx->category, $tx->amount, $tx->status->value]);

        return ReportCsv::download('petty-cash.csv', ['Nomor', 'Tanggal', 'Jenis', 'Kategori', 'Jumlah', 'Status'], $rows);
    }
}
