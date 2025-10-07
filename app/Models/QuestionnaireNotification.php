<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionnaireNotification extends Model
{
    protected $fillable = [
        'qnr_id',
        'broker_id',
        'customer_contact',
        'channel',
        'message',
        'status',
        'meta',
        'notified_at'
    ];

    protected $casts = [
        'meta' => 'array',
        'notified_at' => 'datetime',
    ];
}
