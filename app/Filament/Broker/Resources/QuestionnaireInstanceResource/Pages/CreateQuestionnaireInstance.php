<?php

namespace App\Filament\Broker\Resources\QuestionnaireInstanceResource\Pages;

use App\Filament\Broker\Resources\QuestionnaireInstanceResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

// service BARU yang kita buat
use App\Services\BrokerQuestionnaireCreateService;

// ambil kembali record setelah dibuat
use App\Models\QuestionnaireInstance;
use Filament\Facades\Filament;

class CreateQuestionnaireInstance extends CreateRecord
{
    protected static string $resource = QuestionnaireInstanceResource::class;

    /**
     * Override proses create agar tidak mass-assign ke model langsung.
     * Kita delegasikan ke BrokerQuestionnaireCreateService::createViaPanel()
     * lalu kembalikan Model instance-nya untuk kompatibel dengan Filament.
     */
    protected function handleRecordCreation(array $data): Model
    {
        // Ambil user dari guard panel Filament (lebih akurat untuk multi-guard)
        // Ensure $broker is an instance of App\Models\Broker
        $broker = Auth::guard('broker')->user();

        if (!$broker || !($broker instanceof \App\Models\Broker)) {
            abort(403, 'Not authenticated as broker.');
        }

        $resp = app(BrokerQuestionnaireCreateService::class)
            ->createViaPanel($data, $broker);

        session()->flash('api_response', [
            'code' => 201,
            'status' => 'success',
            'data' => $resp,
        ]);

        Notification::make()
            ->title('Questionnaire created')
            ->body('QNR: ' . ($resp['qnr_id'] ?? '-') . ' | URL: ' . ($resp['questionnaire_url'] ?? '-'))
            ->success()
            ->send();

        return QuestionnaireInstance::where('qnr_id', $resp['qnr_id'])->firstOrFail();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('create');
    }
}
