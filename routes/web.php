<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Domain\Gateway\Controllers\DomainController;
use App\Domain\Metrics\Controllers\DashboardController;
use App\Http\Middleware\EnsureAdminRole;

// Redirect automatico alla dashboard
Route::get('/', fn() => redirect('/dashboard'));

// Rotte di Autenticazione (Pubbliche)
Route::get('/login', fn() => view('auth.login'))->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials)) {
        $request->session()->regenerate();
        return redirect()->intended('/dashboard');
    }

    return back()->withErrors([
        'email' => 'Le credenziali fornite non sono corrette.',
    ])->onlyInput('email');
})->name('login.post');

// Pagina pubblica di stato del sito (manutenzione / offline)
Route::get('/site-status/{slug}', [DomainController::class, 'siteStatus'])->name('site.status');

// Rotta Gateway per il tracciamento dei click dei domini esterni
Route::get('/t/{slug}', [DomainController::class, 'gatewayRedirect'])->name('gateway.redirect');

// API pubblica per Aureus ERP / Showcase Documents
Route::get('/api/showcase/documents', function (Request $request) {
    $token = $request->bearerToken() ?? $request->query('token');
    $expectedToken = config('services.showcase.token', env('SHOWCASE_API_TOKEN', 'aureus-erp-pi4-secure-token'));
    
    $ip = $request->ip();
    $isLocalNetwork = str_starts_with($ip, '192.168.') || str_starts_with($ip, '10.') || str_starts_with($ip, '127.0.0.1') || $ip === '::1';

    if (!$isLocalNetwork && $token !== $expectedToken) {
        return response()->json(['error' => 'Unauthorized / Local network or valid token required.'], 403);
    }

    $documents = \App\Domain\Gateway\Models\ProjectDocument::with('domain')->get()->map(function ($doc) {
        return [
            'id' => $doc->id,
            'domain_slug' => $doc->domain->slug ?? null,
            'domain_name' => $doc->domain->name ?? null,
            'language' => $doc->language,
            'title' => $doc->title,
            'summary_pitch' => $doc->summary_pitch,
            'pdf_url' => asset($doc->pdf_path),
            'md_path' => $doc->md_path,
            'file_size' => $doc->file_size,
            'version_hash' => $doc->version_hash,
            'generated_at' => $doc->generated_at?->toIso8601String(),
        ];
    });

    return response()->json([
        'status' => 'success',
        'count' => $documents->count(),
        'documents' => $documents,
    ]);
});

