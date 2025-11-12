<?php

namespace App\Models;

use App\Helpers\LogHelper;
use Filament\Forms\Components\Builder;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;

class Questionnaire extends Model
{
    use HasFactory;

    protected $fillable = [
        'questionnaire_id',
        'questionnaire_name',
        'questionnaire_description',
        'questionnaire_json',
        'author',
        'is_created',
        'broker_id',
    ];



    protected $casts = [
        'questionnaire_json' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($questionnaire) {
            // Generate kode unik questionnaire_id
            $questionnaire->questionnaire_id = self::generateQuestionnaireId();

            // Inject nama admin (Login Filament) ke kolom author
            if (Auth::check()) {
                $questionnaire->author = Auth::user()->name;
            }

            // ✅ Set status is_created otomatis
            $questionnaire->is_created = true;

            // Assign broker_id jika broker login
            if (Auth::guard('broker')->check()) {
                $questionnaire->broker_id = Auth::guard('broker')->id();
            }
        });

        // Event: Ketika membuat data
        static::created(function ($questionnaire) {
            LogHelper::logQuestionnaireChange(
                $questionnaire->questionnaire_id,
                'create',
                null,
                $questionnaire->toArray()
            );
        });
    }

    private static function generateQuestionnaireId(): string
    {
        // Ambil nilai numerik terbesar dari questionnaire_id (mengabaikan prefix 'QTC-')
        $max = self::selectRaw("MAX(CAST(SUBSTRING(questionnaire_id, 5) AS UNSIGNED)) as max_number")
            ->value('max_number');

        $number = $max ? intval($max) + 1 : 1;

        return 'QTC-' . str_pad($number, 5, '0', STR_PAD_LEFT);
    }


    public static function storeJson($questionnaire): void
    {
        $data = [
            'questionnaire_id' => $questionnaire->questionnaire_id,
            'questionnaire_name' => $questionnaire->questionnaire_name,
            'questionnaire_description' => $questionnaire->questionnaire_description,
            'questions' => $questionnaire->questions->map(fn($q) => [
                'question_text' => $q->question_text,
                'question_type' => $q->question_type,
                'options' => $q->options->pluck('option_text')
            ]),
        ];
        $questionnaire->update(['questionnaire_json' => json_encode($data)]);
    }

    public function answers()
    {
        return $this->hasMany(QuestionnaireAnswer::class, 'questionnaire_id', 'questionnaire_id');
    }


    // ✅ Tambahkan relasi author ke user
    public function author()
    {
        return $this->belongsTo(User::class, 'author');
    }

    public function instance()
    {
        return $this->hasOne(QuestionnaireInstance::class, 'template_id', 'id');
    }

    public function broker()
    {
        return $this->belongsTo(Broker::class, 'broker_id');
    }

    // scope untuk filter by broker
    public function scopeOfBroker(Builder $q, $brokerId)
    {
        if ($brokerId === null) {
            return $q->whereNull('broker_id'); // optional: global templates
        }
        return $q->where('broker_id', $brokerId);
    }

    // di App\Models\Questionnaire.php (masukkan di dalam class)
    public static function sanitizeQuestionnaireJson(mixed $input): array
    {
        // decode kalau string
        if (is_string($input)) {
            $decoded = json_decode($input, true);
            $items = is_array($decoded) ? $decoded : [];
        } elseif (is_array($input)) {
            $items = $input;
        } else {
            $items = [];
        }

        $result = [];

        foreach ($items as $raw) {
            if (!is_array($raw)) {
                continue;
            }

            // always require minimal fields
            $question_desc = trim((string) ($raw['question_desc'] ?? ''));
            if ($question_desc === '') {
                // skip entirely empty question rows
                continue;
            }

            $type = isset($raw['question_type']) ? (int) $raw['question_type'] : 0;
            $item = [
                'question_desc' => $question_desc,
                'question_type' => $type,
            ];

            // helper to clean option repeaters (keeps only option_text non-empty)
            $cleanOptions = function ($maybeOptions) {
                $out = [];
                if (!is_array($maybeOptions))
                    return $out;
                foreach ($maybeOptions as $k => $v) {
                    $text = null;
                    if (is_array($v) && array_key_exists('option_text', $v)) {
                        $text = trim((string) $v['option_text']);
                    } elseif (is_string($v)) {
                        $text = trim($v);
                    }
                    if ($text !== '' && $text !== null) {
                        // preserve key for uniqueness (you may reindex if prefer numeric)
                        $out[$k] = ['option_text' => $text];
                    }
                }
                return $out;
            };

            switch ($type) {
                case 1: // Simple Text
                    if (isset($raw['simple_text']) && trim((string) $raw['simple_text']) !== '') {
                        $item['simple_text'] = trim((string) $raw['simple_text']);
                    }
                    break;

                case 2: // Format Date
                    if (!empty($raw['format_date'])) {
                        $item['format_date'] = $raw['format_date'];
                    }
                    break;

                case 3: // Single Choice (keep options only if non-empty)
                    $opts = $cleanOptions($raw['single_choice_options'] ?? []);
                    if (!empty($opts))
                        $item['single_choice_options'] = $opts;
                    break;

                case 4: // Multiple Choice
                    $opts = $cleanOptions($raw['multiple_choice_options'] ?? []);
                    if (!empty($opts))
                        $item['multiple_choice_options'] = $opts;
                    break;

                case 5: // Yes/No with other question
                    $answer = $raw['yes_or_no_with_other_question'] ?? null;
                    if (in_array($answer, ['yes', 'no'], true)) {
                        $item['yes_or_no_with_other_question'] = $answer;
                        if ($answer === 'yes') {
                            if (!empty($raw['question_additional']) && trim((string) $raw['question_additional']) !== '') {
                                $item['question_additional'] = trim((string) $raw['question_additional']);
                                if (!empty($raw['question_additional_type'])) {
                                    $item['question_additional_type'] = $raw['question_additional_type'];
                                }
                            }
                        } else { // no
                            if (!empty($raw['question_additional_no']) && trim((string) $raw['question_additional_no']) !== '') {
                                $item['question_additional_no'] = trim((string) $raw['question_additional_no']);
                                if (!empty($raw['question_additional_type_no'])) {
                                    $item['question_additional_type_no'] = $raw['question_additional_type_no'];
                                }
                            }
                        }
                    }
                    break;

                case 6: // Question with child question
                    if (!empty($raw['question_additional_type_with_child_question']) && trim((string) $raw['question_additional_type_with_child_question']) !== '') {
                        $item['question_additional_type_with_child_question'] = trim((string) $raw['question_additional_type_with_child_question']);
                        if (!empty($raw['question_additional_type_with_child_question_options'])) {
                            $item['question_additional_type_with_child_question_options'] = $raw['question_additional_type_with_child_question_options'];
                        }
                    }
                    break;

                case 7: // Yes/No with nested questionnaire
                    $fa = $raw['for_answer_with_nested_questionnaire'] ?? null;
                    if (in_array($fa, ['yes', 'no'], true)) {
                        $item['for_answer_with_nested_questionnaire'] = $fa;
                        if (!empty($raw['questionnaire_id'])) {
                            $item['questionnaire_id'] = $raw['questionnaire_id'];
                        }
                    }
                    break;

                case 8: // Upload KTP
                    // If you store uploaded file path in template (rare), keep non-empty array
                    if (!empty($raw['upload_ktp'])) {
                        // keep only non-empty entries
                        $uploads = array_values(array_filter($raw['upload_ktp'], function ($u) {
                            return !empty($u);
                        }));
                        if (!empty($uploads)) {
                            $item['upload_ktp'] = $uploads;
                        }
                    }
                    break;

                default:
                    // unknown type: keep only desc & type
                    break;
            }

            // push only if item has at least question_desc
            if (!empty($item['question_desc'])) {
                $result[] = $item;
            }
        }

        // reindex numeric keys
        return array_values($result);
    }


    public function setQuestionnaireJsonAttribute($value): void
    {
        $clean = self::sanitizeQuestionnaireJson($value);
        $this->attributes['questionnaire_json'] = json_encode($clean, JSON_UNESCAPED_UNICODE);
    }
}