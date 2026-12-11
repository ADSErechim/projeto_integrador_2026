<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceType extends Model
{
    use SoftDeletes;

    /**
     * @var string[]
     */
    protected $fillable = [
        'description',
        'identifier',
        'name',
        'is_active'
    ];

    /**
     * @return HasMany
     */
    public function fields(): HasMany
    {
        return $this->hasMany(ServiceTypeField::class, 'service_type_id');
    }

    /**
     * Permite usar o 'identifier' nas rotas em vez do ID numérico.
     * @return string
     */
    public function getRouteKeyName(): string
    {
        return 'identifier';
    }
}
