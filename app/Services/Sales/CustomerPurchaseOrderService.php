<?php

namespace App\Services\Sales;

use App\Models\Sales\CustomerPurchaseOrder;
use App\Models\Sales\Quotation;
use App\Models\Sales\SalesOrder;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Registrasi Customer PO dan pembuatan SO dari Customer PO (prototype v11:
 * openCustomerPOForm, createSOFromCustomerPO). Pembuatan SO tetap memakai konversi resmi
 * QuotationService::convertToSalesOrder [RELASI MODUL: Quotation].
 */
class CustomerPurchaseOrderService
{
    /** Disk privat: lampiran tidak boleh dapat diakses langsung lewat URL publik. */
    public const DISK = 'local';

    public const DIRECTORY = 'customer-po';

    public function __construct(
        private readonly AuditLogService $audit,
        private readonly QuotationService $quotations,
    ) {}

    public function register(array $data, UploadedFile $file, User $actor): CustomerPurchaseOrder
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($data, $file, $actor, &$storedPath) {
                $quotation = Quotation::query()->whereKey($data['quotation_id'])->lockForUpdate()->first();
                $this->assertEligible($quotation);

                $storedPath = $file->store(self::DIRECTORY.'/'.now()->format('Y'), self::DISK);

                $cpo = CustomerPurchaseOrder::create([
                    'po_number' => trim($data['po_number']),
                    'quotation_id' => $quotation->quotation_id,
                    'received_date' => $data['received_date'],
                    'attachment_path' => $storedPath,
                    'attachment_original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                    'attachment_mime' => (string) $file->getMimeType(),
                    'attachment_size' => (int) $file->getSize(),
                    'notes' => ($data['notes'] ?? null) ?: null,
                    'created_by' => $actor->user_id,
                ]);

                $this->audit->record(
                    $actor,
                    'REGISTER_CUSTOMER_PO',
                    'CUSTOMER_PURCHASE_ORDERS',
                    $cpo->customer_po_id,
                    'Customer PO diterima dan diregistrasi.',
                    [],
                    [
                        'po_number' => $cpo->po_number,
                        'quotation_number' => $quotation->quotation_number,
                        'received_date' => $cpo->received_date->toDateString(),
                    ]
                );

                return $cpo;
            });
        } catch (\Throwable $e) {
            // Jangan meninggalkan file yatim bila transaksi database gagal.
            if ($storedPath !== null) {
                Storage::disk(self::DISK)->delete($storedPath);
            }

            throw $e;
        }
    }

    /**
     * Buat SO dari Customer PO. Hubungan PO-SO diturunkan dari quotation_id sehingga tidak
     * ada kolom yang perlu diperbarui.
     *
     * @param  array{order_date: string, delivery_date: string, shipment_method: string, ship_to_name?: ?string, ship_to_address?: ?string, peripheral_notes?: ?string}  $data
     */
    public function createSalesOrder(CustomerPurchaseOrder $cpo, array $data, User $actor): SalesOrder
    {
        $quotation = $cpo->quotation;
        $this->assertEligible($quotation);

        $order = $this->quotations->convertToSalesOrder($quotation, $data, $actor);

        $this->audit->record(
            $actor,
            'LINK_CUSTOMER_PO_TO_SO',
            'SALES_ORDERS',
            $order->sales_order_id,
            "Customer PO {$cpo->po_number} dihubungkan ke Sales Order.",
            [],
            ['customer_po_id' => $cpo->customer_po_id, 'po_number' => $cpo->po_number]
        );

        return $order;
    }

    /** Quotation harus Approved, aktif (tidak di Sampah), dan belum punya SO. */
    private function assertEligible(?Quotation $quotation): void
    {
        if ($quotation === null || $quotation->deleted_at !== null || $quotation->status !== 'Approved') {
            throw ValidationException::withMessages([
                'quotation_id' => 'Hanya quotation Approved yang aktif yang dapat dipakai.',
            ]);
        }

        if (SalesOrder::query()->where('quotation_id', $quotation->quotation_id)->exists()) {
            throw ValidationException::withMessages([
                'quotation_id' => 'Quotation ini sudah memiliki Sales Order.',
            ]);
        }
    }
}
