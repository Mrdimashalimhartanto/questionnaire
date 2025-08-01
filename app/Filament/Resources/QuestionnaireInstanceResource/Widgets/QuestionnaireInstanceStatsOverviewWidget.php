<?php

namespace App\Filament\Resources\QuestionnaireInstanceResource\Widgets;

use App\Models\Broker;
use App\Models\QuestionnaireInstance;
use EightyNine\FilamentAdvancedWidget\AdvancedStatsOverviewWidget as BaseWidget;
use EightyNine\FilamentAdvancedWidget\AdvancedStatsOverviewWidget\Stat;

class QuestionnaireInstanceStatsOverviewWidget extends BaseWidget
{
    protected function getStats(): array
    {

        $countQuestionnaire = QuestionnaireInstance::count();
        $countBroker = Broker::count();
        $countTemplateId = QuestionnaireInstance::where('template_id')->count();


        return [
            Stat::make('Total Questionnaire', $countQuestionnaire)->icon('heroicon-s-book-open')
                ->progress(69)
                ->progressBarColor('success')
                ->iconBackgroundColor('success')
                ->chartColor('success')
                ->iconPosition('start')
                ->description('The questionnaire in this period')
                ->descriptionIcon('heroicon-o-chevron-up', 'before')
                ->descriptionColor('success')
                ->iconColor('success'),
            Stat::make('Broker', $countBroker)->icon('heroicon-s-users')
                ->description('Broker in this period')
                ->descriptionIcon('heroicon-o-chevron-up', 'before')
                ->descriptionColor('primary')
                ->iconColor('warning'),
            Stat::make('Total Comments', $countTemplateId)->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->description("The comments in this period")
                ->descriptionIcon('heroicon-o-chevron-down', 'before')
                ->descriptionColor('danger')
                ->iconColor('danger')
        ];
    }
}
