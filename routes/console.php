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

    $ollamaUrl = config('services.ollama.url', 'http://192.168.1.100:11434');
    $ollamaModel = config('services.ollama.model', 'qwen2.5:7b');
    $timeout = (int)config('services.ollama.timeout', 45);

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
    $this->info('Starting retroactive bot classification on gateway_clicks...');

    $countUpdated = 0;

    // 1. Evaluate BotDetector on existing rows
    \Illuminate\Support\Facades\DB::table('gateway_clicks')->chunkById(1000, function ($clicks) use (&$countUpdated) {
        foreach ($clicks as $click) {
            $isBot = \App\Domain\Gateway\Support\BotDetector::isBot(
                null, 
                $click->destination_url ?? $click->referer ?? null, 
                null
            );
            if ($isBot && !$click->is_bot) {
                \Illuminate\Support\Facades\DB::table('gateway_clicks')
                    ->where('id', $click->id)
                    ->update(['is_bot' => true]);
                $countUpdated++;
            }
        }
    });

    // 2. Mark as is_bot = true IP hashes with > 40 requests on the same day across multiple domains
    $heavyScanners = \Illuminate\Support\Facades\DB::table('gateway_clicks')
        ->select('ip_hash', \Illuminate\Support\Facades\DB::raw('DATE(created_at) as click_date'))
        ->groupBy('ip_hash', \Illuminate\Support\Facades\DB::raw('DATE(created_at)'))
        ->having(\Illuminate\Support\Facades\DB::raw('COUNT(DISTINCT slug)'), '>', 1)
        ->having(\Illuminate\Support\Facades\DB::raw('COUNT(*)'), '>', 40)
        ->get();

    $scannerUpdated = 0;
    foreach ($heavyScanners as $scanner) {
        $updated = \Illuminate\Support\Facades\DB::table('gateway_clicks')
            ->where('ip_hash', $scanner->ip_hash)
            ->whereDate('created_at', $scanner->click_date)
            ->where('is_bot', false)
            ->update(['is_bot' => true]);
        $scannerUpdated += $updated;
    }

    $this->info("Retroactive bot classification completed. Bot/scanner records marked: {$countUpdated}, Heavy multi-domain scanners marked: {$scannerUpdated}");
})->description('Classifica retroattivamente i click come bot tramite BotDetector e volume IP multi-dominio');


