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
        'status_flag',
    ];

    protected $casts = [
        'query' => 'array',
        'headers' => 'array',
    ];

    const STATUS_PENDING = 'pending';
    const STATUS_SUCCESS = 'success';
    const STATUS_FAILED = 'failed';
    const STATUS_RETRYING = 'retrying';
}
