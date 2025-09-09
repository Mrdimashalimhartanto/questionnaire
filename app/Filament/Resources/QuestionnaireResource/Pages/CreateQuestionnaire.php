<?php

namespace App\Filament\Resources\QuestionnaireResource\Pages;

use App\Filament\Resources\QuestionnaireResource;
use App\Models\User;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Actions\Action;
use Illuminate\Contracts\View\View;

class CreateQuestionnaire extends CreateRecord
{
    protected static string $resource = QuestionnaireResource::class;


    // ✅ Notifikasi database setelah berhasil buat
    protected function afterCreate(): void
    {
        $user = User::where('name', $this->record->author)->first(); // ✅ benar

        if ($user) {
            Notification::make()
                ->title('Create Questionnaire')
                ->body('Questionnaire berhasil dibuat dan disimpan.')
                ->icon('heroicon-s-book-open')
                ->sendToDatabase([$user]); // ✅ HARUS array [$user]
        }
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction(),

            Action::make('preview')
                ->label('Preview')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->modalWidth('7xl')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->modalContent(function (): View {
                    // Ambil state form saat ini (v3)
                    $state = $this->form?->getState() ?? $this->data ?? [];

                    // Sesuaikan key sesuai schema-mu
                    $name = (string) ($state['questionnaire_name'] ?? '');
                    $description = (string) ($state['questionnaire_description'] ?? '');

                    // Repeater pertanyaan (ubah ke key milikmu: questionnaire_json / question_list)
                    $questions = $state['questionnaire_json']
                        ?? $state['question_list']
                        ?? [];

                    if (is_string($questions)) {
                        $decoded = json_decode($questions, true);
                        $questions = is_array($decoded) ? $decoded : [];
                    }

                    return view('filament.questionnaires.preview', [
                        'questionnaire_name' => $name,
                        'questionnaire_description' => $description,
                        'questions' => $questions,
                    ]);
                }),
        ];
    }

}
