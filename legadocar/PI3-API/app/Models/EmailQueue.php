<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailQueue extends Model
{
    /**
     * @var string[]
     */
    protected $fillable = [
        'recipient',
        'subject',
        'template',
        'payload',
        'status',
        'attempts',
        'error_message',
    ];

    /**
     * @var string[]
     */
    protected $casts = [
        'payload' => 'array',
    ];
}
