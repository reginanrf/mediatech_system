<?php

namespace App\Services\Sales;

use App\Models\CRM\Customer;
use App\Models\Inventory\Product;
use App\Models\Sales\Quotation;
use App\Models\Sales\QuotationItem;
use App\Models\Sales\SalesOrder;
use App\Models\Sales\SalesOrderItem;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuotationService
{
    public function __construct(private readonly AuditLogService $audit) {}

    /**
     * Menjalankan proses dengan MySQL/MariaDB Named Lock.
     * Lock dan transaksi menggunakan koneksi database yang sama.
     */
    private function withDocumentLock(string $lockName, \Closure $callback): mixed
    {
        $connection = DB::connection();

        // A private in-memory SQLite database cannot have a competing connection.
        if ($connection->getDriverName() === 'sqlite' && $connection->getDatabaseName() === ':memory:') {
            return $callback();
        }

        // Persistent databases use a session-scoped advisory lock.
        if ($connection->getDriverName() !== 'mysql') {
            throw new \RuntimeException(
                'QuotationService membutuhkan koneksi MySQL/MariaDB. SQLite dan driver lain tidak didukung.'
            );
        }

        // MySQL membatasi panjang nama advisory lock hingga 64 karakter.
        if ($lockName === '' || strlen($lockName) > 64) {
            throw new \InvalidArgumentException('Nama document lock tidak valid.');
        }

        // Argumen ketiga false memastikan query menggunakan write PDO/session.
        $lock = $connection->selectOne(
            'SELECT GET_LOCK(?, 10) AS acquired',
            [$lockName],
            false
        );

        if ((int) ($lock->acquired ?? 0) !== 1) {
            throw ValidationException::withMessages([
                'document_number' => 'Sistem sedang memproses nomor dokumen lain. Silakan coba kembali.',
            ]);
        }

        try {
            return $callback();
        } finally {
            // Kegagalan release dicatat tanpa menutupi exception dari proses utama.
            try {
                $connection->selectOne(
                    'SELECT RELEASE_LOCK(?) AS released',
                    [$lockName],
                    false
                );
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
    }

    public function create(array $data, User $actor): Quotation
    {
        return $this->withDocumentLock(
            'meditech_qt_'.now()->format('Y'),
            function () use ($data, $actor) {
                return DB::transaction(function () use ($data, $actor) {

                    /*
                    |--------------------------------------------------------------------------
                    | INTEGRATION POINT: QUOTATION REVISION
                    |--------------------------------------------------------------------------
                    | Quotation baru dapat merujuk pada quotation sebelumnya
                    | hanya jika quotation sumber berstatus Rejected dan masih aktif.
                    | Record quotation sebelumnya tidak diubah.
                    */
                    if (! empty($data['created_from_quotation_id'])) {
                        $sourceQuotation = Quotation::whereKey(
                            $data['created_from_quotation_id']
                        )
                            ->whereNull('deleted_at')
                            ->lockForUpdate()
                            ->first();

                        if (
                            ! $sourceQuotation ||
                            $sourceQuotation->status !== 'Rejected'
                        ) {
                            throw ValidationException::withMessages([
                                'created_from_quotation_id' => 'Quotation sumber harus berstatus Rejected dan masih aktif.',
                            ]);
                        }
                    }

                    // Mengambil master customer dari modul CRM.
                    $customer = Customer::active()
                        ->whereKey($data['customer_id'])
                        ->firstOrFail();

                    $items = $this->prepareItems($data['items']);
                    $totals = $this->totals($items, $this->quotationTaxRate());

                    $quotation = Quotation::create(array_merge(
                        $this->headerSnapshot($customer, $data),
                        $totals,
                        [
                            'quotation_number' => $this->nextNumber(),
                            'customer_id' => $customer->customer_id,
                            'created_by' => $actor->user_id,
                            'salesperson_user_id' => $actor->user_id,
                            'created_from_quotation_id' => $data['created_from_quotation_id'] ?? null,
                            'quotation_date' => $data['quotation_date'],
                            'valid_until' => $data['valid_until'],
                            'notes' => $data['notes'] ?? null,
                            'status' => 'Draft',
                        ]
                    ));

                    $quotation->items()->createMany($items);

                    // INTEGRATION POINT: TRANSACTION STATUS HISTORY
                    $this->statusHistory(
                        $quotation,
                        '',
                        'Draft',
                        $actor,
                        'Quotation dibuat sebagai Draft.'
                    );

                    // INTEGRATION POINT: AUDIT LOG MODULE
                    $this->audit->record(
                        $actor,
                        'CREATE_QUOTATION',
                        'QUOTATIONS',
                        $quotation->quotation_id,
                        'Quotation draft dibuat.',
                        [],
                        $quotation->toArray()
                    );

                    return $quotation->load('items', 'customer');
                });
            }
        );
    }

    public function updateDraft(Quotation $quotation, array $data, User $actor): Quotation
    {
        return DB::transaction(function () use ($quotation, $data, $actor) {
            $q = Quotation::whereKey($quotation->quotation_id)->lockForUpdate()->firstOrFail();
            if ($q->status !== 'Draft' || $q->deleted_at) {
                throw ValidationException::withMessages(['quotation' => 'Hanya Draft aktif yang dapat diedit.']);
            }
            $old = $q->toArray();
            $customer = Customer::active()->whereKey($data['customer_id'])->firstOrFail();
            $previousCatalogItems = $q->items()->whereNotNull('product_id')->get()->keyBy('product_id');
            $items = $this->prepareItems($data['items'], $previousCatalogItems->all());
            $totals = $this->totals($items, (string) $q->tax_rate);
            $q->fill(array_merge($this->headerSnapshot($customer, $data), $totals, [
                'customer_id' => $customer->customer_id, 'quotation_date' => $data['quotation_date'], 'valid_until' => $data['valid_until'], 'notes' => $data['notes'] ?? null,
            ]))->save();
            $q->items()->delete();
            $q->items()->createMany($items);
            $this->audit->record($actor, 'UPDATE_QUOTATION', 'QUOTATIONS', $q->quotation_id, 'Draft quotation diperbarui.', $old, $q->fresh()->toArray());

            return $q->fresh('items', 'customer');
        });
    }

    public function submit(Quotation $quotation, User $actor): void
    {
        DB::transaction(function () use ($quotation, $actor) {
            $q = Quotation::whereKey($quotation->quotation_id)->lockForUpdate()->firstOrFail();
            if ($q->status !== 'Draft' || $q->deleted_at) {
                throw ValidationException::withMessages(['quotation' => 'Hanya Draft aktif yang dapat diajukan.']);
            }
            $this->changeStatus($q, 'Pending Approval', $actor, 'Quotation diajukan untuk persetujuan.');
        });
    }

    public function decide(Quotation $quotation, string $decision, ?string $reason, User $actor): void
    {
        DB::transaction(function () use ($quotation, $decision, $reason, $actor) {
            $q = Quotation::whereKey($quotation->quotation_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($q->deleted_at || $q->status !== 'Pending Approval') {
                throw ValidationException::withMessages([
                    'quotation' => 'Hanya quotation Pending Approval yang masih aktif dapat diproses.',
                ]);
            }

            if ((int) $q->created_by === (int) $actor->user_id && ! $actor->isSuperAdmin()) {
                throw ValidationException::withMessages([
                    'quotation' => 'Pembuat quotation tidak dapat menyetujui atau menolak quotation sendiri. Minta Manager atau Super Admin lain.',
                ]);
            }

            if (! in_array($decision, ['Approved', 'Rejected'], true)) {
                throw ValidationException::withMessages([
                    'decision' => 'Keputusan tidak valid.',
                ]);
            }

            if ($decision === 'Rejected' && blank($reason)) {
                throw ValidationException::withMessages([
                    'reason' => 'Alasan penolakan wajib diisi.',
                ]);
            }

            $oldStatus = $q->status;
            $q->status = $decision;
            $q->save();

            $this->statusHistory($q, $oldStatus, $decision, $actor, $reason);
            $this->audit->record(
                $actor,
                $decision === 'Approved' ? 'APPROVE_QUOTATION' : 'REJECT_QUOTATION',
                'QUOTATIONS',
                $q->quotation_id,
                'Quotation '.$decision.'.',
                ['status' => $oldStatus],
                ['status' => $decision],
                $reason
            );
        });
    }

    public function convertToSalesOrder(
        Quotation $quotation,
        array $data,
        User $actor
    ): SalesOrder {
        return $this->withDocumentLock(
            'meditech_so_'.now()->format('Y'),
            function () use ($quotation, $data, $actor) {

                return DB::transaction(function () use (
                    $quotation,
                    $data,
                    $actor
                ) {

                    // Lock quotation untuk mencegah konversi bersamaan.
                    $q = Quotation::with('items')
                        ->whereKey($quotation->quotation_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (
                        $q->status !== 'Approved' ||
                        $q->deleted_at
                    ) {
                        throw ValidationException::withMessages([
                            'quotation' => 'Hanya quotation Approved aktif yang dapat dikonversi.',
                        ]);
                    }

                    // Pastikan quotation belum pernah dikonversi.
                    if (
                        SalesOrder::where('quotation_id', $q->quotation_id)
                            ->exists()
                    ) {
                        throw ValidationException::withMessages([
                            'quotation' => 'Quotation ini sudah memiliki Sales Order.',
                        ]);
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | INTEGRATION POINT: SALES ORDER MODULE
                    |--------------------------------------------------------------------------
                    | Sales Order dibuat berdasarkan quotation yang telah Approved.
                    | Data customer, salesperson, dan nilai transaksi menggunakan
                    | snapshot dari Quotation.
                    | Pengelolaan Sales Order selanjutnya menjadi tanggung jawab
                    | modul Sales Order.
                    */

                    $so = SalesOrder::create([
                        'so_number' => $this->nextSoNumber(),
                        'customer_id' => $q->customer_id,
                        'quotation_id' => $q->quotation_id,
                        'created_by' => $actor->user_id,
                        'salesperson_user_id' => $q->salesperson_user_id,

                        'reference_number' => $q->quotation_number,
                        'sales_name_snapshot' => $q->salesperson?->name ?? $actor->name,

                        'sold_to_name_snapshot' => $q->bill_to_name_snapshot,

                        'sold_to_address_snapshot' => $q->bill_to_address_snapshot ?? '',

                        'ship_to_name_snapshot' => $data['ship_to_name'] ?? $q->bill_to_name_snapshot,

                        'ship_to_address_snapshot' => $data['ship_to_address']
                            ?? $q->bill_to_address_snapshot,

                        'contact_phone_snapshot' => $q->contact_phone_snapshot,

                        'attention_snapshot' => $q->attention_snapshot,

                        'payment_terms_snapshot' => $q->payment_terms_snapshot,

                        'order_date' => $data['order_date'],
                        'delivery_date' => $data['delivery_date'],
                        'shipment_method' => $data['shipment_method'],

                        'peripheral_notes' => $data['peripheral_notes'] ?? ($q->notes ?? ''),

                        'subtotal' => $q->subtotal,
                        'discount_amount' => $q->discount_amount,
                        'tax_rate' => $q->tax_rate,
                        'tax_amount' => $q->tax_amount,
                        'other_charges' => $q->other_charges,
                        'total_amount' => $q->grand_total,
                        'grand_total' => $q->grand_total,
                        'status' => 'Open',
                    ]);

                    // INTEGRATION POINT: INVENTORY MODULE
                    // Item SO menggunakan snapshot item dari Quotation.
                    foreach ($q->items as $item) {
                        // Preserve raw legacy quantity (if present) without the quotation's integer display cast.
                        $quantity = $this->normalizeDecimal(
                            $item->getRawOriginal('quantity'), 18, 3, 'quotation',
                            'Kuantitas snapshot quotation tidak muat pada Sales Order.'
                        );
                        $discount = BigDecimal::of($quantity)->multipliedBy($item->unit_price)
                            ->toScale(2, RoundingMode::HalfUp)->minus($item->subtotal);
                        $discountAmount = $discount->isNegative() ? '0.00' : $this->money($discount, 'quotation');

                        SalesOrderItem::create([
                            'sales_order_id' => $so->sales_order_id,
                            'product_id' => $item->product_id,
                            'item_kind_snapshot' => $item->item_kind_snapshot,
                            'product_code_snapshot' => $item->product_code_snapshot,
                            'product_name_snapshot' => $item->product_name_snapshot,
                            'unit_snapshot' => $item->unit_snapshot,
                            'quantity_ordered' => $quantity,
                            'quantity_delivered' => 0,
                            'unit_price' => $item->unit_price,
                            'unit_cost_snapshot' => $item->unit_cost_snapshot,
                            'discount_amount' => $discountAmount,
                            'subtotal' => $item->subtotal,
                        ]);
                    }

                    // INTEGRATION POINT: AUDIT LOG MODULE
                    $this->audit->record(
                        $actor,
                        'CONVERT_QUOTATION_TO_SO',
                        'QUOTATIONS',
                        $q->quotation_id,
                        'Quotation dikonversi menjadi '.$so->so_number,
                        [],
                        [
                            'sales_order_id' => $so->sales_order_id,
                        ]
                    );

                    return $so->load('items');
                });
            }
        );
    }

    public function softDelete(Quotation $quotation, string $reason, User $actor): void
    {
        Gate::forUser($actor)->authorize('quotations.soft_delete');

        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 2000) {
            throw ValidationException::withMessages([
                'deletion_reason' => 'Alasan penghapusan wajib diisi dan maksimal 2000 karakter.',
            ]);
        }

        DB::transaction(function () use ($quotation, $reason, $actor) {
            $q = Quotation::withTrashed()->whereKey($quotation->quotation_id)->lockForUpdate()->firstOrFail();

            if ($q->status !== 'Draft' || $q->trashed()) {
                throw ValidationException::withMessages([
                    'quotation' => 'Hanya Draft aktif yang dapat dipindahkan ke Sampah.',
                ]);
            }

            // Invoices reference a Sales Order, not a Quotation. Rejecting any SO protects both.
            if ($q->salesOrder()->lockForUpdate()->first(['sales_order_id'])) {
                throw ValidationException::withMessages([
                    'quotation' => 'Quotation yang terhubung ke Sales Order atau Invoice tidak dapat dihapus.',
                ]);
            }

            $metadata = ['deleted_by' => $actor->user_id, 'deletion_reason' => $reason];
            if (! $q->forceFill($metadata)->save() || ! $q->delete()) {
                throw ValidationException::withMessages(['quotation' => 'Quotation gagal dipindahkan ke Sampah.']);
            }

            $this->audit->record(
                $actor,
                'SOFT_DELETE_QUOTATION',
                'QUOTATIONS',
                $q->quotation_id,
                'Quotation dipindahkan ke Sampah.',
                [],
                ['deleted_at' => $q->deleted_at, ...$metadata],
                $reason
            );
        });
    }

    public function restore(Quotation $quotation, User $actor): void
    {
        Gate::forUser($actor)->authorize('quotations.restore');

        DB::transaction(function () use ($quotation, $actor) {
            $q = Quotation::withTrashed()->whereKey($quotation->quotation_id)->lockForUpdate()->firstOrFail();

            if ($q->status !== 'Draft' || ! $q->trashed()) {
                throw ValidationException::withMessages([
                    'quotation' => 'Hanya Draft di Sampah yang dapat dipulihkan.',
                ]);
            }

            $oldValues = [
                'deleted_at' => $q->deleted_at,
                'deleted_by' => $q->deleted_by,
                'deletion_reason' => $q->deletion_reason,
            ];

            $metadata = ['deleted_by' => null, 'deletion_reason' => null];
            if (! $q->forceFill($metadata)->restore()) {
                throw ValidationException::withMessages(['quotation' => 'Quotation gagal dipulihkan.']);
            }

            $this->audit->record(
                $actor,
                'RESTORE_QUOTATION',
                'QUOTATIONS',
                $q->quotation_id,
                'Quotation dipulihkan.',
                $oldValues,
                ['deleted_at' => null, ...$metadata],
                $oldValues['deletion_reason']
            );
        });
    }

    private function headerSnapshot(Customer $customer, array $data): array
    {
        return [
            'bill_to_name_snapshot' => $customer->name, 'bill_to_address_snapshot' => $customer->address,
            'contact_phone_snapshot' => $customer->phone, 'attention_snapshot' => $data['attention'] ?? $customer->name,
            'payment_terms_snapshot' => $data['payment_terms'],
        ];
    }

    public function quotationTaxRate(): string
    {
        $configured = DB::table('company_document_settings')->where('document_type', 'quotation')
            ->where('is_active', true)->value('default_tax_rate');

        $rate = $this->normalizeDecimal((string) ($configured ?? '12.0000'), 7, 4, 'tax_rate', 'Tarif PPN Quotation tidak valid.');
        if (BigDecimal::of($rate)->isNegative() || BigDecimal::of($rate)->isGreaterThan(100)) {
            throw ValidationException::withMessages(['tax_rate' => 'Tarif PPN Quotation harus berada di antara 0 dan 100 persen.']);
        }

        return $rate;
    }

    private function totals(array $items, string $taxRate): array
    {
        $subtotal = BigDecimal::zero()->toScale(2);
        foreach ($items as $item) {
            $subtotal = $subtotal->plus($item['subtotal']);
        }
        $tax = $subtotal->multipliedBy($taxRate)->dividedBy(100, 2, RoundingMode::HalfUp);

        return [
            'subtotal' => $this->money($subtotal, 'items'),
            'discount_amount' => '0.00',
            'tax_rate' => $taxRate,
            'tax_amount' => $this->money($tax, 'items'),
            'other_charges' => '0.00',
            'grand_total' => $this->money($subtotal->plus($tax), 'items'),
        ];
    }

    private function money(BigDecimal $amount, string $key): string
    {
        return $this->normalizeDecimal((string) $amount, 18, 2, $key, 'Nominal quotation melebihi batas penyimpanan.');
    }

    /**
     * Normalisasi angka desimal tanpa menggunakan floating-point.
     * Menolak notasi ilmiah, nilai non-numerik, dan presisi berlebih.
     */
    private function normalizeDecimal(
        mixed $value,
        int $precision,
        int $scale,
        string $errorKey,
        string $errorMessage
    ): string {
        if (! is_string($value) && ! is_int($value)) {
            throw ValidationException::withMessages([
                $errorKey => $errorMessage,
            ]);
        }

        $value = trim((string) $value);

        if (! preg_match('/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)$/D', $value)) {
            throw ValidationException::withMessages([
                $errorKey => $errorMessage,
            ]);
        }

        $negative = str_starts_with($value, '-');
        $unsigned = ltrim($value, '+-');

        $parts = explode('.', $unsigned, 2);

        $integer = ltrim($parts[0] === '' ? '0' : $parts[0], '0');
        $integer = $integer === '' ? '0' : $integer;

        $fraction = $parts[1] ?? '';

        if (strlen($fraction) > $scale || strlen($integer) > ($precision - $scale)) {
            throw ValidationException::withMessages([
                $errorKey => $errorMessage,
            ]);
        }

        $fraction = str_pad($fraction, $scale, '0');

        $isZero = $integer === '0' && trim($fraction, '0') === '';

        $sign = $negative && ! $isZero ? '-' : '';

        return $sign.$integer.($scale === 0 ? '' : '.'.$fraction);
    }

    /** @param array<int, QuotationItem> $previousCatalogItems */
    private function prepareItems(array $items, array $previousCatalogItems = []): array
    {
        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Quotation harus memiliki minimal satu item.']);
        }

        $result = [];
        $seenProductIds = [];
        foreach ($items as $index => $row) {
            $key = "items.{$index}";
            $quantity = $this->normalizeDecimal($row['quantity'] ?? null, 18, 0, "{$key}.quantity", 'Kuantitas harus berupa bilangan bulat positif.');
            $price = $row['unit_price'] ?? null;
            if (! is_string($price)) {
                throw ValidationException::withMessages(["{$key}.unit_price" => 'Harga satuan harus dikirim sebagai teks desimal.']);
            }
            $unitPrice = $this->normalizeDecimal($price, 18, 2, "{$key}.unit_price", 'Harga satuan harus berupa angka dengan maksimal 16 digit sebelum titik dan 2 setelah titik.');
            if (BigDecimal::of($quantity)->isLessThan(1) || BigDecimal::of($quantity)->isGreaterThan('999999999999999')) {
                throw ValidationException::withMessages(["{$key}.quantity" => 'Kuantitas harus minimal 1 dan muat pada Sales Order.']);
            }
            if (BigDecimal::of($unitPrice)->isNegative()) {
                throw ValidationException::withMessages(["{$key}.unit_price" => 'Harga satuan tidak boleh negatif.']);
            }

            $source = $row['source'] ?? 'catalog';
            $productId = null;
            $code = null;
            $cost = null;
            if ($source === 'manual') {
                if (isset($row['product_id'])) {
                    throw ValidationException::withMessages(["{$key}.product_id" => 'Item manual tidak memiliki Product ID.']);
                }
                $kind = $row['kind'] ?? null;
                if (! in_array($kind, ['Barang', 'Jasa'], true)) {
                    throw ValidationException::withMessages(["{$key}.kind" => 'Pilih jenis Barang atau Jasa.']);
                }
                $name = $this->manualText($row['name'] ?? null, "{$key}.name");
                $unit = $this->manualText($row['unit'] ?? null, "{$key}.unit");
            } elseif ($source === 'catalog') {
                $id = $row['product_id'] ?? null;
                $product = (is_int($id) || is_string($id))
                    ? Product::active()->whereKey($id)->first()
                    : null;
                if (! $product || isset($seenProductIds[$product->product_id])) {
                    throw ValidationException::withMessages(["{$key}.product_id" => 'Pilih produk katalog aktif yang belum dipakai pada baris lain.']);
                }
                $productId = $product->product_id;
                $seenProductIds[$productId] = true;
                $previous = $previousCatalogItems[$productId] ?? null;
                $kind = $previous?->item_kind_snapshot ?? match (strtolower(trim($product->product_type->value))) {
                    'barang' => 'Barang',
                    'jasa' => 'Jasa',
                    default => throw ValidationException::withMessages(["{$key}.product_id" => 'Jenis produk katalog harus Barang atau Jasa.']),
                };
                $code = $previous?->product_code_snapshot ?? $product->sku;
                $name = $previous?->product_name_snapshot ?? $product->product_name;
                $unit = $previous?->unit_snapshot ?? $product->unit;
                // Do not overwrite a retained Draft line's historical cost or derive a new cost from the catalog.
                $cost = $previous?->unit_cost_snapshot;
            } else {
                throw ValidationException::withMessages(["{$key}.source" => 'Sumber item tidak valid.']);
            }

            $result[] = [
                'product_id' => $productId,
                'item_kind_snapshot' => $kind,
                'product_code_snapshot' => $code,
                'product_name_snapshot' => $name,
                'unit_snapshot' => $unit,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'unit_cost_snapshot' => $cost,
                'discount' => '0.00',
                'subtotal' => $this->money(BigDecimal::of($quantity)->multipliedBy($unitPrice), "{$key}.unit_price"),
            ];
        }

        return $result;
    }

    private function manualText(mixed $value, string $key): string
    {
        if (! is_string($value) || trim($value) === '' || mb_strlen(trim($value)) > 191) {
            throw ValidationException::withMessages([$key => 'Nama dan satuan item manual wajib diisi (maksimal 191 karakter).']);
        }

        return trim($value);
    }

    /**
     * Generate nomor Quotation berikutnya.
     *
     * INTEGRATION POINT: DOCUMENT NUMBERING
     * Pemanggilan wajib melalui withDocumentLock().
     */
    private function nextNumber(): string
    {
        $prefix = 'QT-'.now()->format('Y').'-';

        // A number stays reserved even while its quotation is in Trash.
        $last = Quotation::withTrashed()->where(
            'quotation_number',
            'like',
            $prefix.'%'
        )
            ->orderByRaw(
                'CAST(SUBSTRING(quotation_number, ?) AS UNSIGNED) DESC',
                [strlen($prefix) + 1]
            )
            ->value('quotation_number');

        $next = ($last
            ? (int) substr($last, strlen($prefix))
            : 0) + 1;

        return $prefix.str_pad(
            (string) $next,
            4,
            '0',
            STR_PAD_LEFT
        );
    }

    /**
     * Generate nomor Sales Order berikutnya.
     *
     * INTEGRATION POINT: SALES ORDER MODULE
     * Pemanggilan wajib melalui withDocumentLock().
     */
    private function nextSoNumber(): string
    {
        $prefix = 'SO-'.now()->format('Y').'-';

        $last = SalesOrder::where(
            'so_number',
            'like',
            $prefix.'%'
        )
            ->orderByRaw(
                'CAST(SUBSTRING(so_number, ?) AS UNSIGNED) DESC',
                [strlen($prefix) + 1]
            )
            ->value('so_number');

        $next = ($last
            ? (int) substr($last, strlen($prefix))
            : 0) + 1;

        return $prefix.str_pad(
            (string) $next,
            4,
            '0',
            STR_PAD_LEFT
        );
    }

    private function changeStatus(Quotation $q, string $status, User $actor, ?string $reason): void
    {
        $oldStatus = $q->status;
        $q->status = $status;
        $q->save();

        $this->statusHistory($q, $oldStatus, $status, $actor, $reason);
        $this->audit->record(
            $actor,
            'SUBMIT_QUOTATION',
            'QUOTATIONS',
            $q->quotation_id,
            'Quotation diajukan untuk approval.',
            ['status' => $oldStatus],
            ['status' => $status],
            $reason
        );
    }

    private function statusHistory(Quotation $q, string $old, string $new, User $actor, ?string $reason): void
    {
        $request = app()->bound('request') ? request() : null;

        DB::table('transaction_status_history')->insert([
            'entity_name' => 'QUOTATIONS',
            'entity_id' => (string) $q->quotation_id,
            'old_status' => $old,
            'new_status' => $new,
            'changed_by' => $actor->user_id,
            'changed_at' => now(),
            'reason' => $reason,
            'request_id' => (string) ($request?->attributes->get('request_id') ?? Str::uuid()),
        ]);
    }
}
