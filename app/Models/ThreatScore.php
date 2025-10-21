<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThreatScore extends Model
{
    protected $fillable = [
        'ip_address',
        'score',
        'details',
        'status'
    ];

    protected $casts = [
        'details' => 'array',
        'score' => 'integer',
    ];
}
