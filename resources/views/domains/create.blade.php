<!DOCTYPE html>
<html lang="it" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuovo Dominio / Rotta - Observability Gateway</title>
    <script src="/js/tailwindcss.js"></script>
</head>
<body class="bg-gray-900 text-gray-100 font-sans antialiased min-h-screen">
    <div class="max-w-5xl mx-auto px-6 py-8">
        <header class="mb-8 flex justify-between items-center border-b border-gray-800 pb-4">
            <div>
                <h1 class="text-2xl font-bold text-blue-400">Nuovo Dominio / Progetto</h1>
                <p class="text-xs text-gray-400 mt-1">Configura mappatura server, stato operativo e sincronizzazione Git automatica</p>
            </div>
            <a href="{{ route('domains.index') }}" class="bg-gray-800 hover:bg-gray-700 text-gray-200 text-xs font-semibold px-4 py-2 rounded-lg border border-gray-700 transition">
                &larr; Torna alla Lista Domini
            </a>
        </header>

        <form action="{{ route('domains.store') }}" method="POST" class="space-y-6">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Card Identità -->
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 space-y-4">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-blue-400 border-b border-gray-700 pb-2">1. Identità &amp; Cartella Server</h2>
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase mb-1">Nome Descrittivo *</label>
                        <input type="text" name="name" required placeholder="es. Cà Scirocco Bio" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase mb-1">Slug Identificativo *</label>
                        <input type="text" name="slug" required placeholder="es. cascirocco" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase mb-1">URL / Dominio Reale *</label>
                        <input type="url" name="redirect_url" required placeholder="https://cascirocco.bio" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase mb-1">Cartella sul Server *</label>
                        <select name="folder_path" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                            @foreach($folders as $f)
                                <option value="{{ $f }}">{{ $f }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase mb-1">Stato Operativo Iniziale</label>
                        <select name="operational_status" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                            <option value="active">Attivo (Online)</option>
                            <option value="maintenance">Manutenzione (HTTP 503)</option>
                            <option value="offline">Offline (Sospeso)</option>
                        </select>
                    </div>
                </div>

                <!-- Card Git -->
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 space-y-4">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-purple-400 border-b border-gray-700 pb-2">2. Automazione Git &amp; Backup</h2>
                    <label class="flex items-center gap-3 p-3 bg-gray-900/80 border border-gray-700 rounded-lg cursor-pointer">
                        <input type="checkbox" name="auto_git_enabled" value="1" class="rounded bg-gray-950 border-gray-700 text-purple-600">
                        <div>
                            <div class="text-sm font-semibold text-white">Abilita Auto-Git (ogni 12 ore)</div>
                            <div class="text-xs text-gray-400">Esegue commit e push automatico se rileva modifiche</div>
                        </div>
                    </label>
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase mb-1">Git Remote URL (Opzionale)</label>
                        <input type="text" name="git_remote_url" placeholder="https://github.com" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-300 uppercase mb-1">Git Branch di Destinazione</label>
                        <input type="text" name="git_branch" value="main" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white font-mono">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-gray-800">
                <a href="{{ route('domains.index') }}" class="bg-gray-800 hover:bg-gray-700 text-gray-300 text-sm font-semibold px-5 py-2.5 rounded-lg">Annulla</a>
                <button type="submit" class="bg-blue-600 hover:bg-blue-500 text-white text-sm font-bold px-6 py-2.5 rounded-lg shadow">Salva &amp; Attiva Dominio</button>
            </div>
        </form>
    </div>
</body>
</html>
