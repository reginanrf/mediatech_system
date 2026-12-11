<?php

namespace App\Services\Sales;

use App\Enums\SalesOrderStatus;
use App\Models\Sales\SalesOrder;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pembatalan Sales Order (Pedoman §7; prototype v11 requestCancelSO / canCancelSO).
 *
 *  - Di dalam grace period (operation_policies SALES_ORDER_CANCEL, default 30 menit sejak created_at)
 *    -> izin sales_orders.cancel.
 *  - Di luar grace period -> izin sales_orders.cancel_override + alasan.
 *  - Keduanya ditolak bila SO sudah Completed/Cancelled atau sudah punya proses lanjutan
 *    (Goods Issue Posted, Invoice, atau Payment Validated/Paid). Override tidak melewati larangan ini.
 *  - SO tidak dihapus; hanya berstatus Cancelled.
 */
class CancelSalesOrderService
{
    public const POLICY_CODE = 'SALES_ORDER_CANCEL';

    /**
     * Status modul lain yang menandai proses lanjutan. Nilai diambil dari seeder/prototype.
     * [RELASI MODUL: Warehouse / Payment] nilai resmi ada di modul masing-masing -> PERLU KONFIRMASI.
     */
    private const GOODS_ISSUE_POSTED = 'Posted';

    private const PAYMENT_BLOCKING = ['Validated', 'Paid'];

    public function __construct(private readonly AuditLogService $audit) {}

    /** Alasan SO tidak boleh dibatalkan sama sekali (tanpa melihat izin), atau null bila boleh. */
    public function blockedReason(SalesOrder $order): ?string
    {
        if ($order->isCancelled()) {
            return 'Sales Order sudah dibatalkan.';
        }
        if ($order->status === SalesOrderStatus::Completed->value) {
            return 'Sales Order berstatus Completed dan tidak dapat dibatalkan.';
        }
        if ($this->hasDownstreamProcess($order)) {
            return 'SO memiliki proses lanjutan (Goods Out, Invoice, atau pembayaran tervalidasi). Gunakan alur koreksi/pembalikan yang sesuai.';
        }

        return null;
    }

    public function graceMinutes(): int
    {
        $minutes = DB::table('operation_policies')
            ->where('policy_code', self::POLICY_CODE)
            ->where('is_active', true)
            ->value('grace_period_minutes');

        if ($minutes === null) {
            // Batas waktu tidak boleh ditulis keras di kode (Pedoman §7); wajib dari operation_policies.
            throw new \RuntimeException('Operation policy '.self::POLICY_CODE.' belum dikonfigurasi/aktif.');
        }

        return (int) $minutes;
    }

    public function isWithinGracePeriod(SalesOrder $order, ?int $minutes = null): bool
    {
        $minutes ??= $this->graceMinutes();

        return $order->created_at !== null
            && now()->lessThanOrEqualTo($order->created_at->copy()->addMinutes($minutes));
    }

    /** Penjelasan saat tombol Batalkan tidak dapat dijalankan, atau null bila aksi tersedia. */
    public function unavailableReason(SalesOrder $order, User $actor): ?string
    {
        if ($this->canShowCancel($order, $actor)) {
            return null;
        }

        if ($blocked = $this->blockedReason($order)) {
            return $blocked;
        }

        if (! $actor->can('sales_orders.cancel') && ! $actor->can('sales_orders.cancel_override')) {
            return 'Pembatalan Sales Order dilakukan oleh Sales dalam 30 menit setelah dibuat, atau oleh Super Admin setelah batas itu.';
        }

        if (! $this->isWithinGracePeriod($order)) {
            return 'Batas 30 menit sudah lewat. Pembatalan setelah itu hanya dapat dilakukan oleh Super Admin.';
        }

        return 'Sales Order ini tidak dapat dibatalkan.';
    }

    /** Dipakai view untuk menentukan tombol "Batalkan" (UI saja; backend tetap memeriksa ulang). */
    public function canShowCancel(SalesOrder $order, User $actor): bool
    {
        if ($this->blockedReason($order) !== null) {
            return false;
        }

        return $this->isWithinGracePeriod($order)
            ? $actor->can('sales_orders.cancel') || $actor->can('sales_orders.cancel_override')
            : $actor->can('sales_orders.cancel_override');
    }

    /**
     * @throws ValidationException bila aturan bisnis tidak terpenuhi
     * @throws AuthorizationException bila tidak punya izin
     */
    public function handle(SalesOrder $salesOrder, User $actor, string $reason): SalesOrder
    {
        return DB::transaction(function () use ($salesOrder, $actor, $reason) {
            $order = SalesOrder::query()->whereKey($salesOrder->getKey())->lockForUpdate()->firstOrFail();

            if ($blocked = $this->blockedReason($order)) {
                throw ValidationException::withMessages(['sales_order' => $blocked]);
            }

            $withinGrace = $this->isWithinGracePeriod($order);
            Gate::forUser($actor)->authorize($withinGrace ? 'cancel' : 'cancelOverride', $order);

            $old = ['status' => $order->status];
            $now = now();

            $order->forceFill([
                'status' => SalesOrderStatus::Cancelled->value,
                'cancelled_at' => $now,
                'cancelled_by' => $actor->user_id,
                'cancellation_reason' => $reason,
            ])->save();

            $request = app()->bound('request') ? request() : null;
            DB::table('transaction_status_history')->insert([
                'entity_name' => 'SALES_ORDERS',
                'entity_id' => (string) $order->sales_order_id,
                'old_status' => $old['status'],
                'new_status' => SalesOrderStatus::Cancelled->value,
                'changed_by' => $actor->user_id,
                'changed_at' => $now,
                'reason' => $reason,
                'request_id' => (string) ($request?->attributes->get('request_id') ?? Str::uuid()),
            ]);

            // Nama aksi audit untuk pembatalan tidak tercantum di referensi.
            // [TIDAK TERCANTUM DI REFERENSI — PERLU KONFIRMASI] -> sementara mengikuti pola
            // CREATE_SALES_ORDER (prototype) dan CONVERT_QUOTATION_TO_SO (QuotationService).
            $this->audit->record(
                $actor,
                $withinGrace ? 'CANCEL_SALES_ORDER' : 'CANCEL_OVERRIDE_SALES_ORDER',
                'SALES_ORDERS',
                $order->sales_order_id,
                $withinGrace
                    ? 'Sales Order dibatalkan dalam grace period.'
                    : 'Sales Order dibatalkan di luar grace period (cancel_override).',
                $old,
                ['status' => SalesOrderStatus::Cancelled->value],
                $reason
            );

            return $order->refresh();
        });
    }

    /**
     * Proses lanjutan dibaca langsung dari tabel sesuai skema (tanpa bergantung pada model modul lain).
     * [RELASI MODUL: Warehouse / Invoice / Payment]
     */
    private function hasDownstreamProcess(SalesOrder $order): bool
    {
        $id = $order->sales_order_id;

        if (DB::table('goods_issues')->where('sales_order_id', $id)
            ->where('status', self::GOODS_ISSUE_POSTED)->whereNull('deleted_at')->exists()) {
            return true;
        }

        if (DB::table('invoices')->where('sales_order_id', $id)->exists()) {
            return true;
        }

        return DB::table('payment_allocations as pa')
            ->join('invoices as i', 'i.invoice_id', '=', 'pa.invoice_id')
            ->join('payments as p', 'p.payment_id', '=', 'pa.payment_id')
            ->where('i.sales_order_id', $id)
            ->whereIn('p.status', self::PAYMENT_BLOCKING)
            ->exists();
    }
}
