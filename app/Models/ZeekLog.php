<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZeekLog extends Model
{
    protected $fillable = [
        'uid',
        'ts',
        'source_ip',
        'source_port',
        'destination_ip',
        'destination_port',
        'proto',
        'service',
        'conn_state'
    ];

    protected $casts = [
        'ts' => 'decimal:6',
        'source_port' => 'integer',
        'destination_port' => 'integer',
    ];
}
