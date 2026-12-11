<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Http;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('gateway:sync-apache-traffic')->everyMinute()->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command('gateway:check-alerts')->everyFifteenMinutes();

Artisan::command('gateway:analyze-logs', function () {
    $paths = [
        'apache' => '/var/log/apache2/error.log',
        'fail2ban' => '/var/log/fail2ban.log',
    ];

    $storageLogs = glob(storage_path('logs/*.log'));
    if (!empty($storageLogs)) {
        usort($storageLogs, fn($a, $b) => filemtime($b) - filemtime($a));
        $paths['laravel'] = $storageLogs[0];
    }

    $newLines = [];
    $offsetsToUpdate = [];

    foreach ($paths as $key => $path) {
        if (!is_readable($path)) continue;
        $offsetKey = "gateway:ai_log_offset:{$key}";
        $currentOffset = (int)(Redis::get($offsetKey) ?? 0);
        $fileSize = filesize($path);

        if ($fileSize < $currentOffset) {
            $currentOffset = 0;
        }

        $fp = @fopen($path, 'r');
        if (!$fp) continue;
        @fseek($fp, $currentOffset);

        $content = '';
        while (($line = fgets($fp)) !== false) {
            $content .= $line;
        }
        $newOffset = ftell($fp);
        fclose($fp);

        if (trim($content) !== '') {
            foreach (explode("\n", trim($content)) as $line) {
                if (trim($line) !== '') {
                    $newLines[] = "[{$key}] " . trim($line);
                }
            }
            $offsetsToUpdate[$offsetKey] = $newOffset;
        }
    }

    if (empty($newLines)) {
        Redis::set('gateway:ai_analyst_status', 'online');
        $this->info('Nessun nuovo log da analizzare.');
        return;
    }

    $botNoiseCount = 0;
    $filteredLines = [];
    foreach ($newLines as $line) {
        $low = strtolower($line);
        if (str_contains($low, '404') || str_contains($low, 'autoindex') || str_contains($low, 'authz_core') || str_contains($low, 'client denied') || str_contains($low, 'does not exist') || str_contains($low, 'ah01630') || str_contains($low, 'ah01276')) {
            $botNoiseCount++;
        } else {
            $filteredLines[] = $line;
        }
    }

    if ($botNoiseCount > 0) {
        array_unshift($filteredLines, "[INFO-SUM] Rilevati {$botNoiseCount} eventi bot/scansioni ripetitivi (404/Autoindex/Authz).");
    }

    $filteredLines = array_slice($filteredLines, -40);
    $promptContent = implode("\n", $filteredLines);

    $ollamaUrl = config('services.ollama.url', 'http://192.168.178.186:11434');
    $ollamaModel = config('services.ollama.model', 'qwen2.5-coder:3b');
    $timeout = (int)config('services.ollama.timeout', 120);

    $prompt = "Analizza questi log di server Linux (Ubuntu/Apache/Fail2Ban/Laravel) e restituisci ESCLUSIVAMENTE un oggetto JSON valido con esattamente queste chiavi:\n" .
        "- livello_rischio: stringa (\"basso\", \"medio\" o \"alto\"). CLASSIFICA SEMPRE COME \"basso\" i normali 404, scanner e tentativi bloccati da Fail2Ban.\n" .
        "- riassunto_umano: stringa di testo discorsivo in italiano semplice (massimo 3 frasi, SENZA oggetti JSON annidati)\n" .
        "- scudo_bot: stringa di testo descrittiva su cosa hanno tentato scanner/bot e cosa ha bloccato Fail2Ban (SENZA oggetti JSON annidati)\n" .
        "- bug_applicativi: array di stringhe con eventuali veri errori PHP/Laravel (array vuoto [] se tutto ok)\n" .
        "- azioni_consigliate: stringa di testo discorsivo con consigli pratici brevi (SENZA oggetti JSON annidati)\n\n" .
        "Log da analizzare:\n" . $promptContent;

    try {
        $response = Http::timeout($timeout)->post($ollamaUrl . '/api/generate', [
            'model' => $ollamaModel,
            'prompt' => $prompt,
            'format' => 'json',
            'stream' => false,
        ]);

        if (!$response->successful()) {
            throw new \Exception('Ollama HTTP error: ' . $response->status());
        }

        $data = $response->json();
        $rawResponse = $data['response'] ?? $data;
        $decoded = is_string($rawResponse) ? json_decode($rawResponse, true) : $rawResponse;

        if (!is_array($decoded) || !isset($decoded['livello_rischio'])) {
            throw new \Exception('Risposta JSON non valida da Ollama');
        }

        $decoded['analyzed_at'] = now()->toDateTimeString();

        foreach ($offsetsToUpdate as $k => $v) {
            Redis::set($k, $v);
        }
        Redis::set('gateway:ai_analyst_status', 'online');
        Redis::setex('gateway:ai_log_report', 604800, json_encode($decoded));

        $this->info('AI Log Analyst completato con successo.');
    } catch (\Throwable $e) {
        Redis::set('gateway:ai_analyst_status', 'offline');
        $this->error('AI Log Analyst offline / errore Ollama: ' . $e->getMessage());
    }
})->description('Analizza i log di sistema tramite Ollama (Qwen su Mac M1)');

