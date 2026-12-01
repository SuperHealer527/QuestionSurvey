<?php

namespace App\Policies;

use App\Models\SurveyEvent;
use App\Models\User;

class SurveyEventPolicy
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
    public function view(User $user, SurveyEvent $surveyEvent): bool
    {
        return $user->organization_id === $surveyEvent->organization_id;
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
    public function update(User $user, SurveyEvent $surveyEvent): bool
    {
        return $this->view($user, $surveyEvent) && $user->canManage();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, SurveyEvent $surveyEvent): bool
    {
        return $this->update($user, $surveyEvent) && ! $surveyEvent->responses()->exists();
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, SurveyEvent $surveyEvent): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, SurveyEvent $surveyEvent): bool
    {
        return false;
    }
}
