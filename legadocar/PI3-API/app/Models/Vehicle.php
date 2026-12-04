<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use Auditable, SoftDeletes;

    /**
     * @var string[]
     */
    protected $fillable = [
        'user_id',
        'type',
        'brand',
        'brand_code',
        'model',
        'year',
        'plate',
        'mileage',
        'color',
        'renavam'
    ];

    protected $hidden = ['renavam'];

    /**
     * @return HasMany
     */
    public function maintenanceAlerts(): HasMany
    {
        return $this->hasMany(MaintenanceAlert::class, 'vehicle_id', 'id');
    }

    /**
     * @return HasMany
     */
    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class, 'vehicle_id', 'id');
    }

    /**
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany
     */
    public function transfers(): HasMany
    {
        return $this->hasMany(VehicleTransfer::class);
    }

    public function activeTransfer(): HasOne
    {
        return $this->hasOne(VehicleTransfer::class)
            ->ofMany(
                ['id' => 'max'],
                fn ($query) => $query->whereIn('status', ['pending', 'expired'])
            );
    }
}
