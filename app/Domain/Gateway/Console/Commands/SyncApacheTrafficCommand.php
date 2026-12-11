<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use App\Domain\Gateway\Models\Domain;

final class SyncApacheTrafficCommand extends Command
{
    protected $signature = 'gateway:sync-apache-traffic';
    protected $description = 'Sync Apache access logs incrementally into gateway_clicks for all active domains';

    public function handle(): int
    {
        $this->info('Starting Apache traffic synchronization...');

        // 1. Parse Apache VHosts configuration
        $vhostMap = $this->parseApacheVHosts();
        $hostToLog = $vhostMap['hosts'];
        $docRootToLog = $vhostMap['docroots'];

        $domains = Domain::where('is_active', true)->get();
        if ($domains->isEmpty()) {
            $this->info('No active domains found.');
            return self::SUCCESS;
        }

        $staticExtensions = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'ico', 'webp', 'woff', 'woff2', 'ttf', 'map', 'mp3', 'mp4', 'json', 'xml'];
        $botKeywords = ['internal dummy connection', 'bot', 'crawl', 'spider', 'google-lens', 'visionheight', 'pingdom', 'uptimebot', 'lighthouse'];

        $totalInserted = 0;

        foreach ($domains as $domain) {
            $logFile = $this->resolveLogFile($domain, $hostToLog, $docRootToLog);
            if (!file_exists($logFile) || !is_readable($logFile)) {
                $this->warn("Log file not readable or missing for domain {$domain->slug}: {$logFile}");
                continue;
            }

            $inode = @fileinode($logFile);
            $size = @filesize($logFile);
            $md5 = md5($logFile);
            $offsetKey = "gateway:log_offset:{$md5}";
            $inodeKey = "gateway:log_inode:{$md5}";

            $storedInode = Redis::get($inodeKey);
            $storedOffset = Redis::get($offsetKey);

            $handle = @fopen($logFile, 'r');
            if (!$handle) {
                continue;
            }

            // Determine starting point
            if ($storedInode !== (string)$inode || $storedOffset === false || $storedOffset === null || (int)$storedOffset > $size) {
                // File rotated or first run: start from last 150 lines
                $this->info("Initializing or rotating log for {$domain->slug}, reading last 150 lines...");
                $lines = $this->tailFileLines($logFile, 150);
                $newOffset = $size;
            } else {
                // Seek to stored offset
                @fseek($handle, (int)$storedOffset);
                $lines = [];
                while (($line = fgets($handle)) !== false) {
                    $lines[] = trim($line);
                }
                $newOffset = ftell($handle);
            }
            @fclose($handle);

            if (empty($lines)) {
                Redis::set($offsetKey, $newOffset);
                Redis::set($inodeKey, $inode);
                continue;
            }

            $domainInserted = 0;
            $batch = [];

            foreach ($lines as $line) {
                if (empty($line)) {
                    continue;
                }

                // Parse Apache combined log format:
                // %h %l %u %t \"%r\" %>s %b \"%{Referer}i\" \"%{User-Agent}i\"
                if (!preg_match('/^(\S+) \S+ \S+ \[(.*?)\] "(.*?)" (\d+) (\S+) "(.*?)" "(.*?)"/', $line, $matches)) {
                    continue;
                }

                $ip = $matches[1];
                $rawDate = $matches[2];
                $request = $matches[3];
                $status = (int)$matches[4];
                $referer = $matches[6];
                $userAgent = $matches[7];

                // Filter status (include common bot/scanner statuses like 403, 404, 405, 444 for bot tracking)
                if (!in_array($status, [200, 301, 302, 304, 403, 404, 405, 444], true)) {
                    continue;
                }

                // Parse request method and uri
                $reqParts = explode(' ', $request);
                $method = strtoupper($reqParts[0] ?? 'GET');
                if (!in_array($method, ['GET', 'HEAD'], true)) {
                    continue;
                }

                $uri = $reqParts[1] ?? '/';
                $parsedPath = parse_url($uri, PHP_URL_PATH);
                $path = (is_string($parsedPath) && $parsedPath !== '') ? $parsedPath : '/';

                // Exclude static assets
                $ext = pathinfo((string)$path, PATHINFO_EXTENSION);
                if (!empty($ext) && in_array(strtolower($ext), $staticExtensions, true)) {
                    continue;
                }

                // Detect bot/scanner traffic
                $isBot = \App\Domain\Gateway\Support\BotDetector::isBot($userAgent, $path, $status);

                // Parse timestamp
                $dt = \DateTime::createFromFormat('d/M/Y:H:i:s O', $rawDate);
                $createdAt = $dt ? $dt->format('Y-m-d H:i:s') : now();

                // Hashes & detection
                $ipHash = hash('sha256', $ip);
                $uaHash = hash('sha256', $userAgent);
                $dateStr = $dt ? $dt->format('Y-m-d') : date('Y-m-d');
                $visitorHash = hash('sha256', $ip . $userAgent . $dateStr);

                $os = $this->detectOs($userAgent);
                $browser = $this->detectBrowser($userAgent);

                $geo = \App\Domain\Gateway\Support\GeoIpResolver::resolveOne($ip);
                if (!empty($geo['is_datacenter'])) {
                    $isBot = true;
                }

                $batch[] = [
                    'slug' => $domain->slug,
                    'ip_hash' => $ipHash,
                    'ip_address' => $ip,
                    'ua_hash' => $uaHash,
                    'referer' => $referer !== '-' ? $referer : null,
                    'destination_url' => $domain->redirect_url,
                    'country_code' => $geo['country_code'],
                    'country_name' => $geo['country_name'],
                    'continent' => $geo['continent'],
                    'isp' => $geo['isp'],
                    'is_italy' => $geo['is_italy'],
                    'os' => $os,
                    'browser' => $browser,
                    'visitor_hash' => $visitorHash,
                    'is_bot' => $isBot,
                    'created_at' => $createdAt,
                ];

                $domainInserted++;
                $totalInserted++;

                // Redis counters update
                try {
                    $dayKey = $dt ? $dt->format('Y-m-d') : date('Y-m-d');
                    Redis::incr("analytics:slug:{$domain->slug}:total");
                    Redis::rawCommand('PFADD', "analytics:slug:{$domain->slug}:uniques", $visitorHash);
                    Redis::incr("analytics:slug:{$domain->slug}:date:{$dayKey}:total");
                    Redis::rawCommand('PFADD', "analytics:slug:{$domain->slug}:date:{$dayKey}:uniques", $visitorHash);
                } catch (\Throwable) {
                    // Ignore Redis errors
                }

                if (count($batch) >= 100) {
                    DB::table('gateway_clicks')->insert($batch);
                    $batch = [];
                }
            }

            if (!empty($batch)) {
                DB::table('gateway_clicks')->insert($batch);
            }

            Redis::set($offsetKey, $newOffset);
            Redis::set($inodeKey, $inode);

            if ($domainInserted > 0) {
                $this->info("Synced {$domainInserted} visits for domain: {$domain->slug}");
                Cache::forget('gateway:analytics:global');
                Cache::forget("domain:audit:{$domain->id}");
            }
        }

