<?php

declare(strict_types=1);

namespace App\Domain\Metrics\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function index(): View
    {
        $metrics = DB::table('host_metrics')
            ->select('cpu_temperature', 'cpu_usage_total', 'ram_used', 'ram_total', 'disk_usage_percentage', 'created_at')
            ->where('created_at', '>=', now()->subMinutes(60))
            ->orderBy('created_at', 'asc')
            ->get();

        $apacheLogLines = [];
        $apachePath = '/var/log/apache2/error.log';
        if (is_file($apachePath) && is_readable($apachePath)) {
            $apacheLogLines = $this->readLastLines($apachePath, 2000);
        }

        $fail2banLogLines = [];
        $fail2banPath = '/var/log/fail2ban.log';
        if (is_file($fail2banPath) && is_readable($fail2banPath)) {
            $fail2banLogLines = $this->readLastLines($fail2banPath, 2000);
        }

        $domains = \App\Domain\Gateway\Models\Domain::withCount('clicks')
            ->orderBy('slug')
            ->get()
            ->map(function ($domain) use ($apacheLogLines, $fail2banLogLines) {
                $slug = $domain->slug;
                $totalClicks = (int)$domain->clicks_count;

                $humanClicks = DB::table('gateway_clicks')
                    ->where('slug', $slug)
                    ->where('is_bot', false)
                    ->count();

                $humanToday = DB::table('gateway_clicks')
                    ->where('slug', $slug)
                    ->where('is_bot', false)
                    ->whereDate('created_at', today())
                    ->count();

                $botClicks = DB::table('gateway_clicks')
                    ->where('slug', $slug)
                    ->where('is_bot', true)
                    ->count();

                $botToday = DB::table('gateway_clicks')
                    ->where('slug', $slug)
                    ->where('is_bot', true)
                    ->whereDate('created_at', today())
                    ->count();

                $uniques = DB::table('gateway_clicks')
                    ->where('slug', $slug)
                    ->where('is_bot', false)
                    ->distinct('visitor_hash')
                    ->count('visitor_hash');

                $geoKnown = DB::table('gateway_clicks')->where('slug', $slug)->where('is_bot', false)->whereNotNull('continent')->count();
                $italyCount = DB::table('gateway_clicks')->where('slug', $slug)->where('is_bot', false)->whereNotNull('continent')->where('is_italy', true)->count();
                $foreignCount = max(0, $geoKnown - $italyCount);
                $itPercentage = $geoKnown > 0 ? round(($italyCount / $geoKnown) * 100, 1) : 0.0;

                $topBrowser = DB::table('gateway_clicks')
                    ->where('slug', $slug)
                    ->where('is_bot', false)
                    ->select('browser', DB::raw('count(*) as c'))
                    ->whereNotNull('browser')
                    ->groupBy('browser')
                    ->orderByDesc('c')
                    ->value('browser') ?? 'N/D';

                $topOs = DB::table('gateway_clicks')
                    ->where('slug', $slug)
                    ->where('is_bot', false)
                    ->select('os', DB::raw('count(*) as c'))
                    ->whereNotNull('os')
                    ->groupBy('os')
                    ->orderByDesc('c')
                    ->value('os') ?? 'N/D';

                $lastVisitAt = DB::table('gateway_clicks')
                    ->where('slug', $slug)
                    ->max('created_at');

                $domainSlugLower = strtolower($slug);
                $folderName = strtolower(basename((string)$domain->folder_path));
                $folderPathLower = strtolower((string)$domain->folder_path);

                $matchLog = function(string $line) use ($domainSlugLower, $folderName, $folderPathLower) {
                    $l = strtolower($line);
                    if ($domainSlugLower !== '' && str_contains($l, $domainSlugLower)) return true;
                    if ($folderName !== '' && $folderName !== 'html' && str_contains($l, $folderName)) return true;
                    if ($folderPathLower !== '' && str_contains($l, $folderPathLower)) return true;
                    return false;
                };

                $scans404 = 0;
                $attacksBlocked = 0;

                foreach ($apacheLogLines as $line) {
                    if ($matchLog($line)) {
                        $l = strtolower($line);
                        if (str_contains($l, '404') || str_contains($l, 'does not exist') || str_contains($l, 'autoindex') || str_contains($l, 'authz_core')) {
                            $scans404++;
                        }
                        if (str_contains($l, 'client denied') || str_contains($l, 'mod_security') || str_contains($l, 'modsecurity') || str_contains($l, 'denied')) {
                            $attacksBlocked++;
                        }
                    }
                }

                foreach ($fail2banLogLines as $line) {
                    if ($matchLog($line)) {
                        $l = strtolower($line);
                        if (str_contains($l, 'ban') || str_contains($l, 'found')) {
                            if (str_contains($l, 'ban') || str_contains($l, 'auth') || str_contains($l, 'fail')) {
                                $attacksBlocked++;
                            } else {
                                $scans404++;
                            }
                        }
                    }
                }

                $securityStatus = 'clean';
                if ($attacksBlocked > 0) {
                    $securityStatus = 'targeted';
                } elseif ($scans404 > 0) {
                    $securityStatus = 'scanned';
                }

                return (object)[
                    'id' => $domain->id,
                    'slug' => $domain->slug,
                    'name' => $domain->name,
                    'folder_path' => $domain->folder_path,
                    'redirect_url' => $domain->redirect_url,
                    'operational_status' => $domain->operational_status ?? 'online',
                    'clicks_count' => $totalClicks,
                    'total' => $totalClicks,
                    'human_clicks' => $humanClicks,
                    'human_visits' => $humanClicks,
                    'human_today' => $humanToday,
                    'human_today_clicks' => $humanToday,
                    'bot_clicks' => $botClicks,
                    'bot_today' => $botToday,
                    'bot_visits' => $botClicks,
                    'today_clicks' => $humanToday,
                    'unique_visitors' => $uniques,
                    'uniques' => $uniques,
                    'italy_count' => $italyCount,
                    'foreign_count' => $foreignCount,
                    'it_percentage' => $itPercentage,
                    'italy_percentage' => $itPercentage,
                    'top_browser' => $topBrowser,
                    'top_os' => $topOs,
                    'last_visit_at' => $lastVisitAt,
                    'scans_404' => $scans404,
                    'attacks_blocked' => $attacksBlocked,
                    'security_status' => $securityStatus,
                ];
            });

        $analytics = \Illuminate\Support\Facades\Cache::remember('gateway:analytics:global', 60, function () {
            $totalVisits = DB::table('gateway_clicks')->count();
            $humanVisits = DB::table('gateway_clicks')->where('is_bot', false)->count();
            $humanToday = DB::table('gateway_clicks')->where('is_bot', false)->whereDate('created_at', today())->count();
            $botVisits = DB::table('gateway_clicks')->where('is_bot', true)->count();
            
            $uniqueVisitors = DB::table('gateway_clicks')->where('is_bot', false)->distinct('visitor_hash')->count('visitor_hash');
            $italyCount = DB::table('gateway_clicks')->where('is_bot', false)->where('is_italy', true)->count();
            $foreignCount = max(0, $humanVisits - $italyCount);
            $italyPercentage = $humanVisits > 0 ? round(($italyCount / $humanVisits) * 100, 1) : 0;

            $topOs = DB::table('gateway_clicks')
                ->where('is_bot', false)
                ->select('os', DB::raw('count(*) as count'))
                ->whereNotNull('os')
                ->groupBy('os')
                ->orderByDesc('count')
                ->limit(3)
                ->get();

            $topBrowser = DB::table('gateway_clicks')
                ->where('is_bot', false)
                ->select('browser', DB::raw('count(*) as count'))
                ->whereNotNull('browser')
                ->groupBy('browser')
                ->orderByDesc('count')
                ->limit(3)
                ->get();

            return [
                'total_visits' => $totalVisits,
                'human_visits' => $humanVisits,
                'human_clicks' => $humanVisits,
                'human_today' => $humanToday,
                'human_today_clicks' => $humanToday,
                'bot_visits' => $botVisits,
                'bot_clicks' => $botVisits,
                'unique_visitors' => $uniqueVisitors,
                'italy_count' => $italyCount,
                'foreign_count' => $foreignCount,
                'italy_percentage' => $italyPercentage,
                'it_percentage' => $italyPercentage,
                'top_os' => $topOs,
                'top_browser' => $topBrowser,
            ];
        });

        $systemLogs = \Illuminate\Support\Facades\Cache::remember('gateway:dashboard:system_logs', 30, function () {
            return [
                'apache' => $this->readLogTail('/var/log/apache2/error.log', 'apache', 100),
                'laravel' => $this->readLogTail($this->latestLaravelLogPath(), 'laravel', 100),
                'fail2ban' => $this->readLogTail('/var/log/fail2ban.log', 'fail2ban', 100),
            ];
        });

        $externalNodes = self::checkExternalNodes();
            $extTelemetry = [
                'macbook_m1' => \Illuminate\Support\Facades\Cache::get('gateway:node_telemetry:macbook_m1'),
                'rpi4_8gb' => \Illuminate\Support\Facades\Cache::get('gateway:node_telemetry:rpi4_8gb'),
                'nas_storage' => \Illuminate\Support\Facades\Cache::get('gateway:node_telemetry:nas_storage'),
            ];
            foreach ($extTelemetry as $nid => $tdata) {
                if (!empty($tdata['online'])) $externalNodes[$nid] = 'online';
            }

        return view('dashboard', [
            'metrics' => $metrics,
            'clicks' => $domains,
            'analytics' => $analytics,
            'globalTopologySvg' => $this->getGlobalTopologySvg(),
            'systemLogs' => $systemLogs,
            'externalNodes' => $externalNodes,
        ]);
    }

    public static function checkExternalNodes(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('gateway:external_nodes', 30, function () {
            $macbookStatus = 'standby';
            try {
                $ollamaUrl = config('services.ollama.url');
                if ($ollamaUrl) {
                    $response = \Illuminate\Support\Facades\Http::timeout(1.5)->get($ollamaUrl . '/api/tags');
                    if ($response->successful()) {
                        $macbookStatus = 'online';
                    }
                }
            } catch (\Throwable) {
                $macbookStatus = 'standby';
            }

            $rpi4Status = 'standby';
            try {
                $aureusUrl = config('services.aureus.url');
                if ($aureusUrl) {
                    $response = \Illuminate\Support\Facades\Http::timeout(1.5)->get($aureusUrl);
                    if ($response->successful()) {
                        $rpi4Status = 'online';
                    }
                }
            } catch (\Throwable) {
                $rpi4Status = 'standby';
            }

            return [
                'macbook_m1' => $macbookStatus,
                'rpi4_8gb' => $rpi4Status,
            ];
        });
    }

    private function getGlobalTopologySvg(): string
    {
        return \Illuminate\Support\Facades\Cache::remember('gateway:topology:global_svg', 3600, function () {
            $domains = \App\Domain\Gateway\Models\Domain::where('is_active', true)->get();

            $dot = "digraph G {\n";
            $dot .= "  rankdir=LR;\n";
            $dot .= "  bgcolor=\"#1f2937\";\n";
            $dot .= "  node [fontname=\"Helvetica\", fontsize=12, fontcolor=\"#e5e7eb\", style=\"filled\", fillcolor=\"#374151\", color=\"#4b5563\"];\n";
            $dot .= "  edge [color=\"#6b7280\", fontname=\"Helvetica\", fontsize=10, fontcolor=\"#9ca3af\"];\n";
            
            $dot .= "  Gateway [label=\"Observability Gateway\\n(/t/{slug})\", fillcolor=\"#2563eb\", color=\"#1d4ed8\"];\n";
            $dot .= "  Apache [label=\"Apache 2.4\\n(Reverse Proxy)\", fillcolor=\"#059669\", color=\"#047857\"];\n";
            $dot .= "  Gateway -> Apache [label=\"Redirect 302\"];\n";

            foreach ($domains as $domain) {
                $nodeName = "Domain_" . $domain->id;
                $slugEsc = addslashes($domain->slug);
                $nameEsc = addslashes($domain->name);
                $pathEsc = addslashes($domain->folder_path);
                $label = "{$nameEsc}\\n(/t/{$slugEsc})\\n/var/www/{$pathEsc}";
                $dot .= "  {$nodeName} [label=\"{$label}\", fillcolor=\"#7c3aed\", color=\"#6d28d9\"];\n";
                $dot .= "  Apache -> {$nodeName} [label=\"Host\"];\n";
            }

            $dot .= "}\n";

            $svg = '';
            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            $process = @proc_open('dot -Tsvg', $descriptors, $pipes);
            if (is_resource($process)) {
                fwrite($pipes[0], $dot);
                fclose($pipes[0]);
                $svg = stream_get_contents($pipes[1]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                proc_close($process);
            }

            if (empty($svg) || !str_contains($svg, '<svg')) {
                $svg = '<div class="p-6 text-center text-gray-300 bg-gray-900 rounded border border-gray-700 font-mono text-sm">';
                $svg .= 'Graphviz (dot) non disponibile sul sistema. Topologia attiva:<br>';
                $svg .= '<span class="text-blue-400 font-bold">Gateway (/t/{slug})</span> &rarr; <span class="text-green-400 font-bold">Apache 2.4</span> &rarr; <span class="text-purple-400 font-bold">' . $domains->count() . ' Domini attivi</span>';
                $svg .= '</div>';
            } else {
                $svg = preg_replace('/width="[^"]+"/', 'width="100%"', $svg);
                $svg = preg_replace('/height="[^"]+"/', 'height="100%"', $svg);
            }

            return $svg;
        });
    }

    public function liveApi(): JsonResponse
    {
        try {
            // Temperature
            $temp = (float)@file_get_contents('/sys/class/thermal/thermal_zone0/temp');
            $temperature = $temp > 0 ? round($temp / 1000, 2) : 0.0;

            // CPU & Cores stats via /proc/stat double read
            $cpuStats = $this->getCpuStats();

            // RAM stats via /proc/meminfo
            $meminfo = @file_get_contents('/proc/meminfo');
            preg_match('/MemTotal:\s+([0-9]+)/', $meminfo, $t);
            preg_match('/MemAvailable:\s+([0-9]+)/', $meminfo, $a);
            $ramTotal = isset($t[1]) ? (int)$t[1] * 1024 : 0;
            $ramAvail = isset($a[1]) ? (int)$a[1] * 1024 : 0;
            $ramUsed = max(0, $ramTotal - $ramAvail);
            $ramPercent = $ramTotal > 0 ? round(($ramUsed / $ramTotal) * 100, 2) : 0.0;

            // Disk stats
            $diskTotal = @disk_total_space('/') ?: 0;
            $diskFree = @disk_free_space('/') ?: 0;
            $diskUsed = max(0, $diskTotal - $diskFree);
            $diskPercent = $diskTotal > 0 ? round(($diskUsed / $diskTotal) * 100, 2) : 0.0;

            // Services check
            $pgStatus = @fsockopen('127.0.0.1', 5432, $errno, $errstr, 0.05) ? 'active' : 'inactive';
            $apacheStatus = (@fsockopen('127.0.0.1', 80, $errno, $errstr, 0.05) || @fsockopen('127.0.0.1', 443, $errno, $errstr, 0.05)) ? 'active' : 'inactive';
            
            $mysqlStatus = 'inactive';
            $mysqlActive = @exec('systemctl is-active mariadb 2>/dev/null') === 'active' || @exec('systemctl is-active mysql 2>/dev/null') === 'active';
            if ($mysqlActive || @fsockopen('127.0.0.1', 3306, $errno, $errstr, 0.05)) {
                $mysqlStatus = 'active';
            }

            $nostrStatus = 'inactive';
            $nostrActive = @exec('systemctl is-active nostr-relay 2>/dev/null') === 'active' || @exec('systemctl is-active nostr-rs-relay 2>/dev/null') === 'active';
            if ($nostrActive || @fsockopen('127.0.0.1', 7777, $errno, $errstr, 0.05) || @exec('pgrep nostr')) {
                $nostrStatus = 'active';
            }

            $fail2banStatus = 'active';
            if (!@file_exists('/var/run/fail2ban/fail2ban.sock') && !@file_exists('/var/run/fail2ban/fail2ban.pid')) {
                $fail2banStatus = @exec('pgrep fail2ban') ? 'active' : 'inactive';
            }

            $phpFpmStatus = @exec('systemctl is-active php8.4-fpm 2>/dev/null');
            $phpStatus = (trim($phpFpmStatus) === 'active') ? 'ONLINE (PHP ' . PHP_VERSION . ' FPM)' : 'ONLINE (PHP ' . PHP_VERSION . ')';

            $redisStatus = 'OFFLINE';
            try {
                $redisPing = \Illuminate\Support\Facades\Redis::ping();
                if ($redisPing === true || $redisPing === '+PONG' || str_contains((string)$redisPing, 'PONG')) {
                    $redisStatus = 'ONLINE';
                }
            } catch (\Throwable) {
                $redisStatus = 'OFFLINE';
            }

            // System Info
            $osVersion = 'Ubuntu 24.04 LTS';
            if ($release = @file_get_contents('/etc/os-release')) {
                if (preg_match('/PRETTY_NAME="([^"]+)"/', $release, $m)) {
                    $osVersion = $m[1];
                }
            }

            $apacheVersion = 'Apache/2.4';
            $apacheOut = @exec('apache2 -v 2>/dev/null');
            if ($apacheOut && preg_match('/Apache\/([0-9.]+)/', $apacheOut, $m)) {
                $apacheVersion = 'Apache/' . $m[1];
            }

            $postgresVersion = '16';
            try {
                $postgresVersion = DB::scalar('SHOW server_version') ?? '16';
            } catch (\Throwable) {
                // fallback
            }

            $uptimeSeconds = 0;
            if ($up = @file_get_contents('/proc/uptime')) {
                $uptimeSeconds = (int)floatval(explode(' ', $up)[0]);
            }

            $externalNodes = self::checkExternalNodes();

            return response()->json([
                'cpu_temperature' => $temperature,
                'cpu_usage_total' => $cpuStats['total'],
                'cpu_cores' => $cpuStats['cores'],
                'ram' => [
                    'used' => $ramUsed,
                    'total' => $ramTotal,
                    'percentage' => $ramPercent,
                ],
                'disk' => [
                    'used' => $diskUsed,
                    'total' => $diskTotal,
                    'percentage' => $diskPercent,
                ],
                'services' => [
                    'apache' => $apacheStatus,
                    'php' => $phpStatus,
                    'postgresql' => $pgStatus,
                    'mysql' => $mysqlStatus,
                    'redis' => $redisStatus,
                    'nostr' => $nostrStatus,
                    'fail2ban' => $fail2banStatus,
                    'macbook_m1' => $externalNodes['macbook_m1'] ?? 'standby',
                    'rpi4_8gb' => $externalNodes['rpi4_8gb'] ?? 'standby',
                ],
                'external_telemetry' => $extTelemetry,
                'system_info' => [
                    'os_version' => $osVersion,
                    'php_version' => PHP_VERSION,
                    'apache_version' => $apacheVersion,
                    'postgres_version' => $postgresVersion,
                    'uptime_seconds' => $uptimeSeconds,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 503);
        }
    }

    private function getCpuStats(): array
    {
        $s1 = $this->parseProcStat();
        usleep(100000); // 100ms interval
        $s2 = $this->parseProcStat();

        $total = $this->calculateDelta($s1['total'], $s2['total']);
        $cores = [];
        foreach ($s1['cores'] as $coreId => $metrics) {
            if (isset($s2['cores'][$coreId])) {
                $cores[$coreId] = $this->calculateDelta($metrics, $s2['cores'][$coreId]);
            } else {
                $cores[$coreId] = 0.0;
            }
        }

        return [
            'total' => $total,
            'cores' => $cores,
        ];
    }

    private function parseProcStat(): array
    {
        $lines = explode("\n", (string)@file_get_contents('/proc/stat'));
        $total = [];
        $cores = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if (preg_match('/^cpu\s+/', $line)) {
                $total = array_values(array_filter(explode(' ', preg_replace('/\s+/', ' ', $line))));
                array_shift($total);
            } elseif (preg_match('/^cpu([0-9]+)\s+/', $line, $matches)) {
                $data = array_values(array_filter(explode(' ', preg_replace('/\s+/', ' ', $line))));
                array_shift($data);
                $cores['core_' . $matches[1]] = $data;
            }
        }

        return ['total' => $total, 'cores' => $cores];
    }

    private function calculateDelta(array $start, array $end): float
    {
        if (empty($start) || empty($end)) {
            return 0.0;
        }

        $totalStart = array_sum($start);
        $totalEnd = array_sum($end);
        $idleStart = (float)($start[3] ?? 0);
        $idleEnd = (float)($end[3] ?? 0);

        $totalDelta = $totalEnd - $totalStart;
        $idleDelta = $idleEnd - $idleStart;

        if ($totalDelta <= 0) {
            return 0.0;
        }

        $usage = (($totalDelta - $idleDelta) / $totalDelta) * 100;
        return round(max(0.0, min(100.0, $usage)), 2);
    }
    public function restartService(\Illuminate\Http\Request $request)
    {
        $request->validate(['service' => 'required|string']);
        $service = $request->input('service');
        
        // Whitelist rigida di sicurezza per i servizi della Raspi
        $allowedServices = ['apache2', 'postgresql', 'fail2ban'];
        if (!in_array($service, $allowedServices)) {
            return response()->json(['success' => false, 'message' => 'Servizio non autorizzato.'], 403);
        }

        try {
            // Sfrutta i privilegi www-data configurati venerdì in sudoers
            $process = new \Symfony\Component\Process\Process(['sudo', '/usr/bin/systemctl', 'restart', $service]);
            $process->setTimeout(10);
            $process->run();

            if (!$process->isSuccessful()) {
                return response()->json(['success' => false, 'message' => trim($process->getErrorOutput())], 500);
            }

            return response()->json(['success' => true, 'message' => "Servizio " . ucfirst($service) . " riavviato!"]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }





    private function readLogTail(string $path, string $type, int $limit = 100): array
    {
        if (!is_file($path) || !is_readable($path)) {
            return [];
        }
        $fp = @fopen($path, 'rb');
        if (!$fp) {
            return [];
        }
        $size = filesize($path);
        if ($size === 0) {
            fclose($fp);
            return [];
        }
        $readBytes = min($size, 65536);
        if ($readBytes > 0) {
            fseek($fp, -$readBytes, SEEK_END);
        }
        $chunk = ($readBytes > 0 ? fread($fp, $readBytes) : "") ?: '';
        fclose($fp);

        $lines = preg_split('/\r\n|\r|\n/', trim($chunk));
        if ($size > $readBytes && count($lines) > 1) {
            array_shift($lines);
        }

        $items = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || $line === '"}' || str_contains($line, '[stacktrace]') || str_starts_with($line, 'Stack trace:') || str_starts_with($line, 'thrown in ')) {
                continue;
            }
            if ($type === 'laravel' && !str_starts_with($line, '[')) {
                continue;
            }
            $ts = 'N/D';
            $level = 'INFO';
            $msg = $line;
            if ($type === 'apache' && preg_match('/^\[(.*?)\]\s+\[(.*?)\]\s+(.*)$/', $line, $m)) {
                $ts = $m[1];
                $level = strtoupper($m[2]);
                $msg = $m[3];
            } elseif ($type === 'laravel' && preg_match('/^\[(.*?)\]\s+\w+\.(\w+):\s+(.*)$/', $line, $m)) {
                $ts = $m[1];
                $level = strtoupper($m[2]);
                $msg = $m[3];
            } elseif ($type === 'fail2ban' && preg_match('/^(\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}),\d+\s+\S+\s+\[\d+\]:\s+(\w+)\s+(.*)$/', $line, $m)) {
                $ts = $m[1];
                $level = strtoupper($m[2]);
                $msg = $m[3];
            }
            $items[] = ['ts' => $ts, 'level' => $level, 'msg' => $msg];
        }
        return array_slice(array_reverse($items), 0, $limit);
    }


        private function latestLaravelLogPath(): string
    {
        $files = glob(storage_path('logs/laravel-*.log')) ?: [];
        if (!empty($files)) {
            usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
            return $files[0];
        }
        return storage_path('logs/laravel.log');
    }

    public function showLogs(string $type): View
    {
        $meta = match ($type) {
            'apache' => array('title' => 'Log Web Server Apache (error.log)', 'path' => '/var/log/apache2/error.log', 'accent' => 'red'),
            'laravel' => array('title' => 'Log Applicativo Laravel (Gateway)', 'path' => $this->latestLaravelLogPath(), 'accent' => 'amber'),
            'fail2ban' => array('title' => 'Log Sicurezza & Intrusioni Fail2Ban', 'path' => '/var/log/fail2ban.log', 'accent' => 'emerald'),
        };

        $entries = $this->readDetailedLogs($meta['path'], $type, 300);

        $summary = array(
            'total' => count($entries),
            'critical' => count(array_filter($entries, fn($e) => $e['severity'] === 'red')),
            'alert' => count(array_filter($entries, fn($e) => $e['severity'] === 'yellow')),
            'info' => count(array_filter($entries, fn($e) => $e['severity'] === 'green')),
        );

        return view('logs.show', array(
            'type' => $type,
            'meta' => $meta,
            'entries' => $entries,
            'summary' => $summary,
        ));
    }

    private function readDetailedLogs(string $path, string $type, int $limit = 300): array
    {
        if (!is_file($path) || !is_readable($path)) {
            return array();
        }
        $fp = @fopen($path, 'rb');
        if (!$fp) {
            return array();
        }
        $size = filesize($path);
        $readBytes = min($size, 262144);
        if ($readBytes > 0) {
            fseek($fp, -$readBytes, SEEK_END);
        }
        $chunk = ($readBytes > 0 ? fread($fp, $readBytes) : "") ?: '';
        fclose($fp);

        $lines = preg_split('/\r\n|\r|\n/', trim($chunk));
        if ($size > $readBytes && count($lines) > 1) {
            array_shift($lines);
        }

        $items = array();
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || $line === '"}' || str_contains($line, '[stacktrace]') || str_starts_with($line, 'Stack trace:') || str_starts_with($line, 'thrown in ')) {
                continue;
            }
            if ($type === 'laravel' && !str_starts_with($line, '[')) {
                continue;
            }

            $ts = 'N/D';
            $level = 'INFO';
            $msg = $line;
            $ip = '-';
            $category = 'Generico';
            $severity = 'green';

            if (preg_match('/\b(\d{1,3}(?:\.\d{1,3}){3})\b/', $line, $ipMatch)) {
                $ip = $ipMatch[1] ?? '-';
            }

            if ($type === 'apache') {
                if (preg_match('/^\[(.*?)\]\s+\[(.*?)\]\s+(.*)$/', $line, $m)) {
                    $ts = $m[1] ?? 'N/D';
                    $level = strtoupper($m[2] ?? 'INFO');
                    $msg = $m[3] ?? $line;
                }
                if (str_contains($line, 'PHP Fatal error') || str_contains($line, 'Uncaught Error')) {
                    $category = 'PHP Fatal / Crash';
                    $severity = 'red';
                } elseif (str_contains($line, 'PHP Warning') || str_contains($line, 'AH01071')) {
                    $category = 'PHP Warning / FastCGI';
                    $severity = 'yellow';
                } elseif (str_contains($line, 'client denied') || str_contains($line, 'ModSecurity')) {
                    $category = 'Blocco Sicurezza / WAF';
                    $severity = 'red';
                } elseif (str_contains($level, 'ERROR') || str_contains($level, 'CRIT')) {
                    $category = 'Errore HTTP / Server';
                    $severity = 'red';
                } else {
                    $category = 'Evento Apache';
                    $severity = 'green';
                }
            } elseif ($type === 'laravel') {
                if (preg_match('/^\[(.*?)\]\s+\w+\.(\w+):\s+(.*)$/', $line, $m)) {
                    $ts = $m[1] ?? 'N/D';
                    $level = strtoupper($m[2] ?? 'INFO');
                    $msg = $m[3] ?? $line;
                }
                if (str_contains($line, 'SQLSTATE') || str_contains($line, 'QueryException')) {
                    $category = 'Errore Database SQL';
                    $severity = 'red';
                } elseif (str_contains($line, 'ParseError') || str_contains($line, 'syntax error')) {
                    $category = 'Errore Sintassi PHP';
                    $severity = 'red';
                } elseif (in_array($level, array('ERROR', 'CRITICAL', 'EMERGENCY', 'ALERT'), true)) {
                    $category = 'Eccezione Applicativa';
                    $severity = 'red';
                } elseif ($level === 'WARNING') {
                    $category = 'Warning Laravel';
                    $severity = 'yellow';
                } else {
                    $category = 'Log Applicativo';
                    $severity = 'green';
                }
            } elseif ($type === 'fail2ban') {
                if (preg_match('/^(\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}),\d+\s+\S+\s+\[\d+\]:\s+(\w+)\s+(.*)$/', $line, $m)) {
                    $ts = $m[1] ?? 'N/D';
                    $level = strtoupper($m[2] ?? 'INFO');
                    $msg = $m[3] ?? $line;
                }
                if (str_contains($line, 'Ban ')) {
                    $category = 'IP Bannato (Firewall)';
                    $severity = 'red';
                } elseif (str_contains($line, 'Found ') && str_contains($line, '[sshd]')) {
                    $category = 'Brute-Force SSH Rilevato';
                    $severity = 'yellow';
                } elseif (str_contains($line, 'Found ')) {
                    $category = 'Scansione / Tentativo Auth';
                    $severity = 'yellow';
                } elseif (str_contains($line, 'Unban ')) {
                    $category = 'Scadenza Ban (Unban)';
                    $severity = 'green';
                } else {
                    $category = 'Servizio Fail2Ban';
                    $severity = 'green';
                }
            }

            $items[] = array(
                'ts' => $ts,
                'level' => $level,
                'category' => $category,
                'severity' => $severity,
                'ip' => $ip,
                'msg' => $msg,
            );
        }

        return array_slice(array_reverse($items), 0, $limit);
    }

    private function readLastLines(string $path, int $maxLines = 2000): array
    {
        if (!is_file($path) || !is_readable($path)) {
            return [];
        }
        $fp = @fopen($path, 'rb');
        if (!$fp) {
            return [];
        }
        $size = filesize($path);
        if ($size === 0) {
            fclose($fp);
            return [];
        }
        $readBytes = min($size, 1048576);
        if ($readBytes > 0) {
            fseek($fp, -$readBytes, SEEK_END);
        }
        $chunk = ($readBytes > 0 ? fread($fp, $readBytes) : "") ?: '';
        fclose($fp);

        $lines = preg_split('/\r\n|\r|\n/', trim($chunk));
        if ($size > $readBytes && count($lines) > 1) {
            array_shift($lines);
        }
        return array_slice($lines, -$maxLines);
    }

}