Schedule::command('gateway:analyze-logs')->everyFourHours()->withoutOverlapping();

Artisan::command('gateway:auto-git', function () {
    $domains = \App\Domain\Gateway\Models\Domain::where('auto_git_enabled', true)->get();
    
    foreach ($domains as $domain) {
        $folderPath = trim((string)$domain->folder_path);
        $resolvedPath = null;
        if (!empty($folderPath)) {
            if (is_dir($folderPath)) {
                $resolvedPath = $folderPath;
            } elseif (is_dir("/var/www/" . ltrim($folderPath, "/"))) {
                $resolvedPath = "/var/www/" . ltrim($folderPath, "/");
            } elseif (is_dir("/var/www/html/" . ltrim($folderPath, "/"))) {
                $resolvedPath = "/var/www/html/" . ltrim($folderPath, "/");
            }
        }

        if (!$resolvedPath || !is_dir($resolvedPath . '/.git')) {
            continue;
        }

        $gitDir = escapeshellarg($resolvedPath);

        $status = trim((string) shell_exec("cd {$gitDir} && git status --porcelain"));
        if (empty($status)) {
            continue;
        }

        $gitIgnorePath = $resolvedPath . '/.gitignore';
        $requiredIgnores = ['.env', 'vendor/', 'node_modules/', 'storage/'];
        if (!file_exists($gitIgnorePath)) {
            @file_put_contents($gitIgnorePath, implode("\n", $requiredIgnores) . "\n");
        } else {
            $currentIgnore = @file_get_contents($gitIgnorePath);
            $missing = [];
            foreach ($requiredIgnores as $req) {
                if (!str_contains($currentIgnore, trim($req))) {
                    $missing[] = $req;
                }
            }
            if (!empty($missing)) {
                @file_put_contents($gitIgnorePath, "\n" . implode("\n", $missing) . "\n", FILE_APPEND);
            }
        }

        $branch = !empty($domain->git_branch) ? trim($domain->git_branch) : 'auto-backup';
        $commitMsg = 'Auto-sync Gateway: ' . now()->format('Y-m-d H:i');

        $commitMsgEscaped = escapeshellarg($commitMsg);
        $branchEscaped = escapeshellarg($branch);

        $cmd = "cd {$gitDir} && git add -A && git commit -m {$commitMsgEscaped} && git push origin {$branchEscaped}";
        @shell_exec($cmd);

        $commitHash = trim((string) shell_exec("cd {$gitDir} && git rev-parse --short HEAD"));

        $domain->update([
            'last_synced_at' => now(),
            'last_commit_hash' => $commitHash ?: null,
        ]);
    }

    $this->info('Auto-git sync executed successfully.');
})->description('Esegue il backup e push automatico git per i domini abilitati');

Schedule::command('gateway:auto-git')->twiceDaily(1, 13)->withoutOverlapping();

