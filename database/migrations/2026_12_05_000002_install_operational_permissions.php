<?php

use Database\Seeders\System\PermissionSeeder;
use Database\Seeders\System\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('roles')->where('role_name', 'Super Admin')->exists()) {
            return;
        }
        DB::transaction(function () {
            $previous = DB::table('permissions')->pluck('permission_code');
            (new PermissionSeeder)->writePermissions(missingOnly: true);
            $newRole = DB::table('roles')->insertOrIgnore([
                'role_name' => 'Purchasing', 'description' => 'Mengelola dokumen pengadaan supplier.',
                'is_active' => true, 'is_system_role' => true, 'is_super_admin' => false,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $added = DB::table('permissions')->pluck('permission_code')->diff($previous)->all();
            (new RolePermissionSeeder)->applyDefaults($added, $newRole ? ['Purchasing'] : []);
        });
    }

    public function down(): void
    {
        // Role dan izin dapat sudah digunakan oleh pengguna dan role kustom.
    }
};
