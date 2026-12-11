<?php

namespace App\Support;

use App\Models\User;

/**
 * Bagian Master Data dibuka lewat izin terpisah, misalnya master_data.customers.
 * Izin lihat/tambah/ubah tetap milik modul, dan hanya berlaku pada bagian yang dicentang.
 */
final class MasterDataAccess
{
    public const ORDER = ['customers', 'suppliers', 'products', 'categories', 'warehouses', 'bank-accounts'];

    public const PERMISSIONS = [
        'customers' => 'master_data.customers',
        'suppliers' => 'master_data.suppliers',
        'products' => 'master_data.products',
        'categories' => 'master_data.categories',
        'warehouses' => 'master_data.warehouses',
        'bank-accounts' => 'master_data.bank_accounts',
    ];

    /**
     * Bagian bawaan yang cocok untuk distribusi perangkat medis dan jasa instalasi.
     * Sales memegang customer dan katalog penawaran. Purchasing memegang supplier dan barang.
     * Warehouse memegang katalog fisik dan gudang. Finance memegang customer tagihan dan rekening.
     *
     * @var array<string, list<string>>
     */
    public const ROLE_DEFAULTS = [
        'Sales' => ['customers', 'products', 'categories'],
        'Manager' => ['customers', 'suppliers', 'products', 'categories', 'warehouses'],
        'Purchasing' => ['suppliers', 'products', 'categories'],
        'Warehouse' => ['products', 'categories', 'warehouses'],
        'Finance' => ['customers', 'products', 'bank-accounts'],
        'Finance Manager/Director' => ['customers', 'suppliers', 'products', 'bank-accounts'],
        'Admin CMS' => [],
    ];

    /** @return list<string> */
    public static function permissionCodes(string $roleName): array
    {
        return array_map(
            fn (string $tab) => self::PERMISSIONS[$tab],
            self::ROLE_DEFAULTS[$roleName] ?? []
        );
    }

    /** @return list<string>|null null berarti seluruh bagian. */
    public static function allowed(?User $user): ?array
    {
        if (! $user || ! $user->is_active) {
            return [];
        }

        if ($user->isSuperAdmin()) {
            return null;
        }

        $allowed = [];
        foreach (self::PERMISSIONS as $tab => $code) {
            if ($user->can($code)) {
                $allowed[] = $tab;
            }
        }

        return $allowed;
    }

    public static function can(?User $user, string $tab): bool
    {
        $allowed = self::allowed($user);

        return $allowed === null || in_array($tab, $allowed, true);
    }

    public static function visible(?User $user): bool
    {
        $allowed = self::allowed($user);

        return $allowed === null || $allowed !== [];
    }

    public static function first(?User $user): ?string
    {
        $allowed = self::allowed($user);
        foreach (self::ORDER as $tab) {
            if ($allowed === null || in_array($tab, $allowed, true)) {
                return $tab;
            }
        }

        return null;
    }
}
