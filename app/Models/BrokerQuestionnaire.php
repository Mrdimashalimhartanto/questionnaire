<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BrokerQuestionnaire extends Model
{
    protected $fillable = [
        'qnr_id',
        'broker_id',
        'external_id',
        'question_template_code',
        'questionnaire_url',
    ];
}
