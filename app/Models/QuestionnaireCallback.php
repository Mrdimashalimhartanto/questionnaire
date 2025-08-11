<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionnaireCallback extends Model
{
    protected $fillable = [
        'qnr_id',
        'external_id',
        'template_id',
        'is_answered',
        'status',
        'submitted_at',
        'answers_json',
        'headers_json',
        'raw_payload'
    ];

    protected $casts = [
        'is_answered' => 'boolean',
        'submitted_at' => 'datetime',
        'answers_json' => 'array',
        'headers_json' => 'array',
        'raw_payload' => 'array',
    ];

    protected $hidden = [
        'headers_json',
    ];
}
