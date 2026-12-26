<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\ProfilBem;
use App\Models\User;

class ProfilBemPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active && $user->hasRole(RoleName::ADMIN);
    }

    public function view(User $user, ProfilBem $profil): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ProfilBem $profil): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, ProfilBem $profil): bool
    {
        return $this->viewAny($user);
    }
}
