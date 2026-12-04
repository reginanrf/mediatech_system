<?php

namespace Tests\Feature\Sales;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuotationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $sales;

    private User $manager;

    private User $unauthorized;

    protected function setUp(): void
    {
        parent::setUp();

        // Disable Vite during automated testing.
        $this->withoutVite();

        $this->createUsersAndPermissions();
    }

    /*
    |--------------------------------------------------------------------------
    | FIXTURE: USERS AND RBAC
    |--------------------------------------------------------------------------
    | INTEGRATION POINT: ROLE MANAGEMENT
    | Menggunakan struktur permission database MEDITECH.
    */

    private function createUsersAndPermissions(): void
    {
        $salesRole = $this->createRole('Sales');
        $managerRole = $this->createRole('Manager');
        $basicRole = $this->createRole('Basic User');

        $this->sales = $this->createUser(
            'Sales Tester',
            'sales-auth@test.local',
            $salesRole
        );

        $this->manager = $this->createUser(
            'Manager Tester',
            'manager-auth@test.local',
            $managerRole
        );

        $this->unauthorized = $this->createUser(
            'Unauthorized Tester',
            'unauthorized@test.local',
            $basicRole
        );

        $salesPermissions = [
            'quotations.read',
            'quotations.create',
            'quotations.update',
            'quotations.soft_delete',
            'quotations.restore',
        ];

        $managerPermissions = [
            'quotations.read',
            'quotations.approve',
        ];

        $this->grantPermissions($salesRole, $salesPermissions);
        $this->grantPermissions($managerRole, $managerPermissions);
    }

    private function createRole(string $name): int
    {
        return DB::table('roles')->insertGetId([
            'role_name' => $name,
            'description' => 'Authorization testing role',
            'is_system_role' => false,
            'is_super_admin' => false,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createUser(
        string $name,
        string $email,
        int $roleId
    ): User {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        DB::table('user_roles')->insert([
            'user_id' => $user->user_id,
            'role_id' => $roleId,
            'assigned_by' => null,
            'assigned_at' => now(),
        ]);

        return $user;
    }

    private function grantPermissions(
        int $roleId,
        array $codes
    ): void {
        foreach ($codes as $code) {
            $parts = explode('.', $code, 2);

            $permission = DB::table('permissions')
                ->where('permission_code', $code)
                ->first();

            if (! $permission) {
                $permissionId = DB::table('permissions')
                    ->insertGetId([
                        'permission_code' => $code,
                        'module_code' => $parts[0],
                        'operation_code' => $parts[1],
                        'description' => 'Authorization test: '.$code,
                        'is_assignable' => true,
                        'is_destructive_operation' => false,
                        'is_active' => true,
                    ]);
            } else {
                $permissionId = $permission->permission_id;
            }

            DB::table('role_permissions')->updateOrInsert(
                [
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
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
    | 1. GUEST ACCESS
    |--------------------------------------------------------------------------
    */

    public function test_guest_cannot_access_quotations(): void
    {
        $response = $this->get(route('quotations.index'));

        $response->assertRedirect(route('login'));
    }

    /*
    |--------------------------------------------------------------------------
    | 2. SALES ACCESS
    |--------------------------------------------------------------------------
    */

    public function test_sales_can_access_quotation_index(): void
    {
        $response = $this->actingAs($this->sales)
            ->get(route('quotations.index'));

        $response->assertOk();
    }

    /*
    |--------------------------------------------------------------------------
    | 3. MANAGER CANNOT CREATE QUOTATION
    |--------------------------------------------------------------------------
    */

    public function test_manager_without_create_permission_gets_403(): void
    {
        $response = $this->actingAs($this->manager)
            ->get(route('quotations.create'));

        $response->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | 4. UNAUTHORIZED USER
    |--------------------------------------------------------------------------
    */

    public function test_user_without_permission_gets_403(): void
    {
        $response = $this->actingAs($this->unauthorized)
            ->get(route('quotations.index'));

        $response->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | 5. INACTIVE USER
    |--------------------------------------------------------------------------
    */

    public function test_inactive_user_cannot_access_quotations(): void
    {
        $this->sales->forceFill([
            'is_active' => false,
        ])->save();

        $response = $this->actingAs($this->sales)
            ->get(route('quotations.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_soft_delete_permission_cannot_delete_draft(): void
    {
        $id = $this->insertDraft();

        $this->actingAs($this->manager)
            ->delete(route('quotations.destroy', $id), ['deletion_reason' => 'Tidak berhak menghapus.'])
            ->assertForbidden();
        $this->assertDatabaseHas('quotations', ['quotation_id' => $id, 'deleted_at' => null]);
    }

    public function test_user_without_restore_permission_cannot_restore_a_trashed_draft(): void
    {
        $id = $this->insertDraft(trashed: true);
        $restoreUrl = route('quotations.restore', $id);

        $this->actingAs($this->manager)->get(route('quotations.trash'))
            ->assertOk()
            ->assertSee('QT-AUTH-0001')
            ->assertSee(route('quotations.show', $id))
            ->assertDontSee($restoreUrl);
        $this->get(route('quotations.show', $id))
            ->assertOk()
            ->assertSee('DI SAMPAH — HANYA BACA')
            ->assertDontSee($restoreUrl);
        $this->post($restoreUrl)->assertForbidden();
        $this->assertSoftDeleted('quotations', ['quotation_id' => $id]);
    }

    public function test_authorized_user_can_delete_and_restore_a_draft_through_http(): void
    {
        $id = $this->insertDraft();
        $this->insertQuotationDetails($id);
        $reason = 'Draft ini tidak digunakan lagi.';
        $restoreUrl = route('quotations.restore', $id);
        $success = 'Quotation QT-AUTH-0001 berhasil dipulihkan ke daftar aktif.';

        $this->actingAs($this->sales)
            ->delete(route('quotations.destroy', $id), ['deletion_reason' => $reason])
            ->assertRedirect(route('quotations.index'));
        $this->assertSoftDeleted('quotations', ['quotation_id' => $id]);
        $items = DB::table('quotation_items')->where('quotation_id', $id)->orderBy('quotation_item_id');
        $history = DB::table('transaction_status_history')->where('entity_name', 'QUOTATIONS')
            ->where('entity_id', (string) $id)->orderBy('status_history_id');
        $beforeItems = $items->get()->map(fn ($row) => (array) $row)->all();
        $beforeHistory = $history->get()->map(fn ($row) => (array) $row)->all();

        $this->travel(11)->days();
        try {
            $this->get(route('quotations.trash'))
                ->assertOk()
                ->assertSee(route('quotations.show', $id))
                ->assertSee($restoreUrl)
                ->assertSee('Recover')
                ->assertSee($reason)
                ->assertSee($this->sales->name)
                ->assertDontSee('Masa pemulihan habis');
            $this->post($restoreUrl)
                ->assertRedirect(route('quotations.index'))
                ->assertSessionHas('quotation_recovery_success', $success);
            $this->get(route('quotations.index'))
                ->assertOk()
                ->assertSee($success)
                ->assertSee('data-modal-url="'.route('quotations.show', $id).'"', false);
            $this->get(route('quotations.trash'))->assertOk()->assertDontSee('QT-AUTH-0001');
            $this->get(route('quotations.print', ['quotation' => $id, 'autoprint' => 1]))
                ->assertOk()
                ->assertViewIs('print.quotations.show');
        } finally {
            $this->travelBack();
        }
        $this->assertDatabaseHas('quotations', ['quotation_id' => $id, 'deleted_at' => null]);
        $this->assertSame($beforeItems, $items->get()->map(fn ($row) => (array) $row)->all());
        $this->assertSame($beforeHistory, $history->get()->map(fn ($row) => (array) $row)->all());
        $this->assertSame(1, DB::table('audit_logs')->where('entity_name', 'QUOTATIONS')
            ->where('entity_id', (string) $id)->where('action', 'RESTORE_QUOTATION')->count());
    }

    public static function trashedStatuses(): array
    {
        return [['Draft'], ['Pending Approval'], ['Approved'], ['Rejected']];
    }

    #[DataProvider('trashedStatuses')]
    public function test_trashed_detail_is_read_only_even_with_all_action_permissions(string $status): void
    {
        $id = $this->insertDraft(trashed: true);
        $this->insertQuotationDetails($id);
        DB::table('quotations')->where('quotation_id', $id)->update(['status' => $status]);
        $roleId = $this->createRole('Quotation Reviewer');
        $reviewer = $this->createUser('Reviewer', 'quotation-reviewer@test.local', $roleId);
        $this->grantPermissions($roleId, [
            'quotations.read', 'quotations.update', 'quotations.approve',
            'quotations.soft_delete', 'quotations.restore', 'sales_orders.create',
        ]);
        $this->actingAs($reviewer);

        foreach ([[], ['X-Requested-With' => 'XMLHttpRequest']] as $headers) {
            $response = $this->get(route('quotations.show', ['quotation' => $id, 'autoprint' => 1]), $headers)
                ->assertOk()
                ->assertViewIs($headers ? 'sales.quotations._modal_detail' : 'sales.quotations.show')
                ->assertSee('DI SAMPAH — HANYA BACA')
                ->assertSee('QT-AUTH-0001')
                ->assertSee('Status: '.$status)
                ->assertSee('Customer Testing')
                ->assertSee('Alamat snapshot Bandung')
                ->assertSee('0800000000')
                ->assertSee('30 hari')
                ->assertSee('Tanggal dihapus')
                ->assertSee('Draft lama.')
                ->assertSee('Sales Tester')
                ->assertSee('Produk snapshot')
                ->assertDontSee('Produk master saat ini')
                ->assertSee('2 Unit')
                ->assertSee('Rp50,00')
                ->assertSee('Rp111,00')
                ->assertSee('Catatan snapshot.')
                ->assertSee('Histori sebelum penghapusan.');

            foreach (['print', 'edit', 'submit', 'decide', 'convert'] as $action) {
                $response->assertDontSee(route('quotations.'.$action, $id));
            }
            $response->assertDontSee('action="'.route('quotations.destroy', $id).'"', false)
                ->assertDontSee('window.print', false);

            if ($status === 'Draft') {
                $response->assertSee(route('quotations.restore', $id))->assertSee('Recover');
            } else {
                $response->assertDontSee(route('quotations.restore', $id));
            }
        }
    }

    public function test_trash_detail_requires_read_permission(): void
    {
        $id = $this->insertDraft(trashed: true);

        $this->actingAs($this->unauthorized)->get(route('quotations.show', $id))->assertForbidden();
    }

    public function test_print_url_is_unavailable_for_trash_with_or_without_autoprint(): void
    {
        $id = $this->insertDraft(trashed: true);
        $this->actingAs($this->sales);

        $this->get(route('quotations.print', $id))->assertNotFound();
        $this->get(route('quotations.print', ['quotation' => $id, 'autoprint' => 1]))->assertNotFound();
    }

    public function test_active_quotation_keeps_the_print_view_and_autoprint(): void
    {
        $id = $this->insertDraft();
        $this->insertQuotationDetails($id);
        $this->actingAs($this->sales);

        $this->get(route('quotations.show', $id))
            ->assertOk()
            ->assertSee(route('quotations.print', $id))
            ->assertSee(route('quotations.edit', $id))
            ->assertSee(route('quotations.submit', $id))
            ->assertSee('action="'.route('quotations.destroy', $id).'"', false)
            ->assertDontSee(route('quotations.restore', $id));

        foreach ([[], ['autoprint' => 1]] as $query) {
            $this->get(route('quotations.print', ['quotation' => $id, ...$query]))
                ->assertOk()
                ->assertViewIs('print.quotations.show')
                ->assertSee('QT-AUTH-0001')
                ->assertSee('Produk snapshot')
                ->assertSee("has('autoprint')", false);
        }
    }

    public function test_restore_only_user_receives_confirmation_without_document_data_or_redirect(): void
    {
        $id = $this->insertDraft(trashed: true);
        $roleId = $this->createRole('Quotation Restore Only');
        $restorer = $this->createUser('Restorer', 'quotation-restorer@test.local', $roleId);
        $this->grantPermissions($roleId, ['quotations.restore']);
        $this->assertFalse($restorer->can('quotations.read'));

        $this->actingAs($restorer)->post(route('quotations.restore', $id))
            ->assertOk()
            ->assertHeaderMissing('Location')
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertContent('Quotation berhasil dipulihkan.');

        $this->assertDatabaseHas('quotations', ['quotation_id' => $id, 'deleted_at' => null]);
    }

    public function test_trashed_non_draft_remains_readable_but_cannot_be_recovered(): void
    {
        $id = $this->insertDraft(trashed: true);
        DB::table('quotations')->where('quotation_id', $id)->update(['status' => 'Approved']);
        $restoreUrl = route('quotations.restore', $id);
        $this->actingAs($this->sales)->get(route('quotations.trash'))
            ->assertOk()
            ->assertSee(route('quotations.show', $id))
            ->assertSee('Perlu pemeriksaan')
            ->assertDontSee($restoreUrl);

        $this->postJson($restoreUrl)->assertUnprocessable()->assertJsonValidationErrors('quotation');
        $this->assertSoftDeleted('quotations', ['quotation_id' => $id, 'status' => 'Approved']);
        $this->assertDatabaseMissing('audit_logs', [
            'entity_name' => 'QUOTATIONS', 'entity_id' => (string) $id, 'action' => 'RESTORE_QUOTATION',
        ]);
    }

    public function test_legacy_permanent_delete_permission_does_not_open_a_delete_path(): void
    {
        $id = $this->insertDraft();
        $roleId = $this->createRole('Legacy Quotation Delete');
        $legacyUser = $this->createUser('Legacy User', 'legacy-quotation@test.local', $roleId);
        $this->grantPermissions($roleId, ['quotations.permanent_delete', 'quotations.read']);
        $this->assertTrue($legacyUser->can('quotations.permanent_delete'));

        $this->actingAs($legacyUser)
            ->delete(route('quotations.destroy', $id), ['deletion_reason' => 'Tidak ada jalur purge.'])
            ->assertForbidden();
        $this->delete(route('quotations.show', $id).'/permanent-delete')->assertNotFound();
        $this->assertDatabaseHas('quotations', ['quotation_id' => $id, 'deleted_at' => null]);

        $deleteRoutes = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'quotations.')
                && in_array('DELETE', $route->methods(), true))
            ->map(fn ($route) => $route->getName())->values()->all();
        $this->assertSame(['quotations.destroy'], $deleteRoutes);
    }

    private function insertDraft(bool $trashed = false): int
    {
        $customerId = DB::table('customers')->insertGetId([
            'customer_code' => 'CUST-AUTH-001',
            'name' => 'Customer Testing',
            'industry_sector' => 'Healthcare',
            'address' => 'Bandung',
            'phone' => '0800000000',
            'email' => 'customer-auth@test.local',
        ]);

        return DB::table('quotations')->insertGetId([
            'quotation_number' => 'QT-AUTH-0001',
            'customer_id' => $customerId,
            'created_by' => $this->sales->user_id,
            'quotation_date' => now()->toDateString(),
            'valid_until' => now()->addDays(30)->toDateString(),
            'bill_to_name_snapshot' => 'Customer Testing',
            'bill_to_address_snapshot' => 'Alamat snapshot Bandung',
            'contact_phone_snapshot' => '0800000000',
            'attention_snapshot' => 'Purchasing',
            'payment_terms_snapshot' => '30 hari',
            'subtotal' => '100.00',
            'tax_rate' => '11.0000',
            'tax_amount' => '11.00',
            'grand_total' => '111.00',
            'notes' => 'Catatan snapshot.',
            'status' => 'Draft',
            'deleted_at' => $trashed ? now()->subDays(11) : null,
            'deleted_by' => $trashed ? $this->sales->user_id : null,
            'deletion_reason' => $trashed ? 'Draft lama.' : null,
        ]);
    }

    private function insertQuotationDetails(int $quotationId): void
    {
        $categoryId = DB::table('product_categories')->insertGetId([
            'category_code' => 'CAT-ARCHIVE', 'category_name' => 'Archive Fixture',
        ]);
        $productId = DB::table('products')->insertGetId([
            'sku' => 'MASTER-ARCHIVE',
            'product_name' => 'Produk master saat ini',
            'category_id' => $categoryId,
            'product_type' => 'Barang',
            'unit' => 'Unit',
            'selling_price' => '9000.00',
            'purchase_price' => '3000.00',
            'min_stock' => 0,
        ]);
        DB::table('quotation_items')->insert([
            'quotation_id' => $quotationId,
            'product_id' => $productId,
            'product_code_snapshot' => 'Q-SNAPSHOT',
            'product_name_snapshot' => 'Produk snapshot',
            'unit_snapshot' => 'Unit',
            'quantity' => 2,
            'unit_price' => '50.00',
            'unit_cost_snapshot' => '20.00',
            'subtotal' => '100.00',
        ]);
        DB::table('transaction_status_history')->insert([
            'entity_name' => 'QUOTATIONS',
            'entity_id' => (string) $quotationId,
            'old_status' => '',
            'new_status' => 'Draft',
            'changed_by' => $this->sales->user_id,
            'changed_at' => now()->subDays(12),
            'reason' => 'Histori sebelum penghapusan.',
            'request_id' => 'archive-authorization-fixture',
        ]);
    }
}
