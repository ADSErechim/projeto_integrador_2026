<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, HasRoles, Notifiable, SoftDeletes, Auditable;

    /**
     * @var string
     */
    protected string $guard_name = 'api';

    /**
     * @return void
     */
    protected static function booted(): void
    {
        static::deleting(function (User $user) {
            if (! $user->isForceDeleting()) {
                $user->forceFill([
                    'name'              => 'Usuário Removido',
                    'email'             => 'deleted_' . $user->id . '_' . Str::random(8) . '@anonymized.local',
                    'document'          => str_repeat('0', strlen((string) $user->document)),
                    'password'          => Str::random(32),
                    'remember_token'    => null,
                ])->saveQuietly();
            }
        });
    }

    /**
     * @var string[]
     */
    protected $fillable = [
        'name',
        'email',
        'document_type',
        'document',
        'password',
        'terms_accepted_at',
    ];

    /**
     * @var string[]
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return string[]
     */
    protected function casts(): array
    {
        return [
            'terms_accepted_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * @return HasMany
     */
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'user_id', 'id');
    }

    /**
     * @return HasMany
     */
    public function sentTransfers(): HasMany
    {
        return $this->hasMany(VehicleTransfer::class, 'current_owner_id');
    }

    /**
     * @return HasMany
     */
    public function receivedTransfers(): HasMany
    {
        return $this->hasMany(VehicleTransfer::class, 'recipient_id');
    }

    /**
     * @return mixed
     */
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * @return array
     */
    public function getJWTCustomClaims(): array
    {
        return [];
    }
}
