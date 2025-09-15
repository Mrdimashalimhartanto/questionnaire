<?php

namespace App\Policies;

use App\Models\Broker;
use App\Models\Questionnaire;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;

class QuestionnairePolicy
{
    use HandlesAuthorization;

    /**
     * Bypass untuk Super Admin di guard apa pun.
     */
    public function before(AuthorizableContract $user, string $ability): ?bool
    {
        if (method_exists($user, 'hasRole') && $user->hasRole('Super Admin')) {
            return true;
        }
        return null;
    }

    /** Menu & index */
    public function viewAny(AuthorizableContract $user): bool
    {
        if ($user instanceof Broker)
            return true; // broker boleh lihat miliknya
        return $user->can('view_any_questionnaire'); // admin pakai permission
    }

    /** Lihat satu */
    public function view(AuthorizableContract $user, Questionnaire $q): bool
    {
        if ($user instanceof Broker) {
            return (int) ($q->broker_id ?? $q->author_id) === (int) $user->id;
        }

        return $user->can('view_questionnaire');
    }

    /** Create */
    public function create(AuthorizableContract $user): bool
    {
        if ($user instanceof Broker) {
            return true; // broker boleh buat
        }

        return $user->can('create_questionnaire');
    }

    /** Update */
    public function update(AuthorizableContract $user, Questionnaire $q): bool
    {
        if ($user instanceof Broker) {
            return (int) ($q->broker_id ?? $q->author_id) === (int) $user->id;
        }

        return $user->can('update_questionnaire');
    }

    /** Delete */
    public function delete(AuthorizableContract $user, Questionnaire $q): bool
    {
        if ($user instanceof Broker) {
            return (int) ($q->broker_id ?? $q->author_id) === (int) $user->id;
        }

        return $user->can('delete_questionnaire');
    }

    /** Bulk delete */
    public function deleteAny(AuthorizableContract $user): bool
    {
        if ($user instanceof Broker) {
            return false; // broker tidak boleh bulk delete
        }

        return $user->can('delete_any_questionnaire');
    }

    /** Force delete / restore → nonaktif untuk broker */
    public function forceDelete(AuthorizableContract $user, Questionnaire $q): bool
    {
        return $user instanceof Broker ? false : $user->can('force_delete_questionnaire');
    }

    public function forceDeleteAny(AuthorizableContract $user): bool
    {
        return $user instanceof Broker ? false : $user->can('force_delete_any_questionnaire');
    }

    public function restore(AuthorizableContract $user, Questionnaire $q): bool
    {
        return $user instanceof Broker ? false : $user->can('restore_questionnaire');
    }

    public function restoreAny(AuthorizableContract $user): bool
    {
        return $user instanceof Broker ? false : $user->can('restore_any_questionnaire');
    }

    /** Replicate */
    public function replicate(AuthorizableContract $user, Questionnaire $q): bool
    {
        if ($user instanceof Broker) {
            return (int) ($q->broker_id ?? $q->author_id) === (int) $user->id;
        }

        return $user->can('replicate_questionnaire');
    }

    /** Reorder */
    public function reorder(AuthorizableContract $user): bool
    {
        if ($user instanceof Broker) {
            return false;
        }

        return $user->can('reorder_questionnaire');
    }
}
