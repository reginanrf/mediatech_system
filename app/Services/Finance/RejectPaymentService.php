<?php

namespace App\Services\Finance;

use App\Enums\PaymentStatus;
use App\Models\Finance\Payment;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RejectPaymentService
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function handle(Payment $payment, User $actor, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $actor, $reason) {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== PaymentStatus::PENDING_VALIDATION) {
                throw ValidationException::withMessages([
                    'payment' => 'Hanya pembayaran yang masih menunggu validasi yang dapat ditolak.',
                ]);
            }

            $oldStatus = $locked->status->value;
            $locked->forceFill([
                'status' => PaymentStatus::REJECTED,
                'rejected_by' => $actor->user_id,
                'rejected_at' => now(),
                'rejection_reason' => trim($reason),
            ])->save();

            DB::table('transaction_status_history')->insert([
                'entity_name' => 'PAYMENTS',
                'entity_id' => (string) $locked->payment_id,
                'old_status' => $oldStatus,
                'new_status' => PaymentStatus::REJECTED->value,
                'changed_by' => $actor->user_id,
                'changed_at' => now(),
                'reason' => trim($reason),
                'request_id' => (string) (request()->attributes->get('request_id') ?? Str::uuid()),
            ]);

            $this->auditLog->record(
                $actor,
                'REJECT_PAYMENT',
                'PAYMENTS',
                $locked->payment_id,
                'Pembayaran ditolak.',
                ['status' => $oldStatus],
                ['status' => PaymentStatus::REJECTED->value],
                trim($reason)
            );

            return $locked->fresh(['rejectedBy', 'allocations.invoice']);
        });
    }
}
