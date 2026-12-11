<?php

namespace Database\Seeders\System;

use App\Support\MasterDataAccess;
use Database\Seeders\Support\SeederSupport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolePermissionSeeder extends Seeder
{
    use SeederSupport;

    public function run(): void
    {
        $this->applyDefaults();
    }

    public function applyDefaults(?array $newCodes = null, array $newRoles = []): void
    {
        $permissions = DB::table('permissions')->get()->keyBy('permission_code');
        $allPermissionCodes = $permissions->keys()->all();

        $grant = [
            'Super Admin' => $allPermissionCodes,
            'Purchasing' => ['delivery_notes.read', 'delivery_notes.export', 'supplier_pos.export', 'dashboard.read', 'sales_orders.read', 'supplier_pos.read', 'supplier_pos.create', 'supplier_pos.update', 'master_data.read', ...MasterDataAccess::permissionCodes('Purchasing')],
            'Sales' => [
                'customer_pos.export', 'delivery_notes.read', 'delivery_notes.export',
                'customer_pos.read', 'customer_pos.create',
                'dashboard.read', 'dashboard.export',
                'quotations.read', 'quotations.create', 'quotations.update', 'quotations.soft_delete', 'quotations.restore', 'quotations.export',
                'sales_orders.read', 'sales_orders.create', 'sales_orders.update', 'sales_orders.cancel', 'sales_orders.export',
                'master_data.read', 'master_data.create', 'master_data.update',
                ...MasterDataAccess::permissionCodes('Sales'),
                'commissions.read',
            ],
            'Manager' => [
                'customer_pos.read', 'supplier_pos.read', 'commissions.create', 'commissions.update',
                'dashboard.read', 'dashboard.export',
                'quotations.read', 'quotations.create', 'quotations.update', 'quotations.approve', 'quotations.export',
                'sales_orders.read', 'sales_orders.create', 'sales_orders.update', 'sales_orders.export',
                'master_data.read', 'master_data.create', 'master_data.update', 'master_data.export',
                ...MasterDataAccess::permissionCodes('Manager'),
                'audit.read', 'audit.export', 'profit.read', 'profit.export',
                'commissions.read', 'commissions.read_all', 'commissions.export',
            ],
            'Warehouse' => [
                'delivery_notes.read', 'delivery_notes.export',
                'supplier_pos.read',
                'dashboard.read', 'dashboard.export',
                'sales_orders.read',
                'inventory.read', 'inventory.create', 'inventory.update', 'inventory.post', 'inventory.export',
                'master_data.read', 'master_data.create', 'master_data.update',
                ...MasterDataAccess::permissionCodes('Warehouse'),
            ],
            'Finance' => [
                'dashboard.read', 'dashboard.export',
                'quotations.read', 'quotations.export', 'sales_orders.read', 'sales_orders.export',
                'invoices.read', 'invoices.create', 'invoices.update', 'invoices.export',
                'payments.read', 'payments.create', 'payments.update', 'payments.approve', 'payments.post', 'payments.export',
                'cash_flow.read', 'cash_flow.export',
                'petty_cash.read', 'petty_cash.create', 'petty_cash.update', 'petty_cash.soft_delete', 'petty_cash.export',
                'master_data.read', 'master_data.create', 'master_data.update',
                ...MasterDataAccess::permissionCodes('Finance'),
            ],
            'Finance Manager/Director' => [
                'dashboard.read', 'dashboard.export',
                'quotations.read', 'quotations.export', 'sales_orders.read', 'sales_orders.export',
                'invoices.read', 'invoices.create', 'invoices.update', 'invoices.export',
                'payments.read', 'payments.create', 'payments.update', 'payments.approve', 'payments.post', 'payments.export',
                'cash_flow.read', 'cash_flow.export',
                'petty_cash.read', 'petty_cash.create', 'petty_cash.update', 'petty_cash.soft_delete', 'petty_cash.restore', 'petty_cash.approve', 'petty_cash.post', 'petty_cash.export',
                'master_data.read', 'master_data.create', 'master_data.update', 'master_data.export',
                ...MasterDataAccess::permissionCodes('Finance Manager/Director'),
                'audit.read', 'audit.export', 'profit.read', 'profit.export',
                'commissions.read', 'commissions.read_all', 'commissions.export',
            ],
            'Admin CMS' => [
                'dashboard.read',
                'cms.read', 'cms.create', 'cms.update', 'cms.soft_delete', 'cms.restore', 'cms.export',
            ],
        ];

        foreach ($grant as $roleName => $codes) {
            if ($newCodes !== null && ! in_array($roleName, $newRoles, true)) {
                $codes = array_intersect($codes, $newCodes);
            }
            if (! $codes || ! DB::table('roles')->where('role_name', $roleName)->exists()) {
                continue;
            }
            $roleId = $this->roleId($roleName);
            foreach (array_unique($codes) as $code) {
                if (! $permissions->has($code)) {
                    continue;
                }
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permissions[$code]->permission_id],
                    ['granted_by' => null, 'granted_at' => now()]
                );
            }
        }

        if ($newCodes !== null) {
            return;
        }

        // Bersihkan grant lama yang mungkin pernah diberikan ke role selain Super Admin.
        // Izin ini tidak dapat didelegasikan melalui UI Role Management.
        $privilegedPermissionIds = $permissions
            ->filter(fn ($permission) => $permission->module_code === 'role_management'
                || $permission->permission_code === 'users.assign_roles')
            ->pluck('permission_id')
            ->all();

        if ($privilegedPermissionIds !== []) {
            DB::table('role_permissions')
                ->whereIn('permission_id', $privilegedPermissionIds)
                ->where('role_id', '<>', $this->roleId('Super Admin'))
                ->delete();
        }
    }
}
