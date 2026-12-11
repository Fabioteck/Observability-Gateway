<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifica Dominio {{ $domain->name }} - Observability Gateway</title>
    <script src="/js/tailwindcss.js"></script>
</head>
<body class="bg-gray-900 text-gray-100 font-sans antialiased min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <header class="mb-8 flex justify-between items-center border-b border-gray-800 pb-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-blue-400">Dettaglio & Modifica Dominio: {{ $domain->name }}</h1>
                <p class="text-sm text-gray-400 mt-1">Aggiornamento configurazione e path del dominio Raspberry Pi</p>
            </div>
            <div class="flex items-center space-x-4">
                <a href="{{ route('domains.index') }}" class="px-4 py-2 bg-gray-800 hover:bg-gray-700 text-gray-200 rounded-lg text-sm font-semibold border border-gray-700 transition">
                    &larr; Torna a Gestione Domini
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

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Riepilogo Stato Dominio -->
            <div class="bg-gray-800 rounded-lg p-6 border border-gray-700 shadow h-fit space-y-4">
                <h2 class="text-xl font-semibold mb-4 text-indigo-400 uppercase tracking-wider">Riepilogo Stato</h2>
                
                <div>
                    <span class="block text-xs uppercase tracking-wider text-gray-400">Slug Gateway</span>
                    <span class="font-mono text-blue-300 font-bold text-lg">/t/{{ $domain->slug }}</span>
                </div>

                <div>
                    <span class="block text-xs uppercase tracking-wider text-gray-400">Path Reale Salvato</span>
                    <span class="font-mono text-indigo-300 text-sm break-all">{{ $domain->folder_path }}</span>
                </div>

                <div>
                    <span class="block text-xs uppercase tracking-wider text-gray-400">Stato Attuale</span>
                    @if($domain->is_active)
                        <span class="inline-block mt-1 px-2.5 py-0.5 rounded text-xs font-semibold bg-green-900/60 text-green-300 border border-green-700">Attivo</span>
                    @else
                        <span class="inline-block mt-1 px-2.5 py-0.5 rounded text-xs font-semibold bg-red-900/60 text-red-300 border border-red-700">Disattivo</span>
                    @endif
                </div>

                <div>
                    <span class="block text-xs uppercase tracking-wider text-gray-400">Creato il</span>
                    <span class="text-sm text-gray-300">{{ $domain->created_at?->format('d/m/Y H:i') ?? 'N/D' }}</span>
                </div>

                <div>
                    <span class="block text-xs uppercase tracking-wider text-gray-400">Ultimo Aggiornamento</span>
                    <span class="text-sm text-gray-300">{{ $domain->updated_at?->format('d/m/Y H:i') ?? 'N/D' }}</span>
                </div>

                @if(isset($domain->clicks_count))
                <div>
                    <span class="block text-xs uppercase tracking-wider text-gray-400">Conteggio Click</span>
                    <span class="text-sm font-semibold text-blue-300">{{ $domain->clicks_count }}</span>
                </div>
                @endif
            </div>

            <!-- Form Modifica Dominio -->
            <div class="lg:col-span-2 bg-gray-800 rounded-lg p-6 border border-gray-700 shadow">
                <h2 class="text-xl font-semibold mb-4 text-indigo-400 uppercase tracking-wider">Modifica Configurazione</h2>
                <form action="{{ route('domains.update', $domain->id) }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Slug (es. app-1)</label>
                        <input type="text" name="slug" value="{{ old('slug', $domain->slug) }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-gray-100 focus:outline-none focus:border-blue-500 font-mono text-sm" placeholder="mio-dominio">
                        <span class="text-xs text-gray-500 mt-1 block">Accessibile via /t/{slug}</span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Nome Descrittivo</label>
                        <input type="text" name="name" value="{{ old('name', $domain->name) }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-gray-100 focus:outline-none focus:border-blue-500 text-sm" placeholder="Mio Portale SaaS">
                    </div>

                    @php
                        $isStandardFolder = in_array($domain->folder_path, $folders);
                        $absolutePath = str_starts_with($domain->folder_path, '/') ? $domain->folder_path : '/var/www/' . $domain->folder_path;
                        $prefilledCustom = $isStandardFolder ? '' : $absolutePath;
                    @endphp

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Cartella Reale (/var/www/)</label>
                        <select name="folder_path" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-gray-100 focus:outline-none focus:border-blue-500 text-sm">
                            <option value="">Seleziona cartella ricorsiva...</option>
                            @foreach($folders as $folder)
                                <option value="{{ $folder }}" {{ (old('folder_path', $isStandardFolder ? $domain->folder_path : '') === $folder) ? 'selected' : '' }}>{{ $folder }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">Path Globale Custom (Opzionale)</label>
                        <input type="text" name="custom_path" value="{{ old('custom_path', $prefilledCustom) }}" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-gray-100 focus:outline-none focus:border-blue-500 font-mono text-sm" placeholder="/var/www/html/progetto-custom">
                        <span class="text-xs text-gray-500 mt-1 block">Se compilato, ha la precedenza sulla selezione della cartella.</span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-300 mb-1">URL di Redirect Destinazione</label>
                        <input type="url" name="redirect_url" value="{{ old('redirect_url', $domain->redirect_url) }}" required class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-gray-100 focus:outline-none focus:border-blue-500 text-sm" placeholder="https://example.com">
                    </div>

                    <div class="flex items-center space-x-2 pt-2">
                        <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $domain->is_active) ? 'checked' : '' }} class="rounded bg-gray-900 border-gray-700 text-blue-500 focus:ring-0">
                        <label for="is_active" class="text-sm text-gray-300">Dominio Attivo</label>
                    </div>

                    <button type="submit" class="w-full mt-4 bg-blue-600 hover:bg-blue-500 text-white font-semibold py-2 px-4 rounded-lg transition duration-200 text-sm shadow">
                        Salva Modifiche
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
