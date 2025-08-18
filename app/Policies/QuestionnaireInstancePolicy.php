<?php

namespace App\Policies;

use App\Models\Broker;
use App\Models\QuestionnaireInstance;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;

class QuestionnaireInstancePolicy
{
    use HandlesAuthorization;

    /** Lihat semua (tampilkan menu) */
    public function viewAny(AuthorizableContract $user): bool
    {
        // Broker boleh lihat menu & data (akan kita filter di Resource)
        if ($user instanceof Broker) {
            return true;
        }

        // Admin (guard web) tetap pakai permission
        return $user->can('view_any_questionnaire::instance');
    }

    /** Lihat satu */
    public function view(AuthorizableContract $user, QuestionnaireInstance $model): bool
    {
        if ($user instanceof Broker) {
            // Batasi hanya miliknya
            return (int) $model->broker_id === (int) $user->id;
        }

        return $user->can('view_questionnaire::instance');
    }

    /** Create */
    public function create(AuthorizableContract $user): bool
    {
        if ($user instanceof Broker) {
            return true; // izinkan broker membuat instance
        }

        return $user->can('create_questionnaire::instance');
    }

    /** Update */
    public function update(AuthorizableContract $user, QuestionnaireInstance $model): bool
    {
        if ($user instanceof Broker) {
            return (int) $model->broker_id === (int) $user->id;
        }

        return $user->can('update_questionnaire::instance');
    }

    /** Delete */
    public function delete(AuthorizableContract $user, QuestionnaireInstance $model): bool
    {
        if ($user instanceof Broker) {
            // atur kebijakan delete untuk broker (true/false sesuai kebutuhan)
            return (int) $model->broker_id === (int) $user->id;
        }

        return $user->can('delete_questionnaire::instance');
    }

    /** Bulk delete */
    public function deleteAny(AuthorizableContract $user): bool
    {
        if ($user instanceof Broker) {
            // umumnya false agar aman
            return false;
        }

        return $user->can('delete_any_questionnaire::instance');
    }

    public function forceDelete(AuthorizableContract $user, QuestionnaireInstance $model): bool
    {
        if ($user instanceof Broker) {
            return false;
        }

        return $user->can('force_delete_questionnaire::instance');
    }

    public function forceDeleteAny(AuthorizableContract $user): bool
    {
        if ($user instanceof Broker) {
            return false;
        }

        return $user->can('force_delete_any_questionnaire::instance');
    }

    public function restore(AuthorizableContract $user, QuestionnaireInstance $model): bool
    {
        if ($user instanceof Broker) {
            return false;
        }

        return $user->can('restore_questionnaire::instance');
    }

    public function restoreAny(AuthorizableContract $user): bool
    {
        if ($user instanceof Broker) {
            return false;
        }

        return $user->can('restore_any_questionnaire::instance');
    }

    public function replicate(AuthorizableContract $user, QuestionnaireInstance $model): bool
    {
        if ($user instanceof Broker) {
            return (int) $model->broker_id === (int) $user->id;
        }

        return $user->can('replicate_questionnaire::instance');
    }

    public function reorder(AuthorizableContract $user): bool
    {
        if ($user instanceof Broker) {
            return false;
        }

        return $user->can('reorder_questionnaire::instance');
    }
}
