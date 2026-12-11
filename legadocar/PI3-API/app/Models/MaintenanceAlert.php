<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceAlert extends Model
{
    use Auditable;

    /**
     * @var string[]
     */
    protected $fillable
        = [
            'title',
            'description',
            'vehicle_id',
            'user_id',
            'service_type_id',
            'date_due',
            'mileage_due',
            'mileage_notified_at',
            'status',
            'maintenance_id',
            'completed_at',
        ];

    /**
     * @return string[]
     */
    protected function casts(): array
    {
        return [
            'date_due'            => 'date',
            'mileage_due'         => 'integer',
            'mileage_notified_at' => 'datetime',
            'completed_at'        => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }
}
