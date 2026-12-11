<?php

namespace Tests\Feature\Sales;

use App\Models\Sales\Invoice;
use App\Models\Sales\Quotation;
use App\Models\Sales\SalesOrder;
use App\Models\User;
use App\Services\Sales\QuotationService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Database\Seeders\System\OperationPolicySeeder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuotationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $sales;

    private User $manager;

    private int $customerId;

    private int $productId;

    private QuotationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(QuotationService::class);

        $this->createUsers();
        $this->createMasterData();
        $this->createPermissions();
    }

    /*
    |--------------------------------------------------------------------------
    | FIXTURE: USERS AND ROLES
    |--------------------------------------------------------------------------
    | Membuat Sales dan Manager menggunakan struktur RBAC proyek.
    | Permission dibuat satu kali dan digunakan bersama oleh beberapa role.
    */

    private function createUsers(): void
    {
        $salesRoleId = DB::table('roles')->insertGetId([
            'role_name' => 'Sales',
            'description' => 'Sales testing',
            'is_system_role' => true,
            'is_super_admin' => false,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $managerRoleId = DB::table('roles')->insertGetId([
            'role_name' => 'Manager',
            'description' => 'Manager testing',
            'is_system_role' => true,
            'is_super_admin' => false,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->sales = User::create([
            'name' => 'Sales Tester',
            'email' => 'sales@test.local',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->manager = User::create([
            'name' => 'Manager Tester',
            'email' => 'manager@test.local',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        DB::table('user_roles')->insert([
            [
                'user_id' => $this->sales->user_id,
                'role_id' => $salesRoleId,
                'assigned_by' => null,
                'assigned_at' => now(),
            ],
            [
                'user_id' => $this->manager->user_id,
                'role_id' => $managerRoleId,
                'assigned_by' => null,
                'assigned_at' => now(),
            ],
        ]);

        $this->sales->refresh();
        $this->manager->refresh();

        $this->salesRoleId = $salesRoleId;
        $this->managerRoleId = $managerRoleId;
    }

    /*
    |--------------------------------------------------------------------------
    | FIXTURE: MASTER DATA
    |--------------------------------------------------------------------------
    | Customer berasal dari CRM.
    | Product berasal dari Inventory.
    */

    private function createMasterData(): void
    {
        $this->customerId = DB::table('customers')->insertGetId([
            'customer_code' => 'CUST-TEST-001',
            'name' => 'PT Customer Testing',
            'industry_sector' => 'Healthcare',
            'address' => 'Bandung',
            'phone' => '08123456789',
            'email' => 'customer@test.local',
            'is_active' => true,
        ]);

        $categoryId = DB::table('product_categories')->insertGetId([
            'category_code' => 'CAT-TEST-001',
            'category_name' => 'Testing Category',
            'is_active' => true,
        ]);

        $this->productId = DB::table('products')->insertGetId([
            'sku' => 'PRD-TEST-001',
            'product_name' => 'Medical Equipment Testing',
            'category_id' => $categoryId,
            'product_type' => 'Barang',
            'unit' => 'Unit',
            'selling_price' => 1000000,
            'purchase_price' => 700000,
            'min_stock' => 1,
            'track_serial' => false,
            'is_active' => true,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | FIXTURE: DYNAMIC PERMISSIONS
    |--------------------------------------------------------------------------
    | INTEGRATION POINT: ROLE MANAGEMENT
    | Satu permission_code hanya dibuat satu kali.
    | Role Sales dan Manager menggunakan permission yang sama
    | melalui tabel pivot role_permissions.
    */

    private int $salesRoleId;

    private int $managerRoleId;

    private function createPermissions(): void
    {
        $permissions = [
            'quotations.read',
            'quotations.create',
            'quotations.update',
            'quotations.approve',
            'quotations.soft_delete',
            'quotations.restore',
            'sales_orders.create',
        ];

        $salesPermissions = [
            'quotations.read',
            'quotations.create',
            'quotations.update',
            'quotations.soft_delete',
            'quotations.restore',
            'sales_orders.create',
        ];

        $managerPermissions = [
            'quotations.read',
            'quotations.approve',
        ];

        $permissionIds = [];

        foreach ($permissions as $code) {
            $existing = DB::table('permissions')
                ->where('permission_code', $code)
                ->first();

            if ($existing) {
                $permissionIds[$code] = $existing->permission_id;

                continue;
            }

            $parts = explode('.', $code, 2);

            $permissionIds[$code] = DB::table('permissions')
                ->insertGetId([
                    'permission_code' => $code,
                    'module_code' => $parts[0],
                    'operation_code' => $parts[1],
                    'description' => 'Testing permission: '.$code,
                    'is_assignable' => true,
                    'is_destructive_operation' => false,
                    'is_active' => true,
                ]);
        }

        foreach ($salesPermissions as $code) {
            DB::table('role_permissions')->updateOrInsert(
                [
                    'role_id' => $this->salesRoleId,
                    'permission_id' => $permissionIds[$code],
                ],
                [
                    'granted_by' => null,
                    'granted_at' => now(),
                ]
            );
        }

        foreach ($managerPermissions as $code) {
            DB::table('role_permissions')->updateOrInsert(
                [
                    'role_id' => $this->managerRoleId,
                    'permission_id' => $permissionIds[$code],
                ],
                [
                    'granted_by' => null,
                    'granted_at' => now(),
                ]
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | QUOTATION TEST DATA
    |--------------------------------------------------------------------------
    */

    private function quotationData(): array
    {
        return [
            'customer_id' => $this->customerId,
            'quotation_date' => now()->toDateString(),
            'valid_until' => now()->addDays(30)->toDateString(),
            'attention' => 'Purchasing Department',
            'payment_terms' => '30 Days',
            'notes' => 'Testing quotation',

            'items' => [
                [
                    'product_id' => $this->productId,
                    'quantity' => 2,
                    'unit_price' => '1000000.00',
                ],
            ],
        ];
    }

    private function createDraft(): Quotation
    {
        return $this->service->create(
            $this->quotationData(),
            $this->sales
        );
    }

    private function createPendingQuotation(): Quotation
    {
        $quotation = $this->createDraft();

        $this->service->submit($quotation, $this->sales);

        return $quotation->fresh();
    }

    private function approveQuotation(): Quotation
    {
        $quotation = $this->createPendingQuotation();

        $this->service->decide(
            $quotation,
            'Approved',
            null,
            $this->manager
        );

        return $quotation->fresh();
    }

    /*
    |--------------------------------------------------------------------------
    | 1. CREATE QUOTATION
    |--------------------------------------------------------------------------
    */

    public function test_sales_can_create_quotation_as_draft(): void
    {
        $quotation = $this->createDraft();

        $this->assertDatabaseHas('quotations', [
            'quotation_id' => $quotation->quotation_id,
            'status' => 'Draft',
            'customer_id' => $this->customerId,
            'created_by' => $this->sales->user_id,
        ]);

        $this->assertDatabaseHas('quotation_items', [
            'quotation_id' => $quotation->quotation_id,
            'product_id' => $this->productId,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'entity_name' => 'QUOTATIONS',
            'entity_id' => (string) $quotation->quotation_id,
            'action' => 'CREATE_QUOTATION',
        ]);

        $this->assertDatabaseHas('transaction_status_history', [
            'entity_name' => 'QUOTATIONS',
            'entity_id' => (string) $quotation->quotation_id,
            'new_status' => 'Draft',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 2. UNIQUE QUOTATION NUMBER
    |--------------------------------------------------------------------------
    */

    public function test_quotation_numbers_are_unique(): void
    {
        $first = $this->createDraft();
        $second = $this->createDraft();

        $this->assertNotEquals(
            $first->quotation_number,
            $second->quotation_number
        );

        $this->assertDatabaseCount('quotations', 2);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. UPDATE DRAFT
    |--------------------------------------------------------------------------
    */

    public function test_sales_can_update_draft_quotation(): void
    {
        $quotation = $this->createDraft();

        $data = $this->quotationData();

        $data['notes'] = 'Updated quotation notes';
        $data['items'][0]['quantity'] = 5;

        $updated = $this->service->updateDraft(
            $quotation,
            $data,
            $this->sales
        );

        $this->assertEquals(
            'Updated quotation notes',
            $updated->notes
        );

        $this->assertEquals(
            5,
            (float) $updated->items->first()->quantity
        );

        $this->assertDatabaseHas('audit_logs', [
            'entity_name' => 'QUOTATIONS',
            'entity_id' => (string) $quotation->quotation_id,
            'action' => 'UPDATE_QUOTATION',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 4. SUBMIT FOR APPROVAL
    |--------------------------------------------------------------------------
    */

    public function test_sales_can_submit_quotation_for_approval(): void
    {
        $quotation = $this->createDraft();

        $this->service->submit($quotation, $this->sales);

        $this->assertDatabaseHas('quotations', [
            'quotation_id' => $quotation->quotation_id,
            'status' => 'Pending Approval',
        ]);

        $this->assertDatabaseHas('transaction_status_history', [
            'entity_name' => 'QUOTATIONS',
            'entity_id' => (string) $quotation->quotation_id,
            'new_status' => 'Pending Approval',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 5. CREATOR CANNOT APPROVE OWN QUOTATION
    |--------------------------------------------------------------------------
    */

    public function test_creator_cannot_approve_own_quotation(): void
    {
        $quotation = $this->createPendingQuotation();

        $this->expectException(ValidationException::class);

        $this->service->decide(
            $quotation,
            'Approved',
            null,
            $this->sales
        );
    }

    public function test_super_admin_can_approve_own_quotation(): void
    {
        $roleId = DB::table('roles')->insertGetId([
            'role_name' => 'Super Admin',
            'description' => 'Akses penuh',
            'is_system_role' => true,
            'is_super_admin' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $admin = User::create([
            'name' => 'Mirachel',
            'email' => 'mirachel@test.local',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        DB::table('user_roles')->insert([
            'user_id' => $admin->user_id,
            'role_id' => $roleId,
            'assigned_by' => null,
            'assigned_at' => now(),
        ]);

        $quotation = $this->service->create($this->quotationData(), $admin);
        $this->service->submit($quotation, $admin);
        $this->service->decide($quotation->fresh(), 'Approved', null, $admin->fresh());

        $this->assertDatabaseHas('quotations', [
            'quotation_id' => $quotation->quotation_id,
            'status' => 'Approved',
            'created_by' => $admin->user_id,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 6. MANAGER APPROVAL
    |--------------------------------------------------------------------------
    */

    public function test_manager_can_approve_quotation(): void
    {
        $quotation = $this->createPendingQuotation();

        $this->service->decide(
            $quotation,
            'Approved',
            null,
            $this->manager
        );

        $this->assertDatabaseHas('quotations', [
            'quotation_id' => $quotation->quotation_id,
            'status' => 'Approved',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'entity_name' => 'QUOTATIONS',
            'entity_id' => (string) $quotation->quotation_id,
            'action' => 'APPROVE_QUOTATION',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 7. MANAGER REJECTION
    |--------------------------------------------------------------------------
    */

    public function test_manager_can_reject_quotation(): void
    {
        $quotation = $this->createPendingQuotation();

        $reason = 'Harga tidak sesuai anggaran customer.';

        $this->service->decide(
            $quotation,
            'Rejected',
            $reason,
            $this->manager
        );

        $this->assertDatabaseHas('quotations', [
            'quotation_id' => $quotation->quotation_id,
            'status' => 'Rejected',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'entity_name' => 'QUOTATIONS',
            'entity_id' => (string) $quotation->quotation_id,
            'action' => 'REJECT_QUOTATION',
            'reason' => $reason,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 8. QUOTATION REVISION
    |--------------------------------------------------------------------------
    | INTEGRATION POINT: QUOTATION REVISION
    | Revision harus merujuk quotation Rejected yang masih aktif.
    */

    public function test_rejected_quotation_can_be_used_for_revision(): void
    {
        $source = $this->createPendingQuotation();

        $this->service->decide(
            $source,
            'Rejected',
            'Harga perlu direvisi.',
            $this->manager
        );

        $data = $this->quotationData();

        $data['created_from_quotation_id'] =
            $source->quotation_id;

        $revision = $this->service->create(
            $data,
            $this->sales
        );

        $this->assertDatabaseHas('quotations', [
            'quotation_id' => $revision->quotation_id,
            'created_from_quotation_id' => $source->quotation_id,
            'status' => 'Draft',
        ]);

        $this->assertDatabaseHas('quotations', [
            'quotation_id' => $source->quotation_id,
            'status' => 'Rejected',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 9. CONVERT TO SALES ORDER
    |--------------------------------------------------------------------------
    | INTEGRATION POINT: SALES ORDER MODULE
    | SO dibuat berdasarkan quotation Approved.
    */

    public function test_approved_quotation_can_be_converted_to_sales_order(): void
    {
        $quotation = $this->approveQuotation();

        $so = $this->service->convertToSalesOrder(
            $quotation,
            [
                'order_date' => now()->toDateString(),
                'delivery_date' => now()->addDays(7)->toDateString(),
                'shipment_method' => 'Delivery',
                'ship_to_name' => 'PT Customer Testing',
                'ship_to_address' => 'Bandung',
                'peripheral_notes' => 'Testing SO',
            ],
            $this->sales
        );

        $this->assertDatabaseHas('sales_orders', [
            'sales_order_id' => $so->sales_order_id,
            'quotation_id' => $quotation->quotation_id,
            'status' => 'Open',
        ]);

        $this->assertDatabaseHas('sales_order_items', [
            'sales_order_id' => $so->sales_order_id,
            'product_id' => $this->productId,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'entity_name' => 'QUOTATIONS',
            'entity_id' => (string) $quotation->quotation_id,
            'action' => 'CONVERT_QUOTATION_TO_SO',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 10. PREVENT DOUBLE CONVERSION
    |--------------------------------------------------------------------------
    */

    public function test_quotation_cannot_be_converted_twice(): void
    {
        $quotation = $this->approveQuotation();

        $data = [
            'order_date' => now()->toDateString(),
            'delivery_date' => now()->addDays(7)->toDateString(),
            'shipment_method' => 'Delivery',
        ];

        $this->service->convertToSalesOrder(
            $quotation,
            $data,
            $this->sales
        );

        try {
            $this->service->convertToSalesOrder(
                $quotation,
                $data,
                $this->sales
            );

            $this->fail('Quotation tidak boleh dikonversi dua kali.');
        } catch (ValidationException $exception) {
            $this->assertDatabaseCount('sales_orders', 1);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 11. SOFT DELETE
    |--------------------------------------------------------------------------
    */

    public function test_draft_quotation_can_be_soft_deleted(): void
    {
        $quotation = $this->createDraft();
        $this->assertDatabaseHas('quotation_items', ['quotation_id' => $quotation->quotation_id, 'quantity' => 2]);
        $before = $this->quotationItemsAndHistory($quotation);
        $reason = 'Draft tidak lagi digunakan.';

        $this->service->softDelete($quotation, $reason, $this->sales);

        $this->assertSoftDeleted($quotation);
        $this->assertNull(Quotation::find($quotation->quotation_id));
        $this->assertTrue(Quotation::onlyTrashed()->whereKey($quotation->quotation_id)->exists());
        $this->assertSame($before, $this->quotationItemsAndHistory($quotation));
        $this->assertDatabaseHas('quotations', [
            'quotation_id' => $quotation->quotation_id,
            'status' => 'Draft',
            'deleted_by' => $this->sales->user_id,
            'deletion_reason' => $reason,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'entity_name' => 'QUOTATIONS',
            'entity_id' => (string) $quotation->quotation_id,
            'action' => 'SOFT_DELETE_QUOTATION',
            'user_id' => $this->sales->user_id,
            'reason' => $reason,
        ]);
    }

    public static function nonDraftStatuses(): array
    {
        return [['Pending Approval'], ['Approved'], ['Rejected']];
    }

    #[DataProvider('nonDraftStatuses')]
    public function test_non_draft_quotation_cannot_be_soft_deleted(string $status): void
    {
        $quotation = $this->createPendingQuotation();
        if ($status !== 'Pending Approval') {
            $this->service->decide($quotation, $status, $status === 'Rejected' ? 'Perlu revisi.' : null, $this->manager);
        }

        $this->expectException(ValidationException::class);

        try {
            $this->service->softDelete($quotation, 'Tidak boleh dihapus.', $this->sales);
        } finally {
            $this->assertDatabaseHas('quotations', [
                'quotation_id' => $quotation->quotation_id, 'status' => $status, 'deleted_at' => null,
            ]);
            $this->assertDatabaseMissing('audit_logs', [
                'entity_name' => 'QUOTATIONS',
                'entity_id' => (string) $quotation->quotation_id,
                'action' => 'SOFT_DELETE_QUOTATION',
            ]);
        }
    }

    public static function invoiceDependencyCases(): array
    {
        return ['sales order only' => [false], 'sales order with invoice' => [true]];
    }

    #[DataProvider('invoiceDependencyCases')]
    public function test_draft_with_sales_order_dependency_cannot_be_soft_deleted(bool $withInvoice): void
    {
        $quotation = $this->approveQuotation();
        $order = $this->service->convertToSalesOrder($quotation, [
            'order_date' => now()->toDateString(),
            'delivery_date' => now()->addDay()->toDateString(),
            'shipment_method' => 'Delivery',
        ], $this->sales);

        if ($withInvoice) {
            DB::table('invoices')->insert([
                'invoice_number' => 'INV-DEPENDENCY-TEST',
                'sales_order_id' => $order->sales_order_id,
                'created_by' => $this->sales->user_id,
                'reference_number' => $order->so_number,
                'sales_name_snapshot' => $order->sales_name_snapshot,
                'bill_to_snapshot' => $order->sold_to_name_snapshot,
                'ship_to_snapshot' => $order->ship_to_name_snapshot,
                'contact_phone_snapshot' => $order->contact_phone_snapshot,
                'attention_snapshot' => $order->attention_snapshot,
                'subtotal' => $order->subtotal,
                'tax_rate' => $order->tax_rate,
                'tax_amount' => $order->tax_amount,
                'grand_total' => $order->grand_total,
                'payment_terms_snapshot' => $order->payment_terms_snapshot,
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'invoice_type' => 'Termin',
                'status' => 'Outstanding',
                'total_amount' => $order->total_amount,
            ]);
        }

        // Exercise the dependency guard, not the normal rejection of a non-Draft status.
        DB::table('quotations')->where('quotation_id', $quotation->quotation_id)->update(['status' => 'Draft']);
        $before = $this->quotationItemsAndHistory($quotation);
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Quotation yang terhubung ke Sales Order atau Invoice tidak dapat dihapus.');

        try {
            $this->service->softDelete($quotation, 'Tidak boleh dihapus.', $this->sales);
        } finally {
            $this->assertDatabaseHas('quotations', [
                'quotation_id' => $quotation->quotation_id, 'status' => 'Draft', 'deleted_at' => null,
            ]);
            $this->assertSame($before, $this->quotationItemsAndHistory($quotation));
            $this->assertDatabaseHas('sales_orders', ['sales_order_id' => $order->sales_order_id]);
            if ($withInvoice) {
                $this->assertDatabaseHas('invoices', ['sales_order_id' => $order->sales_order_id]);
            }
        }
    }

    public static function restoreAges(): array
    {
        return ['same day' => [0], '11 days' => [11], 'more than 10 years' => [4000]];
    }

    #[DataProvider('restoreAges')]
    public function test_draft_can_be_restored_without_an_age_limit(int $ageInDays): void
    {
        $quotation = $this->createDraft();
        $before = $this->quotationItemsAndHistory($quotation);
        $reason = 'Alasan arsip Draft.';
        $this->service->softDelete($quotation, $reason, $this->sales);

        $this->travel($ageInDays)->days();
        try {
            $this->assertTrue(Quotation::onlyTrashed()->whereKey($quotation->quotation_id)->exists());
            $this->service->restore($quotation, $this->sales);
        } finally {
            $this->travelBack();
        }

        $this->assertSame($before, $this->quotationItemsAndHistory($quotation));
        $this->assertDatabaseHas('quotations', [
            'quotation_id' => $quotation->quotation_id,
            'quotation_number' => $quotation->quotation_number,
            'status' => 'Draft',
            'deleted_at' => null,
            'deleted_by' => null,
            'deletion_reason' => null,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'entity_name' => 'QUOTATIONS',
            'entity_id' => (string) $quotation->quotation_id,
            'action' => 'CREATE_QUOTATION',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'entity_name' => 'QUOTATIONS',
            'entity_id' => (string) $quotation->quotation_id,
            'action' => 'SOFT_DELETE_QUOTATION',
            'reason' => $reason,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'entity_name' => 'QUOTATIONS',
            'entity_id' => (string) $quotation->quotation_id,
            'action' => 'RESTORE_QUOTATION',
            'user_id' => $this->sales->user_id,
            'reason' => $reason,
        ]);
        $restoredAudit = DB::table('audit_logs')->where('entity_name', 'QUOTATIONS')
            ->where('entity_id', (string) $quotation->quotation_id)
            ->where('action', 'RESTORE_QUOTATION')->first();
        $oldValues = json_decode($restoredAudit->old_values, true, flags: JSON_THROW_ON_ERROR);
        $this->assertNotEmpty($oldValues['deleted_at']);
        $this->assertEquals($this->sales->user_id, $oldValues['deleted_by']);
        $this->assertSame($reason, $oldValues['deletion_reason']);
    }

    public function test_blank_deletion_reason_is_rejected_by_service(): void
    {
        $quotation = $this->createDraft();
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Alasan penghapusan wajib diisi');

        $this->service->softDelete($quotation, '  ', $this->sales);
    }

    public function test_active_draft_cannot_be_restored(): void
    {
        $quotation = $this->createDraft();

        $this->expectException(ValidationException::class);
        $this->service->restore($quotation, $this->sales);
    }

    public function test_trashed_quotation_cannot_be_force_deleted_through_model_methods(): void
    {
        $quotation = $this->createDraft();
        $before = $this->quotationItemsAndHistory($quotation);
        $this->service->softDelete($quotation, 'Tetap di Sampah.', $this->sales);
        $trashed = Quotation::onlyTrashed()->findOrFail($quotation->quotation_id);

        $this->assertFalse($trashed->forceDelete());
        $this->assertFalse($trashed->forceDeleteQuietly());
        $this->assertSame(0, Quotation::forceDestroy($quotation->quotation_id));
        $this->assertSoftDeleted($quotation);
        $this->assertSame($before, $this->quotationItemsAndHistory($quotation));
    }

    public function test_quotation_is_not_eligible_for_laravel_model_pruning(): void
    {
        $traits = class_uses_recursive(Quotation::class);

        $this->assertNotContains(Prunable::class, $traits);
        $this->assertNotContains(MassPrunable::class, $traits);
    }

    public function test_trashed_quotation_number_remains_reserved(): void
    {
        $quotation = $this->createDraft();
        $this->service->softDelete($quotation, 'Nomor tidak boleh digunakan ulang.', $this->sales);

        $this->assertNotSame($quotation->quotation_number, $this->createDraft()->quotation_number);
    }

    public function test_quotation_policy_disables_permanent_delete_without_changing_other_retention(): void
    {
        $this->seed(OperationPolicySeeder::class);

        $this->assertDatabaseHas('operation_policies', [
            'policy_code' => 'QUOTATION_SOFT_DELETE',
            'retention_days' => 0,
            'permanent_delete_allowed' => false,
        ]);
        foreach (['GENERAL_TRASH_RETENTION', 'PETTY_CASH_SOFT_DELETE', 'MASTER_DATA_SOFT_DELETE', 'CMS_SOFT_DELETE'] as $code) {
            $this->assertDatabaseHas('operation_policies', [
                'policy_code' => $code, 'retention_days' => 10, 'permanent_delete_allowed' => true,
            ]);
        }
    }

    public static function invoiceSnapshotModes(): array
    {
        return ['penuh' => [true], 'parsial' => [false]];
    }

    #[DataProvider('invoiceSnapshotModes')]
    public function test_mixed_catalog_and_manual_lines_use_exact_totals_and_convert_without_stock_changes(bool $full): void
    {
        $this->setQuotationTax('11.1250');
        $categoryId = DB::table('products')->where('product_id', $this->productId)->value('category_id');
        $serviceId = DB::table('products')->insertGetId([
            'sku' => 'SRV-TEST-001', 'product_name' => 'Kalibrasi katalog', 'category_id' => $categoryId,
            'product_type' => 'Jasa', 'unit' => 'Jam', 'selling_price' => '10.00', 'purchase_price' => '9.00',
            'min_stock' => 0,
        ]);
        $data = $this->quotationData();
        $data['items'] = [
            ['source' => 'catalog', 'product_id' => $this->productId, 'quantity' => 2, 'unit_price' => '19.99'],
            ['source' => 'catalog', 'product_id' => $serviceId, 'quantity' => 1, 'unit_price' => '10.00'],
            ['source' => 'manual', 'kind' => 'Barang', 'name' => 'Braket manual', 'unit' => 'Pcs', 'quantity' => 3, 'unit_price' => '0.01'],
            $this->manualServiceLine(),
        ];

        $response = $this->actingAs($this->sales)->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson(route('quotations.store'), $data)->assertOk();
        $quotation = Quotation::findOrFail($response->json('id'));
        $this->assertDatabaseHas('quotations', [
            'quotation_id' => $quotation->quotation_id, 'customer_id' => $this->customerId,
            'bill_to_name_snapshot' => 'PT Customer Testing',
            'subtotal' => '100.01', 'discount_amount' => '0.00', 'other_charges' => '0.00',
            'tax_rate' => '11.1250', 'tax_amount' => '11.13', 'grand_total' => '111.14',
        ]);
        $expected = [
            [$this->productId, 'Barang', 'Medical Equipment Testing', 'Unit', 2, '19.99', '39.98'],
            [$serviceId, 'Jasa', 'Kalibrasi katalog', 'Jam', 1, '10.00', '10.00'],
            [null, 'Barang', 'Braket manual', 'Pcs', 3, '0.01', '0.03'],
            [null, 'Jasa', 'Instalasi manual', 'Jam', 1, '50.00', '50.00'],
        ];
        foreach ($expected as [$productId, $kind, $name, $unit, $quantity, $price, $subtotal]) {
            $line = [
                'quotation_id' => $quotation->quotation_id, 'product_id' => $productId,
                'item_kind_snapshot' => $kind, 'product_name_snapshot' => $name, 'unit_snapshot' => $unit,
                'quantity' => $quantity, 'unit_price' => $price, 'subtotal' => $subtotal,
                'unit_cost_snapshot' => null, 'discount' => '0.00',
            ];
            if ($productId === null) {
                $line['product_code_snapshot'] = null;
            }
            $this->assertDatabaseHas('quotation_items', $line);
        }
        $this->assertDatabaseCount('products', 2);

        $this->service->submit($quotation, $this->sales);
        $this->service->decide($quotation, 'Approved', null, $this->manager);
        $order = $this->service->convertToSalesOrder($quotation, [
            'order_date' => now()->toDateString(), 'delivery_date' => now()->addDay()->toDateString(),
            'shipment_method' => 'Delivery',
        ], $this->sales);
        $this->assertDatabaseHas('sales_orders', [
            'sales_order_id' => $order->sales_order_id,
            'tax_rate' => '11.1250', 'tax_amount' => '11.13', 'grand_total' => '111.14',
        ]);
        foreach ($expected as [$productId, $kind, $name, $unit, $quantity, $price, $subtotal]) {
            $line = [
                'sales_order_id' => $order->sales_order_id, 'product_id' => $productId,
                'item_kind_snapshot' => $kind, 'product_name_snapshot' => $name, 'unit_snapshot' => $unit,
                'quantity_ordered' => $quantity, 'unit_price' => $price, 'subtotal' => $subtotal,
                'quantity_delivered' => 0, 'unit_cost_snapshot' => null, 'discount_amount' => '0.00',
            ];
            if ($productId === null) {
                $line['product_code_snapshot'] = null;
            }
            $this->assertDatabaseHas('sales_order_items', $line);
        }
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('goods_issues', 0);
        $this->assertDatabaseCount('products', 2);
        $this->assertInvoiceSnapshotCanBeStored($order, $full);
    }

    public function test_new_draft_uses_default_ppn_when_setting_is_missing_or_inactive(): void
    {
        $this->assertSame('12.0000', $this->createDraft()->tax_rate);
        $this->setQuotationTax('50.0000', false);
        $draft = $this->createDraft();
        $this->assertSame('12.0000', $draft->tax_rate);
        $this->assertSame('240000.00', $draft->tax_amount);
        $this->assertSame('2240000.00', $draft->grand_total);
    }

    public function test_edit_draft_preserves_its_ppn_snapshot_when_default_changes(): void
    {
        $draft = $this->createDraft();
        $final = $this->approveQuotation();
        // Mimic a legacy final document written before the no-discount policy.
        DB::table('quotations')->where('quotation_id', $final->quotation_id)->update(['discount_amount' => '5.00', 'other_charges' => '2.00']);
        DB::table('quotation_items')->where('quotation_id', $final->quotation_id)->update(['discount' => '5.00', 'unit_cost_snapshot' => '30.00']);
        $finalHeader = $final->fresh()->getRawOriginal();
        $finalItems = $this->quotationItemsAndHistory($final);
        $this->setQuotationTax('0.0000');

        $data = [
            ...$this->quotationData(), 'tax_rate' => '99', 'discount_amount' => '4.00', 'other_charges' => '20.00',
            'items' => [[...$this->manualServiceLine(), 'quantity' => 2, 'unit_price' => '12.34', 'discount' => '20.00', 'unit_cost_snapshot' => '10.00']],
        ];
        $updated = $this->service->updateDraft($draft, $data, $this->sales);
        $this->assertSame($draft->tax_rate, $updated->tax_rate);
        $this->assertSame('27.64', $updated->grand_total);
        $this->assertSame('0.00', $updated->discount_amount);
        $this->assertSame('0.00', $updated->other_charges);
        $this->assertSame('0.00', $updated->items->first()->discount);
        $this->assertNull($updated->items->first()->unit_cost_snapshot);
        $this->assertSame($finalHeader, $final->fresh()->getRawOriginal());
        $this->assertSame($finalItems, $this->quotationItemsAndHistory($final));
    }

    public function test_http_rejects_injected_ppn_discount_charges_and_cost(): void
    {
        $data = [...$this->quotationData(), 'tax_rate' => '7.00', 'discount_amount' => '1.00', 'other_charges' => '2.00'];
        $data['items'][0] += ['discount' => '5.00', 'unit_cost_snapshot' => '10.00'];
        $fields = ['tax_rate', 'discount_amount', 'other_charges', 'items.0.discount', 'items.0.unit_cost_snapshot'];
        $this->actingAs($this->sales)->postJson(route('quotations.store'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors($fields);
        $this->assertDatabaseCount('quotations', 0);

        $draft = $this->createDraft();
        $this->putJson(route('quotations.update', $draft), $data)
            ->assertUnprocessable()->assertJsonValidationErrors($fields);
        $this->assertSame('12.0000', $draft->fresh()->tax_rate);
    }

    public static function invalidManualLines(): array
    {
        return [
            ['name', ''], ['unit', ''], ['kind', 'Lainnya'], ['unit_price', null],
            ['unit_price', '-0.01'], ['quantity', 0], ['quantity', '1.5'],
            ['product_id', 123], ['unit_price', 1234567890123.45], ['unit_price', 100],
            ['unit_price', '10000000000000000.00'], ['unit_price', '1.001'],
            ['unit_price', '1e6'], ['unit_price', '0,01'],
        ];
    }

    #[DataProvider('invalidManualLines')]
    public function test_http_validates_manual_item_fields(string $field, mixed $value): void
    {
        $data = $this->quotationData();
        $data['items'] = [[...$this->manualServiceLine(), $field => $value]];
        $this->actingAs($this->sales)->postJson(route('quotations.store'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors("items.0.{$field}");
        $this->assertDatabaseCount('quotations', 0);
    }

    public static function exactMoneyCases(): array
    {
        return [
            'satu sen' => ['0.01', '11.1250', '0.00', '0.01'],
            'angka besar' => ['1234567890123.45', '11.1250', '137345677776.23', '1371913567899.68'],
            'digit akhir nol' => ['1000000.50', '11.1250', '111250.06', '1111250.56'],
            'half-up tepat di tengah' => ['0.05', '10.0000', '0.01', '0.06'],
        ];
    }

    #[DataProvider('exactMoneyCases')]
    public function test_decimal_strings_are_stored_exactly(string $price, string $rate, string $tax, string $total): void
    {
        $this->setQuotationTax($rate);
        $data = $this->quotationData();
        $data['items'] = [[...$this->manualServiceLine(), 'unit_price' => $price]];

        $response = $this->actingAs($this->sales)->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson(route('quotations.store'), $data)->assertOk();
        $id = $response->json('id');
        $quotation = Quotation::findOrFail($id);
        $this->assertSame($price, $quotation->items()->sole()->unit_price);
        $this->assertSame($price, $quotation->subtotal);
        $this->assertSame($rate, $quotation->tax_rate);
        $this->assertSame($tax, $quotation->tax_amount);
        $this->assertSame($total, $quotation->grand_total);
    }

    public function test_form_submission_rejects_aggregate_overflow_without_saving_a_draft(): void
    {
        $data = $this->quotationData();
        $data['items'] = [[...$this->manualServiceLine(), 'quantity' => '1', 'unit_price' => '9999999999999999.99']];

        $this->actingAs($this->sales)->withHeader('Accept', 'application/json')
            ->post(route('quotations.store'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertDatabaseCount('quotations', 0);
    }

    private function manualServiceLine(): array
    {
        return ['source' => 'manual', 'kind' => 'Jasa', 'name' => 'Instalasi manual', 'unit' => 'Jam', 'quantity' => 1, 'unit_price' => '50.00'];
    }

    private function setQuotationTax(string $rate, bool $active = true): void
    {
        DB::table('company_document_settings')->updateOrInsert(['document_type' => 'quotation'], [
            'company_name' => 'Meditech Testing', 'company_phone' => '0800000000',
            'company_email' => 'finance@test.local', 'company_tax_number' => 'TEST',
            'logo_path' => 'logo.png', 'quotation_title' => 'Quotation', 'sales_order_title' => 'Sales Order',
            'invoice_title' => 'Invoice', 'default_tax_label' => 'PPN', 'default_tax_rate' => $rate,
            'default_payment_terms' => '30 Days', 'signature_label' => 'Testing', 'is_active' => $active,
        ]);
    }

    private function assertInvoiceSnapshotCanBeStored(SalesOrder $order, bool $full): void
    {
        // Schema fixture for a no-discount SO; the partial case only bills the manual lines.
        $billedItems = $full ? $order->items : $order->items->whereNull('product_id');
        $subtotal = $billedItems->reduce(fn (BigDecimal $sum, $item) => $sum->plus($item->subtotal), BigDecimal::zero()->toScale(2));
        $tax = $subtotal->multipliedBy($order->tax_rate)->dividedBy(100, 2, RoundingMode::HalfUp);
        $total = (string) $subtotal->plus($tax);
        $invoiceId = DB::table('invoices')->insertGetId([
            'invoice_number' => $full ? 'INV-FULL-TEST' : 'INV-PARTIAL-TEST',
            'sales_order_id' => $order->sales_order_id,
            'created_by' => $this->sales->user_id, 'reference_number' => $order->so_number,
            'sales_name_snapshot' => $order->sales_name_snapshot, 'bill_to_snapshot' => $order->sold_to_name_snapshot,
            'bill_to_address_snapshot' => $order->sold_to_address_snapshot, 'ship_to_address_snapshot' => $order->ship_to_address_snapshot,
            'ship_to_snapshot' => $order->ship_to_name_snapshot, 'contact_phone_snapshot' => $order->contact_phone_snapshot,
            'attention_snapshot' => $order->attention_snapshot, 'payment_terms_snapshot' => $order->payment_terms_snapshot,
            'subtotal' => $full ? $order->subtotal : (string) $subtotal,
            'tax_rate' => $order->tax_rate, 'tax_amount' => $full ? $order->tax_amount : (string) $tax,
            'discount_amount' => $order->discount_amount, 'other_charges' => $order->other_charges,
            'grand_total' => $full ? $order->grand_total : $total,
            'total_amount' => $full ? $order->total_amount : $total,
            'invoice_date' => now()->toDateString(), 'due_date' => now()->addDays(30)->toDateString(),
            'invoice_type' => 'Termin', 'status' => 'Outstanding',
        ]);
        foreach ($billedItems as $item) {
            DB::table('invoice_items')->insert([
                'invoice_id' => $invoiceId, 'so_item_id' => $item->so_item_id,
                'product_code_snapshot' => $item->product_code_snapshot, 'product_name_snapshot' => $item->product_name_snapshot,
                'unit_snapshot' => $item->unit_snapshot, 'quantity' => $item->quantity_ordered,
                'unit_price' => $item->unit_price, 'discount_amount' => $item->discount_amount, 'subtotal' => $item->subtotal,
            ]);
            $this->assertDatabaseHas('invoice_items', [
                'invoice_id' => $invoiceId, 'so_item_id' => $item->so_item_id,
                'product_code_snapshot' => $item->product_code_snapshot, 'product_name_snapshot' => $item->product_name_snapshot,
                'unit_snapshot' => $item->unit_snapshot, 'quantity' => $item->quantity_ordered,
                'unit_price' => $item->unit_price, 'subtotal' => $item->subtotal,
            ]);
        }
        $invoice = Invoice::findOrFail($invoiceId);
        $lines = DB::table('invoice_items')->where('invoice_id', $invoiceId)->get();
        $this->assertCount($billedItems->count(), $lines);
        $this->assertSame(
            $billedItems->pluck('so_item_id')->sort()->values()->all(),
            $lines->pluck('so_item_id')->sort()->values()->all()
        );
        $storedSubtotal = $lines->reduce(fn (BigDecimal $sum, $line) => $sum->plus($line->subtotal), BigDecimal::zero()->toScale(2));
        $storedTax = $storedSubtotal->multipliedBy($order->tax_rate)->dividedBy(100, 2, RoundingMode::HalfUp);
        $this->assertSame($order->tax_rate, (string) $invoice->tax_rate);
        $this->assertSame((string) $storedSubtotal, (string) $invoice->subtotal);
        $this->assertSame((string) $storedTax, (string) $invoice->tax_amount);
        $this->assertSame((string) $storedSubtotal->plus($storedTax), (string) $invoice->grand_total);
        $this->assertSame((string) $invoice->grand_total, (string) $invoice->total_amount);
    }

    private function quotationItemsAndHistory(Quotation $quotation): array
    {
        $id = $quotation->quotation_id;

        return [
            DB::table('quotation_items')->where('quotation_id', $id)->orderBy('quotation_item_id')
                ->get()->map(fn ($row) => (array) $row)->all(),
            DB::table('transaction_status_history')->where('entity_name', 'QUOTATIONS')
                ->where('entity_id', (string) $id)->orderBy('status_history_id')
                ->get()->map(fn ($row) => (array) $row)->all(),
        ];
    }
}
