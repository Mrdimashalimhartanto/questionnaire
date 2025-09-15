<?php

namespace App\Filament\Resources\QuestionnaireResource\Pages;

use App\Filament\Resources\QuestionnaireResource;
use App\Models\Questionnaire;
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


    protected function shouldValidateFormBeforeAction(Action $action): bool
    {
        return $action->getName() !== 'preview';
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
                    // --- ambil state tanpa memicu validasi ---
                    $state = $this->form?->getRawState() ?? $this->data ?? [];

                    $name = (string) ($state['questionnaire_name'] ?? '');
                    $description = (string) ($state['questionnaire_description'] ?? '');

                    // fallback: questionnaire_json → question_list → []
                    $questions = $state['questionnaire_json'] ?? $state['question_list'] ?? [];

                    // kalau datang sebagai string JSON, decode dulu
                    if (is_string($questions)) {
                        $decoded = json_decode($questions, true);
                        $questions = is_array($decoded) ? $decoded : [];
                    } elseif (!is_array($questions)) {
                        $questions = [];
                    }

                    // ============================
                    // Prefetch semua nested (type 7)
                    // ============================
                    // helper decode fleksibel
                    $decode = static function ($raw): array {
                        if (is_array($raw)) {
                            return $raw;
                        }
                        if (is_string($raw)) {
                            $tmp = json_decode($raw, true);
                            return is_array($tmp) ? $tmp : [];
                        }
                        return [];
                    };

                    // antrian id nested dari root
                    $queue = collect($questions)
                        ->filter(fn($q) => (int) ($q['question_type'] ?? 0) === 7)
                        ->map(fn($q) => (string) ($q['questionnaire_id'] ?? ''))
                        ->filter()
                        ->values()
                        ->all();

                    $nestedMap = [];   // key: questionnaire_id (string), value: array pertanyaan
                    $visited = [];   // untuk cegah siklus
                    $maxDepth = 3;    // batasi kedalaman nested
                    $depth = 0;

                    while (!empty($queue) && $depth < $maxDepth) {
                        // distinct dan exclude yang sudah di-visit
                        $ids = array_values(array_unique(array_filter(
                            $queue,
                            fn($id) => $id !== '' && empty($visited[$id])
                        )));
                        $queue = [];
                        if (empty($ids)) {
                            break;
                        }

                        // pisah numeric id vs code
                        $numericIds = array_values(array_filter($ids, fn($v) => ctype_digit((string) $v)));
                        $codeIds = array_values(array_filter($ids, fn($v) => !ctype_digit((string) $v)));

                        // sekali query ke DB (hindari N+1)
                        $query = Questionnaire::query();
                        if (!empty($numericIds)) {
                            $query->whereIn('id', $numericIds);
                        }
                        if (!empty($codeIds)) {
                            $query->orWhereIn('questionnaire_id', $codeIds);
                        }
                        $rows = $query->get(['id', 'questionnaire_id', 'questionnaire_json']);

                        foreach ($rows as $row) {
                            $key = (string) $row->questionnaire_id;

                            if (isset($nestedMap[$key])) {
                                $visited[$key] = true;
                                continue;
                            }

                            $decoded = $decode($row->questionnaire_json);
                            $nestedMap[$key] = $decoded;
                            $visited[$key] = true;

                            // enqueue nested dari hasil decode
                            foreach ($decoded as $nq) {
                                if ((int) ($nq['question_type'] ?? 0) === 7) {
                                    $nid = (string) ($nq['questionnaire_id'] ?? '');
                                    if ($nid !== '' && empty($visited[$nid])) {
                                        $queue[] = $nid;
                                    }
                                }
                            }
                        }

                        $depth++;
                    }

                    return view('filament.questionnaires.preview', [
                        'questionnaire_name' => $name,
                        'questionnaire_description' => $description,
                        'questions' => $questions,
                        'nestedMap' => $nestedMap,   // ← dipakai di Blade case(7)
                        'nestedDepth' => $depth,
                        'nestedDepthMax' => $maxDepth,
                    ]);
                }),
        ];
    }

}
