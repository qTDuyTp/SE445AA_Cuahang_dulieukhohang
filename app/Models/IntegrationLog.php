<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IntegrationLog extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'source',
        'data_type',
        'raw_payload', // <-- THÊM
        'payload',
        'status',      // <-- THÊM
        'error_message', // <-- THÊM
        'summary',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'raw_payload' => 'array', // <-- THÊM
        'payload' => 'array',
    ];
}
