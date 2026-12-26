<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\ArsipBem;
use App\Models\User;

class ArsipBemPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active && $user->hasRole(RoleName::ADMIN);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function download(User $user, ArsipBem $arsip): bool
    {
        return $this->viewAny($user);
    }
}
