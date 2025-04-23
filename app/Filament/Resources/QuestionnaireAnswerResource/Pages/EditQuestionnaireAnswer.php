<?php

namespace App\Filament\Resources\QuestionnaireAnswerResource\Pages;

use App\Filament\Resources\QuestionnaireAnswerResource;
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
