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
        'payload' => 'array',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';
    public const STATUS_RETRYING = 'retrying';

    /**
     * Auto-convert array/object ke JSON sebelum simpan.
     */

    public function setAttribute($key, $value)
    {
        if (in_array($key, ['query', 'headers', 'payload']) && is_array($value)) {
            $value = json_encode($value);
        }

        return parent::setAttribute($key, $value);
    }
}
