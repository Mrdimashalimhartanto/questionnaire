<?php

namespace App\Models;

use App\Helpers\LogHelper;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
        $lastId = self::orderBy('id', 'desc')->first();
        $number = $lastId ? intval(substr($lastId->questionnaire_id, 5)) + 1 : 1;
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
}