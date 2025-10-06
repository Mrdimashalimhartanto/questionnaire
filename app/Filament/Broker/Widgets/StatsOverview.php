<?php

namespace App\Filament\Broker\Widgets;

use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;
    protected function getStats(): array
    {

        $countQuestionnaire = QuestionnaireInstance::where('status', 'answered')->count();
        $countQuestionnairePending = QuestionnaireInstance::where('status', 'pending')->count();
        $countQuestionnaireInstance = QuestionnaireInstance::where('status', '!=', 'expired')->count();
        $countQuestionnaire = Questionnaire::count();

        return [
            Stat::make('Answered', $countQuestionnaire)
                ->description('Questionnaire Answered')
                ->descriptionColor('success')
                ->color('success'),
            Stat::make('Questionnaire Pending', $countQuestionnaire)
                ->description('Questionnaire Pending')
                ->color('warning'),
            Stat::make('Questionnaire Expired', $countQuestionnairePending)
                ->description('Questionnaire Expired')
                ->color('danger'),
            Stat::make('Questionnaire Instances', $countQuestionnaireInstance)
                ->description('Questionnaire Instances')
                ->color('success'),
        ];
    }
}
