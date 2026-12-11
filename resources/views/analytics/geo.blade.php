<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Geo-Analytics & IP Intelligence — Observability Gateway</title>
    <script src="/js/tailwindcss.js"></script>
</head>
<body class="bg-gray-900 text-gray-100 font-sans antialiased min-h-screen">
    <div id="geo-toast" class="hidden fixed bottom-5 right-5 z-50 bg-gray-800 border border-indigo-500 text-white text-xs font-semibold px-4 py-3 rounded-lg shadow-xl"></div>
    <div class="max-w-full mx-auto px-6 py-6">
        <header class="mb-6 flex flex-col lg:flex-row justify-between items-start lg:items-center border-b border-gray-800 pb-4 gap-4">
            <div>
                <div class="flex items-center space-x-3">
                    <h1 class="text-2xl font-bold tracking-tight text-blue-400">Geo-Analytics & IP Intelligence</h1>
                    <span class="px-2.5 py-0.5 bg-indigo-950 border border-indigo-700 text-indigo-300 text-xs font-mono rounded-full">GeoIP + Anti-Datacenter</span>
                </div>
                <p class="text-xs text-gray-400 mt-1">Distribuzione reale del traffico per Continente, Paese Europeo/Mondiale, ISP e Indirizzo IP sorgente.</p>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('dashboard.index') }}" class="px-4 py-2 bg-gray-800 hover:bg-gray-700 border border-gray-700 text-gray-200 rounded-lg text-xs font-semibold transition">&larr; Torna alla Dashboard</a>
                <a href="{{ route('domains.index') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg text-xs font-semibold transition">Gestione Domini</a>
            </div>
        </header>
        <form method="GET" action="{{ route('analytics.geo') }}" class="mb-6 bg-gray-800 border border-gray-700 rounded-lg p-4 flex flex-wrap items-end gap-4">
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Dominio</label>
                <select name="slug" class="bg-gray-900 border border-gray-700 text-gray-200 text-xs rounded-lg px-3 py-2">
                    <option value="">Tutti i Domini (Ecosistema)</option>
                    @foreach($domains as $d)
                        <option value="{{ $d->slug }}" @selected($selectedSlug === $d->slug)>{{ $d->name }} ({{ $d->slug }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Macro-Area / Continente</label>
                <select name="area" class="bg-gray-900 border border-gray-700 text-gray-200 text-xs rounded-lg px-3 py-2">
                    <option value="">Tutte le Aree</option>
                    @foreach(['Italia', 'Europa', 'LAN Locale', 'Stati Uniti', 'Cina', 'Asia', 'Nord America', 'Sud America', 'Africa', 'Oceania', 'Altro'] as $areaOpt)
                        <option value="{{ $areaOpt }}" @selected($selectedArea === $areaOpt)>{{ $areaOpt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1">Tipologia Traffico</label>
                <select name="traffic" class="bg-gray-900 border border-gray-700 text-gray-200 text-xs rounded-lg px-3 py-2">
                    <option value="humans" @selected($trafficFilter === 'humans')>Solo Umani Reali (Escludi Bot/Datacenter)</option>
                    <option value="all" @selected($trafficFilter === 'all')>Tutti (Umani + Bot/Datacenter)</option>
                    <option value="bots" @selected($trafficFilter === 'bots')>Solo Bot & Scraper Datacenter</option>
                </select>
            </div>
            <div class="flex items-center space-x-2">
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold rounded-lg transition">Applica Filtri</button>
                @if($selectedSlug || $selectedArea || $trafficFilter !== 'humans')
                    <a href="{{ route('analytics.geo') }}" class="px-3 py-2 bg-gray-700 hover:bg-gray-600 text-gray-300 text-xs font-semibold rounded-lg transition">Reset</a>
                @endif
            </div>
        </form>

        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
            @foreach($macroCards as $mc)
                <a href="{{ route('analytics.geo', ['slug' => $selectedSlug, 'area' => $mc['area'], 'traffic' => $trafficFilter]) }}"
                   class="bg-gray-800 hover:bg-gray-750 border {{ $selectedArea === $mc['area'] ? 'border-blue-500 ring-1 ring-blue-500' : 'border-gray-700' }} rounded-lg p-4 transition block">
                    <div class="flex justify-between items-center mb-1">
                        <span class="text-xs font-bold uppercase tracking-wider {{ $mc['color'] }}">{{ $mc['label'] }}</span>
                        <span class="text-[11px] font-mono text-gray-400">{{ $mc['pct'] }}%</span>
                    </div>
                    <div class="text-2xl font-bold text-white">{{ number_format($mc['count']) }}</div>
                    <div class="text-[11px] text-gray-400 mt-1">{{ number_format($mc['uniques']) }} visitatori unici</div>
                </a>
            @endforeach
        </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <div class="xl:col-span-4 bg-gray-800 border border-gray-700 rounded-lg p-4">
                <div class="flex justify-between items-center mb-3 pb-2 border-b border-gray-700">
                    <h2 class="text-sm font-bold text-indigo-400 uppercase tracking-wider">Classifica Paesi & Stati</h2>
                    <span class="text-xs font-mono text-gray-400">{{ $countries->count() }} Paesi</span>
                </div>
                <div class="overflow-x-auto max-h-[620px] overflow-y-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-[11px] uppercase text-gray-400 border-b border-gray-700 sticky top-0 bg-gray-800">
                            <tr><th class="py-2 pr-2">Paese</th><th class="py-2 px-2">Area</th><th class="py-2 px-2 text-right">Visite</th><th class="py-2 pl-2 text-right">%</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700/60">
                            @forelse($countries as $c)
                                <tr class="hover:bg-gray-700/40">
                                    <td class="py-2 pr-2 font-semibold text-gray-100"><span class="inline-block w-8 text-center font-mono text-[10px] bg-gray-900 border border-gray-700 rounded px-1 pY-0.5 mr-1.5 text-blue-300">{{ $c->country_code ?: 'EXT' }}</span>{{ $c->country_name ?: 'Storico pre-GeoIP' }}</td>
                                    <td class="py-2 px-2 text-gray-400">{{ $c->continent ?: 'Storico' }}</td>
                                    <td class="py-2 px-2 text-right font-mono font-bold text-emerald-400">{{ number_format($c->total) }}</td>
                                    <td class="py-2 pl-2 text-right font-mono text-gray-400">{{ $totalFiltered > 0 ? round(($c->total / $totalFiltered) * 100, 1) : 0 }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-6 text-center text-gray-500">Nessun dato disponibile per i filtri selezionati.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="xl:col-span-8 bg-gray-800 border border-gray-700 rounded-lg p-4">
                <div class="flex justify-between items-center mb-3 pb-2 border-b border-gray-700">
                    <h2 class="text-sm font-bold text-emerald-400 uppercase tracking-wider">Registro IP Reali, ISP & Accessi (Ultimi 100)</h2>
                    <span class="text-xs font-mono text-gray-400">Totale filtrato: {{ number_format($totalFiltered) }}</span>
                </div>
                <div class="overflow-x-auto max-h-[620px] overflow-y-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-[11px] uppercase text-gray-400 border-b border-gray-700 sticky top-0 bg-gray-800">
                            <tr><th class="py-2 pr-2">Data / Ora</th><th class="py-2 px-2">Indirizzo IP</th><th class="py-2 px-2">Paese / Area</th><th class="py-2 px-2">ISP / Operatore</th><th class="py-2 px-2">Dominio</th><th class="py-2 px-2">Client</th><th class="py-2 pl-2 text-right">Azioni</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700/60">
                            @forelse($recentIps as $row)
                                <tr class="hover:bg-gray-700/40">
                                    <td class="py-2 pr-2 font-mono text-[11px] text-gray-400 whitespace-nowrap">{{ \Carbon\Carbon::parse($row->created_at)->format('d/m H:i:s') }}</td>
                                    <td class="py-2 px-2 font-mono text-white whitespace-nowrap">{{ $row->ip_address ?: substr($row->ip_hash, 0, 12) . '…' }}@if($row->is_bot)<span class="ml-1 px-1.5 py-0.5 text-[9px] bg-red-950 border border-red-700 text-red-300 rounded">BOT</span>@endif</td>
                                    <td class="py-2 px-2 whitespace-nowrap"><span class="text-blue-300 font-semibold">{{ $row->country_name ?: 'N/D' }}</span> <span class="text-gray-500 text-[10px]">({{ $row->continent ?: 'Storico' }})</span></td>
                                    <td class="py-2 px-2 text-gray-300 max-w-[180px] truncate" title="{{ $row->isp }}">{{ $row->isp ?: 'N/D' }}</td>
                                    <td class="py-2 px-2 font-mono text-indigo-300">{{ $row->slug }}</td>
                                    <td class="py-2 px-2 text-gray-400 whitespace-nowrap">{{ $row->browser }} / {{ $row->os }}</td>
                                    <td class="py-2 pl-2 text-right whitespace-nowrap">@if(auth()->user()->isAdmin() && $row->ip_address && !str_starts_with($row->ip_address, '192.168.') && $row->ip_address !== '127.0.0.1')<button type="button" onclick="banIpFromGeo('{{ $row->ip_address }}')" class="px-2 py-1 bg-red-900/70 hover:bg-red-700 border border-red-700 text-red-200 rounded text-[10px] font-bold transition">Ban IP</button>@else<span class="text-gray-600 text-[10px]">—</span>@endif</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-6 text-center text-gray-500">Nessun accesso registrato.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script>
        async function banIpFromGeo(ip) {
            const toast = document.getElementById('geo-toast');
            toast.textContent = 'Invio ban Fail2Ban per ' + ip + '...';
            toast.classList.remove('hidden');
            try {
                const res = await fetch('{{ route('security.ban-ip') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: JSON.stringify({ ip: ip, jail: 'apache-404-custom' })
                });
                const data = await res.json();
                toast.textContent = data.message || data.error || 'Operazione completata.';
            } catch (e) { toast.textContent = 'Errore di rete durante il ban IP.'; }
            setTimeout(() => toast.classList.add('hidden'), 4000);
        }
    </script>
</body>
</html>
