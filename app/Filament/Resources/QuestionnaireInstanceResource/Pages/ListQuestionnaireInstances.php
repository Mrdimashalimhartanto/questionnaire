<?php

namespace App\Filament\Resources\QuestionnaireInstanceResource\Pages;

use App\Filament\Resources\QuestionnaireInstanceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListQuestionnaireInstances extends ListRecords
{
    protected static string $resource = QuestionnaireInstanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            
        ];
    }
}
