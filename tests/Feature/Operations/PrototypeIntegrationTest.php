<?php

namespace Tests\Feature\Operations;

use App\Models\Sales\CustomerPurchaseOrder;
use App\Models\Sales\Quotation;
use App\Models\Sales\SalesOrder;
use App\Models\Sales\SalesOrderItem;
use App\Models\User;
use App\Services\Finance\OrderProfitQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class PrototypeIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->actingAs(User::where('email', 'mirachel@meditech.co.id')->firstOrFail());
    }

    #[Group('smoke')]
    #[Group('e2e')]
    public function test_seeded_operational_pages_render_from_the_internal_domain(): void
    {
        foreach (['dashboard', 'quotations.index', 'customer-pos.index', 'sales-orders.index', 'invoices.index',
            'payments.index', 'cash-flow.index', 'petty-cash.index', 'profit.index', 'commissions.index',
            'supplier-pos.index', 'goods-receipts.index', 'inventory.index', 'delivery-notes.index', 'master-data.index',
            'admin.users.index', 'admin.roles.index', 'app-settings.index', 'cms.pages.index', 'admin.audit-logs.index', 'guide.index'] as $name) {
            $response = $this->followingRedirects()->get(route($name));
            $this->assertSame(200, $response->getStatusCode(), $name);
            $response->assertSee('aria-label="Menu aplikasi"', false);
        }
    }

    public function test_document_forms_have_their_own_authenticated_pages(): void
    {
        foreach (['customer-pos.create', 'supplier-pos.create', 'goods-receipts.create', 'commissions.create', 'inventory.goods-in.create', 'inventory.goods-out.create', 'delivery-notes.create'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('<form', false);
        }
        $this->get(route('cms.pages.edit', 'home'))->assertOk();
        $this->get(route('workspace.search', ['q' => 'INV']))->assertOk();
    }

    public function test_customer_po_prints_its_registration_and_links_the_private_original_when_available(): void
    {
        $disk = Storage::fake('local');
        $quotation = Quotation::firstOrFail();
        $po = CustomerPurchaseOrder::create([
            'po_number' => 'PO-TEST-REG', 'quotation_id' => $quotation->getKey(), 'received_date' => today(),
            'attachment_path' => 'customer-po/original.pdf', 'attachment_original_name' => 'Commande originale.pdf',
            'attachment_size' => 10, 'attachment_mime' => 'application/pdf', 'created_by' => auth()->id(),
        ]);
        $this->get(route('customer-pos.index'))->assertSee(route('customer-pos.print', $po));
        $this->get(route('customer-pos.print', $po))->assertOk()->assertSee('REGISTRASI CUSTOMER PO')
            ->assertSee($po->po_number)->assertSee($quotation->quotation_number)->assertSee('Commande originale.pdf')
            ->assertSee('Lampiran PO asli belum tersedia.')->assertDontSee(route('customer-pos.attachment', $po));
        $disk->put($po->attachment_path, 'test attachment');
        $this->get(route('customer-pos.print', $po))->assertOk()->assertSee(route('customer-pos.attachment', $po))
            ->assertDontSee('Lampiran PO asli belum tersedia.');
    }

    public function test_installments_reconcile_to_the_sales_order_and_cannot_mix_modes(): void
    {
        $so = SalesOrder::factory()->create(['subtotal' => '1000.00', 'discount_amount' => '0.00', 'tax_rate' => '12', 'tax_amount' => '120.00', 'other_charges' => '0.00', 'grand_total' => '1120.00']);
        $item = SalesOrderItem::factory()->create(['sales_order_id' => $so->getKey()]);
        $data = ['invoice_type' => 'Termin', 'sales_order_id' => $so->getKey(), 'invoice_date' => today()->toDateString(), 'due_date' => today()->addWeek()->toDateString()];
        $this->post(route('invoices.store'), $data + ['installment_percent' => '33.33'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('invoices', ['sales_order_id' => $so->getKey(), 'installment_percent' => '33.33', 'grand_total' => '373.30']);
        $this->post(route('invoices.store'), array_merge($data, ['invoice_type' => 'Barang keluar', 'items' => [['so_item_id' => $item->getKey(), 'quantity' => 1]]]))->assertSessionHasErrors('invoice_type');
        $this->post(route('invoices.store'), $data + ['installment_percent' => '80'])->assertSessionHasErrors('installment_percent');
        $this->post(route('invoices.store'), $data + ['installment_percent' => '66.67'])->assertSessionHasNoErrors();
        $invoice = DB::table('invoices')->where('sales_order_id', $so->getKey())->orderBy('invoice_id')->first();
        $this->get(route('invoices.print', $invoice->invoice_id))->assertOk()->assertSee('Dasar perhitungan termin')
            ->assertSee('33,33%')->assertSee('Rp373,30')->assertSee('Cetak / Simpan PDF');
        $this->assertEquals(1120, DB::table('invoices')->where('sales_order_id', $so->getKey())->sum('grand_total'));
    }

    public function test_only_authorized_roles_can_change_the_default_tax(): void
    {
        $this->actingAs(User::where('email', 'rafli@meditech.co.id')->firstOrFail());
        $this->get(route('app-settings.index'))->assertOk();
        $this->put(route('app-settings.update'), ['tax_rate' => '7.5'])->assertForbidden();
        $this->actingAs(User::where('email', 'regina@meditech.co.id')->firstOrFail());
        $this->put(route('app-settings.update'), ['tax_rate' => '7.5'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('company_document_settings', ['document_type' => 'quotation', 'default_tax_rate' => 7.5]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'UPDATE_TAX', 'entity_name' => 'APP_SETTINGS']);
    }

    public function test_posting_petty_cash_twice_creates_one_cash_flow_entry(): void
    {
        $data = ['transaction_type' => 'Pengeluaran', 'category' => 'Transportasi', 'description' => 'Uji posting petty cash',
            'transaction_date' => today()->toDateString(), 'amount' => 150000, 'payment_method' => 'Tunai'];
        $this->post(route('petty-cash.store'), $data)->assertSessionHasNoErrors();
        $id = DB::table('petty_cash_transactions')->where('description', $data['description'])->value('petty_cash_id');
        $this->put(route('petty-cash.update', $id), [...$data, 'amount' => 170000])->assertSessionHasNoErrors();
        $this->post(route('petty-cash.post', $id))->assertSessionHasNoErrors();
        $this->post(route('petty-cash.post', $id))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cash_transactions', ['petty_cash_id' => $id, 'amount' => 170000, 'transaction_type' => 'Cash Out']);
        $this->assertSame(1, DB::table('cash_transactions')->where('petty_cash_id', $id)->count());
        $this->delete(route('petty-cash.destroy', $id), ['reason' => 'Uji'])->assertSessionHasErrors('status');
    }

    public function test_receiving_multiple_po_lines_posts_available_stock_and_defers_serials(): void
    {
        $products = DB::table('products')->whereIn('sku', ['PRD-001', 'PRD-011'])->pluck('product_id', 'sku');
        $this->post(route('supplier-pos.store'), ['supplier_name' => 'Supplier batch', 'items' => [
            ['description' => 'Serial', 'quantity' => 1, 'product_id' => $products['PRD-001'], 'unit_cost' => 101],
            ['description' => 'Tanpa serial', 'quantity' => 2, 'product_id' => $products['PRD-011'], 'unit_cost' => 9],
        ]])->assertSessionHasNoErrors();
        $po = DB::table('supplier_purchase_orders')->where('supplier_name', 'Supplier batch')->value('id');
        $this->patch(route('supplier-pos.update', $po), ['status' => 'Sent'])->assertSessionHasNoErrors();
        $items = DB::table('supplier_purchase_order_items')->where('supplier_po_id', $po)->orderBy('id')->get()
            ->map(fn ($i) => ['line_id' => $i->id, 'product_id' => $i->product_id, 'quantity' => $i->quantity])->all();
        $data = ['request_key' => (string) Str::uuid(), 'supplier_po_id' => $po, 'warehouse_id' => DB::table('warehouses')->value('warehouse_id'),
            'receipt_date' => '2026-01-02', 'items' => $items];
        $this->post(route('goods-receipts.order.store'), $data)->assertSessionHasNoErrors();
        $this->post(route('goods-receipts.order.store'), $data)->assertSessionHasNoErrors();
        $receiptItems = DB::table('goods_receipt_items')->whereIn('supplier_po_item_id', array_column($items, 'line_id'))->orderBy('receipt_item_id')->get();
        $this->assertCount(2, $receiptItems);
        $this->assertCount(1, $receiptItems->pluck('receipt_id')->unique());
        $receiptId = $receiptItems->first()->receipt_id;
        $this->assertTrue(DB::table('goods_receipts')->where('receipt_id', $receiptId)->where('status', 'Draft')->whereDate('receipt_date', '2026-01-02')->exists());
        $this->assertDatabaseHas('stock_movements', ['receipt_item_id' => $receiptItems->last()->receipt_item_id, 'quantity' => 2]);
        $this->post(route('goods-receipts.serials', $receiptId), ['receipt_item_id' => $receiptItems->first()->receipt_item_id, 'serial_text' => 'BATCH-001'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('goods_receipts', ['receipt_id' => $receiptId, 'status' => 'Posted']);
    }

    public function test_warehouse_registers_serials_before_stock_can_be_issued(): void
    {
        $product = DB::table('products')->where('sku', 'PRD-001')->value('product_id');
        $warehouse = DB::table('warehouses')->value('warehouse_id');
        $data = ['supplier_name' => 'Supplier serial', 'items' => [['description' => 'Desktop', 'quantity' => 1, 'unit_cost' => 100]]];
        $this->post(route('supplier-pos.store'), $data)->assertSessionHasNoErrors();
        $po = DB::table('supplier_purchase_orders')->where('supplier_name', $data['supplier_name'])->value('id');
        $data['items'][0]['unit_cost'] = 90;
        $this->put(route('supplier-pos.draft.update', $po), $data)->assertSessionHasNoErrors();
        $this->patch(route('supplier-pos.update', $po), ['status' => 'Sent'])->assertSessionHasNoErrors();
        $line = DB::table('supplier_purchase_order_items')->where('supplier_po_id', $po)->first();
        $this->post(route('goods-receipts.store'), ['product_id' => $product, 'warehouse_id' => $warehouse, 'quantity' => 1,
            'await_serials' => 1, 'supplier_po_item_id' => $line->id, 'request_key' => (string) Str::uuid()])->assertSessionHasNoErrors();
        $item = DB::table('goods_receipt_items')->where('supplier_po_item_id', $line->id)->first();
        $this->assertDatabaseHas('goods_receipts', ['receipt_id' => $item->receipt_id, 'status' => 'Draft']);
        $this->assertDatabaseMissing('stock_movements', ['receipt_item_id' => $item->receipt_item_id]);
        $this->post(route('goods-receipts.serials', $item->receipt_id), ['serial_text' => 'SERIAL-TEST-001'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('goods_receipts', ['receipt_id' => $item->receipt_id, 'status' => 'Posted']);
        $this->assertDatabaseHas('stock_movements', ['receipt_item_id' => $item->receipt_item_id, 'quantity' => 1]);
        $this->assertDatabaseHas('product_serials', ['serial_number' => 'SERIAL-TEST-001', 'warehouse_id' => $warehouse]);
        $this->put(route('supplier-pos.draft.update', $po), $data)->assertSessionHasErrors('status');
    }

    public function test_supplier_order_is_received_partially_and_retries_do_not_duplicate_stock(): void
    {
        $so = SalesOrder::factory()->create(['grand_total' => '1000.00']);
        $item = SalesOrderItem::factory()->create(['sales_order_id' => $so->getKey(), 'product_id' => null, 'product_code_snapshot' => null,
            'item_kind_snapshot' => 'Barang', 'quantity_ordered' => 3]);
        $profit = fn () => app(OrderProfitQuery::class)->orders()->where('s.sales_order_id', $so->getKey())->first();
        $this->post(route('supplier-pos.store'), ['supplier_name' => 'Supplier uji', 'sales_order_id' => $so->getKey(), 'items' => [
            ['so_item_id' => $item->getKey(), 'description' => 'CCTV', 'quantity' => 3, 'unit_cost' => '120.50'],
        ]])->assertSessionHasNoErrors();
        $order = DB::table('supplier_purchase_orders')->where('supplier_name', 'Supplier uji')->first();
        $this->assertNull($profit()->estimated_profit);
        $this->patch(route('supplier-pos.update', $order->id), ['status' => 'Sent'])->assertSessionHasNoErrors();
        $line = DB::table('supplier_purchase_order_items')->where('supplier_po_id', $order->id)->first();
        $payload = ['supplier_po_item_id' => $line->id, 'product_id' => DB::table('products')->where('sku', 'PRD-011')->value('product_id'),
            'warehouse_id' => DB::table('warehouses')->value('warehouse_id'), 'quantity' => 2, 'request_key' => (string) Str::uuid()];
        $this->post(route('goods-receipts.store'), $payload)->assertSessionHasNoErrors();
        $this->post(route('goods-receipts.store'), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('supplier_purchase_orders', ['id' => $order->id, 'status' => 'Partially Received']);
        $this->assertSame(1, DB::table('goods_receipt_items')->where('supplier_po_item_id', $line->id)->count());
        $this->assertDatabaseHas('goods_receipt_items', ['supplier_po_item_id' => $line->id, 'unit_cost' => '120.50', 'quantity_received' => 2]);
        $payload['request_key'] = (string) Str::uuid();
        $this->post(route('goods-receipts.store'), $payload)->assertSessionHasErrors('supplier_po_item_id');
        $payload['quantity'] = 1;
        $this->post(route('goods-receipts.store'), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('supplier_purchase_orders', ['id' => $order->id, 'status' => 'Completed']);
        $this->assertEquals(638.5, $profit()->estimated_profit);
        $this->assertNull($profit()->received_profit);
        $this->assertEquals($payload['product_id'], $item->fresh()->product_id);
        $sources = DB::table('goods_receipt_items')->where('supplier_po_item_id', $line->id)->orderBy('receipt_item_id')->get();
        foreach ($sources as $source) {
            $delivery = ['request_key' => (string) Str::uuid(), 'sales_order_id' => $so->getKey(), 'items' => [[
                'so_item_id' => $item->getKey(), 'quantity' => (int) $source->quantity_received, 'warehouse_id' => $payload['warehouse_id'],
                'source_receipt_item_id' => $source->receipt_item_id, 'serial_ids' => [],
            ]]];
            $delivery += ['supplier_po_id' => $order->id, 'recipient' => 'PIC Customer', 'delivery_date' => today()->toDateString()];
            $this->postJson(route('delivery-notes.store'), $delivery)->assertCreated();
            $this->postJson(route('delivery-notes.store'), $delivery)->assertOk();
        }
        $this->assertEquals(638.5, $profit()->received_profit);
        $this->assertSame('Completed', $so->fresh()->status);
        $this->assertDatabaseHas('goods_issues', ['supplier_po_id' => $order->id, 'recipient' => 'PIC Customer']);
        $this->get(route('goods-receipts.show', $sources->first()->receipt_id))->assertOk();
        $this->get(route('supplier-pos.show', $order->id))->assertOk();
        $this->get(route('supplier-pos.print', $order->id))->assertOk()->assertSee('Supplier uji')
            ->assertSee('Rp361,50')->assertSee('TOTAL PEMBELIAN');
        $this->get(route('goods-receipts.print', $sources->first()->receipt_id))->assertOk()->assertSee('Rp120,50');
        foreach ($sources as $source) {
            $id = DB::table('goods_issue_items')->where('source_receipt_item_id', $source->receipt_item_id)->value('goods_issue_id');
            $this->get(route('goods-receipts.delivery-notes', $source->receipt_id))->assertRedirect(route('delivery-notes.print', $id));
            $this->get(route('delivery-notes.print', $id))->assertOk()->assertSee('PIC Customer')
                ->assertSee('TOTAL DISERAHKAN')->assertDontSee('Rp120,50');
        }
        DB::table('goods_issues')->where('goods_issue_id', $id)->update(['status' => 'Reversed']);
        $this->get(route('delivery-notes.print', $id))->assertNotFound();
        $this->get(route('goods-receipts.delivery-notes', $sources->last()->receipt_id))->assertOk()->assertSee('Belum ada Delivery Note');
    }
}
