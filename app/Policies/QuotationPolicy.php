<?php

namespace App\Policies;

use App\Models\Sales\Quotation;
use App\Models\User;

class QuotationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('quotations.read');
    }

    public function view(User $user, Quotation $quotation): bool
    {
        return $user->can('quotations.read');
    }

    public function create(User $user): bool
    {
        return $user->can('quotations.create');
    }

    public function update(User $user, Quotation $quotation): bool
    {
        return $user->can('quotations.update') && $quotation->status === 'Draft' && ! $quotation->deleted_at;
    }

    public function approve(User $user, Quotation $quotation): bool
    {
        $ownDocument = (int) $quotation->created_by === (int) $user->user_id;

        return $user->can('quotations.approve')
            && $quotation->status === 'Pending Approval'
            && (! $ownDocument || $user->isSuperAdmin());
    }

    public function softDelete(User $user, Quotation $quotation): bool
    {
        return $user->can('quotations.soft_delete') && $quotation->status === 'Draft' && ! $quotation->trashed();
    }

    public function restore(User $user, Quotation $quotation): bool
    {
        return $user->can('quotations.restore') && $quotation->status === 'Draft' && $quotation->trashed();
    }
}
