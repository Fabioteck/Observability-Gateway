<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Models;

use Illuminate\Database\Eloquent\Model;

class GatewayClick extends Model
{
    protected $table = 'gateway_clicks';

    protected $fillable = [
        'slug',
        'ip_hash',
        'ua_hash',
        'referer',
        'destination_url',
        'country_code',
        'is_italy',
        'os',
        'browser',
        'visitor_hash',
    ];

    protected $casts = [
        'is_italy' => 'boolean',
    ];
}
