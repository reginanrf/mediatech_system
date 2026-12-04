<?php

namespace App\Policies;

use App\Models\Sales\SalesOrder;
use App\Models\User;

/**
 * Hanya memeriksa PERMISSION dinamis (sales_orders.*) lewat Gate::before di AppServiceProvider.
 * Aturan waktu (grace period) dan ketergantungan transaksi ada di CancelSalesOrderService,
 * karena bergantung pada operation_policies dan data modul lain.
 */
class SalesOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('sales_orders.read');
    }

    public function view(User $user, SalesOrder $salesOrder): bool
    {
        return $user->can('sales_orders.read');
    }

    public function create(User $user): bool
    {
        return $user->can('sales_orders.create');
    }

    public function cancel(User $user, SalesOrder $salesOrder): bool
    {
        return $user->can('sales_orders.cancel');
    }

    public function cancelOverride(User $user, SalesOrder $salesOrder): bool
    {
        return $user->can('sales_orders.cancel_override');
    }
}
