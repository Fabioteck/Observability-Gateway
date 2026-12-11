<!DOCTYPE html>
<html lang="it" class="h-full bg-slate-950">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $domain->name }} - Stato del Servizio</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="h-full flex flex-col justify-between items-center text-slate-100 font-sans p-6">
    <header class="w-full max-w-xl text-center pt-8">
        <span class="text-xs uppercase tracking-widest text-slate-500">Observability Gateway</span>
    </header>

    <main class="w-full max-w-xl bg-slate-900 border border-slate-800 rounded-2xl p-8 shadow-2xl text-center space-y-6">
        @if(isset($domain->operational_status) && $domain->operational_status === 'maintenance')
            <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse mr-2"></span>
                Manutenzione Programmata
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Stiamo aggiornando {{ $domain->name }}</h1>
            <p class="text-slate-400 text-sm sm:text-base leading-relaxed">
                Il servizio tornerà online a breve. Grazie per la pazienza.
            </p>
        @else
            <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                <span class="w-2 h-2 rounded-full bg-slate-400 mr-2"></span>
                Servizio Sospeso
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">{{ $domain->name }} temporaneamente non disponibile</h1>
            <p class="text-slate-400 text-sm sm:text-base leading-relaxed">
                Questo servizio è stato sospeso dall'amministratore.
            </p>
        @endif

        <div class="pt-4 border-t border-slate-800/80 flex justify-center items-center text-xs text-slate-500 space-x-2">
            <span>Dominio: <strong class="text-slate-300">{{ $domain->domain }}</strong></span>
        </div>
    </main>

    <footer class="w-full max-w-xl text-center pb-6 text-xs text-slate-600">
        Gestito da Observability Gateway
    </footer>
</body>
</html>
