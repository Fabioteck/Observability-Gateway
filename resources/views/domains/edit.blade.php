<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifica Dominio {{ $domain->name }} - Observability Gateway</title>
    <script src="/js/tailwindcss.js"></script>
</head>
<body class="bg-gray-900 text-gray-100 font-sans antialiased min-h-screen">
    <div class="max-w-full px-6 py-8">
        <!-- Header -->
        <header class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center border-b border-gray-800 pb-4 gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-blue-400">Modifica Dominio: {{ $domain->name }}</h1>
                <p class="text-sm text-gray-400 mt-1">Configurazione avanzata, stato operativo e automazione Git del nodo Raspberry Pi</p>
            </div>
            <div class="flex items-center space-x-4">
                <a href="{{ route('domains.index') }}" class="px-4 py-2 bg-gray-800 hover:bg-gray-700 text-gray-200 rounded-lg text-sm font-semibold border border-gray-700 transition">
                    &larr; Torna ai Domini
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

        <form action="{{ route('domains.update', $domain->id) }}" method="POST">
            @csrf
            @method('PUT')

            <!-- 2 Card Affiancate -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                
                <!-- Card Sinistra — Identità & Stato Operativo -->
                <div class="bg-gray-800 rounded-xl p-6 border border-gray-700 shadow-lg space-y-5">
                    <div class="border-b border-gray-700 pb-3 flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-indigo-400 uppercase tracking-wider">Identità & Stato Operativo</h2>
                        <span class="text-xs font-mono text-gray-400">ID: {{ $domain->id }}</span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Slug Gateway (URL Path)</label>
                        <input type="text" name="slug" value="{{ old('slug', $domain->slug) }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-blue-500 font-mono text-sm" placeholder="es. app-1">
                        <span class="text-xs text-gray-500 mt-1 block">Accessibile tramite /t/{slug}</span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Nome Progetto</label>
                        <input type="text" name="name" value="{{ old('name', $domain->name) }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-blue-500 text-sm" placeholder="Nome del progetto">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">URL / Dominio Reale</label>
                        <input type="url" name="redirect_url" value="{{ old('redirect_url', $domain->redirect_url) }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-blue-500 text-sm" placeholder="https://example.com">
                    </div>

                    @php
                        $isStandardFolder = in_array($domain->folder_path, $folders);
                        $absolutePath = str_starts_with($domain->folder_path, '/') ? $domain->folder_path : '/var/www/' . $domain->folder_path;
                        $prefilledCustom = $isStandardFolder ? '' : $absolutePath;
                    @endphp

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Cartella sul Server (/var/www/)</label>
                        <select name="folder_path" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-blue-500 text-sm">
                            <option value="">Seleziona cartella...</option>
                            @foreach($folders as $folder)
                                <option value="{{ $folder }}" {{ (old('folder_path', $isStandardFolder ? $domain->folder_path : '') === $folder) ? 'selected' : '' }}>{{ $folder }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Path Globale Custom (Opzionale)</label>
                        <input type="text" name="custom_path" value="{{ old('custom_path', $prefilledCustom) }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-blue-500 font-mono text-sm" placeholder="/var/www/html/mio-progetto">
                        <span class="text-xs text-gray-500 mt-1 block">Ha la precedenza sul selettore cartella se compilato.</span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Stato Operativo</label>
                        <select name="operational_status" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-blue-500 text-sm">
                            <option value="active" {{ old('operational_status', $domain->operational_status ?? 'active') === 'active' ? 'selected' : '' }}>🟢 Attivo (Normale)</option>
                            <option value="maintenance" {{ old('operational_status', $domain->operational_status) === 'maintenance' ? 'selected' : '' }}>🟡 Manutenzione (HTTP 503 SEO-safe)</option>
                            <option value="offline" {{ old('operational_status', $domain->operational_status) === 'offline' ? 'selected' : '' }}>🔴 Offline</option>
                        </select>
                    </div>

                    <div class="flex items-center space-x-3 pt-2">
                        <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $domain->is_active) ? 'checked' : '' }} class="w-4 h-4 rounded bg-gray-900 border-gray-700 text-blue-600 focus:ring-blue-500">
                        <label for="is_active" class="text-sm font-medium text-gray-300">Abilita inoltro click & monitoraggio gateway</label>
                    </div>
                </div>

                <!-- Card Destra — Automazione Git & Sync (Ogni 12h) -->
                <div class="bg-gray-800 rounded-xl p-6 border border-gray-700 shadow-lg space-y-5 flex flex-col justify-between">
                    <div class="space-y-5">
                        <div class="border-b border-gray-700 pb-3 flex items-center justify-between">
                            <h2 class="text-lg font-semibold text-indigo-400 uppercase tracking-wider">Automazione Git & Sync (Ogni 12h)</h2>
                            <span class="px-2 py-0.5 rounded text-xs font-semibold bg-blue-900/60 text-blue-300 border border-blue-700">Cron 12h</span>
                        </div>

                        <div class="flex items-center space-x-3 bg-gray-900 p-4 rounded-lg border border-gray-700">
                            <input type="checkbox" name="auto_git_enabled" id="auto_git_enabled" value="1" {{ old('auto_git_enabled', $domain->auto_git_enabled) ? 'checked' : '' }} class="w-4 h-4 rounded bg-gray-900 border-gray-700 text-blue-600 focus:ring-blue-500">
                            <div>
                                <label for="auto_git_enabled" class="text-sm font-medium text-white block">Abilita Auto-Git (ogni 12 ore)</label>
                                <span class="text-xs text-gray-400">Esegue automaticamente commit e backup sul remote repository configurato.</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">URL Repository Remoto</label>
                            <input type="text" name="git_remote_url" value="{{ old('git_remote_url', $domain->git_remote_url) }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-blue-500 font-mono text-sm" placeholder="git@github.com:username/repo.git o https://...">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Branch di Backup</label>
                            <input type="text" name="git_branch" value="{{ old('git_branch', $domain->git_branch ?? 'auto-backup') }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-white focus:outline-none focus:border-blue-500 font-mono text-sm" placeholder="auto-backup">
                        </div>
                    </div>

                    <!-- Box informativo ultimo sync & commit -->
                    <div class="bg-gray-900/80 rounded-lg p-4 border border-gray-700/80 space-y-2 mt-6">
                        <span class="text-xs font-semibold uppercase tracking-wider text-gray-400 block mb-2">Stato Sincronizzazione Git</span>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-400">Ultimo Sync:</span>
                            <span class="font-mono text-gray-200">{{ $domain->last_synced_at?->format('d/m/Y H:i:s') ?? 'Mai sincronizzato' }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-400">Ultimo Commit:</span>
                            <span class="font-mono text-indigo-300 truncate max-w-[220px]" title="{{ $domain->last_commit_hash ?? 'N/D' }}">{{ $domain->last_commit_hash ?? 'N/D' }}</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Barra Azioni in basso -->
            <div class="bg-gray-800 rounded-xl p-4 border border-gray-700 shadow-lg flex items-center justify-between">
                <a href="{{ route('domains.index') }}" class="px-5 py-2.5 bg-gray-700 hover:bg-gray-600 text-gray-200 rounded-lg font-semibold text-sm transition">
                    Annulla / Torna ai Domini
                </a>
                <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded-lg shadow-lg transition duration-200 text-sm">
                    Salva Configurazione Dominio
                </button>
            </div>
        </form>
    </div>
</body>
</html>
