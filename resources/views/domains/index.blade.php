<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ app()->getLocale() === 'it' ? 'Gestione Domini & Control Plane' : 'Domains & Projects Control Plane' }} — Observability Gateway</title>
    <script src="/js/tailwindcss.js"></script>
</head>
<body class="bg-gray-900 text-gray-100 font-sans antialiased min-h-screen">
    @php $isIt = app()->getLocale() === 'it'; @endphp
    <div class="max-w-full px-6 py-6">
        <header class="mb-5 flex flex-col sm:flex-row justify-between items-start sm:items-center border-b border-gray-800 pb-4 gap-4">
            <div>
                <h1 class="text-2xl font-bold text-blue-400 tracking-wide">{{ $isIt ? 'Control Plane Domini & Progetti' : 'Domains & Projects Control Plane' }}</h1>
                <p class="text-xs text-gray-400 mt-1">{{ $isIt ? 'Gestione stati operativi, telemetria reali vs bot e sincronizzazione Git su ' . count($domains) . ' progetti' : 'Operational status, real human vs bot telemetry and Git sync across ' . count($domains) . ' projects' }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="inline-flex rounded-lg overflow-hidden border border-gray-700 bg-gray-800 text-xs font-mono">
                    <a href="{{ route('locale.switch', 'en') }}" class="px-2.5 py-2 font-bold transition {{ !$isIt ? 'bg-sky-600 text-white' : 'text-gray-400 hover:text-white' }}">EN</a>
                    <a href="{{ route('locale.switch', 'it') }}" class="px-2.5 py-2 font-bold transition {{ $isIt ? 'bg-sky-600 text-white' : 'text-gray-400 hover:text-white' }}">IT</a>
                </div>
                @if(auth()->user()?->isAdmin())
                    <a href="{{ route('domains.create') }}" class="bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold px-3.5 py-2 rounded-lg shadow transition">
                        {{ $isIt ? '+ Nuovo Dominio' : '+ New Domain' }}
                    </a>
                @endif
                <a href="{{ route('dashboard.index') }}" class="bg-gray-800 hover:bg-gray-700 text-gray-200 text-xs font-semibold px-3.5 py-2 rounded-lg border border-gray-700 transition">
                    &larr; {{ $isIt ? 'Dashboard' : 'Dashboard' }}
                </a>
            </div>
        </header>

        @if(session('status'))
            <div class="mb-4 p-3 rounded-lg bg-emerald-900/40 border border-emerald-700 text-emerald-300 text-xs font-mono">{{ session('status') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-4 p-3 rounded-lg bg-red-900/40 border border-red-700 text-red-300 text-xs font-mono">{{ session('error') }}</div>
        @endif

        <div class="bg-gray-800 border border-gray-700 rounded-xl shadow-xl overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-950/70 border-b border-gray-700 text-[11px] font-bold uppercase tracking-wider text-gray-400">
                        <th class="py-2.5 px-4">{{ $isIt ? 'Dominio & Path' : 'Domain & Path' }}</th>
                        <th class="py-2.5 px-4">{{ $isIt ? 'Stato Operativo' : 'Operational Status' }}</th>
                        <th class="py-2.5 px-4">{{ $isIt ? 'Traffico (Umani vs Bot)' : 'Traffic (Humans vs Bots)' }}</th>
                        <th class="py-2.5 px-4">Auto-Git &amp; Sync</th>
                        <th class="py-2.5 px-4 text-right">{{ $isIt ? 'Azioni' : 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700/70 text-xs">
                    @forelse($domains as $domain)
                        @php
                            $cleanPath = str_starts_with((string)$domain->folder_path, '/var/www')
                                ? $domain->folder_path
                                : '/var/www/' . ltrim((string)$domain->folder_path, '/');
                            $opStatus = $domain->operational_status ?? 'active';
                        @endphp
                        <tr class="hover:bg-gray-750/60 transition">
                            <td class="py-2.5 px-4 align-middle">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-white text-sm">{{ $domain->name }}</span>
                                    <a href="{{ $domain->redirect_url }}" target="_blank" class="text-[11px] text-blue-400 hover:underline truncate max-w-[240px]">{{ $domain->redirect_url }}</a>
                                </div>
                                <span class="text-[10px] font-mono text-gray-500 block">{{ $cleanPath }}</span>
                            </td>
                            <td class="py-2.5 px-4 align-middle whitespace-nowrap">
                                @if(auth()->user()?->isAdmin())
                                    <div class="inline-flex rounded-lg overflow-hidden border border-gray-700 text-[11px]">
                                        @foreach([
                                            'active' => [$isIt ? 'Attivo' : 'Active', 'bg-emerald-700 text-white font-bold', 'bg-emerald-300'],
                                            'maintenance' => [$isIt ? 'Manutenzione' : 'Maintenance', 'bg-amber-600 text-white font-bold', 'bg-amber-300'],
                                            'offline' => ['Offline', 'bg-red-800 text-white font-bold', 'bg-red-400'],
                                        ] as $stKey => $stMeta)
                                            <form action="{{ route('domains.update-status', $domain) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="operational_status" value="{{ $stKey }}">
                                                <button type="submit" class="px-2.5 py-1 transition flex items-center gap-1.5 {{ $opStatus === $stKey ? $stMeta[1] : 'bg-gray-900 text-gray-400 hover:bg-gray-800' }}">
                                                    <span class="w-1.5 h-1.5 rounded-full {{ $opStatus === $stKey ? $stMeta[2] : 'bg-gray-600' }}"></span>
                                                    <span>{{ $stMeta[0] }}</span>
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-gray-900 border border-gray-700 text-gray-200">● {{ ucfirst($opStatus) }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-4 align-middle whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 text-[11px]">
                                    <span class="px-2 py-0.5 rounded bg-emerald-950/70 text-emerald-300 border border-emerald-800/70 font-semibold">{{ $isIt ? 'Umani Oggi' : 'Humans Today' }}: {{ $domain->human_today_clicks ?? 0 }}</span>
                                    <span class="px-2 py-0.5 rounded bg-gray-900 text-indigo-300 border border-gray-700 font-semibold">{{ $isIt ? 'Unici' : 'Uniques' }}: {{ $domain->unique_visitors ?? 0 }}</span>
                                    <span class="px-2 py-0.5 rounded bg-gray-900 text-amber-300 border border-gray-700 font-mono">Bot: {{ $domain->bot_clicks ?? 0 }}</span>
                                    <span class="px-2 py-0.5 rounded bg-gray-900 text-gray-200 border border-gray-700 font-mono">IT: {{ $domain->it_percentage ?? 0 }}%</span>
                                </div>
                            </td>
                            <td class="py-2.5 px-4 align-middle whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="text-[11px] font-mono">
                                        <span class="{{ $domain->auto_git_enabled ? 'text-emerald-400 font-bold' : 'text-gray-400' }}">Git: {{ $domain->auto_git_enabled ? 'ON' : 'OFF' }}</span>
                                        <span class="text-gray-500">({{ $domain->git_branch ?: 'main' }})</span>
                                        <span class="text-gray-500 ml-1">• {{ $domain->last_synced_at ? $domain->last_synced_at->format('d/m H:i') : ($isIt ? 'Mai' : 'Never') }}</span>
                                    </div>
                                    @if(auth()->user()?->isAdmin())
                                        <form action="{{ route('domains.git-push', $domain) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="bg-purple-700 hover:bg-purple-600 text-white text-[11px] font-bold px-2.5 py-1 rounded transition">{{ $isIt ? 'Push Ora' : 'Push Now' }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                            <td class="py-2.5 px-4 align-middle text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('domains.show', $domain) }}" class="bg-emerald-700 hover:bg-emerald-600 text-white text-[11px] font-semibold px-2.5 py-1 rounded transition">{{ $isIt ? 'Scheda' : 'Details' }}</a>
                                    @if(auth()->user()?->isAdmin())
                                        <a href="{{ route('domains.edit', $domain) }}" class="bg-blue-700 hover:bg-blue-600 text-white text-[11px] font-semibold px-2.5 py-1 rounded transition">{{ $isIt ? 'Modifica' : 'Edit' }}</a>
                                        <form action="{{ route('domains.destroy', $domain->id) }}" method="POST" onsubmit="return confirm('Delete {{ $domain->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="bg-red-800 hover:bg-red-700 text-white text-[11px] font-semibold px-2.5 py-1 rounded transition">{{ $isIt ? 'Elimina' : 'Delete' }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-gray-400 text-xs">{{ $isIt ? 'Nessun dominio configurato.' : 'No domains configured.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
