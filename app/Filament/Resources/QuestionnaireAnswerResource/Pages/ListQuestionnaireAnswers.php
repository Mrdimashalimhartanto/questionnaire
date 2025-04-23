<?php

namespace App\Filament\Resources\QuestionnaireAnswerResource\Pages;

use App\Filament\Resources\QuestionnaireAnswerResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListQuestionnaireAnswers extends ListRecords
{
    protected static string $resource = QuestionnaireAnswerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
