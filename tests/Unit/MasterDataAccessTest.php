<?php

namespace Tests\Unit;

use App\Support\MasterDataAccess;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class MasterDataAccessTest extends TestCase
{
    #[Group('unit')]
    public function test_default_sections_match_each_operating_role(): void
    {
        $this->assertSame(
            ['master_data.customers', 'master_data.products', 'master_data.categories'],
            MasterDataAccess::permissionCodes('Sales')
        );
        $this->assertSame(
            ['master_data.suppliers', 'master_data.products', 'master_data.categories'],
            MasterDataAccess::permissionCodes('Purchasing')
        );
        $this->assertSame(
            ['master_data.products', 'master_data.categories', 'master_data.warehouses'],
            MasterDataAccess::permissionCodes('Warehouse')
        );
        $this->assertSame(
            ['master_data.customers', 'master_data.products', 'master_data.bank_accounts'],
            MasterDataAccess::permissionCodes('Finance')
        );
        $this->assertSame(
            ['master_data.customers', 'master_data.suppliers', 'master_data.products', 'master_data.bank_accounts'],
            MasterDataAccess::permissionCodes('Finance Manager/Director')
        );
        $this->assertSame([], MasterDataAccess::permissionCodes('Admin CMS'));
        $this->assertSame([], MasterDataAccess::permissionCodes('Role yang belum dikenal'));
    }

    #[Group('unit')]
    public function test_every_tab_has_its_own_permission_code(): void
    {
        $this->assertSame(MasterDataAccess::ORDER, array_keys(MasterDataAccess::PERMISSIONS));
        $this->assertCount(6, array_unique(MasterDataAccess::PERMISSIONS));
    }
}
