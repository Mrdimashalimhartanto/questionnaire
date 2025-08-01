<?php

namespace App\Filament\Resources\BrokerQuestionnaireResource\Pages;

use App\Filament\Resources\BrokerQuestionnaireResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBrokerQuestionnaire extends EditRecord
{
    protected static string $resource = BrokerQuestionnaireResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
