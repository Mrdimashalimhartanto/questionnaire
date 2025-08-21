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
            Stat::make('Total Questionnaire', $countQuestionnaire)->icon('heroicon-s-book-open')
                ->progress(100)
                ->progressBarColor('success')
                ->iconBackgroundColor('success')
                ->chartColor('success')
                ->iconPosition('start')
                ->description('Questionnaire')
                // ->descriptionIcon('heroicon-o-chevron-up', 'before')
                ->descriptionColor('success')
                ->iconColor('success'),
            Stat::make('Broker', $countBroker)->icon('heroicon-s-users')
                ->progress(1)
                ->progressBarColor('success')
                ->description('Broker in this period')
                // ->descriptionIcon('heroicon-o-chevron-up', 'before')
                ->descriptionColor('primary')
                ->iconColor('warning'),
            Stat::make('Total Answered', $countIsAnswered)->icon('heroicon-c-arrow-trending-up')
                ->progress(60)
                ->progressBarColor('success')
                // ->descriptionIcon('heroicon-o-chevron-down', 'before')
                ->descriptionColor('danger')
                ->iconColor('danger'),
            Stat::make('Total Pending', $pending)->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->progress(60)
                ->progressBarColor('success')
                // ->descriptionIcon('heroicon-o-chevron-down', 'before')
                ->descriptionColor('danger')
                ->iconColor('danger')
        ];
    }
}
