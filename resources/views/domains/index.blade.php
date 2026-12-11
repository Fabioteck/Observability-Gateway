<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestione Domini - Observability Gateway</title>
    <script src="/js/tailwindcss.js"></script>
</head>
<body class="bg-gray-900 text-gray-100 font-sans antialiased min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <header class="mb-8 flex justify-between items-center border-b border-gray-800 pb-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-blue-400">Gestione Domini & Gateway</h1>
                <p class="text-sm text-gray-400 mt-1">Configurazione e mappatura dei domini e cartelle Raspberry Pi</p>
            </div>
            <div class="flex items-center space-x-4">
                <a href="{{ route('dashboard.index') }}" class="px-4 py-2 bg-gray-800 hover:bg-gray-700 text-gray-200 rounded-lg text-sm font-semibold border border-gray-700 transition">
                    &larr; Torna alla Dashboard
                </a>
            </div>
        </header>

        @if(session('success'))
            <div class="mb-6 bg-green-900/50 border border-green-500 text-green-200 px-4 py-3 rounded-lg text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if(isset($errors) && $errors->any())
            <div class="mb-6 bg-red-900/50 border border-red-500 text-red-200 px-4 py-3 rounded-lg text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <!-- Form Aggiunta / Modifica Dominio -->
            <div class="xl:col-span-3 bg-gray-800 rounded-lg p-6 border border-gray-700 shadow h-fit">
                <h2 class="text-xl font-semibold mb-4 text-indigo-400 uppercase tracking-wider">
                    {{ isset($editDomain) ? 'Modifica Dominio' : 'Nuovo Dominio / Rotta' }}
                </h2>
                <form action="{{ isset($editDomain) ? route('domains.update', $editDomain) : route('domains.store') }}" method="POST" class="space-y-4">
                    @csrf
                    @if(isset($editDomain))
                        @method('PUT')
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Slug (es. app-1)</label>
                        <input type="text" name="slug" value="{{ old('slug', $editDomain->slug ?? '') }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-gray-100 focus:outline-none focus:border-blue-500 font-mono text-sm" placeholder="mio-dominio">
                        <span class="text-xs text-gray-500 mt-1 block">Accessibile via /t/{slug}</span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Nome Descrittivo</label>
                        <input type="text" name="name" value="{{ old('name', $editDomain->name ?? '') }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-gray-100 focus:outline-none focus:border-blue-500 text-sm" placeholder="Mio Portale SaaS">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Cartella Reale (/var/www/)</label>
                        <select name="folder_path" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-gray-100 focus:outline-none focus:border-blue-500 text-sm">
                            <option value="">Seleziona cartella ricorsiva...</option>
                            @foreach($folders as $folder)
                                <option value="{{ $folder }}" {{ old('folder_path', $editDomain->folder_path ?? '') === $folder ? 'selected' : '' }}>{{ $folder }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Path Globale Custom (Opzionale)</label>
                        <input type="text" name="custom_path" value="{{ old('custom_path', $editDomain->custom_path ?? '') }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-gray-100 focus:outline-none focus:border-blue-500 font-mono text-sm" placeholder="/var/www/html/progetto-custom">
                        <span class="text-xs text-gray-500 mt-1 block">Se compilato, ha la precedenza sulla selezione della cartella.</span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">URL di Redirect Destinazione</label>
                        <input type="url" name="redirect_url" value="{{ old('redirect_url', $editDomain->redirect_url ?? '') }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-gray-100 focus:outline-none focus:border-blue-500 text-sm" placeholder="https://example.com">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Stato Operativo</label>
                        <select name="operational_status" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-gray-100 focus:outline-none focus:border-blue-500 text-sm">
                            <option value="active" {{ old('operational_status', $editDomain->operational_status ?? 'active') === 'active' ? 'selected' : '' }}>Attivo</option>
                            <option value="maintenance" {{ old('operational_status', $editDomain->operational_status ?? '') === 'maintenance' ? 'selected' : '' }}>Manutenzione</option>
                            <option value="offline" {{ old('operational_status', $editDomain->operational_status ?? '') === 'offline' ? 'selected' : '' }}>Offline</option>
                        </select>
                    </div>

                    <div class="space-y-3 pt-2 border-t border-gray-700/60">
                        <div class="flex items-center space-x-2">
                            <input type="checkbox" name="auto_git_enabled" id="auto_git_enabled" value="1" {{ old('auto_git_enabled', $editDomain->auto_git_enabled ?? false) ? 'checked' : '' }} class="rounded bg-gray-900 border-gray-700 text-blue-500 focus:ring-0">
                            <label for="auto_git_enabled" class="text-sm font-medium text-gray-300">Auto-Git 12h</label>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Git Remote URL</label>
                            <input type="text" name="git_remote_url" value="{{ old('git_remote_url', $editDomain->git_remote_url ?? '') }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-gray-100 focus:outline-none focus:border-blue-500 font-mono text-sm" placeholder="https://github.com/user/repo.git">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Git Branch</label>
                            <input type="text" name="git_branch" value="{{ old('git_branch', $editDomain->git_branch ?? 'auto-backup') }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-gray-100 focus:outline-none focus:border-blue-500 font-mono text-sm" placeholder="auto-backup">
                        </div>
                    </div>

                    <div class="flex items-center space-x-2 pt-2">
                        <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $editDomain->is_active ?? true) ? 'checked' : '' }} class="rounded bg-gray-900 border-gray-700 text-blue-500 focus:ring-0">
                        <label for="is_active" class="text-sm text-gray-300">Dominio Attivo (Legacy Toggle)</label>
                    </div>

                    <div class="flex space-x-2 pt-2">
                        <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-500 text-white font-semibold py-2 px-4 rounded-lg transition duration-200 text-sm shadow">
                            {{ isset($editDomain) ? 'Aggiorna Dominio' : 'Salva Dominio' }}
                        </button>
                        @if(isset($editDomain))
                            <a href="{{ route('domains.index') }}" class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-gray-200 rounded-lg text-sm font-semibold transition text-center">Annulla</a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Tabella Domini Configurati -->
            <div class="xl:col-span-9 bg-gray-800 rounded-lg p-6 border border-gray-700 shadow">
                <h2 class="text-xl font-semibold mb-4 text-indigo-400 uppercase tracking-wider">Domini Configurati</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-300">
                        <thead class="bg-gray-700 text-gray-200 uppercase text-xs">
                            <tr>
                                <th class="px-4 py-3">Dominio</th>
                                <th class="px-4 py-3">Stato & Operatività</th>
                                <th class="px-4 py-3">Statistiche Traffico</th>
                                <th class="px-4 py-3">Auto-Git & Sync</th>
                                <th class="px-4 py-3 text-right">Azioni</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            @forelse($domains as $domain)
                                <tr class="hover:bg-gray-750">
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-gray-100 text-sm">{{ $domain->name }}</div>
                                        <div>
                                            <a href="{{ $domain->redirect_url }}" target="_blank" class="text-blue-400 hover:underline text-xs truncate block max-w-[200px]">{{ $domain->redirect_url }}</a>
                                        </div>
                                        @if($domain->folder_path)
                                            <div class="text-[11px] text-gray-500 font-mono mt-0.5">/var/www/{{ $domain->folder_path }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 space-y-1.5">
                                        @php
                                            $opStatus = $domain->operational_status ?? ($domain->is_active ? 'active' : 'offline');
                                        @endphp
                                        <div class="flex items-center space-x-2">
                                            @if($opStatus === 'active')
                                                <span class="px-2 py-0.5 rounded text-xs font-semibold bg-green-900/60 text-green-300 border border-green-700">Attivo</span>
                                            @elseif($opStatus === 'maintenance')
                                                <span class="px-2 py-0.5 rounded text-xs font-semibold bg-amber-900/60 text-amber-300 border border-amber-700">Manutenzione</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded text-xs font-semibold bg-gray-700 text-gray-300 border border-gray-600">Offline</span>
                                            @endif

                                            @if($opStatus !== 'active' && Route::has('site.status'))
                                                <a href="{{ route('site.status', $domain->slug) }}" target="_blank" class="text-xs text-yellow-400 hover:underline">Anteprima</a>
                                            @endif
                                        </div>

                                        <!-- Pulsanti rapidi cambio stato -->
                                        <div class="flex items-center space-x-1 pt-0.5">
                                            <form action="{{ route('domains.update-status', $domain) }}" method="POST" class="inline">
                                                @csrf
                                                <input type="hidden" name="operational_status" value="active">
                                                <button type="submit" title="Imposta Attivo" class="px-1.5 py-0.5 bg-green-900/40 hover:bg-green-800 text-green-200 rounded text-[10px] font-semibold border border-green-700">Attivo</button>
                                            </form>
                                            <form action="{{ route('domains.update-status', $domain) }}" method="POST" class="inline">
                                                @csrf
                                                <input type="hidden" name="operational_status" value="maintenance">
                                                <button type="submit" title="Imposta Manutenzione" class="px-1.5 py-0.5 bg-amber-900/40 hover:bg-amber-800 text-amber-200 rounded text-[10px] font-semibold border border-amber-700">Manutenzione</button>
                                            </form>
                                            <form action="{{ route('domains.update-status', $domain) }}" method="POST" class="inline">
                                                @csrf
                                                <input type="hidden" name="operational_status" value="offline">
                                                <button type="submit" title="Imposta Offline" class="px-1.5 py-0.5 bg-gray-700 hover:bg-gray-600 text-gray-200 rounded text-[10px] font-semibold border border-gray-600">Offline</button>
                                            </form>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-xs space-y-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="px-2 py-0.5 bg-gray-900/80 text-gray-200 rounded border border-gray-700 font-mono text-[11px]">Umani Oggi: {{ $domain->human_today_clicks ?? $domain->today_clicks ?? 0 }}</span>
                                            <span class="px-2 py-0.5 bg-gray-900/80 text-gray-400 rounded border border-gray-700 font-mono text-[11px]" title="Bot filtrati">🤖 {{ $domain->bot_clicks ?? 0 }}</span>
                                            <span class="px-2 py-0.5 bg-gray-900/80 text-gray-200 rounded border border-gray-700 font-mono text-[11px]">Unici: {{ $domain->unique_visitors ?? 0 }}</span>
                                            <span class="px-2 py-0.5 bg-gray-900/80 text-gray-200 rounded border border-gray-700 font-mono text-[11px]">IT: {{ $domain->it_percentage ?? 0 }}%</span>
                                        </div>
                                        <div class="text-gray-400 text-[11px] font-mono mt-1">
                                            {{ $domain->top_browser ?? 'N/D' }} / {{ $domain->top_os ?? 'N/D' }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-xs space-y-1">
                                        <div>
                                            @if($domain->auto_git_enabled)
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-purple-900/60 text-purple-300 border border-purple-700">Auto-Git: ON ({{ $domain->git_branch ?? 'auto-backup' }})</span>
                                            @else
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-gray-800 text-gray-400 border border-gray-700">Auto-Git: OFF</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-gray-400 flex items-center justify-between pt-0.5">
                                            <span>Sync: {{ $domain->last_synced_at ?? 'Mai' }} @if($domain->last_commit_hash) <span class="font-mono">({{ Str::limit($domain->last_commit_hash, 7, '') }})</span> @endif</span>
                                            @if(Route::has('domains.git-push'))
                                                <form action="{{ route('domains.git-push', $domain) }}" method="POST" class="inline ml-1">
                                                    @csrf
                                                    <button type="submit" class="px-1.5 py-0.5 bg-purple-900 hover:bg-purple-800 text-purple-200 rounded text-[10px] font-semibold border border-purple-700">Push Ora</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                        <a href="{{ route('domains.show', $domain) }}" class="text-emerald-400 hover:text-emerald-300 text-xs font-semibold px-2 py-1 bg-emerald-950/50 hover:bg-emerald-900/50 rounded border border-emerald-800 transition inline-block">Scheda</a>
                                        <a href="{{ route('domains.edit', $domain) }}" class="text-blue-400 hover:text-blue-300 text-xs font-semibold px-2 py-1 bg-blue-950/50 hover:bg-blue-900/50 rounded border border-blue-800 transition inline-block">Modifica</a>
                                        <form action="{{ route('domains.destroy', $domain->id) }}" method="POST" onsubmit="return confirm('Sei sicuro di voler eliminare questo dominio?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-400 hover:text-red-300 text-xs font-semibold px-2 py-1 bg-red-950/50 hover:bg-red-900/50 rounded border border-red-800 transition">Elimina</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-400">Nessun dominio configurato. Utilizza il form a sinistra per aggiungerne uno.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
