<?php

namespace App\Policies;

use App\Models\Material;
use App\Models\User;

class MaterialPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Material $material): bool
    {
        return $user->canAccessKategori($material->kategori);
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, Material $material): bool
    {
        return $user->isOwner();
    }

    public function delete(User $user, Material $material): bool
    {
        return $user->isOwner();
    }
}
