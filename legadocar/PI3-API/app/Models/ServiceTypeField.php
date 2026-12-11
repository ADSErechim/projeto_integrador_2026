<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceTypeField extends Model
{
    /**
     * @var string
     */
    protected $table = 'service_type_fields';

    /**
     * @var string[]
     */
    protected $fillable = [
        'service_type_id',
        'name',
        'display_name',
        'field_type',
        'description',
        'options',
        'required',
        'required_if_field_filled',
        'order',
        'is_active',
    ];

    /**
     * @var string[]
     */
    protected $casts = [
        'options'   => 'array',
        'required'  => 'boolean',
        'order'     => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * @return BelongsTo
     */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    /**
     * @return BelongsTo
     */
    public function requiredIfField(): BelongsTo
    {
        return $this->belongsTo(self::class, 'required_if_field_filled');
    }
}
