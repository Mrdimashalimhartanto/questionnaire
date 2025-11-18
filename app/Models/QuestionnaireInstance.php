<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class QuestionnaireInstance extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_ANSWERED = 'answered';
    public const STATUS_CANCELLED = 'cancelled';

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

        // generate qnr_id otomatis saat create
        static::creating(function ($instance) {
            $instance->qnr_id = self::generateQnrId();
        });
    }

    protected static function booted()
    {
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
    public function isExpired(): bool
    {
        return $this->expired_at !== null && $this->expired_at->lte(now());
    }

    /**
     * Update status → expired jika sudah lewat expired_at,
     * TAPI tidak menimpa jika sudah expired / cancelled.
     */
    public function checkAndExpire(): void
    {
        $rawStatus = $this->getRawOriginal('status');

        // jangan ubah kalau sudah expired atau cancelled
        if (\in_array($rawStatus, [self::STATUS_EXPIRED, self::STATUS_CANCELLED], true)) {
            return;
        }

        if ($this->isExpired()) {
            $this->forceFill(['status' => self::STATUS_EXPIRED])->saveQuietly();

            Log::info("QuestionnaireInstance auto-expired", [
                'qnr_id' => $this->qnr_id,
                'expired_at' => $this->expired_at,
            ]);
        }
    }

    /**
     * Accessor status:
     * - Kalau kolom 'status' di DB sudah ada (pending/answered/expired/cancelled/etc) → pakai itu.
     * - Kalau kosong, hitung otomatis dari is_answered & expired_at.
     */
    public function getStatusAttribute($value)
    {
        // 1. Kalau DB sudah punya nilai eksplisit, hormati itu.
        if ($value !== null && $value !== '') {
            return $value;
        }

        // 2. Fallback: hitung otomatis
        if ($this->is_answered) {
            return self::STATUS_ANSWERED;
        }

        if ($this->expired_at instanceof Carbon && $this->expired_at->isPast()) {
            return self::STATUS_EXPIRED;
        }

        return self::STATUS_PENDING;
    }

    // ======================================================
    // Computed status (tanpa bentrok kolom DB)
    // ======================================================

    /**
     * Status terhitung otomatis, selalu dihitung ulang tapi tetap
     * mempertimbangkan status raw dari DB sebagai prioritas.
     */
    public function getComputedStatusAttribute()
    {
        // Pakai accessor di atas tapi dengan raw value dari DB
        $rawStatus = $this->getRawOriginal('status');

        return $this->getStatusAttribute($rawStatus);
    }

    public function markAsAnswered(): void
    {
        if (!$this->is_answered) {
            $this->is_answered = true;
            $this->attributes['status'] = self::STATUS_ANSWERED;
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
