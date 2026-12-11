<?php

namespace Tests\Feature\Finance;

use App\Models\Finance\CashTransaction;
use App\Models\Finance\PettyCashTransaction;
use App\Models\User;
use App\Services\Finance\RecordPaymentService;
use App\Services\Finance\RejectPaymentService;
use App\Services\Finance\ValidatePaymentService;
use App\Services\Sales\InvoiceQueryService;
use Database\Seeders\System\PermissionSeeder;
use Database\Seeders\System\RolePermissionSeeder;
use Database\Seeders\System\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinanceCorrectionTest extends TestCase
{
    use RefreshDatabase;

    private const HOST = 'http://app.meditech.local';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
    }

    private function user(string $email, string $role): User
    {
        $userId = DB::table('users')->insertGetId([
            'name' => $role,
            'email' => $email,
            'password' => Hash::make('password'),
            'is_active' => true,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ], 'user_id');
        DB::table('user_roles')->insert([
            'user_id' => $userId,
            'role_id' => (int) DB::table('roles')->where('role_name', $role)->value('role_id'),
            'assigned_by' => null,
            'assigned_at' => now(),
        ]);

        return User::findOrFail($userId);
    }

    public function test_expense_is_shown_with_a_minus_and_summary_label_matches_all_periods(): void
    {
        $user = $this->user('finance-sign@test.local', 'Finance');
        PettyCashTransaction::create([
            'transaction_number' => 'PC-SIGN-1',
            'transaction_date' => now()->subMonth(),
            'transaction_type' => 'Pengeluaran',
            'category' => 'ATK',
            'description' => 'Kertas',
            'amount' => 35,
            'payment_method' => 'Tunai',
            'recorded_by' => $user->user_id,
            'status' => 'Posted',
            'created_at' => now(),
            'updated_at' => now(),
            'proof_file_path' => '',
        ]);
        PettyCashTransaction::create([
            'transaction_number' => 'PC-SIGN-2',
            'transaction_date' => now(),
            'transaction_type' => 'Pemasukan',
            'category' => 'Top up',
            'description' => 'Isi kas',
            'amount' => 200,
            'payment_method' => 'Tunai',
            'recorded_by' => $user->user_id,
            'status' => 'Posted',
            'created_at' => now(),
            'updated_at' => now(),
            'proof_file_path' => '',
        ]);

        $this->actingAs($user)->get(self::HOST.'/petty-cash')
            ->assertOk()
            ->assertSee('Semua periode')
            ->assertSee('− 35,00')
            ->assertSee('+ 200,00')
            ->assertSee('165,00');
    }

    public function test_deleted_bank_account_cannot_be_used_for_petty_cash(): void
    {
        $user = $this->user('finance-bank@test.local', 'Finance');
        $bankId = DB::table('bank_accounts')->insertGetId([
            'account_code' => 'BNK-DEL',
            'bank_name' => 'BCA',
            'account_holder' => 'PT Meditech',
            'account_number' => '999',
            'purpose' => 'Operasional',
            'is_active' => true,
            'deleted_at' => now(),
            'deleted_by' => $user->user_id,
        ], 'bank_account_id');

        $this->actingAs($user)->get(self::HOST.'/petty-cash/create')
            ->assertOk()
            ->assertDontSee('BNK-DEL');

        $this->actingAs($user)->post(self::HOST.'/petty-cash', [
            'transaction_type' => 'Pengeluaran',
            'category' => 'Uji',
            'transaction_date' => now()->toDateString(),
            'amount' => 95,
            'description' => 'Tidak boleh tersimpan',
            'payment_method' => 'Transfer bank',
            'bank_account_id' => $bankId,
        ])->assertSessionHasErrors('bank_account_id');
    }

    public function test_finance_manager_can_restore_and_super_admin_can_permanently_delete(): void
    {
        $manager = $this->user('fm@test.local', 'Finance Manager/Director');
        $admin = $this->user('sa@test.local', 'Super Admin');
        $tx = PettyCashTransaction::create([
            'transaction_number' => 'PC-TRASH-1',
            'transaction_date' => now()->subDay(),
            'transaction_type' => 'Pengeluaran',
            'category' => 'Uji',
            'description' => 'Sampah',
            'amount' => 10,
            'payment_method' => 'Tunai',
            'recorded_by' => $manager->user_id,
            'status' => 'Draft',
            'created_at' => now()->subDay(),
            'updated_at' => now(),
            'deleted_at' => now()->subDay(),
            'deleted_by' => $manager->user_id,
            'deletion_reason' => 'Salah input',
            'proof_file_path' => '',
        ]);

        $this->actingAs($manager)->post(self::HOST.'/petty-cash/'.$tx->petty_cash_id.'/restore')
            ->assertRedirect();
        $this->assertNull($tx->fresh()->deleted_at);

        $tx->update([
            'deleted_at' => now()->subDays(20),
            'deleted_by' => $admin->user_id,
            'deletion_reason' => 'Hapus uji',
        ]);

        $this->actingAs($admin)->delete(self::HOST.'/petty-cash/'.$tx->petty_cash_id.'/permanent', [
            'reason' => 'Masa simpan sudah lewat',
        ])->assertRedirect();

        $this->assertDatabaseMissing('petty_cash_transactions', ['petty_cash_id' => $tx->petty_cash_id]);
    }

    public function test_petty_cash_proof_can_be_opened_from_detail(): void
    {
        Storage::fake('local');
        $user = $this->user('finance-proof@test.local', 'Finance');
        $path = UploadedFile::fake()->image('nota.png')->store('petty-cash-proofs', 'local');
        $tx = PettyCashTransaction::create([
            'transaction_number' => 'PC-PROOF-1',
            'transaction_date' => now(),
            'transaction_type' => 'Pengeluaran',
            'category' => 'Uji',
            'description' => 'Nota',
            'amount' => 95,
            'payment_method' => 'Tunai',
            'recorded_by' => $user->user_id,
            'status' => 'Draft',
            'created_at' => now(),
            'updated_at' => now(),
            'proof_file_path' => $path,
        ]);

        $this->actingAs($user)->get(self::HOST.'/petty-cash/'.$tx->petty_cash_id)
            ->assertOk()
            ->assertSee('Lihat atau unduh bukti');
        $this->actingAs($user)->get(self::HOST.'/petty-cash/'.$tx->petty_cash_id.'/proof')
            ->assertOk();
    }

    public function test_cash_flow_export_lists_each_transaction_once_with_reference_and_minus(): void
    {
        $user = $this->user('finance-export@test.local', 'Finance');
        $paymentId = DB::table('payments')->insertGetId([
            'payment_number' => 'PAY-2026-777',
            'payment_date' => now()->subYear()->toDateString(),
            'amount' => 10,
            'payment_method' => 'Tunai',
            'reference_number' => 'REF-OLDEST',
            'recorded_by' => $user->user_id,
            'status' => 'Validated',
        ], 'payment_id');
        CashTransaction::create([
            'transaction_number' => 'CSH-OLDEST',
            'transaction_date' => now()->subYear(),
            'transaction_type' => 'Cash In',
            'source_type' => 'PAYMENT',
            'category' => 'Pembayaran customer',
            'description' => 'Tertua',
            'amount' => 10,
            'payment_id' => $paymentId,
            'recorded_by' => $user->user_id,
            'status' => 'Posted',
        ]);

        $petty = PettyCashTransaction::create([
            'transaction_number' => 'PC-OUT-1',
            'transaction_date' => now(),
            'transaction_type' => 'Pengeluaran',
            'category' => 'Operasional',
            'description' => 'Keluar',
            'amount' => 95,
            'payment_method' => 'Tunai',
            'recorded_by' => $user->user_id,
            'status' => 'Posted',
            'created_at' => now(),
            'updated_at' => now(),
            'proof_file_path' => '',
        ]);
        CashTransaction::create([
            'transaction_number' => 'CSH-OUT',
            'transaction_date' => now(),
            'transaction_type' => 'Cash Out',
            'source_type' => 'PETTY_CASH',
            'category' => 'Operasional',
            'description' => 'Keluar',
            'amount' => 95,
            'petty_cash_id' => $petty->petty_cash_id,
            'recorded_by' => $user->user_id,
            'status' => 'Posted',
        ]);

        for ($i = 1; $i <= 500; $i++) {
            $id = DB::table('payments')->insertGetId([
                'payment_number' => 'PAY-BULK-'.$i,
                'payment_date' => now()->toDateString(),
                'amount' => 1,
                'payment_method' => 'Tunai',
                'reference_number' => 'BULK-'.$i,
                'recorded_by' => $user->user_id,
                'status' => 'Validated',
            ], 'payment_id');
            DB::table('cash_transactions')->insert([
                'transaction_number' => 'CSH-BULK-'.$i,
                'transaction_date' => now(),
                'transaction_type' => 'Cash In',
                'source_type' => 'PAYMENT',
                'category' => 'Pembayaran customer',
                'description' => 'Bulk',
                'amount' => 1,
                'payment_id' => $id,
                'recorded_by' => $user->user_id,
                'status' => 'Posted',
            ]);
        }

        $csv = $this->actingAs($user)->get(self::HOST.'/cash-flow/export')->assertOk()->streamedContent();
        $lines = array_values(array_filter(preg_split('/\r\n|\n|\r/', trim($csv))));
        $numbers = [];
        foreach (array_slice($lines, 1) as $line) {
            $numbers[] = str_getcsv($line)[0];
        }

        $this->assertCount(502, $numbers);
        $this->assertSame($numbers, array_unique($numbers));
        $this->assertContains('CSH-OLDEST', $numbers);
        $this->assertStringContainsString('PAY-2026-777', $csv);
        $this->assertStringContainsString('PC-OUT-1', $csv);
        $this->assertStringContainsString('− 95,00', $csv);
    }

    public function test_identical_payment_is_stored_once_and_rejection_does_not_create_cash_in(): void
    {
        $user = $this->user('finance-pay@test.local', 'Finance');
        $invoiceId = $this->invoice($user, '249.85', now()->addDays(7)->toDateString());
        $bankId = DB::table('bank_accounts')->insertGetId([
            'account_code' => 'BNK-PAY',
            'bank_name' => 'BCA',
            'account_holder' => 'PT Meditech',
            'account_number' => '1234567890',
            'purpose' => 'Operasional',
            'is_active' => true,
        ], 'bank_account_id');

        $payload = [
            'invoice_id' => $invoiceId,
            'amount' => '100.00',
            'payment_date' => now()->toDateString(),
            'payment_method' => 'Transfer bank',
            'bank_account_id' => $bankId,
            'reference_number' => 'TRF-SAME-1',
        ];

        $service = app(RecordPaymentService::class);
        $first = $service->handle($payload, $user);
        $second = $service->handle($payload, $user);

        $this->assertSame($first->payment_id, $second->payment_id);
        $this->assertFalse($second->wasRecentlyCreated);
        $this->assertSame(1, DB::table('payments')->count());

        $full = $service->handle([
            ...$payload,
            'amount' => '149.85',
            'reference_number' => 'TRF-REST',
        ], $user);
        $this->assertNotSame($first->payment_id, $full->payment_id);

        app(ValidatePaymentService::class)->handle($first, $user);
        $this->assertSame(1, CashTransaction::query()->where('payment_id', $first->payment_id)->count());
        $this->assertSame('Partially Paid', DB::table('invoices')->where('invoice_id', $invoiceId)->value('status'));

        app(RejectPaymentService::class)->handle($full, $user, 'Bukti transfer tidak sesuai.');
        $this->assertSame('Rejected', $full->fresh()->status->value);
        $this->assertSame(0, CashTransaction::query()->where('payment_id', $full->payment_id)->count());
        $this->assertSame('Partially Paid', DB::table('invoices')->where('invoice_id', $invoiceId)->value('status'));
    }

    public function test_overdue_invoice_status_is_refreshed_from_due_date(): void
    {
        $user = $this->user('finance-overdue@test.local', 'Finance');
        $invoiceId = $this->invoice($user, '200.00', now()->subDay()->toDateString());

        app(InvoiceQueryService::class)->syncStatuses();

        $this->assertSame('Overdue', DB::table('invoices')->where('invoice_id', $invoiceId)->value('status'));
    }

    private function invoice(User $user, string $grandTotal, string $dueDate): int
    {
        $customerId = DB::table('customers')->insertGetId([
            'customer_code' => 'CUS-'.$user->user_id,
            'name' => 'RS Uji',
            'industry_sector' => 'Kesehatan',
            'address' => 'Bandung',
            'phone' => '0812',
            'email' => 'rs-'.$user->user_id.'@test.local',
            'is_active' => true,
        ], 'customer_id');
        $quotationId = DB::table('quotations')->insertGetId([
            'quotation_number' => 'QT-PAY-'.$user->user_id,
            'customer_id' => $customerId,
            'created_by' => $user->user_id,
            'quotation_date' => now()->toDateString(),
            'valid_until' => now()->addDays(30)->toDateString(),
            'bill_to_name_snapshot' => 'RS Uji',
            'contact_phone_snapshot' => '0812',
            'attention_snapshot' => 'Keuangan',
            'payment_terms_snapshot' => '30 Days',
            'subtotal' => $grandTotal,
            'tax_rate' => '0.0000',
            'tax_amount' => '0.00',
            'grand_total' => $grandTotal,
            'status' => 'Approved',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'quotation_id');
        $salesOrderId = DB::table('sales_orders')->insertGetId([
            'so_number' => 'SO-PAY-'.$user->user_id,
            'customer_id' => $customerId,
            'quotation_id' => $quotationId,
            'created_by' => $user->user_id,
            'reference_number' => 'QT-PAY-'.$user->user_id,
            'sales_name_snapshot' => 'Finance',
            'sold_to_name_snapshot' => 'RS Uji',
            'sold_to_address_snapshot' => 'Bandung',
            'ship_to_name_snapshot' => 'RS Uji',
            'contact_phone_snapshot' => '0812',
            'attention_snapshot' => 'Keuangan',
            'payment_terms_snapshot' => '30 Days',
            'order_date' => now()->toDateString(),
            'delivery_date' => now()->addDays(7)->toDateString(),
            'shipment_method' => 'Kurir',
            'peripheral_notes' => '',
            'subtotal' => $grandTotal,
            'discount_amount' => '0.00',
            'tax_rate' => '0.0000',
            'tax_amount' => '0.00',
            'other_charges' => '0.00',
            'total_amount' => $grandTotal,
            'grand_total' => $grandTotal,
            'status' => 'Open',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'sales_order_id');

        return (int) DB::table('invoices')->insertGetId([
            'invoice_number' => 'INV-PAY-'.$user->user_id,
            'sales_order_id' => $salesOrderId,
            'created_by' => $user->user_id,
            'reference_number' => 'SO-PAY-'.$user->user_id,
            'sales_name_snapshot' => 'Finance',
            'bill_to_snapshot' => 'RS Uji',
            'ship_to_snapshot' => 'RS Uji',
            'contact_phone_snapshot' => '0812',
            'attention_snapshot' => 'Keuangan',
            'subtotal' => $grandTotal,
            'discount_amount' => '0.00',
            'tax_rate' => '0.0000',
            'tax_amount' => '0.00',
            'other_charges' => '0.00',
            'grand_total' => $grandTotal,
            'total_amount' => $grandTotal,
            'payment_terms_snapshot' => '30 Days',
            'invoice_date' => now()->subDays(10)->toDateString(),
            'due_date' => $dueDate,
            'invoice_type' => 'Termin',
            'status' => 'Outstanding',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'invoice_id');
    }
}
