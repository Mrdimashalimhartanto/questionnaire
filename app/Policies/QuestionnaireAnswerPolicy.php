<?php

namespace App\Policies;

use App\Models\Broker;
use App\Models\QuestionnaireAnswer;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;

class QuestionnaireAnswerPolicy
{
    use HandlesAuthorization;

    /** Menu & index (tidak ada $model di sini!) */
    public function viewAny(AuthorizableContract $user): bool
    {
        // Broker: tampilkan
        if ($user instanceof Broker) {
            return true;
        }

        // Test Command ambil data

        // Admin (guard web) tetap pakai permission
        return $user->can('view_any_questionnaire::answer');
    }

    /** Lihat satu record */
    public function view(AuthorizableContract $user, QuestionnaireAnswer $model): bool
    {
        if ($user instanceof Broker) {
            // cek via relasi instance (answers tidak punya broker_id)
            return (int) optional($model->instance)->broker_id === (int) $user->id;
        }

        return $user->can('view_questionnaire::answer');
    }

    /** Create */
    public function create(AuthorizableContract $user): bool
    {
        if ($user instanceof Broker) {
            return true;
        }

        return $user->can('create_questionnaire::answer');
    }

    /** Update */
    public function update(AuthorizableContract $user, QuestionnaireAnswer $model): bool
    {
        if ($user instanceof Broker) {
            return (int) optional($model->instance)->broker_id === (int) $user->id;
        }

        return $user->can('update_questionnaire::answer');
    }

    /** Delete */
    public function delete(AuthorizableContract $user, QuestionnaireAnswer $model): bool
    {
        if ($user instanceof Broker) {
            // amankan: biasanya tidak diizinkan
            return false;
        }

        return $user->can('delete_questionnaire::answer');
    }

    /** Bulk delete */
    public function deleteAny(AuthorizableContract $user): bool
    {
        if ($user instanceof Broker) {
            return false;
        }

        return $user->can('delete_any_questionnaire::answer');
    }

    public function forceDelete(AuthorizableContract $user, QuestionnaireAnswer $model): bool
    {
        return false;
    }
    public function forceDeleteAny(AuthorizableContract $user): bool
    {
        return false;
    }
    public function restore(AuthorizableContract $user, QuestionnaireAnswer $model): bool
    {
        return false;
    }
    public function restoreAny(AuthorizableContract $user): bool
    {
        return false;
    }

    /** Replicate */
    public function replicate(AuthorizableContract $user, QuestionnaireAnswer $model): bool
    {
        if ($user instanceof Broker) {
            return (int) optional($model->instance)->broker_id === (int) $user->id;
        }

        return $user->can('replicate_questionnaire::answer');
    }

    /** Reorder (biasanya tidak untuk broker) */
    public function reorder(AuthorizableContract $user): bool
    {
        if ($user instanceof Broker) {
            return false;
        }

        return $user->can('reorder_questionnaire::answer');
    }
}
