<?php

namespace App\Services\Inventory;

use App\Enums\GoodsReceiptStatus;
use App\Enums\ProductSerialStatus;
use App\Enums\StockMovementType;
use App\Models\Inventory\GoodsReceipt;
use App\Models\Inventory\GoodsReceiptItem;
use App\Models\Inventory\Product;
use App\Models\Inventory\ProductSerial;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Brick\Math\BigDecimal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReceiveGoodsService
{
    public function __construct(private UpdateStockService $stock, private AuditLogService $audit, private InventoryDocumentNumberService $numbers) {}

    public function receive(User $actor, array $data): GoodsReceipt
    {
        foreach (['inventory.read', 'inventory.create', 'inventory.post'] as $permission) {
            Gate::forUser($actor)->authorize($permission);
        }
        Validator::validate($data, ['quantity' => ['required', UpdateStockService::validateWholeUnitQuantity(...)]]);
        $data['reference'] = trim($data['reference'] ?? '');
        $data['serial_numbers'] ??= [];
        $quantity = BigDecimal::of((string) $data['quantity'])->toScale(3);
        $expected = $data['serial_numbers'];
        sort($expected);
        $fingerprint = hash('sha256', json_encode([(int) $data['product_id'], (int) $data['warehouse_id'], $data['reference'], (string) $quantity, $expected, $data['notes'] ?? ''], JSON_THROW_ON_ERROR));
        if (isset($data['supplier_po_item_id'])) {
            $fingerprint = hash('sha256', $fingerprint.':'.$data['supplier_po_item_id']);
        }
        $key = empty($data['request_key']) ? null : hash('sha256', $actor->getKey().':'.$data['request_key']);
        $requestId = $this->stock->requestId();
        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                return DB::transaction(function () use ($actor, $data, $quantity, $expected, $fingerprint, $key, $requestId) {
                    [$products] = $this->stock->lockMasters([$data['product_id']], [$data['warehouse_id']]);
                    $product = $products->get($data['product_id']);
                    $existing = $key ? GoodsReceipt::query()->where('posting_key', $key)->first() : null;
                    $byKey = $existing !== null;
                    $existing ??= $data['reference'] !== '' ? GoodsReceipt::query()->where('receipt_number', $data['reference'])->first() : null;
                    if ($existing) {
                        $items = $existing->items()->with('stockMovements.serial')->get();
                        $numbers = $items->flatMap(fn ($i) => $i->stockMovements->pluck('serial.serial_number'))->filter(fn ($number) => $number !== null)->sort()->values()->all();
                        $sameInput = $existing->posting_fingerprint
                            ? hash_equals($existing->posting_fingerprint, $fingerprint)
                            : $numbers === $expected;
                        if ((! $key || $byKey || ! $existing->posting_key) && $sameInput
                            && (int) $existing->received_by === (int) $actor->getKey()
                            && (int) $existing->warehouse_id === (int) $data['warehouse_id']
                            && ($existing->status === GoodsReceiptStatus::Posted || (! empty($data['await_serials']) && $existing->status === GoodsReceiptStatus::Draft)) && ! $existing->deleted_at
                            && $items->count() === 1 && (int) $items[0]->product_id === (int) $product->getKey()
                            && BigDecimal::of($items[0]->quantity_received)->isEqualTo($quantity)
                            && ($existing->notes ?? '') === ($data['notes'] ?? '')) {
                            return $existing;
                        }
                        throw ValidationException::withMessages([$byKey ? 'request_key' : 'reference' => 'Nomor dokumen atau konfirmasi sudah digunakan untuk data yang berbeda.']);
                    }
                    $line = null;
                    if (isset($data['supplier_po_item_id'])) {
                        $id = $data['supplier_po_item_id'];
                        $parentId = DB::table('supplier_purchase_order_items')->where('id', $id)->value('supplier_po_id');
                        $po = DB::table('supplier_purchase_orders')->where('id', $parentId)->lockForUpdate()->first();
                        $line = DB::table('supplier_purchase_order_items')->where('id', $id)->lockForUpdate()->first();
                        if (! $line || $line->kind !== 'Barang' || ! in_array($po?->status, ['Sent', 'Partially Received'], true)
                            || $quantity->isGreaterThan($line->quantity - $line->received)) {
                            throw ValidationException::withMessages(['supplier_po_item_id' => 'Periksa status PO dan sisa jumlah yang dapat diterima.']);
                        }
                        if ($line->so_item_id) {
                            $orderLine = DB::table('sales_order_items')->where('so_item_id', $line->so_item_id)->lockForUpdate()->first();
                            if ($orderLine->item_kind_snapshot === 'Jasa' || ($orderLine->product_id && $orderLine->product_id != $product->getKey())) {
                                throw ValidationException::withMessages(['product_id' => 'Produk tidak cocok dengan baris SO.']);
                            }
                            if (! $orderLine->product_id) {
                                DB::table('sales_order_items')->where('so_item_id', $line->so_item_id)->update(['product_id' => $product->getKey()]);
                            }
                        }
                        DB::table('supplier_purchase_order_items')->where('id', $id)->increment('received', $quantity->toInt());
                        $remaining = DB::table('supplier_purchase_order_items')->where('supplier_po_id', $parentId)->whereColumn('received', '<', 'quantity')->exists();
                        DB::table('supplier_purchase_orders')->where('id', $parentId)->update(['status' => $remaining ? 'Partially Received' : 'Completed', 'updated_at' => now()]);
                    }
                    $serials = $data['serial_numbers'];
                    $pending = $line && $product->track_serial && empty($serials) && ! empty($data['await_serials']);
                    if ($line && $product->track_serial && ! $pending && ! $quantity->isEqualTo(count($serials))) {
                        throw ValidationException::withMessages(['serial_numbers' => 'Daftarkan satu nomor serial untuk setiap unit PO.']);
                    }
                    if ($product->track_serial) {
                        if ($serials !== [] && ! $quantity->isEqualTo(count($serials))) {
                            throw ValidationException::withMessages(['serial_numbers' => 'Kosongkan serial untuk otomatis, atau isi satu serial unik per unit.']);
                        }
                        if (ProductSerial::query()->whereIn('serial_number', $serials)->exists()) {
                            throw ValidationException::withMessages(['serial_numbers' => 'Nomor serial sudah terdaftar.']);
                        }
                    } elseif ($serials !== []) {
                        throw ValidationException::withMessages(['serial_numbers' => 'Produk ini tidak menggunakan nomor serial.']);
                    }
                    $before = (string) $this->stock->postingBalance($product->getKey(), $data['warehouse_id'], 'quantity');
                    $receipt = GoodsReceipt::query()->create([
                        'receipt_number' => $data['reference'] !== '' ? $data['reference'] : 'TMP-'.Str::uuid(), 'supplier_id' => null,
                        'posting_key' => $key, 'posting_fingerprint' => $fingerprint,
                        'warehouse_id' => $data['warehouse_id'], 'received_by' => $actor->getKey(),
                        'receipt_date' => now('Asia/Jakarta')->toDateString(), 'status' => GoodsReceiptStatus::Draft, 'notes' => $data['notes'] ?? null,
                    ]);
                    if ($data['reference'] === '') {
                        $this->numbers->assign($receipt);
                    }
                    $item = $receipt->items()->create([
                        'product_id' => $product->getKey(), 'quantity_received' => (string) $quantity,
                        'supplier_po_item_id' => $line?->id, 'unit_cost' => $line?->unit_cost ?? $product->purchase_price, 'unit' => $product->unit,
                    ]);
                    if ($pending) {
                        $this->audit->record($actor, 'RECEIVE', 'GOODS_RECEIPTS', $receipt->getKey(), 'Penerimaan menunggu registrasi nomor serial.');
                    } else {
                        $this->postStock($actor, $receipt, $item, $product, $quantity, $serials, $before, $requestId);
                    }

                    return $receipt;
                }, 3);
            } catch (UniqueConstraintViolationException) {
                if ($attempt === 2) {
                    throw ValidationException::withMessages(['reference' => 'Nomor dokumen atau nomor serial sudah digunakan.']);
                }
            }
        }

        throw new \LogicException('Receipt posting attempts exhausted.');
    }

    public function registerSerials(User $actor, int $receiptId, array $serials): void
    {
        Gate::forUser($actor)->authorize('inventory.post');
        try {
            DB::transaction(function () use ($actor, $receiptId, $serials) {
                $receipt = GoodsReceipt::whereNull('deleted_at')->lockForUpdate()->findOrFail($receiptId);
                $item = $receipt->items()->whereNotNull('supplier_po_item_id')->firstOrFail();
                [$products] = $this->stock->lockMasters([$item->product_id], [$receipt->warehouse_id]);
                $product = $products->get($item->product_id);
                $qty = BigDecimal::of($item->quantity_received);
                if ($receipt->status !== GoodsReceiptStatus::Draft || ! $product->track_serial || ! $qty->isEqualTo(count($serials))) {
                    throw ValidationException::withMessages(['serial_text' => 'Pastikan dokumen masih draft dan setiap unit memiliki satu nomor serial.']);
                }
                $balance = $this->stock->postingBalance($item->product_id, $receipt->warehouse_id, 'serial_text');
                $this->postStock($actor, $receipt, $item, $product, $qty, $serials, (string) $balance, $this->stock->requestId());
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['serial_text' => 'Nomor serial telah terdaftar.']);
        }
    }

    private function postStock(User $actor, GoodsReceipt $receipt, GoodsReceiptItem $item, Product $product, BigDecimal $quantity, array $serials, string $before, string $requestId): void
    {
        $generated = $product->track_serial && $serials === [];
        if ($product->track_serial) {
            $units = $quantity->toInt();
            for ($index = 0; $index < $units; $index++) {
                $number = $generated ? 'SN-'.$receipt->receipt_number.'-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT) : $serials[$index];
                while ($generated && ProductSerial::query()->where('serial_number', $number)->exists()) {
                    $number = 'SN-'.$receipt->receipt_number.'-'.($index + 1).'-'.Str::random(12);
                }
                $serial = ProductSerial::query()->create([
                    'product_id' => $product->getKey(), 'warehouse_id' => $receipt->warehouse_id,
                    'serial_number' => $number, 'status' => ProductSerialStatus::InStock,
                ]);
                $this->stock->record($actor, $product->getKey(), $receipt->warehouse_id, '1.000', StockMovementType::GoodsIn, $receipt->receipt_number, $item->getKey(), serialId: $serial->getKey());
            }
        } else {
            $this->stock->record($actor, $product->getKey(), $receipt->warehouse_id, (string) $quantity, StockMovementType::GoodsIn, $receipt->receipt_number, $item->getKey());
        }
        $receipt->update(['status' => GoodsReceiptStatus::Posted, 'posted_at' => now()]);
        $this->stock->history($actor, 'GOODS_RECEIPTS', $receipt->getKey(), GoodsReceiptStatus::Draft->value, GoodsReceiptStatus::Posted->value, $requestId);
        $this->audit->record($actor, 'GOODS_IN', 'GOODS_RECEIPTS', $receipt->getKey(), 'Penerimaan barang '.$receipt->receipt_number.' diposting.',
            ['stock' => $before],
            ['receipt_number' => $receipt->receipt_number, 'item' => $item->toArray(), 'serial_numbers' => $serials, 'serials_generated' => $generated, 'stock' => (string) BigDecimal::of($before)->plus($quantity), 'supplier_id' => null, 'warehouse_id' => $receipt->warehouse_id]);

    }
}
