<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Broker;
use App\Models\Questionnaire;
use Illuminate\Auth\Access\HandlesAuthorization;

class QuestionnairePolicy
{
    use HandlesAuthorization;

    /** Lihat semua */
    public function viewAny(User|Broker $user): bool
    {
        return $user->can('view_any_questionnaire');
    }

    /** Lihat satu */
    public function view(User|Broker $user, Questionnaire $questionnaire): bool
    {
        return $user->can('view_questionnaire');
    }

    /** Create */
    public function create(User|Broker $user): bool
    {
        return $user->can('create_questionnaire');
    }

    /** Update */
    public function update(User|Broker $user, Questionnaire $questionnaire): bool
    {
        return $user->can('update_questionnaire');
    }

    /** Delete */
    public function delete(User|Broker $user, Questionnaire $questionnaire): bool
    {
        return $user->can('delete_questionnaire');
    }

    /** Bulk delete */
    public function deleteAny(User|Broker $user): bool
    {
        return $user->can('delete_any_questionnaire');
    }

    /** Force delete */
    public function forceDelete(User|Broker $user, Questionnaire $questionnaire): bool
    {
        return $user->can('force_delete_questionnaire');
    }

    /** Force delete any */
    public function forceDeleteAny(User|Broker $user): bool
    {
        return $user->can('force_delete_any_questionnaire');
    }

    /** Restore */
    public function restore(User|Broker $user, Questionnaire $questionnaire): bool
    {
        return $user->can('restore_questionnaire');
    }

    /** Restore any */
    public function restoreAny(User|Broker $user): bool
    {
        return $user->can('restore_any_questionnaire');
    }

    /** Replicate */
    public function replicate(User|Broker $user, Questionnaire $questionnaire): bool
    {
        return $user->can('replicate_questionnaire');
    }

    /** Reorder */
    public function reorder(User|Broker $user): bool
    {
        return $user->can('reorder_questionnaire');
    }
}
