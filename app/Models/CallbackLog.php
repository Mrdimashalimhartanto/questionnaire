<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CallbackLog extends Model
{
    protected $table = 'callback_logs';

    protected $fillable = [
        'external_id',
        'method',
        'path',
        'query',
        'headers',
        'payload',
        'ip',
        'user_agent',
        'response_status',
        'notes',
    ];

    protected $casts = [
        'query' => 'array',
        'headers' => 'array',
    ];
}
