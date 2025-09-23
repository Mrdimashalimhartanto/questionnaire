<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestionnaireAnswer extends Model
{
    use HasFactory;

    protected $table = 'questionnaire_answers';

    protected $casts = [
        'answers_json' => 'array', // otomatis decode JSON ke array
        'answered_at' => 'datetime',
    ];
    protected $fillable = [
        'qnr_id',
        'questionnaire_id',
        'answers_json',
    ];



    public function questionnaire()
    {
        return $this->belongsTo(Questionnaire::class, 'questionnaire_id', 'questionnaire_id');
    }

    public function instance()
    {
        return $this->belongsTo(QuestionnaireInstance::class, 'qnr_id', 'qnr_id');
    }
}