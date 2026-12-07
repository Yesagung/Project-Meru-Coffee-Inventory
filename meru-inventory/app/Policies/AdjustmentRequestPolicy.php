<?php

namespace App\Policies;

use App\Models\AdjustmentRequest;
use App\Models\User;

class AdjustmentRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, AdjustmentRequest $adjustmentRequest): bool
    {
        if ($user->isOwner()) {
            return true;
        }

        return $adjustmentRequest->material !== null
            && $user->canAccessKategori($adjustmentRequest->material->kategori);
    }

    public function decide(User $user, AdjustmentRequest $adjustmentRequest): bool
    {
        return $user->isOwner() && $adjustmentRequest->diajukan_oleh !== $user->id;
    }
}
