<?php

namespace App\Filament\Broker\Resources\QuestionnaireInstanceResource\Pages;

use App\Filament\Broker\Resources\QuestionnaireInstanceResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditQuestionnaireInstance extends EditRecord
{
    protected static string $resource = QuestionnaireInstanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
