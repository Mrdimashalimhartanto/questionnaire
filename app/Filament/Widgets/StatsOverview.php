<?php

namespace App\Filament\Widgets;

use App\Models\Questionnaire;
use App\Models\QuestionnaireLog;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        
        $countQuestionnaire = Questionnaire::count();
        // $countUser = User::count(); 
        $countQuestionnaireLog = QuestionnaireLog::count();

        return [
            Stat::make('Questionnaire', $countQuestionnaire)
                ->description('Total Questionnaire')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            // Stat::make('User', $countUser)
            //     ->description('Total User')
            //     ->descriptionIcon('heroicon-m-arrow-trending-up')
            //     ->color('success'),
            Stat::make('Questionnaire Log', $countQuestionnaireLog)
                ->description('Questionnaire Log')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
        ];
    }
}
