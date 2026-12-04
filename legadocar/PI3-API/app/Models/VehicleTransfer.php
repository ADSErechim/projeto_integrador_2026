<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleTransfer extends Model
{
    use Auditable;

    /**
     * @var string[]
     */
    protected $fillable = [
        'vehicle_id',
        'current_owner_id',
        'recipient_id',
        'recipient_email',
        'initiated_by',
        'owner_otp_hash',
        'recipient_otp_hash',
        'owner_validated_at',
        'recipient_validated_at',
        'status',
        'failed_attempts',
        'expires_at',
    ];

    /**
     * @var string[]
     */
    protected $casts = [
        'owner_validated_at'     => 'datetime',
        'recipient_validated_at' => 'datetime',
        'expires_at'             => 'datetime',
        'failed_attempts'        => 'integer',
    ];

    protected $hidden = [
        'owner_otp_hash',
        'recipient_otp_hash',
    ];

    /**
     * @return BelongsTo
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * @return BelongsTo
     */
    public function currentOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_owner_id');
    }

    /**
     * @return BelongsTo
     */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    /**
     * @return bool
     */
    public function isPending(): bool
    {
        return $this->status === 'pending' && $this->expires_at->isFuture();
    }
}
