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
        $countQuestionnaireInstance = QuestionnaireInstance::count();
        $countQuestionnaire = Questionnaire::count();

        return [
            Stat::make('Answered', $countQuestionnaire)
                ->description('Questionnaire Answered')
                ->descriptionIcon('heroicon-o-chevron-up', 'before')
                ->descriptionColor('success')
                ->color('success'),
            Stat::make('Questionnaire', $countQuestionnaire)
                ->description('Questionnaire Pending')
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color('danger'),
            Stat::make('Pending', $countQuestionnairePending)
                ->description('Questionnaire Pending')
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color('danger'),
            Stat::make('Questionnaire Instances', $countQuestionnaireInstance)
                ->description('Questionnaire Instances')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
        ];
    }
}
