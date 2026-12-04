<?php

namespace Tests\Feature\Sales;

use App\Models\Sales\SalesOrder;
use App\Models\User;
use App\Services\Sales\CancelSalesOrderService;
use Database\Seeders\System\OperationPolicySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Tes modul Sales Order (daftar, detail, cetak, pembatalan).
 *
 * CATATAN: BELUM DIJALANKAN. PHPUnit tidak boleh dijalankan sebelum isolasi database testing
 * terbukti aman (lihat PR-INT-08 pada dokumen integrasi Quotation).
 *
 * Fixture SO dibuat langsung lewat DB (bukan lewat konversi) agar tes ini tidak bergantung
 * pada QuotationService; konversi sudah diuji di QuotationWorkflowTest.
 */
class SalesOrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $canCancel;

    private User $canOverride;

    private User $readOnly;

    private User $nobody;

    private int $customerId;

    private int $quotationSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(OperationPolicySeeder::class);

        $this->customerId = DB::table('customers')->insertGetId([
            'customer_code' => 'CUST-SO-001', 'name' => 'PT SO Testing', 'industry_sector' => 'Healthcare',
            'address' => 'Bandung', 'phone' => '0812', 'email' => 'so@test.local', 'is_active' => true,
        ]);

        $this->canCancel = $this->userWith('cancel@test.local', ['sales_orders.read', 'sales_orders.cancel']);
        $this->canOverride = $this->userWith('override@test.local', ['sales_orders.read', 'sales_orders.cancel_override']);
        $this->readOnly = $this->userWith('read@test.local', ['sales_orders.read']);
        $this->nobody = $this->userWith('nobody@test.local', []);
    }

    private function userWith(string $email, array $permissions): User
    {
        $roleId = DB::table('roles')->insertGetId([
            'role_name' => 'Role '.$email, 'description' => 'SO testing', 'is_system_role' => false,
            'is_super_admin' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach ($permissions as $code) {
            $permissionId = DB::table('permissions')->where('permission_code', $code)->value('permission_id')
                ?? DB::table('permissions')->insertGetId([
                    'permission_code' => $code, 'module_code' => explode('.', $code, 2)[0],
                    'operation_code' => explode('.', $code, 2)[1], 'description' => 'Testing '.$code,
                    'is_assignable' => true, 'is_destructive_operation' => false, 'is_active' => true,
                ]);
            DB::table('role_permissions')->insert([
                'role_id' => $roleId, 'permission_id' => $permissionId, 'granted_by' => null, 'granted_at' => now(),
            ]);
        }

        $user = User::create(['name' => $email, 'email' => $email, 'password' => Hash::make('password'), 'is_active' => true]);
        DB::table('user_roles')->insert([
            'user_id' => $user->user_id, 'role_id' => $roleId, 'assigned_by' => null, 'assigned_at' => now(),
        ]);

        return $user->refresh();
    }

    private function makeOrder(string $status = 'Open', ?\DateTimeInterface $createdAt = null): SalesOrder
    {
        $createdAt ??= now();
        $this->quotationSeq++;

        $quotationId = DB::table('quotations')->insertGetId([
            'quotation_number' => 'QT-SO-'.$this->quotationSeq, 'customer_id' => $this->customerId,
            'created_by' => $this->canCancel->user_id, 'quotation_date' => now()->toDateString(),
            'valid_until' => now()->addDays(30)->toDateString(), 'bill_to_name_snapshot' => 'PT SO Testing',
            'contact_phone_snapshot' => '0812', 'attention_snapshot' => 'Purchasing', 'payment_terms_snapshot' => '30 Days',
            'subtotal' => '1000.00', 'tax_rate' => '12.0000', 'tax_amount' => '120.00', 'grand_total' => '1120.00',
            'status' => 'Approved', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $id = DB::table('sales_orders')->insertGetId([
            'so_number' => 'SO-TEST-'.str_pad((string) $this->quotationSeq, 4, '0', STR_PAD_LEFT),
            'customer_id' => $this->customerId, 'quotation_id' => $quotationId, 'created_by' => $this->canCancel->user_id,
            'reference_number' => 'QT-SO-'.$this->quotationSeq, 'sales_name_snapshot' => 'Sales Tester',
            'sold_to_name_snapshot' => 'PT SO Testing', 'sold_to_address_snapshot' => 'Bandung',
            'ship_to_name_snapshot' => 'PT SO Testing', 'contact_phone_snapshot' => '0812', 'attention_snapshot' => 'Purchasing',
            'payment_terms_snapshot' => '30 Days', 'order_date' => now()->toDateString(),
            'delivery_date' => now()->addDays(7)->toDateString(), 'shipment_method' => 'Kurir', 'peripheral_notes' => '',
            'subtotal' => '1000.00', 'discount_amount' => '0.00', 'tax_rate' => '12.0000', 'tax_amount' => '120.00',
            'other_charges' => '0.00', 'total_amount' => '1120.00', 'grand_total' => '1120.00', 'status' => $status,
            'created_at' => $createdAt, 'updated_at' => $createdAt,
        ]);

        return SalesOrder::findOrFail($id);
    }

    // ---- RBAC pada rute -------------------------------------------------------

    public function test_index_requires_sales_orders_read(): void
    {
        $this->actingAs($this->nobody)->get(route('sales-orders.index'))->assertForbidden();
        $this->actingAs($this->readOnly)->get(route('sales-orders.index'))->assertOk();
    }

    public function test_print_requires_sales_orders_read_and_shows_snapshot(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->nobody)->get(route('sales-orders.print', $order))->assertForbidden();
        $this->actingAs($this->readOnly)->get(route('sales-orders.print', $order))
            ->assertOk()->assertSee($order->so_number)->assertSee('PT SO Testing');
    }

    public function test_show_returns_modal_fragment_only_for_ajax(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->readOnly)->get(route('sales-orders.show', $order))
            ->assertRedirect(route('sales-orders.index'));
        $this->actingAs($this->readOnly)->get(route('sales-orders.show', $order), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee($order->so_number);
    }

    // ---- Pembatalan -----------------------------------------------------------

    public function test_cancel_within_grace_period_with_cancel_permission(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->canCancel)
            ->postJson(route('sales-orders.cancel', $order), ['reason' => 'SO duplikat'])
            ->assertOk();

        $this->assertDatabaseHas('sales_orders', [
            'sales_order_id' => $order->sales_order_id, 'status' => 'Cancelled',
            'cancelled_by' => $this->canCancel->user_id, 'cancellation_reason' => 'SO duplikat',
        ]);
        $this->assertDatabaseHas('transaction_status_history', [
            'entity_name' => 'SALES_ORDERS', 'entity_id' => (string) $order->sales_order_id,
            'old_status' => 'Open', 'new_status' => 'Cancelled',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'entity_name' => 'SALES_ORDERS', 'entity_id' => (string) $order->sales_order_id, 'action' => 'CANCEL_SALES_ORDER',
        ]);
    }

    public function test_cancel_requires_reason(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->canCancel)
            ->postJson(route('sales-orders.cancel', $order), ['reason' => ''])
            ->assertStatus(422)->assertJsonValidationErrors('reason');
    }

    public function test_cancel_after_grace_period_needs_cancel_override(): void
    {
        $order = $this->makeOrder('Open', now()->subMinutes(31));

        $this->actingAs($this->canCancel)
            ->postJson(route('sales-orders.cancel', $order), ['reason' => 'Terlambat'])
            ->assertForbidden();
        $this->assertDatabaseHas('sales_orders', ['sales_order_id' => $order->sales_order_id, 'status' => 'Open']);

        $this->actingAs($this->canOverride)
            ->postJson(route('sales-orders.cancel', $order), ['reason' => 'Override resmi'])
            ->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'entity_id' => (string) $order->sales_order_id, 'action' => 'CANCEL_OVERRIDE_SALES_ORDER',
        ]);
    }

    public function test_override_cannot_bypass_posted_goods_issue(): void
    {
        $order = $this->makeOrder('Processing', now()->subHours(2));
        DB::table('goods_issues')->insert([
            'goods_issue_number' => 'GI-TEST-1', 'sales_order_id' => $order->sales_order_id,
            'created_by' => $this->canCancel->user_id, 'created_at' => now(), 'posted_at' => now(), 'status' => 'Posted',
        ]);

        $this->expectException(ValidationException::class);
        app(CancelSalesOrderService::class)->handle($order, $this->canOverride, 'Coba override');
    }

    public function test_completed_or_cancelled_orders_are_not_cancellable(): void
    {
        $service = app(CancelSalesOrderService::class);

        $this->assertNotNull($service->blockedReason($this->makeOrder('Completed')));
        $this->assertNotNull($service->blockedReason($this->makeOrder('Cancelled')));
        $this->assertNull($service->blockedReason($this->makeOrder('Open')));
    }

    public function test_grace_minutes_come_from_operation_policy(): void
    {
        $this->assertSame(30, app(CancelSalesOrderService::class)->graceMinutes());

        DB::table('operation_policies')->where('policy_code', 'SALES_ORDER_CANCEL')->update(['grace_period_minutes' => 5]);
        $this->assertSame(5, app(CancelSalesOrderService::class)->graceMinutes());
    }
}
