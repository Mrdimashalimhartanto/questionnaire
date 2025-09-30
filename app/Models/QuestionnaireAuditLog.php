<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionnaireAuditLog extends Model
{
    public $timestamps = false;
    protected $table = 'questionnaire_audit_logs';
    protected $fillable = [
        'qnr_id',
        'user_id',
        'broker_id',
        'attempt_type',
        'status',
        'reason',
        'ip',
        'user_agent',
        'payload',
        'route',
        'created_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'created_at' => 'datetime',
    ];
}
