<?php

namespace App\Providers;

use App\Models\Broker;
use App\Models\Questionnaire;
use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use App\Models\User;
use App\Policies\BrokerPolicy;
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
        //
    }

    protected $policies = [
        Questionnaire::class => QuestionnairePolicy::class,
        QuestionnaireAnswer::class => QuestionnaireAnswerPolicy::class,
        QuestionnaireInstance::class => QuestionnaireInstancePolicy::class,

        Broker::class => BrokerPolicy::class,
    ];
}
