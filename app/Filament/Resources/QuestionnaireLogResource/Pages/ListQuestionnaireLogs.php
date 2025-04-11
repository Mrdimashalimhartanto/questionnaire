<?php

namespace App\Filament\Resources\QuestionnaireLogResource\Pages;

use App\Filament\Resources\QuestionnaireLogResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListQuestionnaireLogs extends ListRecords
{
    protected static string $resource = QuestionnaireLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
