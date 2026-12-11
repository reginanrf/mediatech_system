<?php

namespace Tests\Feature\Guide;

use App\Models\User;
use Database\Seeders\System\PermissionSeeder;
use Database\Seeders\System\RolePermissionSeeder;
use Database\Seeders\System\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class GuidePageTest extends TestCase
{
    use RefreshDatabase;

    private const HOST = 'http://app.meditech.local';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
    }

    private function user(string $role): User
    {
        $userId = DB::table('users')->insertGetId([
            'name' => 'Pengguna '.$role,
            'email' => str($role)->slug().'@meditech.test',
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

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(self::HOST.'/panduan')->assertRedirect(self::HOST.'/login');
    }

    #[Group('usability')]
    #[Group('smoke')]
    public function test_any_signed_in_role_can_open_the_guide_and_expand_a_topic(): void
    {
        $page = $this->actingAs($this->user('Warehouse'))->get(self::HOST.'/panduan');

        $page->assertOk()
            ->assertSee('Panduan penggunaan')
            ->assertSee('Saya baru masuk. Sebaiknya mulai dari mana?')
            ->assertSee('Buka Dashboard dulu.')
            ->assertSee('guide-steps', false)
            ->assertSee('guide-chevron', false)
            ->assertSee('Apa bedanya Customer PO dan Sales Order?')
            ->assertSee('Bagaimana mengubah siapa yang boleh membuka bagian tertentu?')
            ->assertSee('<details', false)
            ->assertSee('Cari panduan')
            ->assertSee('Panduan', false);
    }

    #[Group('integration')]
    public function test_admin_cms_can_read_the_guide_without_sales_access(): void
    {
        $this->actingAs($this->user('Admin CMS'))
            ->get(self::HOST.'/panduan')
            ->assertOk()
            ->assertSee('Untuk apa CMS Content?')
            ->assertDontSee('Tambah Quotation');
    }
}