// GRUPPO DI ROTTE PROTETTE (Richiedono che tu sia loggato)
Route::middleware(['auth'])->group(function () {
    
    // Vista principale della Dashboard
    Route::get('/locale/{lang}', function (string $lang) {
        if (in_array($lang, ['en', 'it'], true)) {
            session(['gateway_locale' => $lang]);
        }
        return back();
    })->name('locale.switch');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('/work-sessions', [\App\Domain\Gateway\Controllers\WorkSessionController::class, 'index'])->name('work-sessions.index');

    // Pagina dedicata Geo-Analytics & IP Intelligence
    Route::get('/analytics/geo', function (\Illuminate\Http\Request $request) {
        $selectedSlug = trim((string)$request->query('slug', ''));
        $selectedArea = trim((string)$request->query('area', ''));
        $trafficFilter = in_array($request->query('traffic'), ['humans', 'all', 'bots'], true) ? $request->query('traffic') : 'humans';

        $domains = \App\Domain\Gateway\Models\Domain::orderBy('name')->get(['id', 'name', 'slug']);

        $macroBase = \Illuminate\Support\Facades\DB::table('gateway_clicks')->whereNotNull('continent');
        if ($selectedSlug !== '') $macroBase->where('slug', $selectedSlug);
        if ($trafficFilter === 'humans') $macroBase->where('is_bot', false);
        elseif ($trafficFilter === 'bots') $macroBase->where('is_bot', true);

        $macroRaw = (clone $macroBase)
            ->select('continent', \Illuminate\Support\Facades\DB::raw('count(*) as cnt'), \Illuminate\Support\Facades\DB::raw('count(distinct visitor_hash) as uniq'))
            ->groupBy('continent')
            ->get()
            ->keyBy('continent');

        $macroTotal = max(1, (int)$macroRaw->sum('cnt'));
        $areasDef = [
            ['area' => 'Italia', 'label' => 'Italia (IT)', 'color' => 'text-emerald-400'],
            ['area' => 'Europa', 'label' => 'Europa (UE/Extra)', 'color' => 'text-blue-400'],
            ['area' => 'Stati Uniti', 'label' => 'Stati Uniti (US)', 'color' => 'text-indigo-400'],
            ['area' => 'Cina', 'label' => 'Cina (CN)', 'color' => 'text-red-400'],
            ['area' => 'Asia', 'label' => 'Asia (Altri)', 'color' => 'text-amber-400'],
            ['area' => 'Altro', 'label' => 'Resto del Mondo', 'color' => 'text-purple-400'],
        ];

        $macroCards = [];
        foreach ($areasDef as $ad) {
            $cnt = (int)($macroRaw[$ad['area']]->cnt ?? 0);
            $uniq = (int)($macroRaw[$ad['area']]->uniq ?? 0);
            if ($ad['area'] === 'Altro') {
                foreach (['Nord America', 'Sud America', 'Africa', 'Oceania'] as $extraArea) {
                    $cnt += (int)($macroRaw[$extraArea]->cnt ?? 0);
                    $uniq += (int)($macroRaw[$extraArea]->uniq ?? 0);
                }
            }
            $macroCards[] = [
                'area' => $ad['area'],
                'label' => $ad['label'],
                'color' => $ad['color'],
                'count' => $cnt,
                'uniques' => $uniq,
                'pct' => round(($cnt / $macroTotal) * 100, 1),
            ];
        }

        $filteredQuery = \Illuminate\Support\Facades\DB::table('gateway_clicks');
        if ($selectedSlug !== '') $filteredQuery->where('slug', $selectedSlug);
        if ($trafficFilter === 'humans') $filteredQuery->where('is_bot', false);
        elseif ($trafficFilter === 'bots') $filteredQuery->where('is_bot', true);

        if ($selectedArea !== '') {
            if ($selectedArea === 'Altro') {
                $filteredQuery->whereIn('continent', ['Altro', 'Nord America', 'Sud America', 'Africa', 'Oceania']);
            } else {
                $filteredQuery->where('continent', $selectedArea);
            }
        }

        $totalFiltered = (clone $filteredQuery)->count();

        $countries = (clone $filteredQuery)
            ->select('country_code', 'country_name', 'continent', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
            ->groupBy('country_code', 'country_name', 'continent')
            ->orderByDesc('total')
            ->limit(50)
            ->get();

        $recentIps = (clone $filteredQuery)
            ->orderByDesc('created_at')
            ->limit(100)
            ->get(['id', 'slug', 'ip_address', 'ip_hash', 'country_code', 'country_name', 'continent', 'isp', 'browser', 'os', 'is_bot', 'created_at']);

        return view('analytics.geo', compact(
            'domains', 'selectedSlug', 'selectedArea', 'trafficFilter',
            'macroCards', 'countries', 'recentIps', 'totalFiltered'
        ));
    })->name('analytics.geo');
    
    // API Live Bare Metal (Polling asincrono del frontend)
    Route::post('/api/nodes/telemetry', function (\Illuminate\Http\Request $request) {
    $expected = (string)env('NODE_TELEMETRY_TOKEN', '');
    $provided = (string)$request->header('X-Node-Token', $request->input('token', ''));
    if ($expected === '' || !hash_equals($expected, $provided)) {
        return response()->json(['error' => 'Unauthorized'], 401);
    }
    $nodeId = preg_replace('/[^a-z0-9_]/', '', strtolower((string)$request->input('node_id', '')));
    if (!in_array($nodeId, ['macbook_m1', 'rpi4_8gb', 'nas_storage'], true)) {
        return response()->json(['error' => 'Invalid node_id'], 422);
    }
    $payload = [
        'node_id' => $nodeId,
        'online' => true,
        'cpu_pct' => round((float)$request->input('cpu_pct', 0), 1),
        'ram_used_gb' => round((float)$request->input('ram_used_gb', 0), 1),
        'ram_total_gb' => round((float)$request->input('ram_total_gb', 0), 1),
        'disk_pct' => round((float)$request->input('disk_pct', 0), 1),
        'os' => substr((string)$request->input('os', 'N/D'), 0, 60),
        'uptime' => substr((string)$request->input('uptime', 'N/D'), 0, 40),
        'updated_at' => now()->timezone('Europe/Rome')->format('H:i:s'),
    ];
    \Illuminate\Support\Facades\Cache::put("gateway:node_telemetry:{$nodeId}", $payload, 60);
    return response()->json(['status' => 'ok', 'node' => $nodeId]);
})->name('api.nodes.telemetry');

Route::get('/api/metrics/live', [DashboardController::class, 'liveApi'])->name('api.metrics.live');
    
    // Visualizzazione del Grafo di Graphify a tutto schermo nel browser
    Route::get('/dashboard/dev-graph', function () {
        $path = base_path('graphify-out/graph.html');
        if (!file_exists($path)) {
            abort(404, 'File graph.html non trovato in graphify-out/. Esegui prima graphify.');
        }
        return response(file_get_contents($path), 200)
            ->header('Content-Type', 'text/html');
    })->name('dashboard.dev-graph');

    // Mappa Topologica Interattiva centrata su Observability Gateway -> Domini
    Route::get('/dashboard/architecture-graph', function () {
        $domains = \App\Domain\Gateway\Models\Domain::withCount(['clicks' => fn($q) => $q->where('is_bot', false)])->orderBy('name')->get();

        $todayCounts = \Illuminate\Support\Facades\DB::table('gateway_clicks')
            ->where('is_bot', false)
            ->where('created_at', '>=', now()->startOfDay())
            ->select('slug', \Illuminate\Support\Facades\DB::raw('count(*) as cnt'))
            ->groupBy('slug')
            ->pluck('cnt', 'slug');

        $latestMetric = \Illuminate\Support\Facades\DB::table('host_metrics')->orderByDesc('id')->first();
        $dTot = @disk_total_space('/') ?: 0; $dFree = @disk_free_space('/') ?: 0; $diskPct = $dTot > 0 ? round((($dTot - $dFree) / $dTot) * 100, 1) : 0.0;
        $cpuPct = $latestMetric ? round((float)$latestMetric->cpu_usage_total, 1) : 0.0;
        $ramPct = ($latestMetric && (float)$latestMetric->ram_total > 0)
            ? round(((float)$latestMetric->ram_used / (float)$latestMetric->ram_total) * 100, 1)
            : 0.0;

        $nodesData = $domains->map(function ($d) use ($todayCounts) {
            $folderPath = trim((string)$d->folder_path);
            $lastError = null;
            $hasCritical = false;

            if (!empty($folderPath) && $folderPath !== '/var/www/html' && (!is_dir($folderPath) && !is_dir("/var/www/" . ltrim($folderPath, "/")) && !is_dir("/var/www/html/" . ltrim($folderPath, "/")))) {
                $hasCritical = true;
                $lastError = "Cartella non trovata: {$folderPath}";
            }

            $opStatus = $d->operational_status ?? 'active';

            if ($opStatus === 'offline' || !$d->is_active) {
                $status = 'inactive';
            } elseif ($opStatus === 'maintenance') {
                $status = 'warning';
             } elseif ($hasCritical) {
                $status = 'critical';
            } else {
                $status = 'active';
            }

            return [
                'id' => $d->id,
                'name' => $d->name,
                'slug' => $d->slug,
                'folder' => $d->folder_path,
                'url' => $d->redirect_url,
                'clicks' => (int)$d->clicks_count,
                'today_clicks' => (int)($todayCounts[$d->slug] ?? 0),
                'status' => $status,
                'operational_status' => $opStatus,
                'last_error' => $lastError,
                'show_url' => route('domains.show', $d->id),
                'update_status_url' => route('domains.update-status', $d->id),
                'git_push_url' => route('domains.git-push', $d->id),
            ];
        })->values();

        return view('dashboard.graph', [
            'nodesData' => $nodesData,
            'totalClicks' => (int)$domains->sum('clicks_count'),
            'todayTotalClicks' => (int)$todayCounts->sum(),
            'hostStats' => ['cpu' => $cpuPct, 'ram' => $ramPct, 'disk' => $diskPct],
            'externalNodes' => \App\Domain\Metrics\Controllers\DashboardController::checkExternalNodes(),
        ]);
    })->name('dashboard.graph');

    // Pagina di dettaglio Log di Sistema (Apache, Laravel, Fail2Ban)
    Route::get('/logs/{type}', [DashboardController::class, 'showLogs'])
        ->whereIn('type', array('apache', 'laravel', 'fail2ban'))
        ->name('logs.show');

    // Gestione Domini & Gateway (Lettura)
        Route::get('/domains/create', function () {
        $folders = [];
        foreach (['/var/www', '/var/www/html'] as $base) {
            if (is_dir($base)) {
                foreach (scandir($base) as $item) {
                    if (!str_starts_with($item, '.') && !in_array($item, ['html', 'backups'], true) && is_dir($base . '/' . $item)) {
                        $folders[] = $base . '/' . $item;
                    }
                }
            }
        }
        $folders = array_values(array_unique($folders)); sort($folders); return view('domains.create', ['folders' => $folders]);
    })->name('domains.create');

    Route::get('/domains', [DomainController::class, 'index'])->name('domains.index');
    Route::get('/domains/{domain}', [DomainController::class, 'show'])->name('domains.show');

    Route::get('/domains/{domain}/edit', [DomainController::class, 'edit'])->name('domains.edit');

    // ROTTE PROTETTE DA ENSURE ADMIN ROLE (Mutazioni / Azioni amministrative / Viewer read-only block)
    Route::middleware([EnsureAdminRole::class])->group(function () {

Route::post('/work-sessions', [\App\Domain\Gateway\Controllers\WorkSessionController::class, 'store'])->name('work-sessions.store');
        Route::post('/work-sessions/ai-draft', [\App\Domain\Gateway\Controllers\WorkSessionController::class, 'aiDraft'])->name('work-sessions.ai-draft');
        Route::post('/security/ban-ip', function (\Illuminate\Http\Request $request) {
        $ip = trim((string) $request->input('ip', ''));
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return response()->json(['error' => 'IP non valido o indirizzo di rete locale protetto.'], 422);
        }
        $out = $jail = in_array($request->input('jail'), ['sshd', 'apache-404-custom'], true) ? $request->input('jail') : 'apache-404-custom';
        $out = shell_exec('sudo /usr/bin/fail2ban-client set ' . escapeshellarg($jail) . ' banip ' . escapeshellarg($ip) . ' 2>&1');
        return response()->json(['status' => 'ok', 'message' => "IP {$ip} bannato su Fail2Ban (jail: {$jail}).", 'output' => trim((string) $out)]);
    })->name('security.ban-ip');

    Route::post('/domains/{domain}/inspect-log', function (\Illuminate\Http\Request $request, \App\Domain\Gateway\Models\Domain $domain) {
        $line = trim((string) $request->input('line', ''));
        $source = trim((string) $request->input('source', 'app'));
        if ($line === '') return response()->json(['error' => 'Riga vuota'], 422);
        $cacheKey = 'gateway:log_inspect:' . md5($domain->id . '|' . $source . '|' . $line);
        if ($cached = \Illuminate\Support\Facades\Redis::get($cacheKey)) {
            return response()->json(json_decode($cached, true));
        }
        $ollamaUrl = rtrim((string) config('services.ollama.url', 'http://192.168.178.186:11434'), '/');
        $model = (string) config('services.ollama.model', 'qwen2.5-coder:3b');
        $prompt = "Analizza questa riga di log ({$source}) del sito {$domain->name} e rispondi ESCLUSIVAMENTE con un JSON valido avente 3 chiavi stringa in italiano:\n- causa: cosa è successo\n- origine: chi o cosa l'ha provocato (es. bot/scanner, utente, bug PHP/Laravel)\n- soluzione: azione pratica per risolvere\n\nRiga:\n" . mb_substr($line, 0, 1200);
        try {
            $resp = \Illuminate\Support\Facades\Http::connectTimeout(3)->timeout(20)->post($ollamaUrl . '/api/generate', [
                'model' => $model, 'prompt' => $prompt, 'stream' => false, 'format' => 'json',
            ]);
            if ($resp->successful()) {
                $parsed = json_decode((string) $resp->json('response', '{}'), true);
                if (is_array($parsed) && !empty($parsed['causa'])) {
                    \Illuminate\Support\Facades\Redis::setex($cacheKey, 86400, json_encode($parsed));
                    preg_match('/\b(?:\d{1,3}\.){3}\d{1,3}\b/', $line, $m); $parsed['detected_ip'] = $m[0] ?? null; return response()->json($parsed);
                }
            }
        } catch (\Throwable $e) {}
        $low = strtolower($line);
        return response()->json([
            'causa' => str_contains($low, '404') || str_contains($low, 'does not exist') ? 'Risorsa o pagina inesistente (HTTP 404).' : 'Evento registrato nei log del server/applicazione.',
            'origine' => str_contains($low, 'wp-') || str_contains($low, '.env') || str_contains($low, 'bot') ? 'Scanner automatico o bot esterno.' : 'Richiesta client o processo interno (Mac M1 in standby, analisi euristica).',
            'detected_ip' => (preg_match('/\b(?:\d{1,3}\.){3}\d{1,3}\b/', $line, $m) ? $m[0] : null), 'soluzione' => str_contains($low, '404') ? 'Nessuna azione richiesta se proviene da bot; verifica eventuali link interni.' : 'Controlla permessi cartella o file indicato nello stack trace.',
        ]);
    })->name('domains.inspect-log');

        // AI Log Analyst Run Route
        Route::post('/ai-analyst/run', function () {
            \Illuminate\Support\Facades\Artisan::call('gateway:analyze-logs');
            return back()->with('status', 'Analisi AI completata.');
        })->name('ai-analyst.run');

        // Logs Purge Route (Svuota Log 1-Click)
        Route::post('/logs/purge/{target}', function (string $target) {
            if ($target === 'apache') {
                shell_exec('sudo /usr/bin/truncate -s 0 /var/log/apache2/*.log 2>&1');
                \Illuminate\Support\Facades\Redis::del('gateway:ai_log_offset:apache');
                $keys = \Illuminate\Support\Facades\Redis::keys('gateway:apache_offset:*');
                if (!empty($keys)) {
                    foreach ($keys as $k) {
                        \Illuminate\Support\Facades\Redis::del($k);
                    }
                }
            } elseif ($target === 'laravel') {
                foreach (glob(storage_path('logs/*.log')) as $f) {
                    file_put_contents($f, '');
                }
                \Illuminate\Support\Facades\Redis::del('gateway:ai_log_offset:laravel');
            } elseif ($target === 'fail2ban') {
                shell_exec('sudo /usr/bin/truncate -s 0 /var/log/fail2ban.log 2>&1');
                \Illuminate\Support\Facades\Redis::del('gateway:ai_log_offset:fail2ban');
            } elseif ($target === 'system') {
                shell_exec('sudo /usr/bin/journalctl --vacuum-time=2d && sudo /usr/bin/find /var/log -type f \( -name "*.gz" -o -name "*.[0-9]" \) -delete 2>&1');
            }

            return back()->with('status', "Pulizia {$target} completata.");
        })->name('logs.purge');

        // Domini - Scrittura e Mutazione
        Route::post('/domains', [DomainController::class, 'store'])->name('domains.store');
        Route::post('/domains/{domain}/refresh-audit', [DomainController::class, 'refreshAudit'])->name('domains.refresh');
        Route::put('/domains/{domain}', [DomainController::class, 'update'])->name('domains.update');
        Route::delete('/domains/{id}', [DomainController::class, 'destroy'])->name('domains.destroy');
        Route::post('/domains/{domain}/status', [DomainController::class, 'updateStatus'])->name('domains.update-status');

        Route::post('/domains/{domain}/progetto-md', function (\Illuminate\Http\Request $request, \App\Domain\Gateway\Models\Domain $domain) {
            $action = (string)$request->input('action', 'audit');
            $path = \App\Domain\Gateway\Services\ProjectDocAuditor::resolveProjectPath($domain) . '/PROGETTO.md';
            if ($action === 'save') {
                @file_put_contents($path, (string)$request->input('progetto_content', ''));
                return back()->with('success', 'File PROGETTO.md salvato su disco.');
            }
            $res = \App\Domain\Gateway\Services\ProjectDocAuditor::syncProgettoMd($domain, $action === 'regenerate');
            $msg = $res['status'] === 'existing' ? 'PROGETTO.md già presente e caricato (non sovrascritto).' : 'PROGETTO.md generato da Audit (root *.md + .env + DB) & AI.';
            return back()->with('success', $msg);
        })->name('domains.progetto-md');

        Route::post('/domains/{domain}/technical-manual', function (\App\Domain\Gateway\Models\Domain $domain) {
            $res = \App\Domain\Gateway\Services\ProjectDocAuditor::generateTechnicalManual($domain);
            return back()->with('success', 'Manuale Tecnico Sviluppatori (PDF + docs/TECHNICAL_MANUAL.md) generato con successo!')->with('tech_pdf_url', $res['pdf_url']);
        })->name('domains.technical-manual');

        Route::post('/domains/{domain}/save-git', function (\Illuminate\Http\Request $request, \App\Domain\Gateway\Models\Domain $domain) {
            $remote = trim((string)$request->input('git_remote_url', ''));
            $branch = trim((string)$request->input('git_branch', 'main')) ?: 'main';
            $domain->update(['git_remote_url' => $remote !== '' ? $remote : null, 'git_branch' => $branch, 'auto_git_enabled' => $request->boolean('auto_git_enabled')]);
            $fp = trim((string)$domain->folder_path);
            $rp = is_dir($fp) ? $fp : (is_dir("/var/www/".ltrim($fp,"/")) ? "/var/www/".ltrim($fp,"/") : (is_dir("/var/www/html/".ltrim($fp,"/")) ? "/var/www/html/".ltrim($fp,"/") : null));
            if ($rp && is_dir($rp."/.git") && $remote !== '') {
                $gd = escapeshellarg($rp); $re = escapeshellarg($remote);
                $ho = trim((string)shell_exec("cd {$gd} && git remote"));
                @shell_exec(str_contains($ho, "origin") ? "cd {$gd} && git remote set-url origin {$re} 2>&1" : "cd {$gd} && git remote add origin {$re} 2>&1");
            }
            \Illuminate\Support\Facades\Cache::forget("domain:audit:{$domain->id}");
            return back()->with('success', 'Configurazione GitHub salvata.');
        })->name('domains.save-git');
        Route::post('/domains/{domain}/git-push', function (\App\Domain\Gateway\Models\Domain $domain) {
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
                return back()->withErrors(['error' => 'Cartella git non valida o assente per questo dominio.']);
            }

            $gitDir = escapeshellarg($resolvedPath);

            $status = trim((string) shell_exec("cd {$gitDir} && git status --porcelain"));
            if (empty($status)) {
                return back()->with('status', 'Nessuna modifica da sincronizzare.');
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

            return back()->with('status', 'Sync Git completato.');
        })->name('domains.git-push');

        // Generazione Documentazione Trilingue, PDF e AI files
            Route::post('/domains/{domain}/save-mission', function (\Illuminate\Http\Request $request, \App\Domain\Gateway\Models\Domain $domain) {
        $content = (string) $request->input('mission_content', '');
        $folder = trim((string) $domain->folder_path);
        $resolved = is_dir($folder) ? $folder : (is_dir('/var/www/' . ltrim($folder, '/')) ? '/var/www/' . ltrim($folder, '/') : (is_dir('/var/www/html/' . ltrim($folder, '/')) ? '/var/www/html/' . ltrim($folder, '/') : null));
        if (!$resolved) {
            return back()->with('error', 'Cartella progetto non trovata su disco.');
        }
        @file_put_contents($resolved . '/MISSION.md', $content);
        return back()->with('status', 'File MISSION.md salvato nella root di ' . $domain->name . '!');
    })->name('domains.save-mission');

    Route::post('/domains/{domain}/generate-docs', function (\App\Domain\Gateway\Models\Domain $domain) {
            \App\Domain\Gateway\Services\ProjectDocumentationEngine::generateAll($domain);
            return back()->with('status', 'Documentazione IT/EN/ES, PDF e file AI generati.');
        })->name('domains.generate-docs');

        // Mail Dispatcher (Invio Dossier Trilingue con allegato PDF e accesso viewer opzionale)
        Route::post('/domains/{domain}/send-dossier', function (\App\Domain\Gateway\Models\Domain $domain, Request $request) {
            $validated = $request->validate([
                'recipient_email' => ['required', 'email'],
                'language' => ['required', 'in:it,en,es'],
                'subject' => ['required', 'string', 'max:200'],
                'body' => ['required', 'string'],
                'include_viewer_access' => ['nullable', 'boolean'],
            ]);

            $lang = $validated['language'];
            $recipientEmail = $validated['recipient_email'];
            $subject = $validated['subject'];
            $body = $validated['body'];
            $includeViewerAccess = !empty($validated['include_viewer_access']);

            $document = $domain->documents()->where('language', $lang)->first();

            $viewerCredentialsText = '';
            if ($includeViewerAccess) {
                $password = \Illuminate\Support\Str::random(10);
                $user = \App\Models\User::firstOrNew(['email' => $recipientEmail]);
                $user->name = 'Ospite Viewer';
                $user->password = \Illuminate\Support\Facades\Hash::make($password);
                $user->role = 'viewer';
                $user->expires_at = now()->addDays(7);
                $user->save();

                $viewerCredentialsText = "\n\n--- Credenziali di Accesso Ospite (Viewer) ---\n" .
                    "Email: {$recipientEmail}\n" .
                    "Password: {$password}\n" .
                    "Scadenza: " . now()->addDays(7)->format('Y-m-d H:i') . "\n" .
                    "URL Login: " . route('login') . "\n";
            }

            $authorConfig = config('services.author', []);
            $authorName = $authorConfig['name'] ?? 'Fabio Frigeri';
            $authorTel = $authorConfig['phone'] ?? '+39 ...';
            $authorWhatsapp = $authorConfig['whatsapp'] ?? '';
            $authorEmail = $authorConfig['email'] ?? 'fabio@example.com';
            $authorInfo = $authorConfig['gdpr_notice'] ?? 'Informativa GDPR: Dati trattati secondo le normative vigenti.';

            $signature = "\n\n-----------------------------------\n" .
                "Firma Ufficiale:\n" .
                "{$authorName}\n" .
                "Tel: {$authorTel} | WhatsApp: {$authorWhatsapp}\n" .
                "Email: {$authorEmail}\n" .
                "{$authorInfo}\n";

            $fullBody = $body . $viewerCredentialsText . $signature;

            \Illuminate\Support\Facades\Mail::raw($fullBody, function ($message) use ($recipientEmail, $subject, $document) {
                $message->to($recipientEmail)
                        ->subject($subject);

                if ($document && !empty($document->pdf_path)) {
                    $pdfFullPath = public_path($document->pdf_path);
                    if (file_exists($pdfFullPath)) {
                        $message->attach($pdfFullPath);
                    } else {
                        $altPath = base_path($document->pdf_path);
                        if (file_exists($altPath)) {
                            $message->attach($altPath);
                        }
                    }
                }
            });

            return back()->with('status', "Dossier {$lang} inviato a {$recipientEmail}.");
        })->name('domains.send-dossier');

        // Generatore Rapido Ospite (Showcase Create Viewer)
        Route::post('/showcase/create-viewer', function (Request $request) {
            $validated = $request->validate([
                'email' => ['required', 'email'],
                'days' => ['nullable', 'integer', 'min:1', 'max:365'],
            ]);

            $email = $validated['email'];
            $days = (int) ($validated['days'] ?? 7);
            $password = \Illuminate\Support\Str::random(10);
            $expiresAt = now()->addDays($days);

            $user = \App\Models\User::firstOrNew(['email' => $email]);
            $user->name = 'Ospite Viewer';
            $user->password = \Illuminate\Support\Facades\Hash::make($password);
            $user->role = 'viewer';
            $user->expires_at = $expiresAt;
            $user->save();

            return back()->with('viewer_credentials', [
                'email' => $email,
                'password' => $password,
                'expires_at' => $expiresAt->toDateTimeString(),
            ])->with('status', "Account viewer creato per {$email} (scadenza: {$expiresAt->format('Y-m-d')}).");
        })->name('showcase.create-viewer');

        // Restart Servizi Bare Metal
        Route::post('/api/services/restart', [DashboardController::class, 'restartService'])->name('services.restart');

    });

});
