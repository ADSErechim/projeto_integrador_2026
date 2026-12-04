<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Maintenance extends Model
{
    use Auditable;

    /**
     * @var string[]
     */
    protected $fillable = [
        'user_id',
        'vehicle_id',
        'service_type_id',
        'description',
        'cost',
        'service_date',
        'mileage',
        'payload',
    ];

    /**
     * @return string[]
     */
    protected function casts(): array
    {
        return [
            'payload'      => 'array',
            'service_date' => 'date',
            'cost'         => 'decimal:2',
            'mileage'      => 'integer',
        ];
    }

    /**
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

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
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    /**
     * @return HasMany
     */
    public function maintenanceAttachments(): HasMany
    {
        return $this->hasMany(MaintenanceAttachment::class);
    }
}
