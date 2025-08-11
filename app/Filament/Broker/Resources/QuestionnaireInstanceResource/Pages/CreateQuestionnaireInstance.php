<?php

namespace App\Filament\Broker\Resources\QuestionnaireInstanceResource\Pages;

use App\Filament\Broker\Resources\QuestionnaireInstanceResource;
use App\Models\Questionnaire;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateQuestionnaireInstance extends CreateRecord
{
    protected static string $resource = QuestionnaireInstanceResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Auth::user();

        // Ambil template berdasarkan questionnaire_id (bukan id autoincrement)
        $template = Questionnaire::where('questionnaire_id', $data['template_id'])->firstOrFail();

        $data['broker_id'] = $user?->broker_id;
        $data['questionnaire_name'] = $template->questionnaire_name ?? null;
        $data['questionnaire_description'] = $template->questionnaire_description ?? null;
        $data['questionnaire_json'] = $template->questionnaire_json ?? [];
        $data['is_answered'] = false;
        $data['status'] = 'pending';

        // Ambil helper field dari state form (karena dehydrated(false))
        $state = $this->form->getState();
        $days = (int) ($state['expired_in_days'] ?? 2);
        $days = $days > 0 ? $days : 2;

        $data['expired_at'] = now()->addDays($days);

        return $data;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Questionnaire berhasil dibuat';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
