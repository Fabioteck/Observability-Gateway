<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diario Sessioni & DevLog — Observability Gateway</title>
    <script src="/js/tailwindcss.js"></script>
</head>
<body class="bg-gray-900 text-gray-100 font-sans antialiased min-h-screen">
    <div class="max-w-full mx-auto px-6 py-6">
        <header class="mb-6 flex flex-col lg:flex-row justify-between items-start lg:items-center border-b border-gray-800 pb-4 gap-4">
            <div>
                <div class="flex items-center space-x-3">
                    <h1 class="text-2xl font-bold tracking-tight text-indigo-400">Diario Sessioni &amp; DevLog</h1>
                    <span class="px-2.5 py-0.5 bg-gray-800 border border-indigo-700 text-indigo-300 text-xs font-mono rounded-full">docs/sessioni/*.md</span>
                </div>
                <p class="text-xs text-gray-400 mt-1">Registro storico delle sessioni di sviluppo, scelte architetturali e snapshot KPI comparativi.</p>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('dashboard.index') }}" class="px-4 py-2 bg-gray-800 hover:bg-gray-700 border border-gray-700 text-gray-200 rounded-lg text-xs font-semibold transition">&larr; Dashboard</a>
                <a href="{{ route('analytics.geo') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-lg text-xs font-semibold transition">Geo-Analytics</a>
                <a href="{{ route('domains.index') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg text-xs font-semibold transition">Domini</a>
            </div>
        </header>

        @if(session('success'))
            <div class="mb-6 p-4 rounded-lg bg-emerald-950/80 border border-emerald-700 text-emerald-300 text-xs font-semibold">{{ session('success') }}</div>
        @endif

        @if(auth()->user()->isAdmin())
            <section class="mb-8 bg-gray-800 border border-indigo-700/70 rounded-lg p-5 shadow-lg">
                <div class="flex flex-wrap justify-between items-center mb-4 pb-2 border-b border-gray-700 gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-white uppercase tracking-wider">Registra Nuova Sessione di Lavoro</h2>
                        <span class="text-xs font-mono text-emerald-400">{{ $italianNow }} • Snapshot Live: {{ number_format($liveSnapshot['human_visits']) }} umani | Disco {{ $liveSnapshot['disk_usage'] }}%</span>
                    </div>
                    <button type="button" id="aiDraftBtn" onclick="fetchAiSessionDraft()" class="px-3 py-1.5 bg-purple-700 hover:bg-purple-600 text-white text-xs font-semibold rounded-lg transition">✨ Genera Bozza dai Commit (Ollama M1)</button>
                </div>
                <form action="{{ route('work-sessions.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                        <div class="md:col-span-6">
                            <label class="block text-[11px] font-semibold uppercase text-gray-400 mb-1">Titolo Sessione *</label>
                            <input type="text" name="title" required placeholder="es. Hardening Sicurezza, GeoIP Reale e Graphify 4-Hub" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-xs text-white">
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-[11px] font-semibold uppercase text-gray-400 mb-1">Progetto / Cliente</label>
                            <select name="domain_id" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-xs text-gray-200">
                                <option value="">Ecosistema Globale (Tutti)</option>
                                @foreach($domains as $d)
                                    <option value="{{ $d->id }}">{{ $d->name }} (/t/{{ $d->slug }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-[11px] font-semibold uppercase text-gray-400 mb-1">Categoria</label>
                            <select name="category" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-xs text-gray-200">
                                <option value="infrastructure">Infrastruttura &amp; DevOps</option>
                                <option value="feature">Nuova Funzionalità</option>
                                <option value="security">Sicurezza &amp; Hardening</option>
                                <option value="client-marketing">Cliente &amp; Marketing</option>
                                <option value="documentation">Documentazione</option>
                                <option value="bugfix">Bugfix &amp; Ottimizzazione</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-emerald-400 mb-1">Cosa Abbiamo Fatto (Completato &amp; Verificato) *</label>
                            <textarea id="doneSummaryBox" name="done_summary" rows="5" required placeholder="- Implementato Sentinel SSL&#10;- Risolto GeoIP reale..." class="w-full bg-gray-900 border border-gray-700 rounded-lg p-3 text-xs font-mono text-gray-100"></textarea>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-amber-400 mb-1">Cosa Resta da Fare (Prossimi Step)</label>
                            <textarea name="todo_summary" rows="5" placeholder="- Creare PROGETTO.md per i 13 siti&#10;- Sdoppiare PDF Commerciale vs Tecnico" class="w-full bg-gray-900 border border-gray-700 rounded-lg p-3 text-xs font-mono text-gray-100"></textarea>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-blue-400 mb-1">Note Architetturali &amp; Decisioni Tecniche</label>
                            <textarea name="architectural_notes" rows="5" placeholder="- Tabella work_sessions con jsonb estensibile&#10;- File .md salvati in docs/sessioni/" class="w-full bg-gray-900 border border-gray-700 rounded-lg p-3 text-xs font-mono text-gray-100"></textarea>
                        </div>
                    </div>
                    <div class="flex flex-wrap justify-between items-center pt-2 gap-4">
                        <div class="flex flex-wrap items-center gap-5 text-xs text-gray-300">
                            <label class="inline-flex items-center gap-2 cursor-pointer"><input type="checkbox" name="git_pushed" value="1" class="rounded bg-gray-900 border-gray-700 text-indigo-600"><span>Push su GitHub già eseguito</span></label>
                            <label class="inline-flex items-center gap-2 cursor-pointer"><input type="checkbox" name="push_now" value="1" class="rounded bg-gray-900 border-gray-700 text-purple-600"><span>Esegui Git Add + Commit + Push del file .md ora</span></label>
                            <label class="inline-flex items-center gap-2 cursor-pointer"><input type="checkbox" name="ai_assisted" value="1" checked class="rounded bg-gray-900 border-gray-700 text-emerald-600"><span>Sessione assistita da AI</span></label>
                        </div>
                        <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-lg transition shadow">Salva Sessione &amp; Genera .md</button>
                    </div>
                </form>
            </section>
        @endif
        <section class="space-y-4">
            <div class="flex flex-wrap justify-between items-center gap-3">
                <h2 class="text-sm font-bold text-gray-300 uppercase tracking-wider">Cronologia Sessioni Registrate ({{ $sessions->count() }})</h2>
                <form method="GET" action="{{ route('work-sessions.index') }}" class="flex items-center gap-2">
                    <select name="domain_id" onchange="this.form.submit()" class="bg-gray-800 border border-gray-700 text-gray-200 text-xs rounded-lg px-3 py-1.5">
                        <option value="">Filtro: Tutti i Progetti</option>
                        @foreach($domains as $d)
                            <option value="{{ $d->id }}" @selected((string)$domainFilter === (string)$d->id)>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            @forelse($sessions as $idx => $s)
                @php $prev = $sessions->get($idx + 1); $deltaHumans = $prev ? ($s->human_visits_snapshot - $prev->human_visits_snapshot) : null; @endphp
                <article class="bg-gray-800 border border-gray-700 rounded-lg p-5 shadow">
                    <div class="flex flex-wrap justify-between items-start gap-3 pb-3 mb-4 border-b border-gray-700">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-mono font-bold text-indigo-400">{{ $s->italian_label }}</span>
                                <span class="px-2 py-0.5 text-[10px] font-mono uppercase bg-gray-900 border border-gray-700 text-gray-300 rounded">{{ $s->category }}</span>
                                <span class="px-2 py-0.5 text-[10px] font-semibold bg-blue-950 border border-blue-800 text-blue-300 rounded">{{ $s->domain ? $s->domain->name : 'Ecosistema Globale' }}</span>
                                @if($s->git_pushed)
                                    <span class="px-2 py-0.5 text-[10px] font-mono font-bold bg-emerald-950 border border-emerald-700 text-emerald-300 rounded">GIT PUSHED ✓ {{ $s->git_commit_hash }}</span>
                                @else
                                    <span class="px-2 py-0.5 text-[10px] font-mono bg-amber-950 border border-amber-700 text-amber-300 rounded">LOCALE (Non pushato)</span>
                                @endif
                            </div>
                            <h3 class="text-lg font-bold text-white mt-1.5">{{ $s->title }}</h3>
                            <p class="text-[11px] font-mono text-gray-500 mt-0.5">File Markdown: docs/sessioni/{{ $s->markdown_filename }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2 text-xs font-mono">
                            <div class="bg-gray-900 border border-gray-700 rounded px-3 py-1.5">
                                <span class="text-gray-400 block text-[10px]">UMANI TOT</span>
                                <strong class="text-emerald-400">{{ number_format($s->human_visits_snapshot) }}</strong>
                                @if($deltaHumans !== null)
                                    <span class="text-[10px] {{ $deltaHumans >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">({{ $deltaHumans >= 0 ? '+' : '' }}{{ number_format($deltaHumans) }})</span>
                                @endif
                            </div>
                            <div class="bg-gray-900 border border-gray-700 rounded px-3 py-1.5"><span class="text-gray-400 block text-[10px]">OGGI</span><strong class="text-blue-400">{{ number_format($s->human_today_snapshot) }}</strong></div>
                            <div class="bg-gray-900 border border-gray-700 rounded px-3 py-1.5"><span class="text-gray-400 block text-[10px]">BOT</span><strong class="text-rose-400">{{ number_format($s->bot_visits_snapshot) }}</strong></div>
                            <div class="bg-gray-900 border border-gray-700 rounded px-3 py-1.5"><span class="text-gray-400 block text-[10px]">DISCO</span><strong class="text-amber-300">{{ $s->disk_usage_snapshot }}%</strong></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 text-xs">
                        <div class="bg-gray-900/80 border border-gray-700/80 rounded p-3">
                            <div class="text-[11px] font-bold uppercase text-emerald-400 mb-1.5">Cosa Abbiamo Fatto</div>
                            <pre class="whitespace-pre-wrap font-mono text-gray-200 leading-relaxed">{{ $s->done_summary }}</pre>
                        </div>
                        <div class="bg-gray-900/80 border border-gray-700/80 rounded p-3">
                            <div class="text-[11px] font-bold uppercase text-amber-400 mb-1.5">Cosa Resta da Fare</div>
                            <pre class="whitespace-pre-wrap font-mono text-gray-300 leading-relaxed">{{ $s->todo_summary ?: '- Nessun task in sospeso.' }}</pre>
                        </div>
                        <div class="bg-gray-900/80 border border-gray-700/80 rounded p-3">
                            <div class="text-[11px] font-bold uppercase text-blue-400 mb-1.5">Note Architetturali</div>
                            <pre class="whitespace-pre-wrap font-mono text-gray-300 leading-relaxed">{{ $s->architectural_notes ?: '- Nessuna nota tecnica.' }}</pre>
                        </div>
                    </div>
                </article>
            @empty
                <div class="bg-gray-800 border border-gray-700 rounded-lg p-8 text-center text-xs text-gray-400">Nessuna sessione registrata finora.</div>
            @endforelse
        </section>
    </div>
    <script>
        async function fetchAiSessionDraft() {
            const btn = document.getElementById('aiDraftBtn');
            const box = document.getElementById('doneSummaryBox');
            btn.disabled = true; btn.textContent = 'Generazione con Ollama M1...';
            try {
                const res = await fetch('{{ route('work-sessions.ai-draft') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' } });
                const data = await res.json();
                if (data.draft) box.value = data.draft;
            } catch (e) {}
            btn.disabled = false; btn.textContent = '✨ Genera Bozza dai Commit (Ollama M1)';
        }
    </script>
</body>
</html>
