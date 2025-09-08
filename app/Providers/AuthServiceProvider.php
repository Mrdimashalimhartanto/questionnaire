<?php

namespace App\Providers;

use App\Models\Questionnaire;
use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use App\Models\User;
use App\Policies\QuestionnaireAnswerPolicy;
use App\Policies\QuestionnaireInstancePolicy;
use App\Policies\QuestionnairePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {

        Gate::before(function ($user, $ability) {
            // sesuaikan nama role & guard kamu
            if (method_exists($user, 'hasRole') && $user->hasRole('super admin')) {
                return true; // super admin bebas
            }
            return null;
        });

        // Gate::define('viewPulse', function (User $user) {
        //     return in_array($user->email, [
        //         'lisacantik@testing.com',
        //     ]);
        // });
    }

    protected $policies = [
        Questionnaire::class => QuestionnairePolicy::class,
        QuestionnaireAnswer::class => QuestionnaireAnswerPolicy::class,
        QuestionnaireInstance::class => QuestionnaireInstancePolicy::class,
    ];
}
