<?php

namespace App\Policies;

use App\Models\EventLink;
use App\Models\User;

class EventLinkPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->canManage();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, EventLink $eventLink): bool
    {
        return $user->organization_id === $eventLink->organization_id && $user->canManage();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->canManage();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, EventLink $eventLink): bool
    {
        return $this->view($user, $eventLink) && $user->canManage();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, EventLink $eventLink): bool
    {
        return $this->update($user, $eventLink) && ! $eventLink->responses()->exists();
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, EventLink $eventLink): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, EventLink $eventLink): bool
    {
        return false;
    }
}
