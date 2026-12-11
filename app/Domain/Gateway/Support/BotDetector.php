<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Support;

final class BotDetector
{
    private const array BOT_PATTERNS = [
        'bot', 'crawl', 'spider', 'slurp', 'curl', 'wget', 'python', 'go-http', 
        'axios', 'node', 'okhttp', 'java/', 'php/', 'ruby', 'perl', 'headless', 
        'phantom', 'selenium', 'puppeteer', 'playwright', 'gptbot', 'claudebot', 
        'bytespider', 'ahrefs', 'semrush', 'mj12bot', 'dotbot', 'petalbot', 
        'yandex', 'baidu', 'bingpreview', 'facebookexternalhit', 'whatsapp', 
        'telegrambot', 'uptime', 'monitor', 'scan', 'nikto', 'sqlmap', 'nmap', 
        'masscan', 'zgrab', 'censys', 'shodan'
    ];

    private const array SUSPICIOUS_PATHS = [
        'wp-admin', 'wp-login', 'wp-content', 'wp-includes', '.env', '.git', 
        'xmlrpc', 'phpmyadmin', 'admin', 'config', 'backup', '.sql', '.zip', 
        '.tar', 'robots.txt', 'sitemap.xml', '.well-known', 'ads.txt', 'cgi-bin'
    ];

    private const array BOT_STATUS_CODES = [403, 404, 405, 444];

    public static function isBot(?string $userAgent, ?string $path = null, ?int $statusCode = null): bool
    {
        // 1. Check status code
        if ($statusCode !== null && in_array($statusCode, self::BOT_STATUS_CODES, true)) {
            return true;
        }

        // 2. Check User-Agent
        if ($userAgent === null || trim($userAgent) === '' || strlen(trim($userAgent)) < 15) {
            return true;
        }

        $lowerUa = strtolower($userAgent);
        foreach (self::BOT_PATTERNS as $pattern) {
            if (str_contains($lowerUa, $pattern)) {
                return true;
            }
        }

        // 3. Check Path
        if ($path !== null) {
            $lowerPath = strtolower($path);
            foreach (self::SUSPICIOUS_PATHS as $susPath) {
                if (str_contains($lowerPath, $susPath)) {
                    return true;
                }
            }
        }

        return false;
    }
}
