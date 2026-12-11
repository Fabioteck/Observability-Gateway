<!DOCTYPE html>
<html lang="it" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scheda Observability: {{ $domain->name }} - Gateway</title>
    <script src="/js/tailwindcss.js"></script>
    <style>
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
                    <a href="{{ route('domains.edit', $domain) }}" class="bg-blue-700 hover:bg-blue-600 text-white text-xs font-semibold px-3 py-2 rounded-lg transition">
                        Modifica Configurazione
                    </a>
                @endif
                <a href="{{ route('domains.index') }}" class="bg-gray-800 hover:bg-gray-700 text-gray-200 text-xs font-semibold px-3 py-2 rounded-lg border border-gray-700 transition">
                    &larr; Gestione Domini
                </a>
            </div>
        </header>

        @if(session('success'))
            <div class="mb-6 p-4 rounded-lg bg-green-900/40 border border-green-700 text-green-300 text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if(!empty($auditData['pillar1']['alias_domains']))
            <div class="mb-6 p-4 rounded-lg bg-indigo-950/40 border border-indigo-800/80 flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-indigo-300 uppercase">Domini / Alias che condividono questa cartella:</span>
                @foreach($auditData['pillar1']['alias_domains'] as $alias)
                    <a href="{{ route('domains.show', $alias->id) }}" class="px-2.5 py-1 rounded text-xs font-mono bg-gray-800 hover:bg-gray-700 text-blue-300 border border-gray-700 transition">
                        {{ $alias->name }} (/t/{{ $alias->slug }})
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

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
                @foreach([
                    ['title' => 'Giornaliero (Ultime 24h)', 'data' => $p2['daily_chart'] ?? [], 'color' => '#34d399'],
                    ['title' => 'Settimanale (Ultimi 7g)', 'data' => $p2['weekly_chart'] ?? [], 'color' => '#60a5fa'],
                    ['title' => 'Mensile (Ultimi 30g)', 'data' => $p2['monthly_chart'] ?? [], 'color' => '#a78bfa'],
                ] as $chart)
                    @php
                        $rows = collect($chart['data']);
                        $maxVal = max(1, (int)$rows->max('visits'));
                    @endphp
                    <div class="bg-gray-900 rounded-lg p-4 border border-gray-700">
                        <div class="flex justify-between items-center mb-3">
                            <h3 class="text-xs font-semibold text-gray-300 uppercase">{{ $chart['title'] }}</h3>
                            <span class="text-[11px] font-mono text-gray-400">Tot: {{ $rows->sum('visits') }}</span>
                        </div>
                        @if($rows->isEmpty())
                            <div class="h-32 flex items-center justify-center text-xs text-gray-500">Nessun dato nel periodo.</div>
                        @else
                            <div class="h-32 flex items-end gap-1 pt-4 border-b border-gray-800">
                                @foreach($rows as $pt)
                                    @php
                                        $v = (int)data_get($pt, 'visits', 0);
                                        $u = (int)data_get($pt, 'uniques', 0);
                                        $hPct = max(6, (int)round(($v / $maxVal) * 100));
                                    @endphp
                                    <div class="flex-1 flex flex-col items-center group relative h-full justify-end">
                                        <div class="w-full rounded-t transition-all opacity-85 group-hover:opacity-100"
                                             style="height: {{ $hPct }}%; background-color: {{ $chart['color'] }};"
                                             title="{{ data_get($pt, 'label') }}: {{ $v }} visite ({{ $u }} unici)"></div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="flex justify-between text-[10px] font-mono text-gray-500 mt-1.5">
                                <span>{{ data_get($rows->first(), 'label') }}</span>
                                <span>Picco: {{ $maxVal }}</span>
                                <span>{{ data_get($rows->last(), 'label') }}</span>
                            </div>
                        @endif
                    </div>
                @endforeach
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

        <section class="bg-gray-800 rounded-lg p-6 border border-gray-700 shadow mb-12">
            <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
                <h2 class="text-lg font-semibold text-amber-400 uppercase tracking-wider">3. Log &amp; Salute del Progetto (Semaforo Interattivo)</h2>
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
                $languages = ['it' => 'Italiano', 'en' => 'Inglese', 'es' => 'Spagnolo'];
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($languages as $lang => $langName)
                    @php
                        $doc = $domain->documents->firstWhere('language', $lang);
                        $langCode = strtoupper($lang);
                    @endphp
                    <div class="bg-gray-900 rounded-lg p-4 border border-gray-700 flex flex-col justify-between">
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
                                <div class="text-xs text-gray-300 font-semibold mb-1 truncate">{{ $doc->title }}</div>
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

        function renderLogs() {
            const q = (document.getElementById('logSearch').value || '').toLowerCase();
            const items = (rawLogs[logSrc] || []).map(txt => ({ txt: String(txt), sev: classifyLine(txt) }))
                .filter(it => (logSev === 'all' || it.sev === logSev) && (!q || it.txt.toLowerCase().includes(q)));

            const totalPages = Math.max(1, Math.ceil(items.length / perPage));
            if (logPage > totalPages) logPage = totalPages;
            const slice = items.slice((logPage - 1) * perPage, logPage * perPage);

            document.getElementById('logCounter').textContent = `${items.length} eventi trovati`;
            document.getElementById('logPageLabel').textContent = `${logPage} / ${totalPages}`;

            const box = document.getElementById('logRows');
            if (!slice.length) {
                box.innerHTML = '<div class="p-4 text-gray-500">Nessun log corrispondente ai filtri selezionati.</div>';
                return;
            }

            box.innerHTML = slice.map((it, idx) => {
                const dot = it.sev === 'red' ? '<span class="text-red-400">●</span>' : (it.sev === 'yellow' ? '<span class="text-amber-400">●</span>' : '<span class="text-emerald-400">●</span>');
                const isOpen = expandedIdx === idx;
                const esc = it.txt.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
                return `<div onclick="expandedIdx = (expandedIdx === ${idx} ? null : ${idx}); renderLogs();" class="p-2.5 cursor-pointer hover:bg-gray-900/90 transition">
                    <div class="flex items-start gap-2">${dot}<span class="${isOpen ? 'whitespace-pre-wrap break-all text-gray-100' : 'truncate text-gray-300'}">${esc}</span></div>
                </div>`;
            }).join('');
        }

        setLogSev('all');
    </script>
</body>
</html>
