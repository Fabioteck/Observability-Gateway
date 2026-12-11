<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Controllers;

use App\Http\Controllers\Controller;
use App\Domain\Gateway\Models\Domain;
use App\Domain\Gateway\Models\GatewayClick;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\DB;

class DomainController extends Controller
{
    public function index(): View
    {
        $domains = Domain::orderBy('created_at', 'desc')->get();
        
        $clicksStats = GatewayClick::select('slug',
            DB::raw('count(*) as total_clicks'),
            DB::raw("sum(case when is_bot = false then 1 else 0 end) as human_clicks"),
            DB::raw("sum(case when is_bot = false and created_at >= current_date then 1 else 0 end) as human_today_clicks"),
            DB::raw("sum(case when is_bot = true then 1 else 0 end) as bot_clicks"),
            DB::raw('count(distinct case when is_bot = false then visitor_hash end) as unique_visitors'),
            DB::raw("sum(case when is_bot = false and continent is not null then 1 else 0 end) as geo_known_count"),
            DB::raw("sum(case when is_bot = false and continent is not null and is_italy = true then 1 else 0 end) as italy_count")
        )
        ->groupBy('slug')
        ->get()
        ->keyBy('slug');

        $topBrowsers = GatewayClick::select('slug', 'browser', DB::raw('count(*) as cnt'))
            ->where('is_bot', false)
            ->whereNotNull('browser')
            ->groupBy('slug', 'browser')
            ->orderByDesc('cnt')
            ->get()
            ->groupBy('slug');

        $topOs = GatewayClick::select('slug', 'os', DB::raw('count(*) as cnt'))
            ->where('is_bot', false)
            ->whereNotNull('os')
            ->groupBy('slug', 'os')
            ->orderByDesc('cnt')
            ->get()
            ->groupBy('slug');

        $domains->each(function ($domain) use ($clicksStats, $topBrowsers, $topOs) {
            $stats = $clicksStats->get($domain->slug);
            $humanClicks = $stats ? (int)$stats->human_clicks : 0;
            $italy = $stats ? (int)$stats->italy_count : 0;
            
            $domain->clicks_count = $stats ? (int)$stats->total_clicks : 0;
            $domain->human_clicks = $humanClicks;
            $domain->human_today_clicks = $stats ? (int)$stats->human_today_clicks : 0;
            $domain->bot_clicks = $stats ? (int)$stats->bot_clicks : 0;
            $domain->today_clicks = $domain->human_today_clicks;
            $domain->unique_visitors = $stats ? (int)$stats->unique_visitors : 0;
            $domain->italy_count = $italy;
            $geoKnown = $stats ? (int)$stats->geo_known_count : 0;
            $domain->it_percentage = $geoKnown > 0 ? round(($italy / $geoKnown) * 100, 1) : 0.0;
            
            $bList = $topBrowsers->get($domain->slug);
            $domain->top_browser = ($bList && $bList->isNotEmpty()) ? $bList->first()->browser : 'N/D';

            $oList = $topOs->get($domain->slug);
            $domain->top_os = ($oList && $oList->isNotEmpty()) ? $oList->first()->os : 'N/D';
        });

        $folders = $this->getWwwFolders();

        return view('domains.index', [
            'domains' => $domains,
            'folders' => $folders,
        ]);
    }

