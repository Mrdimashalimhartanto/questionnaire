<?php

namespace App\Filament\Broker\Resources\QuestionnaireResource\Pages;

use App\Filament\Broker\Resources\QuestionnaireResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateQuestionnaire extends CreateRecord
{
    protected static string $resource = QuestionnaireResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (auth('broker')->check()) {
            $data['broker_id'] = auth('broker')->id();
        }
        return $data;
    }
}

