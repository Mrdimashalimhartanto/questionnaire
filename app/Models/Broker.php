<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Foundation\Auth\Access\Authorizable as AuthorizableTrait;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Traits\HasRoles;

class Broker extends Authenticatable implements FilamentUser, HasName, HasAvatar, AuthorizableContract
{
    use HasFactory, HasRoles, AuthorizableTrait, Notifiable;

    /** Guard Spatie Permission untuk broker */
    protected $guard_name = 'broker';

    protected $fillable = [
        'broker_id',
        'broker_name',
        'email',
        'password',
        'phone',
        'api_key',
        'secret_key',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'api_key',
        'secret_key',
    ];

    // Jika ingin auto-hash by cast, boleh ganti ini dan hapus mutator setPasswordAttribute
    // protected $casts = ['password' => 'hashed'];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (self $broker) {
            $latest = self::orderByDesc('id')->first();
            $number = $latest ? (int) str_replace('BRK-', '', $latest->broker_id) + 1 : 1;
            $broker->broker_id = 'BRK-' . str_pad($number, 5, '0', STR_PAD_LEFT);

            // Generate API Key & Secret Key
            $broker->api_key = self::generateRandomKey(32);
            $broker->secret_key = self::generateRandomKey(64);
        });
    }

    protected static function generateRandomKey(int $length = 32): string
    {
        return substr(bin2hex(random_bytes($length)), 0, $length);
    }

    /** ===== Relasi ===== */
    public function questionnaireInstances()
    {
        // Pastikan kolom foreign key sesuai skema kamu
        return $this->hasMany(QuestionnaireInstance::class, 'broker_id');
    }

    public function users()
    {
        // kalau relasi 1 broker punya banyak users
        return $this->hasMany(User::class, 'broker_id', 'id');
    }

    /** ===== Mutator password (kalau tidak pakai casts 'hashed') ===== */
    public function setPasswordAttribute($value): void
    {
        $this->attributes['password'] =
            $value && !str_starts_with((string) $value, '$2y$')
            ? Hash::make($value)
            : $value;
    }

    /** ===== Query scope untuk auth via API key/secret ===== */
    public function scopeByApiCredentials($q, string $api, string $secret)
    {
        return $q->where('api_key', $api)->where('secret_key', $secret);
    }

    /** ===== Filament access ke panel broker ===== */
    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'broker';
    }

    /** ====== FIX UTAMA: Nama untuk Filament (selalu string) ====== */
    public function getFilamentName(): string
    {
        $name = $this->broker_name
            ?? $this->name        // kalau suatu saat ada kolom name
            ?? $this->email
            ?? $this->broker_id;

        return is_string($name) && $name !== '' ? $name : 'Broker';
    }

    /** ====== Avatar: cegah Filament fallback yang butuh "name" ====== */
    public function getFilamentAvatarUrl(): ?string
    {
        // Boleh ganti dengan avatar milikmu; ini pakai UI Avatars agar selalu ada
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->getFilamentName());
    }

    /** ====== Safety net: expose virtual atribut "name" ====== */
    protected $appends = ['name'];

    protected function name(): Attribute
    {
        return Attribute::get(fn() => $this->getFilamentName());
    }

    public function broker()
    {
        return $this->belongsTo(Broker::class);
    }
}
