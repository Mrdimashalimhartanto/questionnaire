<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestionnaireInstance extends Model
{
    use HasFactory;

    protected $fillable = [
        'qnr_id',
        'template_id',
        'external_id',
        'broker_id',
        'questionnaire_name',
        'questionnaire_description',
        'questionnaire_json',
        'is_answered',
        'status',
        'cancel_reason',
        'cancelled_at',
        'callback_url',
        'redirect_url',
        'phone_number',
        'expired_at',
    ];

    protected $casts = [
        'questionnaire_json' => 'array',
        'is_answered' => 'boolean',
        'expired_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($instance) {
            $instance->qnr_id = self::generateQnrId();
        });
    }

    public static function generateQnrId(): string
    {
        $last = self::where('qnr_id', 'like', 'QNR-%')->orderByDesc('id')->first();
        $number = 0;

        if ($last && preg_match('/QNR-(\d+)/', $last->qnr_id, $matches)) {
            $number = (int) $matches[1];
        }

        return 'QNR-' . str_pad($number + 1, 5, '0', STR_PAD_LEFT);
    }

    public function template()
    {
        return $this->belongsTo(Questionnaire::class, 'template_questionnaire_id', 'questionnaire_id');
    }

    public function broker()
    {
        return $this->belongsTo(Broker::class, 'broker_id');
    }

    public function answers()
    {
        return $this->hasMany(QuestionnaireAnswer::class, 'qnr_id');
    }

    public function questionnaire()
    {
        return $this->belongsTo(
            Questionnaire::class,
            'template_id',       // foreign key di table `questionnaire_instances`
            'questionnaire_id'   // primary key di table `questionnaires`
        );
    }

    public function brokerQuestionnaire()
    {
        // Relasi simpel by qnr_id
        return $this->hasOne(BrokerQuestionnaire::class, 'qnr_id', 'qnr_id');
    }

    // ✅ check expired status
    public function isExpired()
    {
        return $this->expired_at !== null && $this->expired_at->lte(now());
    }

    // ✅ update expired otomatis
    public function checkAndExpire(): void
    {
        if ($this->status !== 'expired' && $this->isExpired()) {
            $this->status = 'expired';
            $this->saveQuietly(); // save tanpa trigger event besar2an
        }
    }
}
