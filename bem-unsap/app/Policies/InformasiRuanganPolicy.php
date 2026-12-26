<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\InformasiRuangan;
use App\Models\User;

class InformasiRuanganPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_active && $user->hasRole(RoleName::ADMIN);
    }

    public function view(User $user, InformasiRuangan $info): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, InformasiRuangan $info): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, InformasiRuangan $info): bool
    {
        return $this->viewAny($user);
    }
}
