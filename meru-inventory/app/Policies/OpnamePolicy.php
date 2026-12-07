<?php

namespace App\Policies;

use App\Models\Opname;
use App\Models\User;

class OpnamePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Opname $opname): bool
    {
        return $user->canAccessKategori($opname->kategori);
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function execute(User $user, Opname $opname): bool
    {
        return $user->isStaf() && $user->canAccessKategori($opname->kategori);
    }

    public function delete(User $user, Opname $opname): bool
    {
        return $user->isOwner() && $opname->status !== 'selesai';
    }
}
