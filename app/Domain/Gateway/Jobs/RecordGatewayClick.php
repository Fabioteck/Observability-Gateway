<?php

namespace App\Domain\Gateway\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class RecordGatewayClick implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected array $payload
    ) {}

    public function handle(): void
    {
        $ip = $this->payload['ip'] ?? '127.0.0.1';
        $ua = $this->payload['ua'] ?? '';
        $acceptLang = $this->payload['accept_language'] ?? '';
        $slug = $this->payload['slug'];

        $ipHash = hash('sha256', $ip);
        $uaHash = hash('sha256', $ua);
        $visitorHash = hash('sha256', $ip . $ua . date('Y-m-d'));

        // OS Detection
        $os = 'Altro';
        if (preg_match('/windows|win32|win64/i', $ua)) {
            $os = 'Windows';
        } elseif (preg_match('/macintosh|mac os x/i', $ua)) {
            $os = 'macOS';
        } elseif (preg_match('/android/i', $ua)) {
            $os = 'Android';
        } elseif (preg_match('/iphone|ipad|ipod/i', $ua)) {
            $os = 'iOS';
        } elseif (preg_match('/linux/i', $ua)) {
            $os = 'Linux';
        } elseif (preg_match('/bot|crawl|slurp|spider|mediapartners/i', $ua)) {
            $os = 'Bot';
        }

        // Browser Detection
        $browser = 'Altro';
        if (preg_match('/edg/i', $ua)) {
            $browser = 'Edge';
        } elseif (preg_match('/chrome|crios/i', $ua)) {
            $browser = 'Chrome';
        } elseif (preg_match('/firefox|fxios/i', $ua)) {
            $browser = 'Firefox';
        } elseif (preg_match('/safari/i', $ua)) {
            $browser = 'Safari';
        } elseif (preg_match('/opera|opr/i', $ua)) {
            $browser = 'Opera';
        } elseif (preg_match('/bot|crawl|slurp|spider|mediapartners/i', $ua)) {
            $browser = 'Bot';
        }

        // GeoIP Offline (Local / Italy / Ext)
        $isLocal = in_array($ip, ['127.0.0.1', '::1']) || str_starts_with($ip, '192.168.') || str_starts_with($ip, '10.');
        if ($isLocal) {
            $countryCode = 'LOCAL';
            $isItaly = true;
        } else {
            $isItLang = str_contains(strtolower($acceptLang), 'it');
            if ($isItLang) {
                $countryCode = 'IT';
                $isItaly = true;
            } else {
                $countryCode = 'EXT';
                $isItaly = false;
            }
        }

        // Insert into PostgreSQL
        DB::table('gateway_clicks')->insert([
            'slug' => $slug,
            'ip_hash' => $ipHash,
            'ua_hash' => $uaHash,
            'referer' => $this->payload['referer'] ?? null,
            'destination_url' => $this->payload['destination_url'],
            'country_code' => $countryCode,
            'is_italy' => $isItaly,
            'os' => $os,
            'browser' => $browser,
            'visitor_hash' => $visitorHash,
            'created_at' => now(),
        ]);

        // Redis Analytics Counters
        try {
            $today = date('Y-m-d');
            Redis::incr("analytics:slug:{$slug}:total");
            Redis::rawCommand('PFADD', "analytics:slug:{$slug}:uniques", $visitorHash);
            Redis::incr("analytics:slug:{$slug}:date:{$today}:total");
            Redis::rawCommand('PFADD', "analytics:slug:{$slug}:date:{$today}:uniques", $visitorHash);
        } catch (\Throwable) {
            // Fallback if Redis command fails
        }
    }
}