    private function getWwwFolders(): array
    {
        return Cache::remember('gateway:www_folders', 3600, function () {
            $baseDir = '/var/www';
            $folders = [];
            if (!is_dir($baseDir)) {
                return $folders;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($baseDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::SELF_FIRST
            );
            $iterator->setMaxDepth(3);

            $excluded = [
                'observability-gateway', '.git', 'vendor', 'node_modules',
                'app', 'bootstrap', 'config', 'database', 'resources', 'routes', 'storage', 'tests', 'migrations'
            ];

            foreach ($iterator as $file) {
                if ($file->isDir()) {
                    $subPath = str_replace($baseDir . DIRECTORY_SEPARATOR, '', $file->getPathname());
                    if ($subPath === '' || $subPath === $baseDir) {
                        continue;
                    }

                    $segments = explode(DIRECTORY_SEPARATOR, $subPath);
                    $skip = false;
                    foreach ($segments as $segment) {
                        if ($segment === '' || str_starts_with($segment, '.') || in_array($segment, $excluded, true)) {
                            $skip = true;
                            break;
                        }
                    }

                    if (!$skip) {
                        $folders[] = $subPath;
                    }
                }
            }

            sort($folders);
            return $folders;
        });
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'slug' => ['required', 'string', 'alpha_dash', 'max:255', 'unique:domains,slug'],
            'name' => ['required', 'string', 'max:255'],
            'folder_path' => ['nullable', 'string'],
            'custom_path' => ['nullable', 'string', 'max:500'],
            'redirect_url' => ['required', 'url', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'operational_status' => ['nullable', 'string', 'in:active,maintenance,offline'],
            'auto_git_enabled' => ['nullable', 'boolean'],
            'git_remote_url' => ['nullable', 'string', 'max:500'],
            'git_branch' => ['nullable', 'string', 'max:100'],
        ]);

        $customPath = $validated['custom_path'] ?? null;
        $folderPath = $validated['folder_path'] ?? null;

        $chosenPath = !empty($customPath) ? $customPath : $folderPath;

        if (empty($chosenPath)) {
            return back()->withErrors(['folder_path' => 'Seleziona una cartella o inserisci un path globale custom.'])->withInput();
        }

        if (!str_starts_with($chosenPath, '/')) {
            $fullFolderPath = '/var/www/' . ltrim($chosenPath, '/');
        } else {
            $fullFolderPath = $chosenPath;
        }

        if (!is_dir($fullFolderPath)) {
            return back()->withErrors(['folder_path' => 'La directory specificata non esiste o non è una cartella valida.'])->withInput();
        }

        if (str_starts_with($fullFolderPath, '/var/www/')) {
            $storagePathValue = str_replace('/var/www/', '', $fullFolderPath);
        } else {
            $storagePathValue = $fullFolderPath;
        }

        Domain::create([
            'slug' => $validated['slug'],
            'name' => $validated['name'],
            'folder_path' => $storagePathValue,
            'redirect_url' => $validated['redirect_url'],
            'is_active' => $request->has('is_active') ? (bool)$request->input('is_active') : true,
            'operational_status' => $validated['operational_status'] ?? 'active',
            'auto_git_enabled' => $request->has('auto_git_enabled') ? (bool)$request->input('auto_git_enabled') : false,
            'git_remote_url' => $validated['git_remote_url'] ?? null,
            'git_branch' => $validated['git_branch'] ?? 'auto-backup',
        ]);

        Cache::forget('gateway:www_folders');
        Cache::forget('gateway:domains_list');
        Cache::forget('gateway:analytics:global');
        Cache::forget('gateway:topology:global_svg');
        Cache::forget('route:slug:' . $validated['slug']);
        Redis::del('route:slug:' . $validated['slug']);

        return redirect()->route('domains.index')->with('success', 'Dominio aggiunto con successo.');
    }

    public function edit(Domain $domain): View
    {
        $folders = $this->getWwwFolders();
        return view('domains.edit', [
            'domain' => $domain,
            'folders' => $folders,
        ]);
    }

