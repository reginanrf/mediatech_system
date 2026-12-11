<?php

namespace App\Services\Sales;

use App\Models\Sales\Invoice;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateInvoiceService
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function create(array $data, User $actor): Invoice
    {
        return DB::transaction(function () use ($data, $actor) {
            $salesOrder = DB::table('sales_orders')
                ->where('sales_order_id', $data['sales_order_id'])
                ->lockForUpdate()
                ->first();

            if (! $salesOrder) {
                throw ValidationException::withMessages([
                    'sales_order_id' => 'Sales Order yang dipilih tidak ditemukan.',
                ]);
            }

            if ($salesOrder->status === 'Cancelled') {
                throw ValidationException::withMessages([
                    'sales_order_id' => 'Sales Order yang sudah dibatalkan tidak dapat ditagihkan.',
                ]);
            }

            $invoiceType = $data['invoice_type'];
            if (! in_array($invoiceType, ['Barang keluar', 'Termin'], true)) {
                throw ValidationException::withMessages([
                    'invoice_type' => 'Tipe invoice tidak valid.',
                ]);
            }

            $prior = Invoice::query()->where('sales_order_id', $salesOrder->sales_order_id)->withCount('items')->lockForUpdate()->get();
            if ($prior->contains(fn ($invoice) => $invoice->items_count === 0 || ($invoice->invoice_type === 'Termin' && $invoice->installment_percent === null))) {
                throw ValidationException::withMessages(['sales_order_id' => 'Rekonsiliasi rincian invoice historis sebelum menerbitkan tagihan berikutnya.']);
            }
            $hasService = DB::table('sales_order_items')
                ->where('sales_order_id', $salesOrder->sales_order_id)
                ->whereRaw("LOWER(COALESCE(item_kind_snapshot, '')) = 'jasa'")
                ->exists();

            if ($hasService && $invoiceType !== 'Termin') {
                throw ValidationException::withMessages([
                    'invoice_type' => 'Sales Order yang berisi jasa harus ditagihkan dengan Termin. Jasa tidak memiliki jumlah penyerahan, jadi mode Barang keluar tidak dapat menagihkannya.',
                ]);
            }

            if ($hasService && $prior->contains(fn ($invoice) => $invoice->invoice_type !== 'Termin')) {
                throw ValidationException::withMessages([
                    'sales_order_id' => 'SO campuran ini sudah pernah ditagih sebagai Barang keluar, sehingga sisa jasa tidak bisa ditagihkan. Untuk SO yang berisi jasa, gunakan Termin sejak invoice pertama.',
                ]);
            }

            if ($prior->contains(fn ($invoice) => $invoice->invoice_type !== $invoiceType)) {
                throw ValidationException::withMessages(['invoice_type' => 'Mode tagihan untuk satu Sales Order harus konsisten.']);
            }

            if ($invoiceType === 'Termin') {
                $percent = BigDecimal::of((string) $data['installment_percent']);
                $cumulative = $percent->plus((string) $prior->sum('installment_percent'));
                if ($percent->isLessThanOrEqualTo(0) || $cumulative->isGreaterThan(100)) {
                    throw ValidationException::withMessages(['installment_percent' => 'Persentase termin kumulatif maksimal 100%.']);
                }
                $ratio = $cumulative->dividedBy(100, 4);
                $invoiceLines = DB::table('sales_order_items')->where('sales_order_id', $salesOrder->sales_order_id)
                    ->orderBy('so_item_id')->get(['so_item_id', 'product_code_snapshot', 'product_name_snapshot', 'unit_snapshot',
                        'quantity_ordered as quantity', 'unit_price', 'discount_amount', 'subtotal'])->map(fn ($line) => (array) $line)->all();
            } else {
                [$invoiceLines, $lineSubtotal] = $this->deliveryLines($salesOrder, $data);
                $ratio = BigDecimal::of((string) $prior->sum('subtotal'))->plus((string) $lineSubtotal)
                    ->dividedBy((float) $salesOrder->subtotal > 0 ? $salesOrder->subtotal : 1, 12, RoundingMode::HalfUp);
            }
            if (! $invoiceLines || $ratio->isGreaterThan(1) || (float) $salesOrder->subtotal <= 0) {
                throw ValidationException::withMessages(['sales_order_id' => 'Sisa tagihan Sales Order tidak mencukupi.']);
            }
            // Hitung selisih kumulatif agar pembulatan tagihan terakhir tepat sama dengan snapshot SO.
            $portion = fn (string $column) => BigDecimal::of((string) $salesOrder->$column)->multipliedBy($ratio)
                ->toScale(2, RoundingMode::HalfUp)->minus((string) $prior->sum($column));
            $invoiceSubtotal = $portion('subtotal');
            $headerDiscount = $portion('discount_amount');
            $taxAmount = $portion('tax_amount');
            $otherCharges = $portion('other_charges');
            $grandTotal = $invoiceSubtotal->minus($headerDiscount)->plus($taxAmount)->plus($otherCharges);
            if ($grandTotal->isLessThanOrEqualTo(0) || $grandTotal->plus((string) $prior->sum('grand_total'))->isGreaterThan($salesOrder->grand_total)) {
                throw ValidationException::withMessages(['sales_order_id' => 'Nominal harus positif dan tidak boleh melebihi sisa tagihan SO.']);
            }

            $invoiceNumber = $this->nextInvoiceNumber((string) $data['invoice_date']);

            $invoice = Invoice::query()->create([
                'invoice_number' => $invoiceNumber,
                'sales_order_id' => $salesOrder->sales_order_id,
                'created_by' => $actor->user_id,
                'reference_number' => $salesOrder->reference_number ?: '-',
                'sales_name_snapshot' => $salesOrder->sales_name_snapshot,
                'bill_to_snapshot' => $salesOrder->sold_to_name_snapshot,
                'bill_to_address_snapshot' => $salesOrder->sold_to_address_snapshot,
                'ship_to_snapshot' => $salesOrder->ship_to_name_snapshot,
                'ship_to_address_snapshot' => $salesOrder->ship_to_address_snapshot,
                'contact_phone_snapshot' => $salesOrder->contact_phone_snapshot,
                'attention_snapshot' => $salesOrder->attention_snapshot,
                'subtotal' => (string) $invoiceSubtotal,
                'discount_amount' => (string) $headerDiscount,
                'tax_rate' => $salesOrder->tax_rate,
                'tax_amount' => (string) $taxAmount,
                'other_charges' => (string) $otherCharges,
                'grand_total' => (string) $grandTotal,
                'payment_terms_snapshot' => $salesOrder->payment_terms_snapshot,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'],
                'invoice_type' => $invoiceType,
                'installment_percent' => $data['installment_percent'] ?? null,
                'status' => ResolveInvoiceStatus::determine((float) (string) $grandTotal, 0, $data['due_date']),
                'total_amount' => (string) $grandTotal,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($invoiceLines as $line) {
                $invoice->items()->create($line);
            }

            $this->auditLog->record(
                $actor,
                'CREATE_INVOICE',
                'INVOICES',
                $invoice->invoice_id,
                'Invoice diterbitkan dari Sales Order '.$salesOrder->so_number.'.',
                [],
                [
                    'invoice_number' => $invoice->invoice_number,
                    'sales_order_id' => (int) $salesOrder->sales_order_id,
                    'invoice_type' => $invoiceType,
                    'grand_total' => (string) $grandTotal,
                    'item_count' => count($invoiceLines),
                ]
            );

            return $invoice->load(['items', 'createdBy']);
        }, 3);
    }

    private function deliveryLines(object $salesOrder, array $data): array
    {
        $requestedItems = collect($data['items'] ?? []);
        if ($requestedItems->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Pilih minimal satu item Sales Order untuk ditagihkan.',
            ]);
        }

        $itemIds = $requestedItems->pluck('so_item_id')->map(fn ($id) => (int) $id)->all();
        if (count($itemIds) !== count(array_unique($itemIds))) {
            throw ValidationException::withMessages([
                'items' => 'Item Sales Order tidak boleh dipilih lebih dari satu kali.',
            ]);
        }

        // Lock item SO agar dua request bersamaan tidak menagihkan kuantitas yang sama.
        $salesOrderItems = DB::table('sales_order_items')
            ->where('sales_order_id', $salesOrder->sales_order_id)
            ->whereIn('so_item_id', $itemIds)
            ->orderBy('so_item_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('so_item_id');

        if ($salesOrderItems->count() !== count($itemIds)) {
            throw ValidationException::withMessages([
                'items' => 'Satu atau lebih item tidak berasal dari Sales Order yang dipilih.',
            ]);
        }

        $billedQuantities = DB::table('invoice_items')->join('invoices', 'invoices.invoice_id', '=', 'invoice_items.invoice_id')->where('invoices.invoice_type', 'Barang keluar')
            ->select('so_item_id')
            ->selectRaw('SUM(quantity) as billed_quantity')
            ->whereIn('so_item_id', $itemIds)
            ->groupBy('so_item_id')
            ->pluck('billed_quantity', 'so_item_id');

        $invoiceLines = [];
        $invoiceSubtotal = 0.0;

        foreach ($requestedItems as $index => $requestedItem) {
            $soItemId = (int) $requestedItem['so_item_id'];
            $salesOrderItem = $salesOrderItems->get($soItemId);
            $quantity = round((float) $requestedItem['quantity'], 3);
            $orderedQuantity = (float) $salesOrderItem->quantity_ordered;
            $deliveredQuantity = (float) $salesOrderItem->quantity_delivered;
            $alreadyBilled = (float) ($billedQuantities[$soItemId] ?? 0);
            $billableQuantity = min($orderedQuantity, $deliveredQuantity);
            $availableQuantity = max(0, $billableQuantity - $alreadyBilled);

            if ($quantity != floor($quantity) || $quantity <= 0 || $quantity > $availableQuantity + 0.0001) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => sprintf(
                        'Kuantitas yang dapat ditagihkan untuk %s maksimal %s %s.',
                        $salesOrderItem->product_name_snapshot,
                        rtrim(rtrim(number_format($availableQuantity, 3, '.', ''), '0'), '.'),
                        $salesOrderItem->unit_snapshot
                    ),
                ]);
            }

            if ($orderedQuantity <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => 'Kuantitas pesanan pada Sales Order tidak valid.',
                ]);
            }

            $unitPrice = (float) $salesOrderItem->unit_price;
            $grossAmount = round($quantity * $unitPrice, 2);
            $lineDiscount = round(((float) $salesOrderItem->discount_amount) * ($quantity / $orderedQuantity), 2);
            $lineSubtotal = max(0, round($grossAmount - $lineDiscount, 2));

            $invoiceLines[] = [
                'so_item_id' => $soItemId,
                'product_code_snapshot' => $salesOrderItem->product_code_snapshot,
                'product_name_snapshot' => $salesOrderItem->product_name_snapshot,
                'unit_snapshot' => $salesOrderItem->unit_snapshot,
                'quantity' => $quantity,
                'unit_price' => round($unitPrice, 2),
                'discount_amount' => $lineDiscount,
                'subtotal' => $lineSubtotal,
            ];

            $invoiceSubtotal += $lineSubtotal;
        }

        $invoiceSubtotal = round($invoiceSubtotal, 2);
        if ($invoiceSubtotal <= 0) {
            throw ValidationException::withMessages([
                'items' => 'Total item invoice harus lebih dari nol.',
            ]);
        }

        return [$invoiceLines, $invoiceSubtotal];
    }

    private function nextInvoiceNumber(string $invoiceDate): string
    {
        $year = date('Y', strtotime($invoiceDate));
        $prefix = 'INV-'.$year.'-';

        // invoice_number memiliki unique index. Baris prefix tahun dikunci selama
        // transaksi untuk mengurangi risiko nomor yang sama pada request paralel.
        $existingNumbers = DB::table('invoices')
            ->where('invoice_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('invoice_number');

        $lastNumber = 0;
        foreach ($existingNumbers as $existingNumber) {
            if (preg_match('/^INV-'.preg_quote($year, '/').'-(\d+)$/', $existingNumber, $matches)) {
                $lastNumber = max($lastNumber, (int) $matches[1]);
            }
        }

        return $prefix.str_pad((string) ($lastNumber + 1), 3, '0', STR_PAD_LEFT);
    }
}
