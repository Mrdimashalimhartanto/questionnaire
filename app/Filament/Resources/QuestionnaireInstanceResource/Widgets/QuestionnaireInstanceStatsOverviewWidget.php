<?php

namespace App\Filament\Resources\QuestionnaireInstanceResource\Widgets;

use App\Models\Broker;
use App\Models\QuestionnaireInstance;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

// use Filament\Widgets\StatsOverviewWidget\Card;

class QuestionnaireInstanceStatsOverviewWidget extends BaseWidget
{
    protected function getStats(): array
    {

        $countQuestionnaire = QuestionnaireInstance::count();
        $countBroker = Broker::count();
        $countTemplateId = QuestionnaireInstance::where('template_id')->count();
        $countIsAnswered = QuestionnaireInstance::where('is_answered', '1')->count();
        $pending = QuestionnaireInstance::where('is_answered', '0')->count();


        return [
            Stat::make('Total Questionnaire', $countQuestionnaire)
                ->description('32k increase')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            Stat::make('Total Broker', $countBroker)
                ->description('7% increase')
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color('danger'),
            Stat::make('Questionnaire Template', $countTemplateId)
                ->description('3% increase')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            Stat::make('Questionnaire Answered', $countIsAnswered)
                ->description('3% increase')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            Stat::make('Questionnaire Pending', $pending)
                ->description('3% increase')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
        ];
    }
}
