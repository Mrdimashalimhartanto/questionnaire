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
                    // --- state tanpa validasi ---
                    $state = $this->form?->getRawState() ?? $this->data ?? [];

                    $name = (string) ($state['questionnaire_name'] ?? '');
                    $description = (string) ($state['questionnaire_description'] ?? '');

                    // fallback: questionnaire_json → question_list → []
                    $questions = $state['questionnaire_json'] ?? $state['question_list'] ?? [];
                    if (is_string($questions)) {
                        $decoded = json_decode($questions, true);
                        $questions = is_array($decoded) ? $decoded : [];
                    } elseif (!is_array($questions)) {
                        $questions = [];
                    }

                    // ============================
                    // Prefetch nested (type 7) — no N+1, no loop
                    // ============================
                    $decode = static function ($raw): array {
                        if (is_array($raw))
                            return $raw;
                        if (is_string($raw)) {
                            $tmp = json_decode($raw, true);
                            return is_array($tmp) ? $tmp : [];
                        }
                        return [];
                    };

                    // Antrian awal dari root
                    $queue = collect($questions)
                        ->filter(fn($q) => (int) ($q['question_type'] ?? 0) === 7)
                        ->map(fn($q) => (string) ($q['questionnaire_id'] ?? ''))
                        ->filter()
                        ->values()
                        ->all();

                    // Peta hasil & kontrol
                    $nestedMap = [];   // key: canonical code (questionnaire_id string) -> array pertanyaan
                    $idToCode = [];   // key: numeric id string -> questionnaire_id code (string)
                    $visited = [];   // set untuk cegah siklus (isi: id string & code string)
                    $maxDepth = 3;    // batas kedalaman
                    $nodeCap = 500;  // batas jumlah node total
                    $totalNodes = 0;

                    $t0 = microtime(true);
                    $timeBudget = 20;   // detik — guard anti timeout
        
                    $depth = 0;
                    while (!empty($queue) && $depth < $maxDepth) {
                        // time guard
                        if ((microtime(true) - $t0) > $timeBudget) {
                            break;
                        }

                        // distinct & exclude visited
                        $ids = array_values(array_unique(array_filter($queue, function ($id) use ($visited) {
                            return $id !== '' && empty($visited[(string) $id]);
                        })));
                        $queue = [];
                        if (empty($ids)) {
                            break;
                        }

                        // pisah numeric id vs code
                        $numericIds = array_values(array_filter($ids, fn($v) => ctype_digit((string) $v)));
                        $codeIds = array_values(array_filter($ids, fn($v) => !ctype_digit((string) $v)));

                        // sekali query (pakai group where supaya tidak "OR tanpa WHERE")
                        $rows = Questionnaire::query()
                            ->where(function ($q) use ($numericIds, $codeIds) {
                            if (!empty($numericIds)) {
                                $q->whereIn('id', $numericIds);
                            }
                            if (!empty($codeIds)) {
                                $q->orWhereIn('questionnaire_id', $codeIds);
                            }
                        })
                            ->get(['id', 'questionnaire_id', 'questionnaire_json']);

                        foreach ($rows as $row) {
                            $code = (string) $row->questionnaire_id;
                            $idS = (string) $row->id;

                            // tandai visited utk dua bentuk id
                            $visited[$code] = true;
                            $visited[$idS] = true;

                            // map id numeric -> code
                            $idToCode[$idS] = $code;

                            if (!isset($nestedMap[$code])) {
                                $decoded = $decode($row->questionnaire_json);
                                $nestedMap[$code] = $decoded;
                                $totalNodes++;
                                if ($totalNodes >= $nodeCap) {
                                    break 2; // keluar dua level (cap tercapai)
                                }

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
                        }

                        $depth++;
                    }

                    return view('filament.questionnaires.preview', [
                        'questionnaire_name' => $name,
                        'questionnaire_description' => $description,
                        'questions' => $questions,
                        'nestedMap' => $nestedMap, // dipakai di Blade
                        'idToCode' => $idToCode,  // untuk translasi id→code di Blade
                        'nestedDepth' => $depth,
                        'nestedDepthMax' => $maxDepth,
                    ]);
                }),
        ];
    }

}
