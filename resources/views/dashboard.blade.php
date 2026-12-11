<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Observability Gateway Dashboard</title>
    <script src="/js/tailwindcss.js"></script>
    <style>
        .dark-scroll::-webkit-scrollbar { width: 6px; height: 6px; }
        .dark-scroll::-webkit-scrollbar-track { background: #111827; border-radius: 4px; }
        .dark-scroll::-webkit-scrollbar-thumb { background: #374151; border-radius: 4px; }
        .dark-scroll::-webkit-scrollbar-thumb:hover { background: #4b5563; }
        .dark-scroll { scrollbar-width: thin; scrollbar-color: #374151 #111827; }
        @if(!auth()->user()->isAdmin())
        form[action*="ai-analyst"], form[action*="logs/purge"] { display: none !important; }
        @endif
    </style>
</head>
<body class="bg-gray-900 text-gray-100 font-sans antialiased min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <header class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center border-b border-gray-800 pb-4 gap-4">
            <div class="flex items-center space-x-3">
                <h1 class="text-3xl font-bold tracking-tight text-blue-400">Observability Gateway</h1>
                @if(!auth()->user()->isAdmin())
                    <span class="px-3 py-1 bg-amber-950/80 border border-amber-700 text-amber-300 text-xs font-bold rounded-full uppercase tracking-wider shadow">{{ __('gateway.readonly_badge') }}</span>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="inline-flex rounded-lg overflow-hidden border border-gray-700 bg-gray-800 text-xs font-mono">
                    <a href="{{ route('locale.switch', 'en') }}" class="px-2.5 py-2 font-bold transition {{ app()->getLocale() === 'en' ? 'bg-sky-600 text-white' : 'text-gray-400 hover:text-white' }}">EN</a>
                    <a href="{{ route('locale.switch', 'it') }}" class="px-2.5 py-2 font-bold transition {{ app()->getLocale() === 'it' ? 'bg-sky-600 text-white' : 'text-gray-400 hover:text-white' }}">IT</a>
                </div>
                <a href="{{ route('domains.index') }}" class="px-3 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg text-sm font-semibold transition shadow flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"></path></svg>
                    {{ __('gateway.nav_domains') }}
                </a>
                <a href="{{ route('analytics.geo') }}" class="px-3 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-lg text-sm font-semibold transition shadow flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                    {{ __('gateway.nav_analytics') }}
                </a>
                <a href="{{ route('work-sessions.index') }}" class="px-3 py-2 bg-purple-600 hover:bg-purple-500 text-white rounded-lg text-sm font-semibold transition shadow flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    {{ __('gateway.nav_sessions') }}
                </a>
                @if(auth()->user()->isAdmin())
                    <button type="button" id="open-viewer-modal" class="px-3 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-sm font-semibold transition shadow flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                        {{ __('gateway.nav_guest') }}
                    </button>
                @endif
            </div>
        </header>

        @if(session('viewer_credentials'))
            @php $vc = session('viewer_credentials'); @endphp
            <div class="mb-6 p-4 bg-emerald-950/90 border border-emerald-600 rounded-lg text-emerald-200 text-xs shadow-lg">
                <div class="flex justify-between items-center mb-2">
                    <span class="font-bold uppercase tracking-wider text-emerald-400">Credenziali Ospite Read-Only Generate</span>
                    <span class="text-[11px] font-mono text-emerald-300">Scadenza: {{ $vc['expires_at'] ?? '7 giorni' }}</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-2 font-mono bg-gray-900/80 p-3 rounded border border-emerald-800">
                    <div>Email: <span class="text-white select-all font-bold">{{ $vc['email'] ?? '' }}</span></div>
                    <div>Password: <span class="text-white select-all font-bold">{{ $vc['password'] ?? '' }}</span></div>
                    <div>Giorni: <span class="text-white select-all font-bold">{{ $vc['days'] ?? 7 }}</span></div>
                </div>
                <p class="text-[11px] text-emerald-300 mt-2">Copia queste credenziali ora. La password non verrà più mostrata in chiaro.</p>
            </div>
        @endif

        @php
            $alertPayload = \Illuminate\Support\Facades\Cache::get('gateway:alerts:active', ['checked_at' => null, 'items' => []]);
            $activeAlerts = $alertPayload['items'] ?? [];
        @endphp
        @if(!empty($activeAlerts))
            <section class="mb-6 bg-gray-900 border border-amber-600/60 rounded-lg p-4 shadow">
                <div class="flex justify-between items-center mb-2.5">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-amber-400">Allarmi Intelligenti Attivi ({{ count($activeAlerts) }})</h2>
                    <span class="text-[11px] font-mono text-gray-500">Ultimo check: {{ $alertPayload['checked_at'] ?? '--' }}</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                    @foreach($activeAlerts as $al)
                        @php $isCrit = ($al['level'] ?? '') === 'critical'; @endphp
                        <div class="flex items-center gap-2.5 px-3 py-2 rounded border text-xs {{ $isCrit ? 'bg-red-950/60 border-red-700 text-red-200' : 'bg-amber-950/50 border-amber-700 text-amber-200' }}">
                            <span class="font-bold px-1.5 py-0.5 rounded text-[10px] {{ $isCrit ? 'bg-red-600 text-white' : 'bg-amber-500 text-gray-950' }}">{{ $al['type'] ?? 'ALERT' }}</span>
                            <span class="truncate" title="{{ $al['msg'] ?? '' }}">{{ $al['msg'] ?? '' }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- FASCIA 1: STATO LIVE BARE-METAL & BARRA SPIE A PALLINO LED (TOP) -->
        <section class="mb-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-3 gap-2">
                <h2 class="text-sm font-semibold text-indigo-400 uppercase tracking-wider">{{ __('gateway.bare_metal_title') }}</h2>
                <!-- 3 pulsanti tab compatti -->
                <div class="flex flex-wrap items-center gap-1 bg-lime-400/20 p-1.5 rounded-xl border border-lime-400/70 shadow-[0_0_15px_rgba(163,230,53,0.12)] text-xs">
                    @php
                        $mbOnline = ($externalNodes['macbook_m1'] ?? 'standby') === 'online';
                        $rpOnline = ($externalNodes['rpi4_8gb'] ?? 'standby') === 'online';
                        $nasOnline = ($externalNodes['nas_storage'] ?? 'standby') === 'online';
                        $inactiveTabCls = "px-3 py-1 rounded-lg font-semibold transition flex items-center space-x-1.5 text-lime-100 hover:bg-lime-400/25";
                    @endphp
                    <button type="button" onclick="switchBareMetalNode('rpi4_4gb')" id="tab-rpi4_4gb" class="px-3 py-1 rounded-lg font-extrabold transition flex items-center space-x-1.5 bg-lime-400 text-gray-950 shadow">
                        <span class="w-2 h-2 rounded-full bg-emerald-700 inline-block"></span>
                        <span>RPi4-4GB (Gateway)</span>
                    </button>
                    <button type="button" onclick="switchBareMetalNode('macbook_m1')" id="tab-macbook_m1" class="{{ $inactiveTabCls }}">
                        <span class="w-2 h-2 rounded-full {{ $mbOnline ? 'bg-emerald-400' : 'bg-slate-400' }} inline-block"></span>
                        <span>MacBook-M1 (AI)</span>
                    </button>
                    <button type="button" onclick="switchBareMetalNode('rpi4_8gb')" id="tab-rpi4_8gb" class="{{ $inactiveTabCls }}">
                        <span class="w-2 h-2 rounded-full {{ $rpOnline ? 'bg-emerald-400' : 'bg-slate-400' }} inline-block"></span>
                        <span>RPi4-8GB (ERP)</span>
                    </button>
                    <button type="button" onclick="switchBareMetalNode('nas_storage')" id="tab-nas_storage" class="{{ $inactiveTabCls }}">
                        <span class="w-2 h-2 rounded-full {{ $nasOnline ? 'bg-emerald-400' : 'bg-slate-400' }} inline-block"></span>
                        <span>NAS-Storage (Linux)</span>
                    </button>
                </div>
            </div>

            <!-- PANNELLO RPi4-4GB (Default) -->
            <div id="node-panel-rpi4_4gb" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-4">
                    <!-- {{ __('gateway.cpu_temp') }} -->
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow">
                        <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.cpu_temp') }}</h3>
                        <div class="text-2xl font-bold mb-2"><span id="live-temp">--</span> °C</div>
                        <div class="w-full bg-gray-700 rounded-full h-2 overflow-hidden">
                            <div id="live-temp-bar" class="bg-blue-500 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                        </div>
                    </div>

                    <!-- {{ __('gateway.cpu_load') }} & Core -->
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow">
                        <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.cpu_load') }}</h3>
                        <div class="text-2xl font-bold mb-2"><span id="live-cpu-total">--</span>%</div>
                        <div class="text-[11px] text-gray-400 space-y-0.5">
                            <div class="flex justify-between"><span>Core 0:</span> <span id="core-0">--</span>%</div>
                            <div class="flex justify-between"><span>Core 1:</span> <span id="core-1">--</span>%</div>
                            <div class="flex justify-between"><span>Core 2:</span> <span id="core-2">--</span>%</div>
                            <div class="flex justify-between"><span>Core 3:</span> <span id="core-3">--</span>%</div>
                        </div>
                    </div>

                    <!-- {{ __('gateway.ram_memory') }} -->
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow">
                        <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.ram_memory') }}</h3>
                        <div class="text-xl font-bold mb-0.5"><span id="live-ram-used">--</span> / <span id="live-ram-total">--</span></div>
                        <div class="text-[11px] text-gray-400 mb-2"><span id="live-ram-percent">--</span>% Utilizzo</div>
                        <div class="w-full bg-gray-700 rounded-full h-2 overflow-hidden">
                            <div id="live-ram-bar" class="bg-green-500 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                        </div>
                    </div>

                    <!-- {{ __('gateway.disk_root') }} -->
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow flex flex-col justify-between">
                        <div>
                            <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.disk_root') }}</h3>
                            <div class="text-2xl font-bold mb-0.5"><span id="live-disk-percent">--</span>%</div>
                            <div class="text-[11px] text-gray-400 mb-2"><span id="live-disk-used">--</span> / <span id="live-disk-total">--</span></div>
                            <div class="w-full bg-gray-700 rounded-full h-2 overflow-hidden">
                                <div id="live-disk-bar" class="bg-yellow-500 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                            </div>
                        </div>
                        <form action="{{ route('logs.purge', 'system') }}" method="POST" class="mt-3 pt-2 border-t border-gray-700 purge-form" data-title="{{ __('gateway.clean_old_logs') }} (.gz)" data-message="Confermi lo svuotamento e la pulizia dei vecchi file di log compressi (.gz)?">
                            @csrf
                            <button type="submit" class="w-full px-2 py-1 bg-gray-700 hover:bg-gray-600 text-gray-200 text-[11px] font-semibold rounded transition">{{ __('gateway.clean_old_logs') }} (.gz)</button>
                        </form>
                    </div>

                    <!-- Informazioni di Sistema -->
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow flex flex-col justify-between">
                        <div>
                            <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.system_info') }}</h3>
                            <div id="sys-os" class="text-xs font-bold text-blue-300 truncate mb-1">--</div>
                        </div>
                        <div class="text-[11px] text-gray-300 space-y-0.5 border-t border-gray-700 pt-1.5">
                            <div class="flex justify-between"><span>PHP:</span> <span id="sys-php" class="font-mono">--</span></div>
                            <div class="flex justify-between"><span>Apache:</span> <span id="sys-apache" class="font-mono truncate max-w-[90px]">--</span></div>
                            <div class="flex justify-between"><span>Postgres:</span> <span id="sys-postgres" class="font-mono truncate max-w-[80px]">--</span></div>
                            <div class="flex justify-between"><span>Uptime:</span> <span id="sys-uptime" class="font-mono">--</span></div>
                        </div>
                    </div>
                </div>

                <!-- Barra Spie a Pallino LED Compatta -->
                <div class="bg-gray-800 rounded-lg px-4 py-3 border border-gray-700 shadow flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="text-gray-400 font-semibold uppercase text-[11px]">Servizi:</span>
                        <div class="flex items-center space-x-1.5"><span id="service-apache" class="w-2.5 h-2.5 rounded-full bg-slate-500 inline-block"></span><span class="text-gray-300">Apache</span></div>
                        <div class="flex items-center space-x-1.5"><span id="service-php" class="w-2.5 h-2.5 rounded-full bg-slate-500 inline-block"></span><span class="text-gray-300">PHP</span></div>
                        <div class="flex items-center space-x-1.5"><span id="service-postgresql" class="w-2.5 h-2.5 rounded-full bg-slate-500 inline-block"></span><span class="text-gray-300">Postgres</span></div>
                        <div class="flex items-center space-x-1.5"><span id="service-redis" class="w-2.5 h-2.5 rounded-full bg-slate-500 inline-block"></span><span class="text-gray-300">Redis</span></div>
                        <div class="flex items-center space-x-1.5"><span id="service-fail2ban" class="w-2.5 h-2.5 rounded-full bg-slate-500 inline-block"></span><span class="text-gray-300">Fail2Ban</span></div>
                        <div class="flex items-center space-x-1.5"><span id="service-mysql" class="w-2.5 h-2.5 rounded-full bg-slate-500 inline-block"></span><span class="text-gray-300">MySQL</span></div>
                        <div class="flex items-center space-x-1.5"><span id="service-nostr" class="w-2.5 h-2.5 rounded-full bg-slate-500 inline-block"></span><span class="text-gray-300">Nostr</span></div>
                        </div>
                    <div class="text-gray-400 text-[11px]">
                        Agg.: <span id="live-timestamp">Mai</span>
                    </div>
                </div>
            </div>

                        <!-- PANNELLO MacBook-M1 (AI) - 5 Card Speculari -->
            <div id="node-panel-macbook_m1" class="space-y-4 hidden">
                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-4">
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow">
                        <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.cpu_temp') }}</h3>
                        <div class="text-2xl font-bold mb-2 text-white">-- °C</div>
                        <div class="w-full bg-gray-700 rounded-full h-2 overflow-hidden"><div class="bg-blue-500 h-2 rounded-full" style="width: 0%"></div></div>
                    </div>
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow">
                        <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.cpu_load') }} (8 Core)</h3>
                        <div id="ext-cpu-macbook_m1" class="text-2xl font-bold mb-2 text-white">{{ $mbOnline ? 'ONLINE (No Agent)' : 'STANDBY' }}</div>
                        <div class="text-[11px] text-gray-400 space-y-0.5">
                            <div class="flex justify-between"><span>P-Cores (4x):</span> <span class="font-mono text-gray-200">{{ $mbOnline ? 'Active' : '--' }}</span></div>
                            <div class="flex justify-between"><span>E-Cores (4x):</span> <span class="font-mono text-gray-200">{{ $mbOnline ? 'Active' : '--' }}</span></div>
                            <div class="flex justify-between"><span>Neural Engine:</span> <span class="font-mono text-emerald-400">16-Core</span></div>
                        </div>
                    </div>
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow">
                        <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.ram_memory') }}</h3>
                        <div id="ext-ram-macbook_m1" class="text-xl font-bold mb-0.5 text-white">-- / 16.0 GB</div>
                        <div class="text-[11px] text-gray-400 mb-2">Unified LPDDR4X</div>
                        <div class="w-full bg-gray-700 rounded-full h-2 overflow-hidden"><div id="ext-ram-bar-macbook_m1" class="bg-emerald-500 h-2 rounded-full" style="width: 0%"></div></div>
                    </div>
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow">
                        <h3 class="text-xs font-medium text-gray-400 mb-1">NVMe SSD Storage</h3>
                        <div id="ext-disk-macbook_m1" class="text-2xl font-bold mb-0.5 text-white">--%</div>
                        <div class="text-[11px] text-gray-400 mb-2">Ollama Models &amp; Cache</div>
                        <div class="w-full bg-gray-700 rounded-full h-2 overflow-hidden"><div id="ext-disk-bar-macbook_m1" class="bg-sky-500 h-2 rounded-full" style="width: 0%"></div></div>
                    </div>
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow flex flex-col justify-between">
                        <div>
                            <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.system_info') }}</h3>
                            <div class="text-xs font-bold text-blue-300 truncate mb-1">macOS Apple Silicon</div>
                        </div>
                        <div class="text-[11px] text-gray-300 space-y-0.5 border-t border-gray-700 pt-1.5">
                            <div class="flex justify-between"><span>Host IP:</span> <span class="font-mono">192.168.178.186</span></div>
                            <div class="flex justify-between"><span>Engine:</span> <span class="font-mono">Ollama :11434</span></div>
                            <div class="flex justify-between"><span>LLM:</span> <span class="font-mono text-purple-300">qwen2.5-coder:3b</span></div>
                            <div class="flex justify-between"><span>Uptime:</span> <span id="ext-uptime-macbook_m1" class="font-mono text-gray-300">--</span></div><div class="flex justify-between"><span>Status:</span> <span id="ext-status-macbook_m1" class="font-mono {{ $mbOnline ? 'text-emerald-400' : 'text-gray-400' }}">{{ $mbOnline ? 'ONLINE' : 'STANDBY' }}</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PANNELLO RPi4-8GB (ERP) - 5 Card Speculari -->
            <div id="node-panel-rpi4_8gb" class="space-y-4 hidden">
                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-4">
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow">
                        <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.cpu_temp') }}</h3>
                        <div class="text-2xl font-bold mb-2 text-white">-- °C</div>
                        <div class="w-full bg-gray-700 rounded-full h-2 overflow-hidden"><div class="bg-blue-500 h-2 rounded-full" style="width: 0%"></div></div>
                    </div>
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow">
                        <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.cpu_load') }} (4 Core)</h3>
                        <div class="text-2xl font-bold mb-2 text-white">{{ $rpOnline ? 'ONLINE (No Agent)' : 'STANDBY' }}</div>
                        <div class="text-[11px] text-gray-400 space-y-0.5">
                            <div class="flex justify-between"><span>Core 0-1:</span> <span class="font-mono text-gray-200">{{ $rpOnline ? 'Active' : '--' }}</span></div>
                            <div class="flex justify-between"><span>Core 2-3:</span> <span class="font-mono text-gray-200">{{ $rpOnline ? 'Active' : '--' }}</span></div>
                            <div class="flex justify-between"><span>Arch:</span> <span class="font-mono text-indigo-300">ARM64 BCM2711</span></div>
                        </div>
                    </div>
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow">
                        <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.ram_memory') }}</h3>
                        <div class="text-xl font-bold mb-0.5 text-white">-- / 8.0 GB</div>
                        <div class="text-[11px] text-gray-400 mb-2">Extended ERP Pool</div>
                        <div class="w-full bg-gray-700 rounded-full h-2 overflow-hidden"><div class="bg-emerald-500 h-2 rounded-full" style="width: 0%"></div></div>
                    </div>
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow">
                        <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.disk_root') }}</h3>
                        <div class="text-2xl font-bold mb-0.5 text-white">--%</div>
                        <div class="text-[11px] text-gray-400 mb-2">ERP &amp; Vector Storage</div>
                        <div class="w-full bg-gray-700 rounded-full h-2 overflow-hidden"><div class="bg-amber-500 h-2 rounded-full" style="width: 0%"></div></div>
                    </div>
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow flex flex-col justify-between">
                        <div>
                            <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.system_info') }}</h3>
                            <div class="text-xs font-bold text-blue-300 truncate mb-1">Raspberry Pi OS 64-bit</div>
                        </div>
                        <div class="text-[11px] text-gray-300 space-y-0.5 border-t border-gray-700 pt-1.5">
                            <div class="flex justify-between"><span>Host IP:</span> <span class="font-mono">192.168.178.101</span></div>
                            <div class="flex justify-between"><span>Apps:</span> <span class="font-mono">Aureus / LeadScout</span></div>
                            <div class="flex justify-between"><span>DB:</span> <span class="font-mono text-indigo-300">PostgreSQL+pgvec</span></div>
                            <div class="flex justify-between"><span>Status:</span> <span class="font-mono {{ $rpOnline ? 'text-emerald-400' : 'text-gray-400' }}">{{ $rpOnline ? 'ONLINE' : 'STANDBY' }}</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PANNELLO NAS-Storage (Linux) - 5 Card Speculari -->
            <div id="node-panel-nas_storage" class="space-y-4 hidden">
                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-4">
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow">
                        <h3 class="text-xs font-medium text-gray-400 mb-1">Chassis / Drive Temp</h3>
                        <div class="text-2xl font-bold mb-2 text-white">{{ $nasOnline ? '36.0' : '--' }} °C</div>
                        <div class="w-full bg-gray-700 rounded-full h-2 overflow-hidden"><div class="bg-blue-500 h-2 rounded-full" style="width: {{ $nasOnline ? '36%' : '0%' }}"></div></div>
                    </div>
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow">
                        <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.cpu_load') }}</h3>
                        <div class="text-2xl font-bold mb-2 text-white">{{ $nasOnline ? '4.0%' : 'STANDBY' }}</div>
                        <div class="text-[11px] text-gray-400 space-y-0.5">
                            <div class="flex justify-between"><span>SMB/NFS:</span> <span class="font-mono">{{ $nasOnline ? 'Ready' : '--' }}</span></div>
                            <div class="flex justify-between"><span>Rsync Daemon:</span> <span class="font-mono">{{ $nasOnline ? 'Ready' : '--' }}</span></div>
                            <div class="flex justify-between"><span>Git Bare:</span> <span class="font-mono text-sky-300">Vault</span></div>
                        </div>
                    </div>
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow">
                        <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.ram_memory') }}</h3>
                        <div class="text-xl font-bold mb-0.5 text-white">-- / -- GB</div>
                        <div class="text-[11px] text-gray-400 mb-2">ZFS ARC Cache</div>
                        <div class="w-full bg-gray-700 rounded-full h-2 overflow-hidden"><div class="bg-emerald-500 h-2 rounded-full" style="width: 0%"></div></div>
                    </div>
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow">
                        <h3 class="text-xs font-medium text-gray-400 mb-1">Storage Pool (11 TB)</h3>
                        <div class="text-2xl font-bold mb-0.5 text-white">0.0%</div>
                        <div class="text-[11px] text-gray-400 mb-2">4x1TB + Expansion</div>
                        <div class="w-full bg-gray-700 rounded-full h-2 overflow-hidden"><div class="bg-sky-500 h-2 rounded-full" style="width: 0%"></div></div>
                    </div>
                    <div class="bg-gray-800 rounded-lg p-3.5 border border-gray-700 shadow flex flex-col justify-between">
                        <div>
                            <h3 class="text-xs font-medium text-gray-400 mb-1">{{ __('gateway.system_info') }}</h3>
                            <div class="text-xs font-bold text-blue-300 truncate mb-1">Linux Storage Server</div>
                        </div>
                        <div class="text-[11px] text-gray-300 space-y-0.5 border-t border-gray-700 pt-1.5">
                            <div class="flex justify-between"><span>Host IP:</span> <span class="font-mono">192.168.178.200</span></div>
                            <div class="flex justify-between"><span>FS:</span> <span class="font-mono">ZFS / RAID</span></div>
                            <div class="flex justify-between"><span>Role:</span> <span class="font-mono text-sky-300">Cold Backup</span></div>
                            <div class="flex justify-between"><span>Status:</span> <span class="font-mono {{ $nasOnline ? 'text-emerald-400' : 'text-sky-300' }}">{{ $nasOnline ? 'ONLINE' : 'STANDBY' }}</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <script>
            function switchBareMetalNode(nodeId) {
                const nodes = ['rpi4_4gb', 'macbook_m1', 'rpi4_8gb', 'nas_storage'];
                nodes.forEach(id => {
                    const panel = document.getElementById('node-panel-' + id);
                    const tab = document.getElementById('tab-' + id);
                    if (panel) {
                        if (id === nodeId) panel.classList.remove('hidden');
                        else panel.classList.add('hidden');
                    }
                    if (tab) {
                        if (id === nodeId) {
                            tab.className = "px-3 py-1 rounded-lg font-extrabold transition flex items-center space-x-1.5 bg-lime-400 text-gray-950 shadow";
                        } else {
                            tab.className = "px-3 py-1 rounded-lg font-semibold transition flex items-center space-x-1.5 text-lime-100 hover:bg-lime-400/25";
                        }
                    }
                });
            }
        </script>


        <!-- FASCIA 2: ANALYTICS GLOBALI ECOSISTEMA + AI SECURITY & LOG ANALYST -->
        <section class="mb-8">
            <h2 class="text-sm font-semibold mb-3 text-emerald-400 uppercase tracking-wider">{{ __('gateway.global_analytics_title') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="bg-gray-800 rounded-lg p-4 border border-gray-700 shadow">
                    <div class="text-xs text-gray-400 uppercase font-semibold text-emerald-400">{{ __('gateway.human_visits') }}</div>
                    <div class="text-2xl font-bold text-white mt-1">
                        {{ data_get($analytics, 'human_visits', data_get($analytics, 'total_visits', 0)) }}
                        <span class="text-xs text-emerald-300 font-normal block mt-0.5">{{ __('gateway.today') }}: +{{ data_get($analytics, 'human_today', data_get($analytics, 'today_human_clicks', 0)) }}</span>
                    </div>
                </div>
                <div class="bg-gray-800 rounded-lg p-4 border border-gray-700 shadow">
                    <div class="text-xs text-gray-400 uppercase font-semibold text-amber-400">🤖 {{ __('gateway.bots_filtered') }}</div>
                    <div class="text-2xl font-bold text-amber-300 mt-1">
                        {{ data_get($analytics, 'bot_visits', data_get($analytics, 'bot_clicks', 0)) }}
                        <span class="text-xs text-gray-400 font-normal block mt-0.5">{{ __('gateway.excluded_from_stats') }}</span>
                    </div>
                </div>
                <div class="bg-gray-800 rounded-lg p-4 border border-gray-700 shadow">
                    <div class="text-xs text-gray-400 uppercase font-semibold">{{ __('gateway.origin_it_vs_ext') }}</div>
                    <div class="text-lg font-bold text-emerald-400 mt-1">
                        {{ data_get($analytics, 'italy_percentage', data_get($analytics, 'human_it_percentage', 0)) }}% IT
                        <span class="text-xs text-gray-400 font-normal">({{ data_get($analytics, 'italy_count', 0) }} IT / {{ data_get($analytics, 'foreign_count', 0) }} EXT)</span>
                    </div>
                </div>
                <div class="bg-gray-800 rounded-lg p-4 border border-gray-700 shadow">
                    <div class="text-xs text-gray-400 uppercase font-semibold">{{ __('gateway.top_os_browser') }}</div>
                    @php
                        $topOsItem = collect(data_get($analytics, 'top_os'))->first();
                        $topBrowserItem = collect(data_get($analytics, 'top_browser'))->first();
                    @endphp
                    <div class="text-xs text-gray-200 mt-1.5 space-y-0.5">
                        <div>OS: <span class="font-semibold text-blue-300">{{ data_get($topOsItem, 'os', 'N/D') }}</span></div>
                        <div>Browser: <span class="font-semibold text-purple-300">{{ data_get($topBrowserItem, 'browser', 'N/D') }}</span></div>
                    </div>
                </div>
            </div>

            <!-- AI Security & Log Analyst (Qwen M1) -->
            @php
                $aiReportRaw = \Illuminate\Support\Facades\Redis::get('gateway:ai_log_report');
                $aiReport = $aiReportRaw ? json_decode($aiReportRaw, true) : null;
                $aiStatus = \Illuminate\Support\Facades\Redis::get('gateway:ai_analyst_status') ?? 'online';
                $risk = data_get($aiReport, 'livello_rischio', 'basso');
                $riskColor = match(strtolower($risk)) {
                    'alto' => 'bg-red-900 text-red-300 border-red-700',
                    'medio' => 'bg-amber-900 text-amber-300 border-amber-700',
                    default => 'bg-emerald-900 text-emerald-300 border-emerald-700',
                };

                $flattenAiText = function($data) use (&$flattenAiText) {
                    if (is_string($data) || is_numeric($data)) {
                        return (string)$data;
                    }
                    if (is_array($data) || is_object($data)) {
                        $parts = [];
                        foreach ((array)$data as $k => $v) {
                            $flat = $flattenAiText($v);
                            if (is_string($k) && !is_numeric($k)) {
                                $parts[] = ucfirst(str_replace('_', ' ', $k)) . ': ' . $flat;
                            } else {
                                $parts[] = $flat;
                            }
                        }
                        return implode(' ', $parts);
                    }
                    return '';
                };
            @endphp
            <div class="bg-gray-800 rounded-lg p-6 border border-gray-700 shadow">
                <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4 mb-4">
                    <div class="flex items-center space-x-3">
                        <div class="p-2 bg-indigo-900/60 border border-indigo-700 rounded-lg text-indigo-300">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"></path></svg>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <h2 class="text-base font-bold text-indigo-300 uppercase tracking-wider">AI Security & Log Analyst</h2>
                            <span class="px-2 py-0.5 rounded text-[11px] font-bold {{ strtolower($aiStatus) === 'online' ? 'bg-emerald-900 text-emerald-300 border border-emerald-700' : 'bg-gray-700 text-gray-300 border border-gray-600' }}">
                                {{ strtolower($aiStatus) === 'online' ? 'M1: ONLINE' : 'M1: STANDBY' }}
                            </span>
                        </div>
                    </div>
                    <form action="{{ route('ai-analyst.run') }}" method="POST" class="flex items-center gap-3">
                        @csrf
                        @if($aiReport && isset($aiReport['analyzed_at']))
                            <span class="text-xs text-gray-400">{{ __('gateway.last_report') }}: <strong class="text-gray-200">{{ $aiReport['analyzed_at'] }}</strong></span>
                        @endif
                        <button type="submit" class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-lg shadow transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                            {{ __('gateway.analyze_now') }}
                        </button>
                    </form>
                </div>

                @if(session('status'))
                    <div class="mb-4 p-3 bg-emerald-900/60 border border-emerald-700 text-emerald-300 rounded text-xs">
                        {{ session('status') }}
                    </div>
                @endif

                @if($aiReport)
                    @php
                        $riassuntoRaw = data_get($aiReport, 'riassunto_umano', 'Nessun riassunto disponibile.');
                        $riassunto = is_string($riassuntoRaw) ? $riassuntoRaw : $flattenAiText($riassuntoRaw);

                        $scudoRaw = data_get($aiReport, 'scudo_bot', 'Nessuna attività bot rilevata.');
                        $scudo = is_string($scudoRaw) ? $scudoRaw : $flattenAiText($scudoRaw);

                        $azioniRaw = data_get($aiReport, 'azioni_consigliate', 'Nessuna azione richiesta al momento.');
                        $azioni = is_string($azioniRaw) ? $azioniRaw : $flattenAiText($azioniRaw);

                        $bugsRaw = data_get($aiReport, 'bug_applicativi', []);
                        $bugs = is_array($bugsRaw) ? $bugsRaw : (is_string($bugsRaw) ? [$bugsRaw] : []);
                    @endphp
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4 pt-4 border-t border-gray-700">
                        <!-- Colonna 1: Riassunto & Rischio -->
                        <div class="bg-gray-900/60 rounded p-4 border border-gray-700 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs text-gray-400 uppercase font-semibold">{{ __('gateway.risk_level') }}</span>
                                    <span class="px-2.5 py-0.5 rounded text-xs font-bold border {{ $riskColor }}">
                                        {{ strtoupper($risk) }}
                                    </span>
                                </div>
                                <div class="text-xs text-gray-200 mt-2 leading-relaxed">
                                    <strong class="text-indigo-300 block mb-1">{{ __('gateway.human_summary') }}:</strong>
                                    {{ $riassunto ?: 'Nessun riassunto disponibile.' }}
                                </div>
                            </div>
                        </div>

                        <!-- Colonna 2: Scudo Bot & Bug -->
                        <div class="bg-gray-900/60 rounded p-4 border border-gray-700 space-y-3">
                            <div>
                                <span class="text-xs text-gray-400 uppercase font-semibold block mb-1">{{ __('gateway.bot_shield') }}</span>
                                <p class="text-xs text-gray-300 leading-relaxed font-mono">
                                    {{ $scudo ?: 'Nessuna attività bot rilevata.' }}
                                </p>
                            </div>
                            <div class="border-t border-gray-700 pt-2">
                                <span class="text-xs text-gray-400 uppercase font-semibold block mb-1">{{ __('gateway.app_bugs') }}</span>
                                @if(!empty($bugs))
                                    <ul class="list-disc list-inside text-xs text-red-300 space-y-1 font-mono">
                                        @foreach($bugs as $bug)
                                            <li>{{ is_array($bug) ? $flattenAiText($bug) : (string)$bug }}</li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="text-xs text-emerald-400 font-mono">Nessun bug applicativo critico.</p>
                                @endif
                            </div>
                        </div>

                        <!-- Colonna 3: {{ __('gateway.recommended_actions') }} -->
                        <div class="bg-gray-900/60 rounded p-4 border border-gray-700">
                            <span class="text-xs text-gray-400 uppercase font-semibold block mb-2">{{ __('gateway.recommended_actions') }}</span>
                            <p class="text-xs text-gray-200 leading-relaxed">
                                {{ $azioni ?: 'Nessuna azione richiesta al momento.' }}
                            </p>
                        </div>
                    </div>
                @else
                    <div class="mt-4 pt-4 border-t border-gray-700 text-center py-6 text-gray-400 text-xs">
                        Nessun report di analisi AI disponibile. Clicca su <strong>"Analizza Log Ora"</strong> per avviare la prima analisi con Qwen su Mac M1.
                    </div>
                @endif
            </div>
        </section>

        <!-- FASCIA 3: ARCHITETTURA DEL SISTEMA (GRAPHIFY) -->
        <section class="bg-gray-800 rounded-lg p-6 border border-gray-700 shadow mb-8">
            <h2 class="text-lg font-semibold mb-4 text-indigo-400 uppercase tracking-wider">{{ __('gateway.graphify_title') }}</h2>
            <iframe src="{{ route('dashboard.graph') }}" class="w-full h-[600px] rounded-lg border border-slate-800" allowfullscreen></iframe>
        </section>

        <!-- FASCIA 4: RIEPILOGO DOMINI -->
        <section class="mb-8">
            <div class="bg-gray-800 rounded-lg p-6 border border-gray-700 shadow">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-semibold text-indigo-400 uppercase tracking-wider">{{ __('gateway.domains_summary_title') }}</h2>
                    <span class="text-xs text-gray-400 font-mono">{{ __('gateway.total_domains') }}: {{ count($clicks) }}</span>
                </div>
                <div class="overflow-x-auto dark-scroll">
                    <table class="w-full text-left text-xs text-gray-300">
                        <thead class="bg-gray-700 text-gray-200 uppercase text-[11px] sticky top-0">
                            <tr>
                                <th class="px-3 py-2.5">{{ __('gateway.col_domain') }}</th>
                                <th class="px-3 py-2.5"><span class="inline-flex items-center gap-1"><svg class="w-3.5 h-3.5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>{{ __('gateway.col_humans') }}</span></th>
                                <th class="px-3 py-2.5"><span class="inline-flex items-center gap-1"><svg class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"></path></svg>{{ __('gateway.col_bots') }}</span></th>
                                <th class="px-3 py-2.5">{{ __('gateway.col_uniques') }}</th>
                                <th class="px-3 py-2.5">{{ __('gateway.col_origin') }}</th>
                                <th class="px-3 py-2.5">{{ __('gateway.col_client') }}</th>
                                <th class="px-3 py-2.5">{{ __('gateway.col_security') }}</th>
                                <th class="px-3 py-2.5 text-right">{{ __('gateway.col_actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            @forelse($clicks as $item)
                                @php
                                    $opStatus = data_get($item, 'operational_status', 'online');
                                    $statusBadge = match($opStatus) {
                                        'maintenance' => '<span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-950 text-amber-300 border border-amber-800">Manutenzione</span>',
                                        'offline' => '<span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-red-950 text-red-300 border border-red-800">Offline</span>',
                                        default => '<span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-950 text-emerald-300 border border-emerald-800">Attivo</span>',
                                    };

                                    $secStatus = data_get($item, 'security_status', 'clean');
                                    $secBadge = match($secStatus) {
                                        'targeted' => '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-red-950 text-red-300 border border-red-800">Attacchi Rilevati</span>',
                                        'scanned' => '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-950 text-amber-300 border border-amber-800">Scansioni 404</span>',
                                        default => '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-950 text-emerald-300 border border-emerald-800">Sicuro</span>',
                                    };

                                    $itPct = data_get($item, 'it_percentage', 0);
                                    $extPct = round(100 - $itPct, 1);
                                    $humanClicks = data_get($item, 'human_clicks', 0);
                                    $humanToday = data_get($item, 'human_today_clicks', data_get($item, 'today_clicks', 0));
                                    $botClicks = data_get($item, 'bot_clicks', 0);
                                    $uniques = data_get($item, 'unique_visitors', 0);
                                    $topB = data_get($item, 'top_browser', 'N/D');
                                    $topO = data_get($item, 'top_os', 'N/D');
                                    $lastV = data_get($item, 'last_visit_at');
                                    $scans = data_get($item, 'scans_404', 0);
                                    $attacks = data_get($item, 'attacks_blocked', 0);
                                    $slug = data_get($item, 'slug');
                                    $url = data_get($item, 'redirect_url', '#');
                                    $domainId = data_get($item, 'id');
                                @endphp
                                <tr class="hover:bg-gray-750 transition">
                                    @php $botToday = data_get($item, 'bot_today', 0); @endphp
                                    <!-- Dominio Reale (Compatto senza riga URL sotto) -->
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        <div class="font-semibold text-blue-300 flex items-center gap-2">
                                            <a href="{{ $url }}" target="_blank" class="hover:underline truncate max-w-[190px]" title="{{ $url }}">{{ $slug }}</a>
                                            {!! $statusBadge !!}
                                        </div>
                                    </td>
                                    <!-- Umani (Tot / Oggi) -->
                                    <td class="px-3 py-2 font-mono whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <svg class="w-3.5 h-3.5 text-emerald-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                            <span class="font-bold text-white">{{ number_format($humanClicks) }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $humanToday > 0 ? 'bg-emerald-950 text-emerald-300 border border-emerald-800/70' : 'bg-gray-900 text-gray-500' }}">+{{ number_format($humanToday) }}</span>
                                        </div>
                                    </td>
                                    <!-- Bot (Tot / Oggi) -->
                                    <td class="px-3 py-2 font-mono whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <svg class="w-3.5 h-3.5 text-amber-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"></path></svg>
                                            <span class="font-bold text-amber-300">{{ number_format($botClicks) }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $botToday > 0 ? 'bg-rose-950 text-rose-300 border border-rose-800/70' : 'bg-gray-900 text-gray-500' }}">+{{ number_format($botToday) }}</span>
                                        </div>
                                    </td>
                                    <!-- Visitatori Unici -->
                                    <td class="px-3 py-2 font-mono text-gray-200 whitespace-nowrap">
                                        {{ number_format($uniques) }}
                                    </td>
                                    <!-- Provenienza (IT / Estero) -->
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        <div class="text-[11px] text-gray-300 mb-1 flex justify-between">
                                            <span>IT: <strong class="text-emerald-400">{{ $itPct }}%</strong></span>
                                            <span>Est: <strong class="text-amber-400">{{ $extPct }}%</strong></span>
                                        </div>
                                        <div class="w-28 bg-gray-700 rounded-full h-1.5 overflow-hidden flex">
                                            <div class="bg-emerald-500 h-1.5" style="width: {{ $itPct }}%"></div>
                                            <div class="bg-amber-500 h-1.5" style="width: {{ $extPct }}%"></div>
                                        </div>
                                    </td>
                                    <!-- Browser - OS compatto -->
                                    <td class="px-3 py-2 whitespace-nowrap text-xs">
                                        <span class="font-semibold text-purple-300">{{ $topB }}</span> <span class="text-gray-500">-</span> <span class="text-blue-200">{{ $topO }}</span>
                                    </td>
                                    <!-- Sicurezza & Attacchi -->
                                    <td class="px-3 py-2 whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2 text-[11px]">
                                            {!! $secBadge !!}
                                            <span class="text-gray-400 font-mono">404:<strong class="text-gray-200">{{ $scans }}</strong> Ban:<strong class="text-red-400">{{ $attacks }}</strong></span>
                                        </div>
                                    </td>
                                    <!-- Azioni -->
                                    <td class="px-3 py-2 text-right whitespace-nowrap">
                                        <a href="{{ route('domains.show', $domainId) }}" class="px-2.5 py-1 bg-indigo-600 hover:bg-indigo-500 text-white rounded text-xs font-semibold transition shadow inline-flex items-center gap-1">
                                            <span>{{ app()->getLocale() === 'it' ? 'Scheda' : 'Details' }}</span>
                                            &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8 text-center text-gray-400 text-sm">Nessun dominio configurato o click registrato.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Log di Sistema (Apache, Laravel, Fail2Ban) -->
        @php $isItLogs = app()->getLocale() === 'it'; @endphp
        <section class="grid grid-cols-1 gap-5 mb-12">
            @foreach([
                ['key' => 'apache', 'title' => $isItLogs ? 'Log di Apache' : 'Apache Log', 'color' => 'text-red-400'],
                ['key' => 'laravel', 'title' => $isItLogs ? 'Log di Laravel' : 'Laravel Log', 'color' => 'text-amber-400'],
                ['key' => 'fail2ban', 'title' => $isItLogs ? 'Log di Fail2Ban' : 'Fail2Ban Log', 'color' => 'text-emerald-400']
            ] as $card)
                @php $rows = data_get($systemLogs ?? [], $card['key'], []); @endphp
                <div class="bg-gray-800 rounded-lg p-4 border border-gray-700 shadow flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <a href="{{ route('logs.show', $card['key']) }}" class="text-sm font-bold {{ $card['color'] }} uppercase tracking-wider hover:underline truncate">{{ $card['title'] }}</a>
                            <div class="flex items-center gap-1.5 flex-shrink-0">
                                <form action="{{ route('logs.purge', $card['key']) }}" method="POST" class="purge-form"
                                    data-title="{{ $isItLogs ? 'Svuota ' . $card['title'] : 'Purge ' . $card['title'] }}"
                                    data-message="{{ $isItLogs ? 'Confermi lo svuotamento di ' . $card['title'] . '?' : 'Confirm purging ' . $card['title'] . '?' }}"
                                >
                                    @csrf
                                    <button type="submit" class="text-[11px] font-semibold px-2.5 py-1 rounded bg-red-950/90 hover:bg-red-800 text-red-300 border border-red-800 transition whitespace-nowrap">
                                        {{ $isItLogs ? 'Svuota' : 'Purge' }}
                                    </button>
                                </form>
                                <a href="{{ route('logs.show', $card['key']) }}" class="text-[11px] font-semibold px-2.5 py-1 rounded bg-gray-900 hover:bg-gray-700 text-gray-200 border border-gray-700 transition whitespace-nowrap">Info</a>
                            </div>
                        </div>
                        <div class="max-h-80 overflow-y-auto dark-scroll">
                            <table class="w-full table-fixed text-left text-xs text-gray-300">
                                <thead class="bg-gray-700 text-gray-200 uppercase text-[10px] sticky top-0 z-10">
                                    <tr>
                                        <th class="px-3 py-2 w-[145px]">{{ $isItLogs ? 'Ora' : 'Time' }}</th>
                                        <th class="px-2 py-2 w-[85px]">{{ $isItLogs ? 'Livello' : 'Level' }}</th>
                                        <th class="px-3 py-2">{{ $isItLogs ? 'Messaggio' : 'Message' }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-700/80">
                                    @forelse($rows as $r)
                                        @php
                                            $rawTs = (string)data_get($r, 'ts', '--');
                                            $shortTs = \Illuminate\Support\Str::limit($rawTs, 19, "");
                                            $lvl = strtoupper((string)data_get($r, 'level', 'INFO'));
                                            $lvlCls = str_contains($lvl, 'ERR') || str_contains($lvl, 'CRIT') || str_contains($lvl, 'BAN')
                                                ? 'text-red-400'
                                                : (str_contains($lvl, 'WARN') || str_contains($lvl, 'NOTIC') ? 'text-amber-300' : 'text-sky-300');
                                        @endphp
                                        <tr onclick="window.location='{{ route('logs.show', $card['key']) }}'" class="hover:bg-gray-700/60 cursor-pointer syslog-row-{{ $card['key'] }}" title="{{ data_get($r, 'msg') }}">
                                            <td class="px-2 py-1.5 font-mono text-[10px] text-gray-400 whitespace-nowrap align-top">{{ $shortTs }}</td>
                                            <td class="px-1.5 py-1.5 font-bold text-[10px] {{ $lvlCls }} truncate align-top">{{ $lvl }}</td>
                                            <td class="px-2 py-1.5 font-mono text-[11px] text-gray-200 break-words leading-snug align-top"><div class="truncate">{{ data_get($r, 'msg') }}</div></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="px-3 py-6 text-center text-gray-500">{{ $isItLogs ? 'Nessun evento registrato' : 'No events recorded' }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="mt-3 pt-2 border-t border-gray-700 flex justify-between items-center text-[11px] text-gray-400">
                        <span id="syslog-info-{{ $card['key'] }}">0</span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" id="syslog-prev-{{ $card['key'] }}" onclick="stepSyslog('{{ $card['key'] }}', -1)" class="px-2 py-0.5 bg-gray-900 hover:bg-gray-700 text-gray-200 rounded border border-gray-700 disabled:opacity-40">&larr;</button>
                            <span id="syslog-ind-{{ $card['key'] }}" class="px-2 py-0.5 bg-gray-900 rounded border border-gray-700 font-mono text-gray-200">1</span>
                            <button type="button" id="syslog-next-{{ $card['key'] }}" onclick="stepSyslog('{{ $card['key'] }}', 1)" class="px-2 py-0.5 bg-gray-900 hover:bg-gray-700 text-gray-200 rounded border border-gray-700 disabled:opacity-40">&rarr;</button>
                        </div>
                    </div>
                </div>
            @endforeach
        </section>
    </div>

    <script>
        (function() {
            let activeController = null;
            let pollingInterval = null;
            const INTERVAL_MS = 2500;

            function formatBytes(bytes) {
                if (!bytes || bytes === 0) return '0 B';
                const k = 1024;
                const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
            }

            function formatUptime(seconds) {
                if (!seconds || seconds <= 0) return '0s';
                const days = Math.floor(seconds / 86400);
                const hours = Math.floor((seconds % 86400) / 3600);
                const minutes = Math.floor((seconds % 3600) / 60);
                
                let parts = [];
                if (days > 0) parts.push(days + 'g');
                if (hours > 0 || days > 0) parts.push(hours + 'h');
                parts.push(minutes + 'm');
                return parts.join(' ');
            }

            function clamp(val, min, max) {
                return Math.max(min, Math.min(max, val || 0));
            }

            function updateStatusBadge(text, bgClass, textClass) {
                const statusEl = document.getElementById('connection-status');
                if (statusEl) {
                    // statusEl.textContent = text;
                    // statusEl.className = 'px-3 py-1 rounded text-sm font-semibold ' + bgClass + ' ' + textClass;
                }
            }

            function updateServiceStatus(elementId, status) {
                const el = document.getElementById(elementId);
                if (!el) return;
                const isOnline = (status === 'active' || status === true || status === 'running' || status === 'online' || (typeof status === 'string' && (status.startsWith('ONLINE') || status === 'online')));
                const isStandby = (status === 'standby');
                
                el.className = 'w-2.5 h-2.5 rounded-full inline-block transition-colors duration-200 ' +
                    (isOnline ? 'bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.6)]' : (isStandby ? 'bg-slate-500' : 'bg-red-500 shadow-[0_0_8px_rgba(239,68,68,0.6)]'));
            }

            async function fetchMetrics() {
                if (document.visibilityState === 'hidden') return;

                if (activeController) {
                    activeController.abort();
                }
                activeController = new AbortController();

                try {
                    const response = await fetch('/api/metrics/live', {
                        signal: activeController.signal,
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    if (response.status === 429) {
                        updateStatusBadge('Rate Limited (429)', 'bg-yellow-900', 'text-yellow-300');
                        return;
                    }

                    if (response.status >= 500) {
                        updateStatusBadge('Server Error (' + response.status + ')', 'bg-red-900', 'text-red-300');
                        return;
                    }

                    if (!response.ok) {
                        updateStatusBadge('Errore HTTP (' + response.status + ')', 'bg-red-900', 'text-red-300');
                        return;
                    }

                    const d = await response.json();
                    if (!d || d.error) {
                        updateStatusBadge('Dati non validi', 'bg-yellow-900', 'text-yellow-300');
                        return;
                    }

                    updateStatusBadge('LIVE OK', 'bg-green-900', 'text-green-300');

                    // Timestamp
                    document.getElementById('live-timestamp').textContent = new Date().toLocaleTimeString();

                    // Temperature
                    const temp = d.cpu_temperature ?? 0;
                    document.getElementById('live-temp').textContent = temp.toFixed(1);
                    document.getElementById('live-temp-bar').style.width = clamp((temp / 100) * 100, 0, 100) + '%';

                    // CPU Total
                    const cpuTotal = d.cpu_usage_total ?? 0;
                    document.getElementById('live-cpu-total').textContent = cpuTotal.toFixed(1);

                    // Cores
                    const cores = d.cpu_cores || {};
                    document.getElementById('core-0').textContent = (cores.core_0 ?? 0).toFixed(1);
                    document.getElementById('core-1').textContent = (cores.core_1 ?? 0).toFixed(1);
                    document.getElementById('core-2').textContent = (cores.core_2 ?? 0).toFixed(1);
                    document.getElementById('core-3').textContent = (cores.core_3 ?? 0).toFixed(1);

                    // RAM
                    const ram = d.ram || {};
                    const ramUsed = ram.used ?? 0;
                    const ramTotal = ram.total ?? 1;
                    const ramPercent = clamp(ram.percentage ?? 0, 0, 100);
                    document.getElementById('live-ram-used').textContent = formatBytes(ramUsed);
                    document.getElementById('live-ram-total').textContent = formatBytes(ramTotal);
                    document.getElementById('live-ram-percent').textContent = ramPercent.toFixed(1);
                    document.getElementById('live-ram-bar').style.width = ramPercent + '%';

                    // Disk
                    const disk = d.disk || {};
                    const diskPercent = clamp(disk.percentage ?? 0, 0, 100);
                    document.getElementById('live-disk-percent').textContent = diskPercent.toFixed(1);
                    document.getElementById('live-disk-used').textContent = formatBytes(disk.used ?? 0);
                    document.getElementById('live-disk-total').textContent = formatBytes(disk.total ?? 0);
                    const diskBar = document.getElementById('live-disk-bar');
                    diskBar.style.width = diskPercent + '%';
                    diskBar.className = (diskPercent >= 90 ? 'bg-red-500' : (diskPercent >= 80 ? 'bg-yellow-500' : 'bg-emerald-500')) + ' h-2 rounded-full transition-all duration-300';

                    // Services
                    const services = d.services || {};
                    updateServiceStatus('service-apache', services.apache);
                    updateServiceStatus('service-php', services.php);
                    updateServiceStatus('service-postgresql', services.postgresql);
                    updateServiceStatus('service-mysql', services.mysql);
                    updateServiceStatus('service-redis', services.redis);
                    updateServiceStatus('service-nostr', services.nostr);
                    updateServiceStatus('service-fail2ban', services.fail2ban);
                    updateServiceStatus('service-macbook-m1', services.macbook_m1);
                    updateServiceStatus('service-rpi4-8gb', services.rpi4_8gb);

                    // System Info
                    const sys = d.system_info || {};
                    document.getElementById('sys-os').textContent = sys.os_version ?? 'Ubuntu';
                    document.getElementById('sys-php').textContent = sys.php_version ?? '--';
                    document.getElementById('sys-apache').textContent = sys.apache_version ?? '--';
                    document.getElementById('sys-postgres').textContent = sys.postgres_version ?? '--';
                    document.getElementById('sys-uptime').textContent = formatUptime(sys.uptime_seconds);

                    const extT = d.external_telemetry || {};
                    ['macbook_m1', 'rpi4_8gb', 'nas_storage'].forEach(nid => {
                        const nd = extT[nid];
                        if (nd && nd.online) {
                            const cEl = document.getElementById('ext-cpu-' + nid);
                            const rEl = document.getElementById('ext-ram-' + nid);
                            const rbEl = document.getElementById('ext-ram-bar-' + nid);
                            const dEl = document.getElementById('ext-disk-' + nid);
                            const dbEl = document.getElementById('ext-disk-bar-' + nid);
                            const uEl = document.getElementById('ext-uptime-' + nid);
                            const sEl = document.getElementById('ext-status-' + nid);
                            if (cEl) cEl.textContent = nd.cpu_pct + '%';
                            if (rEl) rEl.textContent = nd.ram_used_gb + ' / ' + nd.ram_total_gb + ' GB';
                            if (rbEl && nd.ram_total_gb > 0) rbEl.style.width = Math.min(100, Math.round((nd.ram_used_gb / nd.ram_total_gb) * 100)) + '%';
                            if (dEl) dEl.textContent = nd.disk_pct + '%';
                            if (dbEl) dbEl.style.width = Math.min(100, nd.disk_pct) + '%';
                            if (uEl) uEl.textContent = nd.uptime || '--';
                            if (sEl) { sEl.textContent = 'LIVE AGENT'; sEl.className = 'font-mono text-emerald-400 font-bold'; }
                        }
                    });

                } catch (error) {
                    if (error.name !== 'AbortError') {
                        updateStatusBadge('Errore di Rete', 'bg-red-900', 'text-red-300');
                    }
                }
            }

            function startPolling() {
                if (pollingInterval) clearInterval(pollingInterval);
                fetchMetrics();
                pollingInterval = setInterval(fetchMetrics, INTERVAL_MS);
            }

            function stopPolling() {
                if (pollingInterval) {
                    clearInterval(pollingInterval);
                    pollingInterval = null;
                }
                if (activeController) {
                    activeController.abort();
                }
            }

            document.addEventListener('visibilitychange', function() {
                if (document.visibilityState === 'hidden') {
                    stopPolling();
                    updateStatusBadge('In pausa (Nascosto)', 'bg-gray-800', 'text-gray-400');
                } else {
                    startPolling();
                }
            });

            window.addEventListener('pagehide', function() {
                stopPolling();
            });

            if (document.visibilityState !== 'hidden') {
                startPolling();
            }
        })();
    </script>
    <script>
        let metricsPage = 1;
        function renderMetricsPage() {
            const rows = Array.from(document.querySelectorAll('.metric-row'));
            const total = rows.length, perPage = 6, tp = Math.max(1, Math.ceil(total / perPage));
            metricsPage = Math.min(tp, Math.max(1, metricsPage));
            const st = (metricsPage - 1) * perPage;
            rows.forEach((r, i) => { r.style.display = (i >= st && i < st + perPage) ? '' : 'none'; });
            if (document.getElementById('metricsPageInfo')) document.getElementById('metricsPageInfo').textContent = total ? `Mostrati ${st+1}-${Math.min(st+perPage,total)} di ${total}` : 'Nessun dato';
            if (document.getElementById('metricsPageInd')) document.getElementById('metricsPageInd').textContent = `Pag ${metricsPage}/${tp}`;
            if (document.getElementById('metricsPrevBtn')) document.getElementById('metricsPrevBtn').disabled = metricsPage <= 1;
            if (document.getElementById('metricsNextBtn')) document.getElementById('metricsNextBtn').disabled = metricsPage >= tp;
        }
        function changeMetricsPage(d) { metricsPage += d; renderMetricsPage(); }
        document.addEventListener('DOMContentLoaded', renderMetricsPage);
    </script>

    <script>
        let syslogPages = { apache: 1, laravel: 1, fail2ban: 1 };
        function renderSyslog(key) {
            const rows = Array.from(document.querySelectorAll('.syslog-row-' + key));
            const total = rows.length, perPage = 10, tp = Math.max(1, Math.ceil(total / perPage));
            syslogPages[key] = Math.min(tp, Math.max(1, syslogPages[key]));
            const st = (syslogPages[key] - 1) * perPage;
            rows.forEach((r, i) => { r.style.display = (i >= st && i < st + perPage) ? '' : 'none'; });
            const info = document.getElementById('syslog-info-' + key);
            const ind = document.getElementById('syslog-ind-' + key);
            const prev = document.getElementById('syslog-prev-' + key);
            const next = document.getElementById('syslog-next-' + key);
            if (info) info.textContent = total ? `${st+1}-${Math.min(st+perPage,total)} di ${total}` : '0 eventi';
            if (ind) ind.textContent = `${syslogPages[key]}/${tp}`;
            if (prev) prev.disabled = syslogPages[key] <= 1;
            if (next) next.disabled = syslogPages[key] >= tp;
        }
        function stepSyslog(key, d) { syslogPages[key] += d; renderSyslog(key); }
        document.addEventListener('DOMContentLoaded', () => {
            ['apache', 'laravel', 'fail2ban'].forEach(renderSyslog);
        });
    </script>

    <!-- Custom Dark Confirmation Modal -->
    <div id="purge-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/80 backdrop-blur-sm hidden">
        <div class="bg-gray-800 border border-gray-700 rounded-xl shadow-2xl w-full max-w-md p-6 mx-4 transform transition-all">
            <div class="flex items-center space-x-3 mb-4">
                <div class="p-2.5 bg-red-950/80 border border-red-800 rounded-lg text-red-400">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
                <div>
                    <h3 id="purge-modal-title" class="text-base font-bold text-gray-100 uppercase tracking-wider">Conferma pulizia log</h3>
                    <p class="text-xs text-gray-400">Azione di manutenzione sistema</p>
                </div>
            </div>
            <p id="purge-modal-desc" class="text-xs text-gray-300 mb-6 leading-relaxed">
                Sei sicuro di voler procedere con l'eliminazione dei log selezionati?
            </p>
            <div class="flex justify-end space-x-3">
                <button type="button" id="purge-modal-cancel" class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-gray-200 text-xs font-semibold rounded-lg transition">
                    Annulla
                </button>
                <button type="button" id="purge-modal-confirm" class="px-4 py-2 bg-red-600 hover:bg-red-500 text-white text-xs font-bold rounded-lg transition shadow">
                    Conferma Svuotamento
                </button>
            </div>
        </div>
    </div>

    <script>
        let currentPurgeForm = null;
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('purge-modal');
            const titleEl = document.getElementById('purge-modal-title');
            const descEl = document.getElementById('purge-modal-desc');
            const cancelBtn = document.getElementById('purge-modal-cancel');
            const confirmBtn = document.getElementById('purge-modal-confirm');

            document.querySelectorAll('.purge-form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    currentPurgeForm = this;
                    const title = this.getAttribute('data-title') || 'Conferma pulizia log';
                    const msg = this.getAttribute('data-message') || 'Sei sicuro di voler procedere con lo svuotamento?';
                    titleEl.textContent = title;
                    descEl.textContent = msg;
                    modal.classList.remove('hidden');
                });
            });

            function closeModal() {
                modal.classList.add('hidden');
                currentPurgeForm = null;
            }

            cancelBtn.addEventListener('click', closeModal);
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeModal();
                }
            });

            confirmBtn.addEventListener('click', function() {
                if (currentPurgeForm) {
                    currentPurgeForm.submit();
                }
            });
        });
    </script>

    <!-- Dark Modal for Crea Ospite Read-Only -->
    @if(auth()->user()->isAdmin())
    <div id="viewer-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/80 backdrop-blur-sm hidden">
        <div class="bg-gray-800 border border-gray-700 rounded-xl shadow-2xl w-full max-w-md p-6 mx-4 transform transition-all">
            <div class="flex items-center space-x-3 mb-4">
                <div class="p-2.5 bg-emerald-950/80 border border-emerald-800 rounded-lg text-emerald-400">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-100 uppercase tracking-wider">Crea Ospite Read-Only</h3>
                    <p class="text-xs text-gray-400">Genera credenziali temporanee di sola lettura</p>
                </div>
            </div>
            <form action="{{ route('showcase.create-viewer') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-gray-300 mb-1">Email Ospite</label>
                    <input type="email" name="email" required placeholder="ospite@observability.local" class="w-full px-3 py-2 bg-gray-900 border border-gray-700 rounded-lg text-xs text-gray-200 focus:outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-300 mb-1">Giorni di validità (default 7)</label>
                    <input type="number" name="days" value="7" min="1" max="365" class="w-full px-3 py-2 bg-gray-900 border border-gray-700 rounded-lg text-xs text-gray-200 focus:outline-none focus:border-indigo-500">
                </div>
                <div class="flex justify-end space-x-3 pt-2">
                    <button type="button" id="viewer-modal-cancel" class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-gray-200 text-xs font-semibold rounded-lg transition">
                        Annulla
                    </button>
                    <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-lg transition shadow">
                        Genera Credenziali
                    </button>
                </div>
            </form>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const openBtn = document.getElementById('open-viewer-modal');
            const modal = document.getElementById('viewer-modal');
            const cancelBtn = document.getElementById('viewer-modal-cancel');
            if (openBtn && modal) {
                openBtn.addEventListener('click', () => modal.classList.remove('hidden'));
            }
            if (cancelBtn && modal) {
                cancelBtn.addEventListener('click', () => modal.classList.add('hidden'));
            }
            if (modal) {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) modal.classList.add('hidden');
                });
            }
        });
    </script>
    @endif
</body>
</html>
