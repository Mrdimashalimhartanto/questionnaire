<?php

namespace App\Filament\Broker\Resources\QuestionnaireAnswerResource\Pages;

use App\Filament\Broker\Resources\QuestionnaireAnswerResource;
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
