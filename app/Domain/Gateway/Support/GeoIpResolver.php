<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;

final class GeoIpResolver
{
    private const array DATACENTER_KEYWORDS = [
        'amazon', 'aws', 'google cloud', 'google llc', 'microsoft', 'azure',
        'digitalocean', 'hetzner', 'ovh', 'linode', 'akamai', 'vultr',
        'alibaba', 'aliyun', 'tencent', 'oracle cloud', 'contabo', 'scaleway',
        'leaseweb', 'choopa', 'datacamp', 'm247', 'serverius', 'hostinger',
        'ionos', 'upcloud', 'fly.io', 'cloudflare', 'fastly', 'huawei cloud'
    ];

    public static function resolveBatch(array $ips): array
    {
        $results = [];
        $toFetch = [];

        foreach (array_unique($ips) as $ip) {
            $ip = trim((string)$ip);
            if ($ip === '') continue;

            if (self::isLocalIp($ip)) {
                $results[$ip] = [
                    'ip_address' => $ip,
                    'country_code' => 'LAN',
                    'country_name' => 'Rete Locale (LAN)',
                    'continent' => 'LAN Locale',
                    'isp' => 'Rete Locale',
                    'is_italy' => true,
                    'is_datacenter' => false,
                ];
                continue;
            }

            $cacheKey = "gateway:geoip:{$ip}";
            $cached = Redis::get($cacheKey);
            if ($cached) {
                $decoded = json_decode($cached, true);
                if (is_array($decoded)) {
                    $results[$ip] = $decoded;
                    continue;
                }
            }

            $toFetch[] = $ip;
        }

        foreach (array_chunk($toFetch, 100) as $chunk) {
            try {
                $payload = array_map(fn($ip) => [
                    'query' => $ip,
                    'fields' => 'status,query,country,countryCode,continent,continentCode,isp,org,hosting',
                ], $chunk);

                $resp = Http::timeout(8)->post('http://' . 'ip-api.com' . '/batch', $payload);
                if ($resp->successful()) {
                    foreach ($resp->json() as $row) {
                        $qIp = $row['query'] ?? null;
                        if (!$qIp) continue;

                        if (($row['status'] ?? '') === 'success') {
                            $cc = strtoupper((string)($row['countryCode'] ?? 'EXT'));
                            $cName = (string)($row['country'] ?? $cc);
                            $contCode = strtoupper((string)($row['continentCode'] ?? ''));
                            $isp = mb_substr(trim((string)($row['isp'] ?? $row['org'] ?? '')), 0, 115);
                            $hosting = (bool)($row['hosting'] ?? false);

                            $isDc = $hosting || self::matchesDatacenter($isp . ' ' . ($row['org'] ?? ''));
                            $macroArea = self::mapMacroArea($cc, $contCode);

                            $item = [
                                'ip_address' => $qIp,
                                'country_code' => $cc,
                                'country_name' => $cName,
                                'continent' => $macroArea,
                                'isp' => $isp ?: 'N/D',
                                'is_italy' => ($cc === 'IT'),
                                'is_datacenter' => $isDc,
                            ];

                            Redis::setex("gateway:geoip:{$qIp}", 2592000, json_encode($item));
                            $results[$qIp] = $item;
                        }
                    }
                }
            } catch (\Throwable) {
                // Fallback gestito sotto
            }

            foreach ($chunk as $ip) {
                if (!isset($results[$ip])) {
                    $results[$ip] = [
                        'ip_address' => $ip,
                        'country_code' => 'EXT',
                        'country_name' => 'Sconosciuto',
                        'continent' => 'Altro',
                        'isp' => 'N/D',
                        'is_italy' => false,
                        'is_datacenter' => false,
                    ];
                }
            }
        }

        return $results;
    }

    public static function resolveOne(string $ip): array
    {
        $batch = self::resolveBatch([$ip]);
        return $batch[$ip] ?? [
            'ip_address' => $ip,
            'country_code' => 'EXT',
            'country_name' => 'Sconosciuto',
            'continent' => 'Altro',
            'isp' => 'N/D',
            'is_italy' => false,
            'is_datacenter' => false,
        ];
    }

    private static function isLocalIp(string $ip): bool
    {
        return in_array($ip, ['127.0.0.1', '::1'], true)
            || str_starts_with($ip, '192.168.')
            || str_starts_with($ip, '10.')
            || (bool)preg_match('/^172\.(1[6-9]|2[0-9]|3[0-1])\./', $ip);
    }

    private static function matchesDatacenter(string $text): bool
    {
        $low = strtolower($text);
        foreach (self::DATACENTER_KEYWORDS as $kw) {
            if (str_contains($low, $kw)) {
                return true;
            }
        }
        return false;
    }

    private static function mapMacroArea(string $cc, string $contCode): string
    {
        if ($cc === 'IT') return 'Italia';
        if ($cc === 'US') return 'Stati Uniti';
        if ($cc === 'CN') return 'Cina';
        if ($contCode === 'EU') return 'Europa';
        if ($contCode === 'NA') return 'Nord America';
        if ($contCode === 'AS') return 'Asia';
        if ($contCode === 'SA') return 'Sud America';
        if ($contCode === 'OC') return 'Oceania';
        if ($contCode === 'AF') return 'Africa';
        return 'Altro';
    }
}
