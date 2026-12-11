<?php

use App\Support\MasterDataAccess;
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
            $added = DB::table('permissions')->pluck('permission_code')->diff($previous)->all();
            (new RolePermissionSeeder)->applyDefaults($added);

            $sectionIds = DB::table('permissions')
                ->whereIn('permission_code', array_values(MasterDataAccess::PERMISSIONS))
                ->pluck('permission_id');
            $readId = DB::table('permissions')->where('permission_code', 'master_data.read')->value('permission_id');
            if (! $readId || $sectionIds->isEmpty()) {
                return;
            }

            $customRoleIds = DB::table('roles')
                ->where('is_system_role', false)
                ->whereNull('deleted_at')
                ->pluck('role_id');

            foreach ($customRoleIds as $roleId) {
                $hasRead = DB::table('role_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $readId)
                    ->exists();
                $hasSection = DB::table('role_permissions')
                    ->where('role_id', $roleId)
                    ->whereIn('permission_id', $sectionIds)
                    ->exists();
                if (! $hasRead || $hasSection) {
                    continue;
                }
                foreach ($sectionIds as $permissionId) {
                    DB::table('role_permissions')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                        'granted_by' => null,
                        'granted_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        $codes = array_values(MasterDataAccess::PERMISSIONS);
        $ids = DB::table('permissions')->whereIn('permission_code', $codes)->pluck('permission_id');
        if ($ids->isEmpty()) {
            return;
        }
        DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('permission_id', $ids)->delete();
    }
};
