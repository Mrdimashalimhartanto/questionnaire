<?php

namespace App\Filament\Resources\QuestionnaireResource\Widgets;

use App\Models\Questionnaire;
use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class QuestionnaireStats extends BaseWidget
{
    protected function getStats(): array
    {

        $countQuestionniare = Questionnaire::count();
        $countQuestionnaireAnswer = QuestionnaireAnswer::count();
        $countQuestionnaireInstance = QuestionnaireInstance::count();
        return [
            Stat::make('Questionnaire', $countQuestionniare)
                ->description('32k increase')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            Stat::make('Questionnaire Answer', $countQuestionnaireAnswer)
                ->description('Total User')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            Stat::make('Questionnaire Instance', $countQuestionnaireInstance)
                ->description('Questionnaire Log')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
        ];
    }
}
