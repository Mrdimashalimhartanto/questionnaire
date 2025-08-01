<?php

namespace App\Filament\Resources\QuestionnaireInstanceResource\Pages;

use App\Filament\Resources\QuestionnaireInstanceResource;
use App\Filament\Resources\QuestionnaireInstanceResource\Widgets\QuestionnaireInstanceStats;
use App\Filament\Resources\QuestionnaireInstanceResource\Widgets\QuestionnaireInstanceStatsOverviewWidget;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListQuestionnaireInstances extends ListRecords
{
    protected static string $resource = QuestionnaireInstanceResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            // QuestionnaireInstanceStats::make()
            QuestionnaireInstanceStatsOverviewWidget::make()
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make
        ];
    }

    public function getTabs(): array
    {
        return [

        ];
    }
}
