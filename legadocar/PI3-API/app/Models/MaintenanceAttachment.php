<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceAttachment extends Model
{
    /**
     * @var string[]
     */
    protected $fillable = [
        'maintenance_id',
        'original_name',
        'file_path',
        'mime_type',
        'file_size',
    ];

    /**
     * @return BelongsTo
     */
    public function maintenance(): BelongsTo
    {
        return $this->belongsTo(Maintenance::class);
    }
}
