<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrmawaAccountPolicy
{
    /**
     * Only active Admin BEM accounts may list or view Ormawa accounts.
     */
    public function viewAny(User $actor): bool
    {
        return (bool) $actor->is_active && $actor->hasRole(RoleName::ADMIN);
    }

    /**
     * Only active Admin BEM accounts may create Ormawa accounts.
     */
    public function create(User $actor): bool
    {
        return (bool) $actor->is_active && $actor->hasRole(RoleName::ADMIN);
    }

    /**
     * Only active Admin BEM accounts may manage accounts belonging strictly to the Ormawa role.
     */
    public function update(User $actor, User $target): Response|bool
    {
        if (! (bool) $actor->is_active || ! $actor->hasRole(RoleName::ADMIN)) {
            return false;
        }

        if ((int) $target->id_user === (int) $actor->id_user || $target->hasRole(RoleName::ADMIN) || ! $target->hasRole(RoleName::ORMAWA)) {
            return Response::deny('Hanya akun dengan peran Ormawa yang dapat dikelola pada modul ini.');
        }

        return true;
    }

    /**
     * Password resets follow the same Ormawa-only Admin guard.
     */
    public function updatePassword(User $actor, User $target): Response|bool
    {
        return $this->update($actor, $target);
    }

    /**
     * Activation toggles follow the same Ormawa-only Admin guard.
     */
    public function toggleActive(User $actor, User $target): Response|bool
    {
        return $this->update($actor, $target);
    }

    /**
     * Accounts cannot be hard-deleted so audit trails and historical letters remain intact.
     */
    public function delete(User $actor, User $target): bool
    {
        return false;
    }
}
