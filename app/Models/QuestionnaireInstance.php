<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class QuestionnaireInstance extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_ANSWERED = 'answered';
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
        'reissued_from_id',
        'reissued_to_id',
        'reissue_reason',
    ];

    protected $casts = [
        'questionnaire_json' => 'array',
        'is_answered' => 'boolean',
        'cancelled_at' => 'datetime',
        'created_at' => 'datetime:Asia/Jakarta',
        'expired_at' => 'datetime:Asia/Jakarta',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($instance) {
            $instance->qnr_id = self::generateQnrId();
        });
    }

    protected static function booted()
    {
        // generate qnr_id otomatis saat create
        static::creating(function ($instance) {
            $instance->qnr_id = self::generateQnrId();
        });

        // auto-update expired saat record diambil
        static::retrieved(function ($instance) {
            try {
                $instance->checkAndExpire();
            } catch (\Throwable $e) {
                Log::error("Failed auto-expire instance: " . $e->getMessage(), [
                    'qnr_id' => $instance->qnr_id ?? null,
                ]);
            }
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
    /**
     * Update status → expired jika sudah lewat expired_at
     */
    public function checkAndExpire(): void
    {
        if ($this->status !== 'expired' && $this->isExpired()) {
            $this->status = 'expired';
            $this->saveQuietly(); // update tanpa event besar2an
            Log::info("QuestionnaireInstance auto-expired", [
                'qnr_id' => $this->qnr_id,
                'expired_at' => $this->expired_at,
            ]);
        }
    }

    /**
     * Compute status dynamically:
     * - answered   => user sudah jawab
     * - expired    => belum dijawab dan expired_at < now
     * - active     => belum dijawab dan belum expired
     */
    public function getStatusAttribute()
    {
        if ($this->is_answered) {
            return 'answered';
        }

        if ($this->expired_at instanceof Carbon && $this->expired_at->isPast()) {
            return 'expired';
        }

        return 'pending'; // default kalau masih aktif & belum dijawab
    }

    // ======================================================
    // Computed status (tanpa bentrok kolom DB)
    // ======================================================

    /**
     * Status terhitung otomatis:
     * - answered => user sudah isi
     * - expired  => belum isi tapi sudah kadaluarsa
     * - pending  => belum isi dan masih aktif
     */

    public function getComputedStatusAttribute()
    {
        if ($this->is_answered) {
            return 'answered';
        }

        if ($this->expired_at instanceof Carbon && $this->expired_at->isPast()) {
            return 'expired';
        }

        return 'pending'; // default kalau masih aktif & belum dijawab
    }

    public function markAsAnswered()
    {
        if (!$this->is_answered) {
            $this->is_answered = true;
            $this->attributes['status'] = 'answered';
            $this->saveQuietly();

            Log::info("QuestionnaireInstance marked as answered", [
                'qnr_id' => $this->qnr_id,
            ]);
        }
    }

    public function reissuedFrom()
    {
        return $this->belongsTo(self::class, 'reissued_from_id');
    }

    public function reissuedTo()
    {
        return $this->hasOne(self::class, 'reissued_from_id');
    }
}
