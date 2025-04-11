<?php

namespace App\Filament\Resources\QuestionnaireLogResource\Pages;

use App\Filament\Resources\QuestionnaireLogResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditQuestionnaireLog extends EditRecord
{
    protected static string $resource = QuestionnaireLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