Artisan::command('gateway:classify-bots', function () {
    $this->info('Starting retroactive human vs bot classification on gateway_clicks...');

    $botPaths = ['wp-admin', 'wp-login', 'wp-content', 'wp-includes', '.env', '.git', 'xmlrpc', 'phpmyadmin', 'robots.txt', 'sitemap.xml', '.well-known', 'ads.txt', 'cgi-bin', '.sql', '.zip'];
    $humanCount = 0;
    $botCount = 0;

    \Illuminate\Support\Facades\DB::table('gateway_clicks')->orderBy('id')->chunkById(1000, function ($clicks) use ($botPaths, &$humanCount, &$botCount) {
        $toHuman = [];
        $toBot = [];

        foreach ($clicks as $click) {
            $b = strtolower(trim((string)($click->browser ?? '')));
            $o = strtolower(trim((string)($click->os ?? '')));
            $url = strtolower((string)($click->destination_url ?? '') . ' ' . (string)($click->referer ?? ''));

            $isBot = false;
            if ($b === 'bot' || $o === 'bot' || ($b === 'altro' && $o === 'altro') || ($b === '' && $o === '')) {
                $isBot = true;
            } else {
                foreach ($botPaths as $bp) {
                    if (str_contains($url, $bp)) {
                        $isBot = true;
                        break;
                    }
                }
            }

            if ($isBot) {
                $botCount++;
                if (!$click->is_bot) $toBot[] = $click->id;
            } else {
                $humanCount++;
                if ($click->is_bot) $toHuman[] = $click->id;
            }
        }

        if (!empty($toHuman)) {
            \Illuminate\Support\Facades\DB::table('gateway_clicks')->whereIn('id', $toHuman)->update(['is_bot' => false]);
        }
        if (!empty($toBot)) {
            \Illuminate\Support\Facades\DB::table('gateway_clicks')->whereIn('id', $toBot)->update(['is_bot' => true]);
        }
    });

    $heavyScanners = \Illuminate\Support\Facades\DB::table('gateway_clicks')
        ->select('ip_hash', \Illuminate\Support\Facades\DB::raw('DATE(created_at) as click_date'))
        ->groupBy('ip_hash', \Illuminate\Support\Facades\DB::raw('DATE(created_at)'))
        ->having(\Illuminate\Support\Facades\DB::raw('COUNT(DISTINCT slug)'), '>', 1)
        ->having(\Illuminate\Support\Facades\DB::raw('COUNT(*)'), '>', 40)
        ->get();

    $scannerReclassified = 0;
    foreach ($heavyScanners as $scanner) {
        $scannerReclassified += \Illuminate\Support\Facades\DB::table('gateway_clicks')
            ->where('ip_hash', $scanner->ip_hash)
            ->whereDate('created_at', $scanner->click_date)
            ->where('is_bot', false)
            ->update(['is_bot' => true]);
    }

    $this->info("Classificazione completata -> Umani: " . ($humanCount - $scannerReclassified) . " | Bot/Scanner: " . ($botCount + $scannerReclassified));
})->description('Classifica retroattivamente traffico umano reale vs bot su gateway_clicks');



Artisan::command('gateway:check-ssl', function () {
    $vhosts = glob('/etc/apache2/sites-enabled/*-le-ssl.conf') ?: [];
    $certFiles = [];

    foreach ($vhosts as $vhost) {
        $content = @file_get_contents($vhost);
        if ($content && preg_match_all('/SSLCertificateFile\s+([^\s#]+)/i', $content, $matches)) {
            foreach ($matches[1] as $certPath) {
                $certFiles[trim($certPath)] = basename($vhost);
            }
        }
    }

    $results = [];
    $summary = ['total' => 0, 'green' => 0, 'yellow' => 0, 'red' => 0, 'checked_at' => now()->toDateTimeString()];

    foreach ($certFiles as $certPath => $vhostName) {
        $summary['total']++;
        $rawCert = @file_get_contents($certPath);
        $parsed = $rawCert ? @openssl_x509_parse($rawCert) : false;

        if (!$parsed || empty($parsed['validTo_time_t'])) {
            $summary['red']++;
            $results[] = [
                'domain' => basename(dirname($certPath)),
                'vhost' => $vhostName,
                'cert_path' => $certPath,
                'expires_at' => null,
                'days_left' => -1,
                'status' => 'red',
            ];
            continue;
        }

        $expiresAt = \Carbon\Carbon::createFromTimestamp($parsed['validTo_time_t']);
        $daysLeft = (int) now()->diffInDays($expiresAt, false);
        $cn = $parsed['subject']['CN'] ?? basename(dirname($certPath));

        $status = 'green';
        if ($daysLeft < 5) {
            $status = 'red';
            $summary['red']++;
        } elseif ($daysLeft < 14) {
            $status = 'yellow';
            $summary['yellow']++;
        } else {
            $summary['green']++;
        }

        $results[] = [
            'domain' => $cn,
            'vhost' => $vhostName,
            'cert_path' => $certPath,
            'expires_at' => $expiresAt->toDateTimeString(),
            'days_left' => $daysLeft,
            'status' => $status,
        ];
    }

    usort($results, fn($a, $b) => $a['days_left'] <=> $b['days_left']);

    \Illuminate\Support\Facades\Redis::setex('gateway:ssl_report', 172800, json_encode([
        'summary' => $summary,
        'certificates' => $results,
    ]));

    $this->table(
        ['Dominio (CN)', 'VirtualHost', 'Scadenza', 'Giorni Rimasti', 'Stato'],
        array_map(fn($r) => [$r['domain'], $r['vhost'], $r['expires_at'] ?? 'N/A', $r['days_left'], strtoupper($r['status'])], $results)
    );
})->description('Sentinel SSL: controlla la scadenza dei certificati Let\'s Encrypt su Apache');

