<?php

namespace App\Filament\Broker\Resources\QuestionnaireResource\Pages;

use App\Filament\Broker\Resources\QuestionnaireResource;
use App\Filament\Broker\Widgets\Questionnaire;
use App\Filament\Resources\QuestionnaireResource\Widgets\QuestionnaireStatsOverviewWidget;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListQuestionnaires extends ListRecords
{
    protected static string $resource = QuestionnaireResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            Questionnaire::make()
        ];
    }
}
