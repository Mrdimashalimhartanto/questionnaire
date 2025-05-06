<?php

namespace App\Filament\Resources\QuestionnaireResource\Pages;

use App\Filament\Resources\QuestionnaireResource;
use App\Models\User;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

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

}