Schedule::command('gateway:check-ssl')->dailyAt('06:30')->withoutOverlapping();

Artisan::command('gateway:prune-storage', function () {
    $deletedBots = \Illuminate\Support\Facades\DB::table('gateway_clicks')
        ->where('is_bot', true)
        ->where('created_at', '<', now()->subDays(30))
        ->delete();

    @shell_exec('sudo /usr/bin/journalctl --vacuum-time=3d 2>&1');
    @shell_exec('sudo /usr/bin/find /var/log -type f \( -name "*.gz" -o -name "*.[0-9]" \) -delete 2>&1');

    $diskTotal = @disk_total_space('/') ?: 1;
    $diskFree = @disk_free_space('/') ?: 0;
    $usedPct = round((($diskTotal - $diskFree) / $diskTotal) * 100, 1);

    $this->info("Pruning completato: rimossi {$deletedBots} record bot (>30gg). Uso disco attuale: {$usedPct}%");
})->description('Manutenzione leggera SD Pi 4: pulizia record bot >30gg e log ruotati');

Schedule::command('gateway:prune-storage')->weeklyOn(0, '03:30')->withoutOverlapping();


Artisan::command('gateway:enrich-geoip', function () {
    $this->info('Scansione IP dagli access.log di Apache e risoluzione GeoIP batch...');
    $hashToIp = [];

    foreach (glob('/var/log/apache2/*access*.log') ?: [] as $file) {
        if (!is_readable($file)) continue;
        $fh = @fopen($file, 'r');
        if (!$fh) continue;
        while (($line = fgets($fh)) !== false) {
            if (preg_match('/^(\S+)\s/', $line, $m)) {
                $ip = $m[1];
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    $hashToIp[hash('sha256', $ip)] = $ip;
                }
            }
        }
        fclose($fh);
    }

    // Aggiungi anche eventuali ip_address già noti in DB
    $dbIps = \Illuminate\Support\Facades\DB::table('gateway_clicks')
        ->whereNotNull('ip_address')
        ->distinct()
        ->pluck('ip_address');
    foreach ($dbIps as $ip) {
        $hashToIp[hash('sha256', $ip)] = $ip;
    }

    $uniqueIps = array_values(array_unique(array_values($hashToIp)));
    $this->info('IP unici estratti: ' . count($uniqueIps));

    $resolved = \App\Domain\Gateway\Support\GeoIpResolver::resolveBatch($uniqueIps);
    $updatedRows = 0;
    $dcBots = 0;

    foreach ($hashToIp as $hash => $ip) {
        $geo = $resolved[$ip] ?? null;
        if (!$geo) continue;

        $updateData = [
            'ip_address' => $ip,
            'country_code' => $geo['country_code'],
            'country_name' => $geo['country_name'],
            'continent' => $geo['continent'],
            'isp' => $geo['isp'],
            'is_italy' => $geo['is_italy'],
        ];

        $affected = \Illuminate\Support\Facades\DB::table('gateway_clicks')
            ->where('ip_hash', $hash)
            ->update($updateData);
        $updatedRows += $affected;

        if (!empty($geo['is_datacenter'])) {
            $dcBots += \Illuminate\Support\Facades\DB::table('gateway_clicks')
                ->where('ip_hash', $hash)
                ->where('is_bot', false)
                ->update(['is_bot' => true]);
        }
    }

    $this->info("Arricchimento completato: {$updatedRows} righe aggiornate | {$dcBots} scraper datacenter filtrati come bot.");
})->description('Arricchisce gateway_clicks con IP reali, Paese, Continente e filtro Datacenter');
