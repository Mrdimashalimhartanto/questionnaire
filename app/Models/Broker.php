<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class Broker extends Authenticatable
{
    use HasFactory, HasRoles;

    protected $guard_name = 'broker'; // Penting

    protected $fillable = [
        'broker_id',
        'broker_name',
        'email',
        'password',
        'api_key',
        'secret_key',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($broker) {
            $latest = self::orderByDesc('id')->first();
            $number = $latest ? (int) str_replace('BRK-', '', $latest->broker_id) + 1 : 1;
            $broker->broker_id = 'BRK-' . str_pad($number, 5, '0', STR_PAD_LEFT);

            // Generate API Key & Secret Key
            $broker->api_key = self::generateRandomKey(32);
            $broker->secret_key = self::generateRandomKey(64);
        });
    }

    protected static function generateRandomKey($length = 32)
    {
        return substr(bin2hex(random_bytes($length)), 0, $length);
    }

    public function questionnaireInstances()
    {
        return $this->hasMany(QuestionnaireInstance::class, 'broker_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}