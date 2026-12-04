<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VerificationEmail extends Model
{
    /**
     * @var string[]
     */
    protected $fillable = [
        'email',
        'code',
        'expires_at',
        'verified_at',
    ];

    /**
     * @return string[]
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }
}
