<!DOCTYPE html>
<html lang="it" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scheda Observability: {{ $domain->name }} - Gateway</title>
    <script src="/js/tailwindcss.js"></script>
    <style> svg { width: 100% !important; height: auto !important; max-height: 440px; } 
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #111827; }
        ::-webkit-scrollbar-thumb { background: #374151; border-radius: 3px; }
        * { scrollbar-width: thin; scrollbar-color: #374151 #111827; }
    </style>
</head>
<body class="bg-gray-900 text-gray-100 font-sans antialiased">
    <div class="min-h-screen p-6 max-w-full mx-auto">

        <header class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 border-b border-gray-800 pb-4 gap-4">
            <div>
                <div class="flex items-center space-x-3">
                    <h1 class="text-2xl font-bold text-blue-400 tracking-wide">{{ $domain->name }}</h1>
                    <span class="px-2.5 py-0.5 rounded text-xs font-mono bg-indigo-950 text-indigo-300 border border-indigo-800">/t/{{ $domain->slug }}</span>
                    @if($domain->is_active)
                        <span class="px-2 py-0.5 rounded text-xs font-semibold bg-green-900/60 text-green-300 border border-green-700">Attivo</span>
                    @else
                        <span class="px-2 py-0.5 rounded text-xs font-semibold bg-red-900/60 text-red-300 border border-red-700">Disattivo</span>
                    @endif
                </div>
                <p class="text-xs text-gray-400 font-mono mt-1">Path Reale: {{ $auditData['pillar1']['full_path'] ?? '/var/www/' . $domain->folder_path }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if(auth()->user()->isAdmin())
                    <form action="{{ route('domains.refresh', $domain) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-semibold px-3 py-2 rounded-lg transition">
                            ↻ Riesegui Scansione (Redis)
                        </button>
                    </form>
                    <button type="button" onclick="document.getElementById('githubConfigBox').classList.toggle('hidden')" class="bg-gray-800 hover:bg-gray-700 border border-indigo-700 text-indigo-300 text-xs font-semibold px-3 py-2 rounded-lg transition">⚙ Configura GitHub</button>
                    <form action="{{ route('domains.git-push', $domain) }}" method="POST" class="inline">@csrf<button type="submit" class="bg-purple-700 hover:bg-purple-600 text-white text-xs font-semibold px-3 py-2 rounded-lg transition">↑ Git Push</button></form>
                    <a href="{{ route('domains.edit', $domain) }}" class="bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold px-3 py-2 rounded-lg transition">
                        Modifica Configurazione
                    </a>
                @endif
                @if($domain->redirect_url)<a href="{{ $domain->redirect_url }}" target="_blank" rel="noopener noreferrer" class="bg-cyan-700 hover:bg-cyan-600 text-white text-xs font-semibold px-3 py-2 rounded-lg transition flex items-center gap-1.5 shadow"><span>Apri Sito Live ↗</span><span id="liveSiteBadge" class="px-1.5 py-0.5 text-[10px] font-mono bg-gray-900/70 rounded text-cyan-200">Check...</span></a>@endif
                <a href="{{ route('domains.index') }}" class="bg-gray-800 hover:bg-gray-700 text-gray-200 text-xs font-semibold px-3 py-2 rounded-lg border border-gray-700 transition">
                    &larr; Gestione Domini
                </a>
            </div>
        </header>
        @if(auth()->user()->isAdmin())
            <div id="githubConfigBox" class="{{ $domain->git_remote_url ? 'hidden' : '' }} mb-6 bg-gray-800 border border-indigo-700/80 rounded-lg p-4 shadow-lg">
                <div class="flex flex-wrap justify-between items-center mb-3 gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-indigo-400">Configurazione Repository GitHub &amp; Auto-Sync</span>
                    <a href="https://github.com" target="_blank" rel="noopener noreferrer" class="text-xs text-blue-400 hover:underline">Apri GitHub Fabioteck ↗</a>
                </div>
                <form action="{{ route('domains.save-git', $domain) }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="md:col-span-6"><label class="block text-[11px] text-gray-400 uppercase font-semibold mb-1">URL Repository GitHub (origin)</label><input type="text" name="git_remote_url" value="{{ $domain->git_remote_url }}" placeholder="https://github.com{{ $domain->slug }}.git" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-xs font-mono text-gray-100"></div>
                    <div class="md:col-span-2"><label class="block text-[11px] text-gray-400 uppercase font-semibold mb-1">Branch</label><input type="text" name="git_branch" value="{{ $domain->git_branch ?: 'main' }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-xs font-mono text-gray-100"></div>
                    <div class="md:col-span-2 flex items-center h-9"><label class="inline-flex items-center gap-2 text-xs text-gray-300 cursor-pointer"><input type="checkbox" name="auto_git_enabled" value="1" @checked($domain->auto_git_enabled) class="rounded bg-gray-900 border-gray-700 text-indigo-600"><span>Auto-Push 12h</span></label></div>
                    <div class="md:col-span-2"><button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold px-3 py-2 rounded-lg transition">Salva Git</button></div>
                </form>
            </div>
        @endif

        @if(session('success'))
            <div class="mb-6 p-4 rounded-lg bg-green-900/40 border border-green-700 text-green-300 text-sm">
                {{ session('success') }}
            </div>
        @endif

                @if(!empty($auditData['pillar1']['alias_domains']))
            <div class="mb-6 p-4 rounded-lg bg-indigo-950/40 border border-indigo-800/80 flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-indigo-300 uppercase">Domini / Alias che condividono questa cartella:</span>
                @foreach($auditData['pillar1']['alias_domains'] as $alias)
                    <a href="{{ route('domains.show', data_get($alias, 'id', 1)) }}" class="px-2.5 py-1 rounded text-xs font-mono bg-gray-800 hover:bg-gray-700 text-blue-300 border border-gray-700 transition">
                        {{ data_get($alias, 'name', '') }} (/t/{{ data_get($alias, 'slug', '') }})
                    </a>
                @endforeach
            </div>
        @endif

        <section class="mb-8 bg-gray-800 rounded-lg p-6 border border-gray-700 shadow">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-4 gap-2">
                <h2 class="text-lg font-semibold text-indigo-400 uppercase tracking-wider">1. Topologia &amp; Struttura Progetto (Graphviz)</h2>
                <div class="flex items-center gap-3 text-xs">
                    <span class="px-2.5 py-1 rounded bg-gray-900 border border-gray-700 text-blue-300 font-semibold">Stack: {{ $auditData['pillar1']['stack'] ?? 'Sconosciuto' }}</span>
                    <span class="px-2.5 py-1 rounded bg-gray-900 border border-gray-700 text-gray-300">Cartelle: {{ $auditData['pillar1']['folders_count'] ?? 0 }}</span>
                    <span class="px-2.5 py-1 rounded bg-gray-900 border border-gray-700 text-gray-300">File Root: {{ $auditData['pillar1']['files_count'] ?? 0 }}</span>
                </div>
            </div>
            <div class="bg-gray-900 rounded-lg p-4 border border-gray-700 overflow-x-auto">
                {!! $auditData['pillar1']['topology_svg'] ?? '<p class="text-gray-400 text-sm">Grafo non disponibile.</p>' !!}
            </div>
        </section>

        <section class="mb-8 bg-gray-800 rounded-lg p-6 border border-gray-700 shadow">
            <h2 class="text-lg font-semibold text-emerald-400 uppercase tracking-wider mb-4">2. Web Analytics &amp; Statistiche Traffico (/t/{{ $domain->slug }})</h2>
            @php
                $p2 = $auditData['pillar2'] ?? [];
                $tot = $p2['total_visits'] ?? 0;
                $itCount = $p2['italy_count'] ?? 0;
                $extCount = $p2['foreign_count'] ?? 0;
                $itPct = $tot > 0 ? round(($itCount / $tot) * 100, 1) : 0;
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div class="bg-gray-900 rounded-lg p-4 border border-gray-700">
                    <div class="text-xs text-gray-400 uppercase">Visite Totali</div>
                    <div class="text-2xl font-bold text-white mt-1">{{ $tot }}</div>
                </div>
                <div class="bg-gray-900 rounded-lg p-4 border border-gray-700">
                    <div class="text-xs text-gray-400 uppercase">Visitatori Unici (Oggi)</div>
                    <div class="text-2xl font-bold text-indigo-400 mt-1">{{ $p2['unique_visitors'] ?? 0 }}</div>
                </div>
                <div class="bg-gray-900 rounded-lg p-4 border border-gray-700">
                    <div class="text-xs text-gray-400 uppercase">Provenienza Italia vs Estero</div>
                    <div class="text-lg font-bold text-emerald-400 mt-1">
                        {{ $itPct }}% IT <span class="text-xs text-gray-400 font-normal">({{ $itCount }} IT / {{ $extCount }} EXT)</span>
                    </div>
                </div>
                <div class="bg-gray-900 rounded-lg p-4 border border-gray-700">
                    <div class="text-xs text-gray-400 uppercase">Redirect Destinazione</div>
                    <div class="text-xs font-mono text-blue-300 truncate mt-2">{{ $domain->redirect_url ?: 'Nessuno (Diretto)' }}</div>
                </div>
            </div>

            @php
    $geoBreak = $p2['geo_breakdown'] ?? [];
    $geoPalette = ['Italia'=>'#10b981','Europa'=>'#3b82f6','Stati Uniti'=>'#6366f1','Cina'=>'#ef4444','Asia'=>'#f59e0b','Altro'=>'#a855f7'];
    $geoSum = max(1, array_sum($geoBreak));
    $geoHasData = array_sum($geoBreak) > 0;
    $circ = 2 * M_PI * 36;
    $accOff = 0;
@endphp
<div class="grid grid-cols-1 xl:grid-cols-12 gap-4 mb-6">
    <div class="xl:col-span-4 bg-gray-900 rounded-lg p-4 border border-gray-700 flex flex-col justify-between">
        <div class="flex justify-between items-center mb-3">
            <h3 class="text-xs font-semibold text-gray-300 uppercase">Provenienza Geografica (Umani)</h3>
            <a href="{{ route('analytics.geo', ['slug' => $domain->slug]) }}" class="text-[11px] text-blue-400 hover:underline font-semibold">Dettaglio IP &rarr;</a>
        </div>
        @if(!$geoHasData)
            <div class="h-36 flex items-center justify-center text-xs text-gray-500 text-center">Nessun dato GeoIP ancora registrato.</div>
        @else
            <div class="flex items-center gap-4 my-auto">
                <div class="w-28 h-28 flex-shrink-0 relative">
                    <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90">
                        <circle cx="50" cy="50" r="36" fill="transparent" stroke="#1f2937" stroke-width="14" />
                        @foreach($geoPalette as $aName => $hex)
                            @php $val = (int)($geoBreak[$aName] ?? 0); $seg = ($val / $geoSum) * $circ; @endphp
                            @if($val > 0)
                                <circle cx="50" cy="50" r="36" fill="transparent" stroke="{{ $hex }}" stroke-width="14" stroke-dasharray="{{ round($seg, 2) }} {{ round($circ, 2) }}" stroke-dashoffset="{{ round(-$accOff, 2) }}" />
                                @php $accOff += $seg; @endphp
                            @endif
                        @endforeach
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                        <span class="text-sm font-bold text-white">{{ array_sum($geoBreak) }}</span>
                        <span class="text-[9px] text-gray-400 uppercase">GeoIP</span>
                    </div>
                </div>
                <div class="flex-1 space-y-1.5 text-xs">
                    @foreach($geoPalette as $aName => $hex)
                        @php $val = (int)($geoBreak[$aName] ?? 0); $pct = round(($val / $geoSum) * 100, 1); @endphp
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-1.5 text-gray-300"><span class="w-2.5 h-2.5 rounded-full inline-block" style="background-color: {{ $hex }}"></span><span>{{ $aName }}</span></span>
                            <span class="font-mono text-gray-200 font-semibold">{{ $val }} <span class="text-gray-500 text-[10px]">({{ $pct }}%)</span></span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
    <div class="xl:col-span-8 grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach([['title'=>'Oggi (24h)','data'=>$p2['daily_chart']??[]],['title'=>'Settimana (7g)','data'=>$p2['weekly_chart']??[]],['title'=>'Mese (30g)','data'=>$p2['monthly_chart']??[]]] as $chart)
            @php $rows = collect($chart['data']); $maxVal = max(1, (int)$rows->max('visits'), (int)$rows->max('bots')); @endphp
            <div class="bg-gray-900 rounded-lg p-4 border border-gray-700 flex flex-col justify-between">
                <div>
                    <h3 class="text-xs font-semibold text-gray-300 uppercase mb-1">{{ $chart['title'] }}</h3>
                    <div class="flex items-center gap-3 text-[10px] font-mono mb-2">
                        <span class="text-emerald-400">■ Umani: {{ $rows->sum('visits') }}</span>
                        <span class="text-rose-400">■ Bot: {{ $rows->sum('bots') }}</span>
                    </div>
                </div>
                @if($rows->isEmpty())
                    <div class="h-32 flex items-center justify-center text-xs text-gray-500">Nessun dato nel periodo.</div>
                @else
                    <div>
                        <div class="h-32 flex items-end gap-1 pt-4 border-b border-gray-800">
                            @foreach($rows as $pt)
                                @php
                                    $v = (int)data_get($pt, 'visits', 0); $b = (int)data_get($pt, 'bots', 0); $u = (int)data_get($pt, 'uniques', 0);
                                    $hH = $v > 0 ? max(5, (int)round(($v / $maxVal) * 100)) : 2;
                                    $hB = $b > 0 ? max(5, (int)round(($b / $maxVal) * 100)) : 2;
                                @endphp
                                <div class="flex-1 flex items-end gap-[1px] group relative h-full justify-center" title="{{ data_get($pt, 'label') }} — Umani: {{ $v }} ({{ $u }} unici) | Bot: {{ $b }}">
                                    <div class="w-1/2 rounded-t bg-emerald-400 opacity-90 group-hover:opacity-100" style="height: {{ $hH }}%;"></div>
                                    <div class="w-1/2 rounded-t bg-rose-500 opacity-85 group-hover:opacity-100" style="height: {{ $hB }}%;"></div>
                                </div>
                            @endforeach
                        </div>
                        <div class="flex justify-between text-[10px] font-mono text-gray-500 mt-1.5">
                            <span>{{ data_get($rows->first(), 'label') }}</span>
                            <span>Picco: {{ $maxVal }}</span>
                            <span>{{ data_get($rows->last(), 'label') }}</span>
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-gray-900 rounded-lg p-4 border border-gray-700">
                    <h3 class="text-xs font-semibold text-gray-400 uppercase mb-3">Sistemi Operativi</h3>
                    <div class="space-y-2">
                        @forelse(($p2['top_os'] ?? []) as $osItem)
                            <div class="flex justify-between text-xs border-b border-gray-800 pb-1">
                                <span class="text-gray-200">{{ data_get($osItem, 'os', 'Altro') }}</span>
                                <span class="font-mono text-blue-400 font-bold">{{ data_get($osItem, 'total', 0) }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-gray-500">Nessun dato OS registrato.</p>
                        @endforelse
                    </div>
                </div>
                <div class="bg-gray-900 rounded-lg p-4 border border-gray-700">
                    <h3 class="text-xs font-semibold text-gray-400 uppercase mb-3">Browser Utilizzati</h3>
                    <div class="space-y-2">
                        @forelse(($p2['top_browser'] ?? []) as $brItem)
                            <div class="flex justify-between text-xs border-b border-gray-800 pb-1">
                                <span class="text-gray-200">{{ data_get($brItem, 'browser', 'Altro') }}</span>
                                <span class="font-mono text-purple-400 font-bold">{{ data_get($brItem, 'total', 0) }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-gray-500">Nessun dato Browser registrato.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        <section class="bg-gray-800 rounded-lg border border-gray-700 shadow mb-12 overflow-hidden">
            <button type="button" onclick="togglePillar3()" class="w-full p-5 flex flex-wrap justify-between items-center gap-3 text-left hover:bg-gray-700/40 transition">
                <div class="flex items-center gap-3">
                    <span id="pillar3Arrow" class="text-amber-400 font-mono text-sm">▶</span>
                    <h2 class="text-base font-bold text-amber-400 uppercase tracking-wider">3. Log &amp; Salute del Progetto (Semaforo &amp; AI Inspector)</h2>
                </div>
                <div class="flex items-center gap-2 text-xs">
                    <span class="px-2.5 py-1 rounded bg-indigo-950 text-indigo-300 border border-indigo-800 font-mono">App Log: {{ count($auditData['pillar3']['app_logs'] ?? []) }}</span>
                    <span class="px-2.5 py-1 rounded bg-gray-900 text-gray-300 border border-gray-700 font-mono">Apache Error: {{ count($auditData['pillar3']['apache_errors'] ?? []) }}</span>
                </div>
            </button>
            <div id="pillar3Body" class="hidden p-6 pt-3 border-t border-gray-700/70">
            <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
                <span class="text-xs text-gray-400">Clicca su una qualsiasi riga di log per farla analizzare da Qwen (MacBook M1)</span>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <button type="button" onclick="setLogSrc('app')" id="src-app" class="px-3 py-1.5 rounded bg-indigo-600 text-white font-semibold">App Log ({{ count($auditData['pillar3']['app_logs'] ?? []) }})</button>
                    <button type="button" onclick="setLogSrc('apache')" id="src-apache" class="px-3 py-1.5 rounded bg-gray-900 border border-gray-700 text-gray-300">Apache Error ({{ count($auditData['pillar3']['apache_errors'] ?? []) }})</button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 mb-4 text-xs">
                <button type="button" onclick="setLogSev('all')" id="sev-all" class="px-2.5 py-1 rounded bg-gray-700 text-white font-semibold">Tutti</button>
                <button type="button" onclick="setLogSev('red')" id="sev-red" class="px-2.5 py-1 rounded bg-gray-900 border border-red-800 text-red-400">● Rosso (Critical/500)</button>
                <button type="button" onclick="setLogSev('yellow')" id="sev-yellow" class="px-2.5 py-1 rounded bg-gray-900 border border-amber-700 text-amber-400">● Giallo (Warning)</button>
                <button type="button" onclick="setLogSev('green')" id="sev-green" class="px-2.5 py-1 rounded bg-gray-900 border border-emerald-800 text-emerald-400">● Verde (Info)</button>
                <input type="text" id="logSearch" oninput="logPage=1;renderLogs()" placeholder="Filtra testo (es. SQLSTATE, 500, Fatal)..." class="ml-auto bg-gray-900 border border-gray-700 rounded px-3 py-1.5 text-gray-200 w-full sm:w-64 focus:outline-none focus:border-indigo-500">
            </div>

            <div id="logRows" class="bg-gray-950 rounded-lg border border-gray-800 divide-y divide-gray-900 font-mono text-[11px]"></div>

            <div class="flex justify-between items-center mt-3 text-xs text-gray-400">
                <span id="logCounter">0 righe</span>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="changeLogPage(-1)" class="px-2.5 py-1 rounded bg-gray-900 border border-gray-700 hover:bg-gray-700">&larr; Prec</button>
                    <span id="logPageLabel" class="font-mono">1 / 1</span>
                    <button type="button" onclick="changeLogPage(1)" class="px-2.5 py-1 rounded bg-gray-900 border border-gray-700 hover:bg-gray-700">Succ &rarr;</button>
                </div>
            </div>
            </div>
            </div>
        </section>

        <section class="mb-12 bg-gray-800 rounded-lg p-6 border border-gray-700 shadow">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-4 gap-2">
                <h2 class="text-lg font-semibold text-purple-400 uppercase tracking-wider">4. Documentazione Tecnica &amp; PDF Showcase (IT / EN / ES)</h2>
                @if(auth()->user()->isAdmin())
                    <form action="{{ route('domains.generate-docs', $domain) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="bg-purple-700 hover:bg-purple-600 text-white text-xs font-semibold px-3 py-2 rounded-lg transition shadow">
                            ⚡ Genera Docs (IT/EN/ES), PDF &amp; AI Context
                        </button>
                    </form>
                @endif
            </div>

            @php
                $rawFolder = trim((string) $domain->folder_path);
                $resolvedMissionDir = is_dir($rawFolder) ? $rawFolder : (is_dir('/var/www/' . ltrim($rawFolder, '/')) ? '/var/www/' . ltrim($rawFolder, '/') : (is_dir('/var/www/html/' . ltrim($rawFolder, '/')) ? '/var/www/html/' . ltrim($rawFolder, '/') : null));
                $missionFileContent = ($resolvedMissionDir && file_exists($resolvedMissionDir . '/MISSION.md'))
                    ? file_get_contents($resolvedMissionDir . '/MISSION.md')
                    : "# Missione & Identità: {$domain->name}\n\n- **Cos'è il progetto:** \n- **A chi si rivolge (Target / Community):** \n- **Funzionalità principali per gli utenti:** \n- **Obiettivi & Valore aggiunto:** ";
            @endphp

            @if(auth()->user()?->isAdmin())
                @php
                    $projRoot = \App\Domain\Gateway\Services\ProjectDocAuditor::resolveProjectPath($domain);
                    $progettoFile = $projRoot . "/PROGETTO.md";
                    $hasProgettoMd = is_file($progettoFile);
                    $progettoContent = $hasProgettoMd ? (string)file_get_contents($progettoFile) : "";
                    $techPdfRel = "storage/showcase-docs/" . $domain->slug . "/" . $domain->slug . "_technical.pdf";
                    $hasTechPdf = is_file(public_path($techPdfRel));
                @endphp
                <div class="mb-5 bg-gray-900 border border-indigo-700/80 rounded-lg p-4">
                    <div class="flex flex-wrap justify-between items-center gap-2 mb-3 pb-2 border-b border-gray-800">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-indigo-400">📄 PROGETTO.md (Audit Root *.md + .env + DB)</span>
                            @if($hasProgettoMd)
                                <span class="px-2 py-0.5 text-[10px] font-mono bg-emerald-950 border border-emerald-700 text-emerald-300 rounded">PRESENTE</span>
                            @else
                                <span class="px-2 py-0.5 text-[10px] font-mono bg-amber-950 border border-amber-700 text-amber-300 rounded">NON ANCORA CREATO</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <form action="{{ route('domains.progetto-md', $domain) }}" method="POST" class="inline">
                                @csrf
                                <input type="hidden" name="action" value="{{ $hasProgettoMd ? 'regenerate' : 'audit' }}">
                                <button type="submit" class="bg-purple-700 hover:bg-purple-600 text-white text-xs font-bold px-3 py-1.5 rounded transition">
                                    {{ $hasProgettoMd ? '↻ Rigenera PROGETTO.md (Audit + AI)' : '✨ Crea PROGETTO.md (Audit + AI)' }}
                                </button>
                            </form>
                            <form action="{{ route('domains.technical-manual', $domain) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="bg-blue-700 hover:bg-blue-600 text-white text-xs font-bold px-3 py-1.5 rounded transition">
                                    📘 Genera Manuale Tecnico (PDF + MD)
                                </button>
                            </form>
                            @if($hasTechPdf || session('tech_pdf_url'))
                                <a href="{{ session('tech_pdf_url') ?: asset($techPdfRel) }}" target="_blank" class="bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold px-3 py-1.5 rounded transition">
                                    ⬇ Scarica Manuale Tecnico PDF
                                </a>
                            @endif
                        </div>
                    </div>
                    @if($hasProgettoMd)
                        <form action="{{ route('domains.progetto-md', $domain) }}" method="POST">
                            @csrf
                            <input type="hidden" name="action" value="save">
                            <textarea name="progetto_content" rows="7" class="w-full bg-gray-950 border border-gray-800 rounded-lg p-3 text-xs font-mono text-gray-200 focus:outline-none focus:border-indigo-500 mb-2">{{ $progettoContent }}</textarea>
                            <div class="flex justify-end">
                                <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold px-3 py-1.5 rounded transition">💾 Salva Modifiche PROGETTO.md</button>
                            </div>
                        </form>
                    @else
                        <p class="text-xs text-gray-400">Clicca su <strong>"✨ Crea PROGETTO.md (Audit + AI)"</strong> per scansionare automaticamente tutti i file <code>*.md</code> nella root, le variabili <code>.env</code>, le migrazioni DB e generare la scheda tecnica + commerciale del progetto.</p>
                    @endif
                </div>
                <form action="{{ route('domains.save-mission', $domain) }}" method="POST" class="mb-6 bg-gray-900/90 border border-emerald-800/60 rounded-lg p-4">
                    @csrf
                    <div class="flex flex-wrap justify-between items-center gap-2 mb-2">
                        <label class="text-xs font-bold uppercase tracking-wider text-emerald-400">
                            📝 MISSION.md (Contesto Umano, Community &amp; Funzionalità — Letto dall'AI per generare i PDF)
                        </label>
                        <button type="submit" class="bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-bold px-3 py-1.5 rounded transition">
                            💾 Salva MISSION.md
                        </button>
                    </div>
                    <textarea name="mission_content" rows="4" class="w-full bg-gray-950 border border-gray-800 rounded-lg p-3 text-xs font-mono text-gray-200 focus:outline-none focus:border-emerald-500">{{ $missionFileContent }}</textarea>
                </form>
            @endif

            @php
                $languages = ['it' => 'Italiano', 'en' => 'Inglese', 'es' => 'Spagnolo'];
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($languages as $lang => $langName)
                    @php
                        $doc = $domain->documents->firstWhere('language', $lang);
                        $langCode = strtoupper($lang);
                    @endphp
                    <div class="bg-gray-900 rounded-lg p-4 border border-gray-700 flex flex-col justify-between min-w-0 overflow-hidden break-words">
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="px-2 py-0.5 rounded text-xs font-mono bg-purple-950 text-purple-300 border border-purple-800 font-bold">{{ $langCode }} - {{ $langName }}</span>
                                @if($doc)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-green-900/60 text-green-300 border border-green-700">Disponibile</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-gray-800 text-gray-400 border border-gray-700">Non Generato</span>
                                @endif
                            </div>

                            @if($doc)
                                <div class="text-xs text-gray-300 font-semibold mb-1 break-words">{{ $doc->title }}</div>
                                <p class="text-xs text-gray-400 mb-3 line-clamp-3 italic">"{{ $doc->summary_pitch }}"</p>
                                <div class="text-[11px] text-gray-400 font-mono space-y-0.5 mb-4 border-t border-gray-800 pt-2">
                                    <div>Data: {{ $doc->generated_at?->format('d/m/Y H:i') ?? $doc->updated_at?->format('d/m/Y H:i') ?? '-' }}</div>
                                    <div>Dimensione: {{ $doc->file_size ? round($doc->file_size / 1024, 1) . ' KB' : 'N/D' }}</div>
                                </div>
                            @else
                                <p class="text-xs text-gray-500 italic mb-4">Nessun documento disponibile per questa lingua.@if(auth()->user()->isAdmin()) Clicca su "Genera Docs" per crearlo.@endif</p>
                            @endif
                        </div>

                        @if($doc)
                            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-gray-800">
                                <a href="{{ asset($doc->pdf_path) }}" target="_blank" class="bg-emerald-700 hover:bg-emerald-600 text-white text-[11px] font-semibold px-2.5 py-1.5 rounded transition">
                                    Scarica PDF
                                </a>
                                <button type="button" onclick="navigator.clipboard.writeText(`{{ addslashes($doc->summary_pitch) }}`); alert('Pitch copiato negli appunti!');" class="bg-gray-800 hover:bg-gray-700 text-gray-200 text-[11px] font-semibold px-2.5 py-1.5 rounded border border-gray-700 transition">
                                    Copia Pitch
                                </button>
                                @if(auth()->user()->isAdmin())
                                    <button type="button" onclick="openEmailModal('{{ $lang }}', '{{ addslashes($doc->title) }}', `{{ addslashes($doc->summary_pitch) }}`)" class="bg-blue-700 hover:bg-blue-600 text-white text-[11px] font-semibold px-2.5 py-1.5 rounded transition ml-auto">
                                        Invia via Email
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Email Modal -->
        @if(auth()->user()->isAdmin())
            <div id="emailModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm hidden">
                <div class="bg-gray-900 border border-gray-700 rounded-xl p-6 w-full max-w-lg shadow-2xl text-gray-100">
                    <div class="flex justify-between items-center mb-4 border-b border-gray-800 pb-3">
                        <h3 class="text-base font-bold text-blue-400">Invia Dossier Tecnico via Email</h3>
                        <button type="button" onclick="closeEmailModal()" class="text-gray-400 hover:text-white text-lg font-bold">&times;</button>
                    </div>
                    <form action="{{ route('domains.send-dossier', $domain) }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="language" id="modalLang">
                        <div>
                            <label class="block text-xs font-semibold text-gray-300 uppercase mb-1">Destinatario (Email)</label>
                            <input type="email" name="recipient_email" required placeholder="client@example.com" class="w-full bg-gray-950 border border-gray-700 rounded px-3 py-2 text-xs text-gray-100 focus:outline-none focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-300 uppercase mb-1">Oggetto</label>
                            <input type="text" name="subject" id="modalSubject" required class="w-full bg-gray-950 border border-gray-700 rounded px-3 py-2 text-xs text-gray-100 focus:outline-none focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-300 uppercase mb-1">Messaggio / Pitch</label>
                            <textarea name="body" id="modalBody" rows="5" required class="w-full bg-gray-950 border border-gray-700 rounded px-3 py-2 text-xs text-gray-100 focus:outline-none focus:border-blue-500 font-mono"></textarea>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="checkbox" name="include_viewer_access" id="modalViewerAccess" value="1" class="rounded bg-gray-950 border-gray-700 text-indigo-600 focus:ring-indigo-500">
                            <label for="modalViewerAccess" class="text-xs text-gray-300 select-none">Includi accesso ospite Read-Only 7gg</label>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-800">
                            <button type="button" onclick="closeEmailModal()" class="bg-gray-800 hover:bg-gray-700 text-gray-300 text-xs font-semibold px-4 py-2 rounded transition">Annulla</button>
                            <button type="submit" class="bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold px-4 py-2 rounded transition">Invia Email</button>
                        </div>
                    </form>
                </div>
            </div>

            <script>
                function openEmailModal(lang, title, pitch) {
                    document.getElementById('modalLang').value = lang;
                    document.getElementById('modalSubject').value = `Dossier Tecnico (${lang.toUpperCase()}): {{ $domain->name }}`;
                    document.getElementById('modalBody').value = `${pitch}\n\n---\nGenerato da Observability Gateway per {{ $domain->name }}.`;
                    document.getElementById('emailModal').classList.remove('hidden');
                }
                function closeEmailModal() {
                    document.getElementById('emailModal').classList.add('hidden');
                }
            </script>
        @endif

    </div>
    <script>
        const rawLogs = {
            app: @json(array_reverse($auditData['pillar3']['app_logs'] ?? [])),
            apache: @json(array_reverse($auditData['pillar3']['apache_errors'] ?? []))
        };
        let logSrc = 'app', logSev = 'all', logPage = 1, expandedIdx = null;
        const perPage = 15;

        function classifyLine(line) {
            const l = String(line).toLowerCase();
            if (l.includes('critical') || l.includes('fatal') || l.includes('error') || l.includes('exception') || l.includes(' 500 ')) return 'red';
            if (l.includes('warn') || l.includes('alert') || l.includes('deprecated')) return 'yellow';
            return 'green';
        }

        function setLogSrc(s) {
            logSrc = s; logPage = 1; expandedIdx = null;
            document.getElementById('src-app').className = s === 'app' ? 'px-3 py-1.5 rounded bg-indigo-600 text-white font-semibold' : 'px-3 py-1.5 rounded bg-gray-900 border border-gray-700 text-gray-300';
            document.getElementById('src-apache').className = s === 'apache' ? 'px-3 py-1.5 rounded bg-indigo-600 text-white font-semibold' : 'px-3 py-1.5 rounded bg-gray-900 border border-gray-700 text-gray-300';
            renderLogs();
        }

        function setLogSev(sev) {
            logSev = sev; logPage = 1; expandedIdx = null;
            ['all','red','yellow','green'].forEach(k => {
                const el = document.getElementById('sev-' + k);
                if (el) el.style.outline = (k === sev) ? '2px solid #818cf8' : 'none';
            });
            renderLogs();
        }

        function changeLogPage(delta) {
            logPage = Math.max(1, logPage + delta);
            expandedIdx = null;
            renderLogs();
        }

        let currentSlice = [];
        let currentSlice = [];
        function renderLogs() {
            const q = (document.getElementById('logSearch').value || '').toLowerCase();
            const items = (rawLogs[logSrc] || []).map(txt => ({ txt: String(txt), sev: classifyLine(txt) }))
                .filter(it => (logSev === 'all' || it.sev === logSev) && (!q || it.txt.toLowerCase().includes(q)));

            const totalPages = Math.max(1, Math.ceil(items.length / perPage));
            if (logPage > totalPages) logPage = totalPages;
            currentSlice = items.slice((logPage - 1) * perPage, logPage * perPage);

            document.getElementById('logCounter').textContent = `${items.length} eventi trovati`;
            document.getElementById('logPageLabel').textContent = `${logPage} / ${totalPages}`;

            const box = document.getElementById('logRows');
            if (!currentSlice.length) {
                box.innerHTML = '<div class="p-4 text-gray-500">Nessun log corrispondente ai filtri selezionati.</div>';
                return;
            }

            box.innerHTML = currentSlice.map((it, idx) => {
                const dot = it.sev === 'red' ? '<span class="text-red-400">●</span>' : (it.sev === 'yellow' ? '<span class="text-amber-400">●</span>' : '<span class="text-emerald-400">●</span>');
                const esc = it.txt.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
                return `<div onclick="inspectLogLine(${idx})" class="group p-2.5 cursor-pointer hover:bg-indigo-950/50 transition flex items-center justify-between gap-3">
                    <div class="flex items-start gap-2 overflow-hidden">${dot}<span class="truncate text-gray-300 group-hover:text-white">${esc}</span></div>
                    <span class="shrink-0 text-[10px] px-2 py-0.5 rounded bg-gray-900 group-hover:bg-indigo-600 text-gray-400 group-hover:text-white border border-gray-700 transition">🔍 Analizza AI</span>
                </div>`;
            }).join('');
        }

        setLogSev('all');
    </script>
        <div id="logInspectModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-gray-900 border border-gray-700 rounded-xl max-w-2xl w-full p-6 shadow-2xl text-gray-100">
            <div class="flex justify-between items-center border-b border-gray-800 pb-3 mb-4">
                <h3 class="text-base font-bold text-amber-400">🔍 Diagnosi Log AI (Qwen M1)</h3>
                <button type="button" onclick="document.getElementById('logInspectModal').classList.add('hidden')" class="text-gray-400 hover:text-white text-xl font-bold">&times;</button>
            </div>
            <pre id="inspectRawLine" class="bg-gray-950 border border-gray-800 rounded-lg p-3 text-xs font-mono text-gray-300 whitespace-pre-wrap break-all max-h-36 overflow-y-auto mb-4"></pre>
            <div id="inspectLoading" class="py-6 text-center text-sm text-indigo-400 font-semibold">⏳ Interrogazione Qwen su MacBook M1...</div>
            <div id="inspectResult" class="hidden space-y-3 text-xs">
                <div class="bg-gray-800/80 border border-gray-700 rounded-lg p-3"><div class="font-bold text-blue-400 uppercase mb-1">Causa</div><p id="inspectCausa" class="text-gray-200"></p></div>
                <div class="bg-gray-800/80 border border-gray-700 rounded-lg p-3"><div class="font-bold text-amber-400 uppercase mb-1">Origine (Chi / Cosa)</div><p id="inspectOrigine" class="text-gray-200"></p></div>
                <div class="bg-emerald-950/30 border border-emerald-800/70 rounded-lg p-3"><div class="font-bold text-emerald-400 uppercase mb-1">Soluzione Consigliata</div><p id="inspectSoluzione" class="text-gray-200"></p></div>
            </div>
                        <div class="flex justify-between items-center mt-4 pt-3 border-t border-gray-800 gap-2">
                <div id="banIpBox" class="hidden flex items-center gap-2">
                    <span class="text-xs font-mono text-red-400">IP: <strong id="detectedIpLabel"></strong></span>
                    <button type="button" id="banIpBtn" onclick="banDetectedIp()" class="bg-red-600 hover:bg-red-500 text-white text-xs font-bold px-3 py-1.5 rounded-lg transition">🛡️ Blocca IP su Fail2Ban</button>
                </div>
                <button type="button" onclick="document.getElementById('logInspectModal').classList.add('hidden')" class="bg-gray-800 hover:bg-gray-700 text-gray-200 text-xs font-semibold px-4 py-2 rounded-lg ml-auto">Chiudi</button>
            </div>
        </div>
    </div>
    <script>
        let currentSlice = [];
        const origRenderLogs = renderLogs;
        renderLogs = function() {
            const q = (document.getElementById('logSearch').value || '').toLowerCase();
            const items = (rawLogs[logSrc] || []).map(txt => ({ txt: String(txt), sev: classifyLine(txt) }))
                .filter(it => (logSev === 'all' || it.sev === logSev) && (!q || it.txt.toLowerCase().includes(q)));
            currentSlice = items.slice((logPage - 1) * perPage, logPage * perPage);
            origRenderLogs();
        };
        function togglePillar3() {
            const body = document.getElementById('pillar3Body');
            const arrow = document.getElementById('pillar3Arrow');
            const isHidden = body.classList.contains('hidden');
            body.classList.toggle('hidden');
            arrow.textContent = isHidden ? '▼' : '▶';
        }
                async function banDetectedIp() {
            if (!window.currentDetectedIp) return;
            const btn = document.getElementById('banIpBtn');
            btn.disabled = true;
            btn.textContent = '⏳ Ban in corso...';
            try {
                const res = await fetch('{{ route("security.ban-ip") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ ip: window.currentDetectedIp })
                });
                const d = await res.json();
                btn.textContent = res.ok ? '✅ IP Bannato!' : ('⚠️ ' + (d.error || 'Errore'));
            } catch (e) {
                btn.textContent = '⚠️ Errore rete';
            }
        }
        async function inspectLogLine(idx) {
            const item = currentSlice[idx];
            if (!item) return;
            document.getElementById('inspectRawLine').textContent = item.txt;
            document.getElementById('inspectLoading').classList.remove('hidden');
            document.getElementById('inspectResult').classList.add('hidden');
            document.getElementById('logInspectModal').classList.remove('hidden');
            try {
                const res = await fetch('{{ route("domains.inspect-log", $domain) }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ line: item.txt, source: logSrc })
                });
                const data = await res.json();
                document.getElementById('inspectCausa').textContent = data.causa || 'N/D';
                document.getElementById('inspectOrigine').textContent = data.origine || 'N/D';
                                document.getElementById('inspectSoluzione').textContent = data.soluzione || 'N/D';
                window.currentDetectedIp = data.detected_ip || null;
                const banBox = document.getElementById('banIpBox');
                if (window.currentDetectedIp && banBox) {
                    document.getElementById('detectedIpLabel').textContent = window.currentDetectedIp;
                    document.getElementById('banIpBtn').textContent = '🛡️ Blocca IP su Fail2Ban';
                    document.getElementById('banIpBtn').disabled = false;
                    banBox.classList.remove('hidden');
                } else if (banBox) {
                    banBox.classList.add('hidden');
                }
            } catch (e) {
                document.getElementById('inspectCausa').textContent = 'Errore di rete o timeout.';
            } finally {
                document.getElementById('inspectLoading').classList.add('hidden');
                document.getElementById('inspectResult').classList.remove('hidden');
            }
        }
    </script>
    <div id="logInspectModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-gray-900 border border-gray-700 rounded-xl max-w-2xl w-full p-6 shadow-2xl text-gray-100">
            <div class="flex justify-between items-center border-b border-gray-800 pb-3 mb-4">
                <h3 class="text-base font-bold text-amber-400">🔍 Diagnosi Log AI (Qwen M1)</h3>
                <button type="button" onclick="document.getElementById('logInspectModal').classList.add('hidden')" class="text-gray-400 hover:text-white text-xl font-bold">&times;</button>
            </div>
            <pre id="inspectRawLine" class="bg-gray-950 border border-gray-800 rounded-lg p-3 text-xs font-mono text-gray-300 whitespace-pre-wrap break-all max-h-36 overflow-y-auto mb-4"></pre>
            <div id="inspectLoading" class="py-6 text-center text-sm text-indigo-400 font-semibold">⏳ Interrogazione Qwen su MacBook M1...</div>
            <div id="inspectResult" class="hidden space-y-3 text-xs">
                <div class="bg-gray-800/80 border border-gray-700 rounded-lg p-3"><div class="font-bold text-blue-400 uppercase mb-1">Causa</div><p id="inspectCausa" class="text-gray-200"></p></div>
                <div class="bg-gray-800/80 border border-gray-700 rounded-lg p-3"><div class="font-bold text-amber-400 uppercase mb-1">Origine (Chi / Cosa)</div><p id="inspectOrigine" class="text-gray-200"></p></div>
                <div class="bg-emerald-950/30 border border-emerald-800/70 rounded-lg p-3"><div class="font-bold text-emerald-400 uppercase mb-1">Soluzione Consigliata</div><p id="inspectSoluzione" class="text-gray-200"></p></div>
            </div>
                        <div class="flex justify-between items-center mt-4 pt-3 border-t border-gray-800 gap-2">
                <div id="banIpBox" class="hidden flex items-center gap-2">
                    <span class="text-xs font-mono text-red-400">IP: <strong id="detectedIpLabel"></strong></span>
                    <button type="button" id="banIpBtn" onclick="banDetectedIp()" class="bg-red-600 hover:bg-red-500 text-white text-xs font-bold px-3 py-1.5 rounded-lg transition">🛡️ Blocca IP su Fail2Ban</button>
                </div>
                <button type="button" onclick="document.getElementById('logInspectModal').classList.add('hidden')" class="bg-gray-800 hover:bg-gray-700 text-gray-200 text-xs font-semibold px-4 py-2 rounded-lg ml-auto">Chiudi</button>
            </div>
        </div>
    </div>
    <script>
        let currentSlice = [];
        const origRenderLogs = renderLogs;
        renderLogs = function() {
            const q = (document.getElementById('logSearch').value || '').toLowerCase();
            const items = (rawLogs[logSrc] || []).map(txt => ({ txt: String(txt), sev: classifyLine(txt) }))
                .filter(it => (logSev === 'all' || it.sev === logSev) && (!q || it.txt.toLowerCase().includes(q)));
            currentSlice = items.slice((logPage - 1) * perPage, logPage * perPage);
            origRenderLogs();
        };
        function togglePillar3() {
            const body = document.getElementById('pillar3Body');
            const arrow = document.getElementById('pillar3Arrow');
            const isHidden = body.classList.contains('hidden');
            body.classList.toggle('hidden');
            arrow.textContent = isHidden ? '▼' : '▶';
        }
                async function banDetectedIp() {
            if (!window.currentDetectedIp) return;
            const btn = document.getElementById('banIpBtn');
            btn.disabled = true;
            btn.textContent = '⏳ Ban in corso...';
            try {
                const res = await fetch('{{ route("security.ban-ip") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ ip: window.currentDetectedIp })
                });
                const d = await res.json();
                btn.textContent = res.ok ? '✅ IP Bannato!' : ('⚠️ ' + (d.error || 'Errore'));
            } catch (e) {
                btn.textContent = '⚠️ Errore rete';
            }
        }
        async function inspectLogLine(idx) {
            const item = currentSlice[idx];
            if (!item) return;
            document.getElementById('inspectRawLine').textContent = item.txt;
            document.getElementById('inspectLoading').classList.remove('hidden');
            document.getElementById('inspectResult').classList.add('hidden');
            document.getElementById('logInspectModal').classList.remove('hidden');
            try {
                const res = await fetch('{{ route("domains.inspect-log", $domain) }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ line: item.txt, source: logSrc })
                });
                const data = await res.json();
                document.getElementById('inspectCausa').textContent = data.causa || 'N/D';
                document.getElementById('inspectOrigine').textContent = data.origine || 'N/D';
                                document.getElementById('inspectSoluzione').textContent = data.soluzione || 'N/D';
                window.currentDetectedIp = data.detected_ip || null;
                const banBox = document.getElementById('banIpBox');
                if (window.currentDetectedIp && banBox) {
                    document.getElementById('detectedIpLabel').textContent = window.currentDetectedIp;
                    document.getElementById('banIpBtn').textContent = '🛡️ Blocca IP su Fail2Ban';
                    document.getElementById('banIpBtn').disabled = false;
                    banBox.classList.remove('hidden');
                } else if (banBox) {
                    banBox.classList.add('hidden');
                }
            } catch (e) {
                document.getElementById('inspectCausa').textContent = 'Errore di rete o timeout.';
            } finally {
                document.getElementById('inspectLoading').classList.add('hidden');
                document.getElementById('inspectResult').classList.remove('hidden');
            }
        }
    </script>
@if($domain->redirect_url)<script>(function(){const b=document.getElementById("liveSiteBadge");if(!b)return;const c=new AbortController();setTimeout(()=>c.abort(),5000);fetch(@json($domain->redirect_url),{mode:"no-cors",signal:c.signal}).then(()=>{b.textContent="LIVE ✓";b.className="px-1.5 py-0.5 text-[10px] font-mono bg-emerald-950 border border-emerald-600 rounded text-emerald-300 font-bold";}).catch(()=>{b.textContent="CHECK ↗";b.className="px-1.5 py-0.5 text-[10px] font-mono bg-amber-950 border border-amber-600 rounded text-amber-300";});})();</script>@endif</body>
</html>