    public function update(Request $request, Domain $domain): RedirectResponse
    {
        $validated = $request->validate([
            'slug' => ['required', 'string', 'alpha_dash', 'max:255', 'unique:domains,slug,' . $domain->id],
            'name' => ['required', 'string', 'max:255'],
            'folder_path' => ['nullable', 'string'],
            'custom_path' => ['nullable', 'string', 'max:500'],
            'redirect_url' => ['required', 'url', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'operational_status' => ['nullable', 'string', 'in:active,maintenance,offline'],
            'auto_git_enabled' => ['nullable', 'boolean'],
            'git_remote_url' => ['nullable', 'string', 'max:500'],
            'git_branch' => ['nullable', 'string', 'max:100'],
        ]);

        $customPath = $validated['custom_path'] ?? null;
        $folderPath = $validated['folder_path'] ?? null;

        $chosenPath = !empty($customPath) ? $customPath : $folderPath;

        if (empty($chosenPath)) {
            return back()->withErrors(['folder_path' => 'Seleziona una cartella o inserisci un path globale custom.'])->withInput();
        }

        if (!str_starts_with($chosenPath, '/')) {
            $fullFolderPath = '/var/www/' . ltrim($chosenPath, '/');
        } else {
            $fullFolderPath = $chosenPath;
        }

        if (!is_dir($fullFolderPath)) {
            return back()->withErrors(['folder_path' => 'La directory specificata non esiste o non è una cartella valida.'])->withInput();
        }

        if (str_starts_with($fullFolderPath, '/var/www/')) {
            $storagePathValue = str_replace('/var/www/', '', $fullFolderPath);
        } else {
            $storagePathValue = $fullFolderPath;
        }

        $oldSlug = $domain->slug;

        $domain->update([
            'slug' => $validated['slug'],
            'name' => $validated['name'],
            'folder_path' => $storagePathValue,
            'redirect_url' => $validated['redirect_url'],
            'is_active' => $request->has('is_active'),
            'operational_status' => $validated['operational_status'] ?? $domain->operational_status ?? 'active',
            'auto_git_enabled' => $request->has('auto_git_enabled') ? (bool)$request->input('auto_git_enabled') : false,
            'git_remote_url' => $validated['git_remote_url'] ?? $domain->git_remote_url,
            'git_branch' => $validated['git_branch'] ?? $domain->git_branch ?? 'auto-backup',
        ]);

        Cache::forget('gateway:www_folders');
        Cache::forget('gateway:domains_list');
        Cache::forget('gateway:analytics:global');
        Cache::forget('gateway:topology:global_svg');
        Cache::forget('route:slug:' . $oldSlug);
        Cache::forget('route:slug:' . $domain->slug);
        Redis::del('route:slug:' . $oldSlug);
        Redis::del('route:slug:' . $domain->slug);

        return redirect()->route('domains.index')->with('success', 'Dominio aggiornato con successo.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $domain = Domain::findOrFail($id);
        $slug = $domain->slug;
        $domain->delete();

        Cache::forget('gateway:www_folders');
        Cache::forget('gateway:domains_list');
        Cache::forget('gateway:analytics:global');
        Cache::forget('gateway:topology:global_svg');
        Cache::forget('route:slug:' . $slug);
        Redis::del('route:slug:' . $slug);

        return redirect()->route('domains.index')->with('success', 'Dominio eliminato con successo.');
    }

    public function show(Domain $domain): View
    {
        $auditData = Cache::remember("domain:audit:{$domain->id}", 1800, function () use ($domain) {
            $folderPath = $domain->folder_path;
            if (empty($folderPath)) {
                $fullPath = '/var/www';
            } elseif (!str_starts_with($folderPath, '/')) {
                $fullPath = '/var/www/' . ltrim($folderPath, '/');
            } else {
                $fullPath = $folderPath;
            }

            // Pillar 1: Topologia & Struttura Progetto (3 livelli rankdir=LR)
            $stack = 'Sconosciuto';
            $mainFilesCount = 0;
            $foldersList = [];
            $l1Items = [];
            $l2Items = [];
            $l3Items = [];

            if (is_dir($fullPath)) {
                if (file_exists($fullPath . '/composer.json')) {
                    $stack = 'Laravel / PHP (Composer)';
                } elseif (file_exists($fullPath . '/package.json')) {
                    $stack = 'Node.js / Vite / JS';
                } elseif (file_exists($fullPath . '/index.html') || file_exists($fullPath . '/index.php')) {
                    $stack = 'Web / PHP / Static';
                }

                $items = scandir($fullPath);
                foreach ($items as $item) {
                    if ($item === '.' || $item === '..') {
                        continue;
                    }
                    $itemPath = $fullPath . DIRECTORY_SEPARATOR . $item;
                    if (is_dir($itemPath)) {
                        $foldersList[] = $item;
                        $l1Items[] = $item;

                        if ($item === 'app') {
                            $appSubs = [];
                            $subIterator = @scandir($itemPath);
                            if ($subIterator) {
                                foreach ($subIterator as $sub) {
                                    if ($sub === '.' || $sub === '..') continue;
                                    $subPath = $itemPath . DIRECTORY_SEPARATOR . $sub;
                                    if (is_dir($subPath)) {
                                        $phpCount = 0;
                                        $rii = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($subPath, \RecursiveDirectoryIterator::SKIP_DOTS));
                                        foreach ($rii as $file) {
                                            if ($file->isFile() && $file->getExtension() === 'php') {
                                                $phpCount++;
                                            }
                                        }
                                        $appSubs[] = $sub . ' (' . $phpCount . ')';
                                    }
                                }
                            }
                            $l2Items['app'] = $appSubs;
                        } elseif ($item === 'routes') {
                            $routeFiles = [];
                            $rFiles = @scandir($itemPath);
                            if ($rFiles) {
                                foreach ($rFiles as $rf) {
                                    if ($rf !== '.' && $rf !== '..' && str_ends_with($rf, '.php')) {
                                        $routeFiles[] = $rf;
                                    }
                                }
                            }
                            $l2Items['routes'] = $routeFiles;
                        } elseif ($item === 'database') {
                            $envPath = $fullPath . '/.env';
                            if (!file_exists($envPath)) {
                                $envPath = '/var/www/observability-gateway/.env';
                            }
                            $dbInfo = 'sqlite: database.sqlite';
                            $dbConnection = 'sqlite';
                            $dbDatabase = 'database/database.sqlite';
                            $tables = [];

                            if (file_exists($envPath)) {
                                $envContent = @file_get_contents($envPath);
                                if ($envContent) {
                                    preg_match('/DB_CONNECTION=(.*)/', $envContent, $mConn);
                                    preg_match('/DB_DATABASE=(.*)/', $envContent, $mDb);
                                    $dbConnection = trim($mConn[1] ?? 'sqlite', "\"' \r\n");
                                    $dbDatabase = trim($mDb[1] ?? 'database.sqlite', "\"' \r\n");
                                    $dbInfo = $dbConnection . ': ' . $dbDatabase;
                                }
                            }

                            $l2Items['database'] = [$dbInfo];

                            try {
                                if ($dbConnection === 'pgsql') {
                                    preg_match('/DB_HOST=(.*)/', $envContent ?? '', $mHost);
                                    preg_match('/DB_PORT=(.*)/', $envContent ?? '', $mPort);
                                    preg_match('/DB_USERNAME=(.*)/', $envContent ?? '', $mUser);
                                    preg_match('/DB_PASSWORD=(.*)/', $envContent ?? '', $mPass);
                                    $host = trim($mHost[1] ?? '127.0.0.1', "\"' \r\n");
                                    $port = trim($mPort[1] ?? '5432', "\"' \r\n");
                                    $user = trim($mUser[1] ?? 'postgres', "\"' \r\n");
                                    $pass = trim($mPass[1] ?? '', "\"' \r\n");
                                    $dsn = "pgsql:host={$host};port={$port};dbname={$dbDatabase}";
                                    $pdo = new \PDO($dsn, $user, $pass, [\PDO::ATTR_TIMEOUT => 1]);
                                    $stmt = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema='public' LIMIT 10");
                                    $tables = $stmt->fetchAll(\PDO::FETCH_COLUMN);
                                } elseif ($dbConnection === 'mysql') {
                                    preg_match('/DB_HOST=(.*)/', $envContent ?? '', $mHost);
                                    preg_match('/DB_PORT=(.*)/', $envContent ?? '', $mPort);
                                    preg_match('/DB_USERNAME=(.*)/', $envContent ?? '', $mUser);
                                    preg_match('/DB_PASSWORD=(.*)/', $envContent ?? '', $mPass);
                                    $host = trim($mHost[1] ?? '127.0.0.1', "\"' \r\n");
                                    $port = trim($mPort[1] ?? '3306', "\"' \r\n");
                                    $user = trim($mUser[1] ?? 'root', "\"' \r\n");
                                    $pass = trim($mPass[1] ?? '', "\"' \r\n");
                                    $dsn = "mysql:host={$host};port={$port};dbname={$dbDatabase}";
                                    $pdo = new \PDO($dsn, $user, $pass, [\PDO::ATTR_TIMEOUT => 1]);
                                    $stmt = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema=database() LIMIT 10");
                                    $tables = $stmt->fetchAll(\PDO::FETCH_COLUMN);
                                } else {
                                    $sqlitePath = str_starts_with($dbDatabase, '/') ? $dbDatabase : $fullPath . '/' . $dbDatabase;
                                    if (file_exists($sqlitePath)) {
                                        $pdo = new \PDO('sqlite:' . $sqlitePath, null, null, [\PDO::ATTR_TIMEOUT => 1]);
                                        $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' LIMIT 10");
                                        $tables = $stmt->fetchAll(\PDO::FETCH_COLUMN);
                                    }
                                }
                            } catch (\Throwable $e) {
                                $tables = ['(db offline o timeout)'];
                            }

                            if (!empty($tables)) {
                                $l3Items['database'] = $tables;
                            }
                        } elseif ($item === 'public' || $item === 'resources') {
                            $pubSubs = [];
                            $subIterator = @scandir($itemPath);
                            if ($subIterator) {
                                foreach ($subIterator as $sub) {
                                    if ($sub === '.' || $sub === '..') continue;
                                    if (is_dir($itemPath . DIRECTORY_SEPARATOR . $sub)) {
                                        $pubSubs[] = $sub;
                                    }
                                }
                            }
                            $l2Items[$item] = array_slice($pubSubs, 0, 8);
                        }
                    } elseif (is_file($itemPath)) {
                        $mainFilesCount++;
                    }
                }

                if (is_dir($fullPath . '/.git')) {
                    $l1Items[] = '.git';
                    $headPath = $fullPath . '/.git/HEAD';
                    $branch = 'main';
                    if (file_exists($headPath)) {
                        $headContent = trim(@file_get_contents($headPath));
                        if (str_starts_with($headContent, 'ref: refs/heads/')) {
                            $branch = str_replace('ref: refs/heads/', '', $headContent);
                        } else {
                            $branch = substr($headContent, 0, 7);
                        }
                    }
                    $l2Items['.git'] = ['branch: ' . $branch];
                }
            }

            $totalRows = max(6, count($l1Items));
            foreach ($l2Items as $l2Arr) {
                $totalRows = max($totalRows, count($l2Arr));
            }
            foreach ($l3Items as $l3Arr) {
                $totalRows = max($totalRows, count($l3Arr));
            }

            $hSvg = max(240, $totalRows * 32 + 40);
            $cyRoot = (int)($hSvg / 2);

            $svg = '<svg viewBox="0 0 920 ' . $hSvg . '" class="w-full h-auto max-h-80">';
            $svg .= '<defs><linearGradient id="gradRoot" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#1e1b4b"/><stop offset="100%" stop-color="#312e81"/></linearGradient></defs>';

            $domTitle = htmlspecialchars(mb_strimwidth($domain->name, 0, 22, '...'), ENT_QUOTES, 'UTF-8');
            $svg .= '<rect x="15" y="' . ($cyRoot - 28) . '" width="170" height="56" rx="8" fill="url(#gradRoot)" stroke="#6366f1" stroke-width="2"/>';
            $svg .= '<text x="100" y="' . ($cyRoot - 6) . '" text-anchor="middle" fill="#fff" font-size="12" font-weight="bold">' . $domTitle . '</text>';
            $svg .= '<text x="100" y="' . ($cyRoot + 14) . '" text-anchor="middle" fill="#93c5fd" font-size="10" font-family="monospace">/t/' . htmlspecialchars($domain->slug, ENT_QUOTES, 'UTF-8') . '</text>';

            $l1Count = count($l1Items);
            $l1StartY = max(20, (int)(($hSvg - ($l1Count * 36)) / 2));

            foreach ($l1Items as $i => $l1) {
                $y1 = $l1StartY + ($i * 36);
                $x1 = 220;
                $svg .= '<path d="M 185 ' . $cyRoot . ' C 200 ' . $cyRoot . ', 200 ' . ($y1 + 14) . ', ' . $x1 . ' ' . ($y1 + 14) . '" fill="none" stroke="#475569" stroke-width="1.5"/>';
                $safeL1 = htmlspecialchars($l1, ENT_QUOTES, 'UTF-8');
                $svg .= '<rect x="' . $x1 . '" y="' . $y1 . '" width="160" height="28" rx="5" fill="#1e293b" stroke="#334155"/>';
                $svg .= '<text x="' . ($x1 + 12) . '" y="' . ($y1 + 18) . '" fill="#e2e8f0" font-size="11" font-family="monospace" font-weight="bold">' . $safeL1 . '</text>';

                if (isset($l2Items[$l1])) {
                    $l2Arr = $l2Items[$l1];
                    $l2Count = count($l2Arr);
                    $l2StartY = $y1 - (int)(($l2Count - 1) * 16);
                    foreach ($l2Arr as $j => $l2) {
                        $y2 = max(15, min($hSvg - 35, $l2StartY + ($j * 32)));
                        $x2 = 420;
                        $svg .= '<path d="M ' . ($x1 + 160) . ' ' . ($y1 + 14) . ' C ' . ($x1 + 190) . ' ' . ($y1 + 14) . ', ' . ($x1 + 190) . ' ' . ($y2 + 14) . ', ' . $x2 . ' ' . ($y2 + 14) . '" fill="none" stroke="#64748b" stroke-width="1.2"/>';
                        $safeL2 = htmlspecialchars(mb_strimwidth($l2, 0, 24, '...'), ENT_QUOTES, 'UTF-8');
                        $svg .= '<rect x="' . $x2 . '" y="' . $y2 . '" width="180" height="26" rx="4" fill="#0f172a" stroke="#475569"/>';
                        $svg .= '<text x="' . ($x2 + 10) . '" y="' . ($y2 + 17) . '" fill="#cbd5e1" font-size="10" font-family="monospace">' . $safeL2 . '</text>';

                        if ($l1 === 'database' && $j === 0 && isset($l3Items['database'])) {
                            $tables = $l3Items['database'];
                            $tCount = count($tables);
                            $tStartY = $y2 - (int)(($tCount - 1) * 16);
                            foreach ($tables as $k => $tbl) {
                                $y3 = max(10, min($hSvg - 30, $tStartY + ($k * 26)));
                                $x3 = 640;
                                $svg .= '<path d="M ' . ($x2 + 180) . ' ' . ($y2 + 13) . ' C ' . ($x2 + 205) . ' ' . ($y2 + 13) . ', ' . ($x2 + 205) . ' ' . ($y3 + 12) . ', ' . $x3 . ' ' . ($y3 + 12) . '" fill="none" stroke="#38bdf8" stroke-width="1"/>';
                                $safeTbl = htmlspecialchars(mb_strimwidth($tbl, 0, 20, '...'), ENT_QUOTES, 'UTF-8');
                                $svg .= '<rect x="' . $x3 . '" y="' . $y3 . '" width="160" height="22" rx="3" fill="#0369a1" stroke="#0284c7"/>';
                                $svg .= '<text x="' . ($x3 + 8) . '" y="' . ($y3 + 15) . '" fill="#e0f2fe" font-size="9" font-family="monospace">tbl: ' . $safeTbl . '</text>';
                            }
                        }
                    }
                }
            }
            $svg .= '</svg>';

            $aliasDomains = Domain::where('folder_path', $folderPath)
                ->where('id', '!=', $domain->id)
                ->get(['id', 'name', 'slug', 'redirect_url']);

            // Pillar 2: Web Analytics & Traffico (Filtro Umani Reali & Bot Separati)
            $clicksQuery = GatewayClick::where('slug', $domain->slug);
            $botClicks = (clone $clicksQuery)->where('is_bot', true)->count();
            $humanClicks = (clone $clicksQuery)->where('is_bot', false)->count();
            $humanTodayClicks = (clone $clicksQuery)->where('is_bot', false)->whereDate('created_at', today())->count();
            $uniqueVisitors = (clone $clicksQuery)->where('is_bot', false)->distinct('visitor_hash')->count('visitor_hash');
            $italyCount = (clone $clicksQuery)->where('is_bot', false)->where('is_italy', true)->count();
            $foreignCount = (clone $clicksQuery)->where('is_bot', false)->where('is_italy', false)->count();
            $itPercentage = $humanClicks > 0 ? round(($italyCount / $humanClicks) * 100, 1) : 0.0;

            $topOs = (clone $clicksQuery)
                ->where('is_bot', false)
                ->select('os', DB::raw('count(*) as total'))
                ->whereNotNull('os')
                ->groupBy('os')
                ->orderByDesc('total')
                ->limit(5)
                ->get()
                ->toArray();

            $topBrowser = (clone $clicksQuery)
                ->where('is_bot', false)
                ->select('browser', DB::raw('count(*) as total'))
                ->whereNotNull('browser')
                ->groupBy('browser')
                ->orderByDesc('total')
                ->limit(5)
                ->get()
                ->toArray();

            $lastAccesses = (clone $clicksQuery)
                ->where('is_bot', false)
                ->orderByDesc('created_at')
                ->limit(15)
                ->get(['id', 'ip_hash', 'country_code', 'is_italy', 'os', 'browser', 'referer', 'created_at'])
                ->toArray();

            $dailyChart = GatewayClick::where('slug', $domain->slug)
                ->where('is_bot', false)
                ->where('created_at', '>=', now()->subHours(24))
                ->select(
                    DB::raw("to_char(created_at, 'YYYY-MM-DD HH24:00') as time_group"),
                    DB::raw("to_char(created_at, 'HH24:00') as label"),
                    DB::raw("count(*) as visits"),
                    DB::raw("count(distinct visitor_hash) as uniques")
                )
                ->groupBy('time_group', 'label')
                ->orderBy('time_group', 'asc')
                ->get()
                ->toArray();

            $weeklyChart = GatewayClick::where('slug', $domain->slug)
                ->where('is_bot', false)
                ->where('created_at', '>=', now()->subDays(7))
                ->select(
                    DB::raw("to_char(created_at, 'YYYY-MM-DD') as time_group"),
                    DB::raw("to_char(created_at, 'DD/MM') as label"),
                    DB::raw("count(*) as visits"),
                    DB::raw("count(distinct visitor_hash) as uniques")
                )
                ->groupBy('time_group', 'label')
                ->orderBy('time_group', 'asc')
                ->get()
                ->toArray();

            $monthlyChart = GatewayClick::where('slug', $domain->slug)
                ->where('is_bot', false)
                ->where('created_at', '>=', now()->subDays(30))
                ->select(
                    DB::raw("to_char(created_at, 'YYYY-MM-DD') as time_group"),
                    DB::raw("to_char(created_at, 'DD/MM') as label"),
                    DB::raw("count(*) as visits"),
                    DB::raw("count(distinct visitor_hash) as uniques")
                )
                ->groupBy('time_group', 'label')
                ->orderBy('time_group', 'asc')
                ->get()
                ->toArray();

            // Pillar 3: Log & Salute
            $appLogs = [];
            $storageLogsDir = $fullPath . '/storage/logs';
            if (is_dir($storageLogsDir)) {
                $logFiles = glob($storageLogsDir . '/*.log');
                if (!empty($logFiles)) {
                    usort($logFiles, fn($a, $b) => filemtime($b) - filemtime($a));
                    $latestLogFile = $logFiles[0];
                    $appLogs = $this->tailFile($latestLogFile, 150);
                }
            }

            $apacheErrors = [];
            $allApacheLines = $this->tailFile('/var/log/apache2/error.log', 500);
            if (!empty($allApacheLines)) {
                $filteredApache = array_filter($allApacheLines, function($line) use ($domain, $folderPath) {
                    return str_contains($line, $domain->slug) || str_contains($line, basename((string)$folderPath));
                });
                $apacheErrors = array_slice(array_values($filteredApache), -150);
            }

            return [
                'pillar1' => [
                    'full_path' => $fullPath,
                    'stack' => $stack,
                    'folders_count' => count($foldersList),
                    'files_count' => $mainFilesCount,
                    'folders_list' => $foldersList,
                    'topology_svg' => $svg,
                    'alias_domains' => $aliasDomains,
                ],
                'pillar2' => [
                    'total_visits' => $humanClicks,
                    'human_clicks' => $humanClicks,
                    'human_visits' => $humanClicks,
                    'human_today_clicks' => $humanTodayClicks,
                    'bot_clicks' => $botClicks,
                    'bot_visits' => $botClicks,
                    'unique_visitors' => $uniqueVisitors,
                    'italy_count' => $italyCount,
                    'foreign_count' => $foreignCount,
                    'it_percentage' => $itPercentage,
                    'italy_percentage' => $itPercentage,
                    'top_os' => $topOs,
                    'top_browser' => $topBrowser,
                    'last_accesses' => $lastAccesses,
                    'daily_chart' => $dailyChart,
                    'weekly_chart' => $weeklyChart,
                    'monthly_chart' => $monthlyChart,
                ],
                'pillar3' => [
                    'app_logs' => $appLogs,
                    'apache_errors' => $apacheErrors,
                ],
            ];
        });

        return view('domains.show', [
            'domain' => $domain,
            'auditData' => $auditData,
        ]);
    }

    private function tailFile(string $filepath, int $lines = 25): array
    {
        if (!is_file($filepath) || !is_readable($filepath)) {
            return [];
        }
        $fp = @fopen($filepath, 'rb');
        if (!$fp) {
            return [];
        }
        $size = filesize($filepath);
        $readBytes = min($size, 65536);
        if ($readBytes > 0) {
            fseek($fp, -$readBytes, SEEK_END);
        }
        $chunk = ($readBytes > 0 ? fread($fp, $readBytes) : "") ?: '';
        fclose($fp);
        $arr = preg_split('/\r\n|\r|\n/', trim($chunk), -1, PREG_SPLIT_NO_EMPTY);
        if ($size > $readBytes && count($arr) > 1) {
            array_shift($arr);
        }
        return array_slice($arr, -$lines);
    }

    public function refreshAudit(Domain $domain): RedirectResponse
    {
        Cache::forget("domain:audit:{$domain->id}");
        return redirect()->route('domains.show', $domain)->with('success', 'Audit del dominio rigenerato con successo.');
    }

    public function siteStatus(string $slug)
    {
        $domain = Domain::where('slug', $slug)->firstOrFail();
        $status = $domain->operational_status ?? 'active';

        if ($status === 'maintenance') {
            if (view()->exists('domains.status_page')) {
                return response()->view('domains.status_page', [
                    'domain' => $domain,
                    'status' => 'maintenance',
                    'message' => 'Sito in manutenzione programmata.'
                ], 503)->header('Retry-After', '3600');
            }
            return response('<h1>503 - Sito in Manutenzione</h1><p>Il dominio ' . htmlspecialchars($domain->name) . ' è temporaneamente in manutenzione.</p>', 503)
                ->header('Retry-After', '3600');
        }

        if ($status === 'offline') {
            if (view()->exists('domains.status_page')) {
                return response()->view('domains.status_page', [
                    'domain' => $domain,
                    'status' => 'offline',
                    'message' => 'Servizio temporaneamente sospeso.'
                ], 503);
            }
            return response('<h1>503 - Servizio Offline</h1><p>Il dominio ' . htmlspecialchars($domain->name) . ' è attualmente offline / sospeso.</p>', 503);
        }

        return redirect()->route('domains.show', $domain->id);
    }

    public function updateStatus(Request $request, Domain $domain): RedirectResponse
    {
        $validated = $request->validate([
            'operational_status' => ['required', 'string', 'in:active,maintenance,offline'],
        ]);

        $newStatus = $validated['operational_status'];

        $folderPath = $domain->folder_path;
        if (!empty($folderPath)) {
            $fullPath = str_starts_with($folderPath, '/') ? $folderPath : '/var/www/' . ltrim($folderPath, '/');
            if (is_dir($fullPath)) {
                $maintFile = $fullPath . '/.gateway_maintenance';
                $offlineFile = $fullPath . '/.gateway_offline';
                @unlink($maintFile);
                @unlink($offlineFile);

                if ($newStatus === 'maintenance') {
                    @file_put_contents($maintFile, 'maintenance mode active');
                } elseif ($newStatus === 'offline') {
                    @file_put_contents($offlineFile, 'offline mode active');
                }
            }
        }

        $domain->update([
            'operational_status' => $newStatus,
        ]);

        Cache::forget('gateway:domains_list');
        Cache::forget('gateway:analytics:global');
        Cache::forget('gateway:topology:global_svg');
        Cache::forget('route:slug:' . $domain->slug);
        Redis::del('route:slug:' . $domain->slug);

        return back()->with('success', "Stato operativo aggiornato a: {$newStatus}");
    }

    public function gatewayRedirect(Request $request, string $slug)
    {
        $domain = Domain::where('slug', $slug)->first();

        if (!$domain || !$domain->is_active) {
            abort(404);
        }

        if ($domain->operational_status === 'maintenance' || $domain->operational_status === 'offline') {
            return redirect()->route('site.status', $domain->slug);
        }

        $cacheKey = "route:slug:{$slug}";
        $destinationUrl = Redis::get($cacheKey);

        if (!$destinationUrl) {
            if (empty($domain->redirect_url)) {
                abort(404);
            }
            $destinationUrl = $domain->redirect_url;
            Redis::setex($cacheKey, 3600, $destinationUrl);
        }

        $payload = [
            'slug' => $slug,
            'ip' => $request->ip(),
            'ua' => $request->userAgent() ?? '',
            'accept_language' => $request->header('accept-language', ''),
            'referer' => $request->header('referer'),
            'destination_url' => $destinationUrl,
        ];

        \App\Domain\Gateway\Jobs\RecordGatewayClick::dispatchSync($payload);

        return redirect()->to($destinationUrl, 302);
    }
}