        $this->info("Sync complete. Total new visits synced: {$totalInserted}");
        return self::SUCCESS;
    }

    private function parseApacheVHosts(): array
    {
        $hosts = [];
        $docroots = [];
        $sitesDir = '/etc/apache2/sites-enabled';
        if (!is_dir($sitesDir)) {
            return ['hosts' => $hosts, 'docroots' => $docroots];
        }

        $files = glob($sitesDir . '/*.conf');
        if (empty($files)) {
            return ['hosts' => $hosts, 'docroots' => $docroots];
        }

        foreach ($files as $file) {
            $content = @file_get_contents($file);
            if (!$content) {
                continue;
            }

            // Expand ${APACHE_LOG_DIR}
            $content = str_replace('${APACHE_LOG_DIR}', '/var/log/apache2', $content);

            // Split by VirtualHost blocks
            preg_match_all('/<VirtualHost\b[^>]*>(.*?)<\/VirtualHost>/s', $content, $vhosts);
            foreach ($vhosts[1] as $vhostBlock) {
                $serverNames = [];
                if (preg_match_all('/^\s*ServerName\s+([^\s#]+)/m', $vhostBlock, $snMatches)) {
                    $serverNames = array_merge($serverNames, $snMatches[1]);
                }
                if (preg_match_all('/^\s*ServerAlias\s+([^\s#]+)/m', $vhostBlock, $saMatches)) {
                    $serverNames = array_merge($serverNames, $saMatches[1]);
                }

                $docRoot = null;
                if (preg_match('/^\s*DocumentRoot\s+([^\s#]+)/m', $vhostBlock, $drMatches)) {
                    $docRoot = trim($drMatches[1], '"\'');
                }

                $customLog = null;
                if (preg_match('/^\s*CustomLog\s+([^\s#]+)/m', $vhostBlock, $clMatches)) {
                    $customLog = trim($clMatches[1], '"\'');
                }

                if ($customLog && !str_starts_with($customLog, '/')) {
                    $customLog = '/var/log/apache2/' . $customLog;
                }

                if ($docRoot) {
                    $normDocRoot = rtrim($docRoot, '/');
                    if ($customLog) {
                        $docroots[$normDocRoot] = $customLog;
                    }
                }

                foreach ($serverNames as $host) {
                    $host = strtolower(trim($host));
                    if ($customLog) {
                        $hosts[$host] = $customLog;
                    }
                }
            }
        }

        return ['hosts' => $hosts, 'docroots' => $docroots];
    }

    private function resolveLogFile(Domain $domain, array $hostToLog, array $docRootToLog): string
    {
        // 1. Check redirect_url host
        $redirectUrl = $domain->redirect_url;
        $host = parse_url($redirectUrl, PHP_URL_HOST);
        if ($host) {
            $host = strtolower(trim($host));
            if (isset($hostToLog[$host])) {
                return $hostToLog[$host];
            }
            $withoutWww = preg_replace('/^www\./', '', $host);
            if (isset($hostToLog[$withoutWww])) {
                return $hostToLog[$withoutWww];
            }
            if (isset($hostToLog['www.' . $withoutWww])) {
                return $hostToLog['www.' . $withoutWww];
            }
        }

        // 2. Check slug as host/alias
        $slugHost = strtolower(trim($domain->slug)) . '.local';
        if (isset($hostToLog[$slugHost])) {
            return $hostToLog[$slugHost];
        }

        // 3. Check folder_path or docroot
        $folderPath = $domain->folder_path;
        if (!empty($folderPath)) {
            $fullPath = rtrim(str_starts_with($folderPath, '/') ? $folderPath : '/var/www/' . ltrim($folderPath, '/'), '/');
            if (isset($docRootToLog[$fullPath])) {
                return $docRootToLog[$fullPath];
            }
            if (isset($docRootToLog[$fullPath . '/public'])) {
                return $docRootToLog[$fullPath . '/public'];
            }
        }

        // 4. Default fallback log
        return '/var/log/apache2/access.log';
    }

    private function tailFileLines(string $filepath, int $lines = 150): array
    {
        if (!file_exists($filepath) || !is_readable($filepath)) {
            return [];
        }
        $data = @exec("tail -n {$lines} " . escapeshellarg($filepath));
        if (!$data) {
            $file = @file($filepath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($file === false) {
                return [];
            }
            return array_slice($file, -$lines);
        }
        $linesArr = explode("\n", (string)@file_get_contents($filepath));
        return array_slice(array_filter($linesArr), -$lines);
    }

    private function detectOs(string $ua): string
    {
        if (preg_match('/windows|win32|win64/i', $ua)) return 'Windows';
        if (preg_match('/macintosh|mac os x/i', $ua)) return 'macOS';
        if (preg_match('/android/i', $ua)) return 'Android';
        if (preg_match('/iphone|ipad|ipod/i', $ua)) return 'iOS';
        if (preg_match('/linux/i', $ua)) return 'Linux';
        if (preg_match('/bot|crawl|slurp|spider|mediapartners/i', $ua)) return 'Bot';
        return 'Altro';
    }

    private function detectBrowser(string $ua): string
    {
        if (preg_match('/edg/i', $ua)) return 'Edge';
        if (preg_match('/chrome|crios/i', $ua)) return 'Chrome';
        if (preg_match('/firefox|fxios/i', $ua)) return 'Firefox';
        if (preg_match('/safari/i', $ua)) return 'Safari';
        if (preg_match('/opera|opr/i', $ua)) return 'Opera';
        if (preg_match('/bot|crawl|slurp|spider|mediapartners/i', $ua)) return 'Bot';
        return 'Altro';
    }
}
