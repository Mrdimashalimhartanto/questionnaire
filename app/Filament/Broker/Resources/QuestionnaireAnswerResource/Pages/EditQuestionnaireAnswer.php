<?php

namespace App\Filament\Broker\Resources\QuestionnaireAnswerResource\Pages;

use App\Filament\Broker\Resources\QuestionnaireAnswerResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditQuestionnaireAnswer extends EditRecord
{
    protected static string $resource = QuestionnaireAnswerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
