<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Support;

use App\Domain\Gateway\Models\Domain;
use App\Domain\Gateway\Models\WorkSession;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class WorkSessionHelper
{
    public static function createAndExport(array $data, bool $gitPushed, bool $aiAssisted, bool $pushNow = false): WorkSession
    {
        $now = now()->timezone('Europe/Rome');
        $italianLabel = self::formatItalianDateTime($now);
        $slugDate = self::buildItalianSlug($now);
        $filename = $now->format('Y-m-d_H-i') . '__' . $slugDate . '.md';

        $dir = base_path('docs/sessioni');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (file_exists($dir . '/' . $filename)) {
            $filename = $now->format('Y-m-d_H-i-s') . '__' . $slugDate . '.md';
        }

        $snap = self::captureLiveSnapshot();
        $domain = !empty($data['domain_id']) ? Domain::find((int)$data['domain_id']) : null;
        $commitHash = trim((string)@shell_exec('cd ' . escapeshellarg(base_path()) . ' && git rev-parse --short HEAD 2>/dev/null')) ?: null;

        $session = WorkSession::create([
            'domain_id' => $domain?->id,
            'title' => $data['title'],
            'italian_label' => $italianLabel,
            'markdown_filename' => $filename,
            'category' => $data['category'],
            'done_summary' => $data['done_summary'],
            'todo_summary' => $data['todo_summary'] ?? null,
            'architectural_notes' => $data['architectural_notes'] ?? null,
            'git_pushed' => $gitPushed,
            'git_commit_hash' => $commitHash,
            'ai_assisted' => $aiAssisted,
            'human_visits_snapshot' => $snap['human_visits'],
            'human_today_snapshot' => $snap['human_today'],
            'bot_visits_snapshot' => $snap['bot_visits'],
            'active_domains_snapshot' => $snap['active_domains'],
            'disk_usage_snapshot' => $snap['disk_usage'],
            'metrics_payload' => $snap,
        ]);

        file_put_contents($dir . '/' . $filename, self::renderMarkdownFile($session, $domain));

        if ($pushNow) {
            $repo = escapeshellarg(base_path());
            $msg = escapeshellarg("docs(session): {$italianLabel} - {$session->title}");
            @shell_exec("cd {$repo} && git add docs/sessioni/{$filename} && git commit -m {$msg} 2>&1 && git push 2>&1");
            $newHash = trim((string)@shell_exec("cd {$repo} && git rev-parse --short HEAD 2>/dev/null")) ?: $commitHash;
            $session->update(['git_pushed' => true, 'git_commit_hash' => $newHash]);
        }

        return $session;
    }

    public static function generateAiDraft(): array
    {
        $repo = escapeshellarg(base_path());
        $gitLog = trim((string)@shell_exec("cd {$repo} && git log -n 8 --pretty=format:'- %h %s' 2>/dev/null"));
        $ollamaUrl = rtrim((string)config('services.ollama.url', 'http://192.168.178.186:11434'), '/');

        try {
            $prompt = "Sintetizza in italiano in punti elenco chiari il lavoro tecnico svolto da questi commit Git:\n" . $gitLog;
            $resp = Http::timeout(12)->post($ollamaUrl . '/api/generate', [
                'model' => 'qwen2.5-coder:3b',
                'prompt' => $prompt,
                'stream' => false,
            ]);
            if ($resp->successful() && !empty($resp->json('response'))) {
                return ['status' => 'ok', 'draft' => trim((string)$resp->json('response'))];
            }
        } catch (\Throwable) {
        }

        $fallback = $gitLog !== '' ? "Attività rilevate dagli ultimi commit Git:\n" . $gitLog : "Descrivi i task completati in questa sessione.";
        return ['status' => 'fallback', 'draft' => $fallback];
    }

    public static function captureLiveSnapshot(): array
    {
        $humanVisits = DB::table('gateway_clicks')->where('is_bot', false)->count();
        $humanToday = DB::table('gateway_clicks')->where('is_bot', false)->whereDate('created_at', today())->count();
        $botVisits = DB::table('gateway_clicks')->where('is_bot', true)->count();
        $activeDomains = Domain::where('is_active', true)->count();
        $dTot = @disk_total_space('/') ?: 1;
        $dFree = @disk_free_space('/') ?: 0;
        $diskPct = round((($dTot - $dFree) / $dTot) * 100, 1);
        $geo = DB::table('gateway_clicks')->where('is_bot', false)->whereNotNull('continent')->select('continent', DB::raw('count(*) as cnt'))->groupBy('continent')->pluck('cnt', 'continent')->toArray();
        $sslReport = Cache::get('gateway:ssl_report', []);

        return [
            'captured_at' => now()->timezone('Europe/Rome')->toIso8601String(),
            'human_visits' => $humanVisits,
            'human_today' => $humanToday,
            'bot_visits' => $botVisits,
            'active_domains' => $activeDomains,
            'disk_usage' => $diskPct,
            'geo_breakdown' => $geo,
            'ssl_checked_count' => is_array($sslReport) ? count($sslReport) : 0,
        ];
    }

    public static function formatItalianDateTime(Carbon $dt): string
    {
        $days = ['Domenica', 'Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì', 'Sabato'];
        $mnths = [1 => 'Gennaio', 'Febbraio', 'Marzo', 'Aprile', 'Maggio', 'Giugno', 'Luglio', 'Agosto', 'Settembre', 'Ottobre', 'Novembre', 'Dicembre'];
        return ($days[$dt->dayOfWeek] ?? '') . ' ' . $dt->day . ' ' . ($mnths[$dt->month] ?? '') . ' ' . $dt->year . ' — ore ' . $dt->format('H:i');
    }

    public static function buildItalianSlug(Carbon $dt): string
    {
        $days = ['domenica', 'lunedi', 'martedi', 'mercoledi', 'giovedi', 'venerdi', 'sabato'];
        $mnths = [1 => 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
        return ($days[$dt->dayOfWeek] ?? 'giorno') . '-' . $dt->day . '-' . ($mnths[$dt->month] ?? 'mese') . '-' . $dt->year . '-ore-' . $dt->format('H-i');
    }

    public static function renderMarkdownFile(WorkSession $s, ?Domain $domain = null): string
    {
        $scope = $domain ? "{$domain->name} (/t/{$domain->slug})" : "Ecosistema Globale (Tutti i Domini)";
        $gitBadge = $s->git_pushed ? "SI (Commit: " . ($s->git_commit_hash ?: 'N/D') . ")" : "NO (Solo locale)";
        $aiBadge = $s->ai_assisted ? "SI" : "NO";
        $todo = trim((string)$s->todo_summary) !== '' ? $s->todo_summary : "- Nessun task in sospeso segnalato.";
        $notes = trim((string)$s->architectural_notes) !== '' ? $s->architectural_notes : "- Nessuna nota tecnica aggiuntiva.";

        return "# Diario Sessione: {$s->italian_label}\n\n"
            . "- **Titolo:** {$s->title}\n"
            . "- **Ambito / Cliente:** {$scope}\n"
            . "- **Categoria:** `{$s->category}`\n"
            . "- **Push su GitHub:** {$gitBadge}\n"
            . "- **Assistenza AI:** {$aiBadge}\n\n"
            . "## Snapshot Metriche al Momento della Sessione\n"
            . "- **Visite Umane Totali:** {$s->human_visits_snapshot}\n"
            . "- **Visite Umane Oggi:** {$s->human_today_snapshot}\n"
            . "- **Bot & Scraper Bloccati:** {$s->bot_visits_snapshot}\n"
            . "- **Domini Attivi:** {$s->active_domains_snapshot}\n"
            . "- **Utilizzo Disco Pi 4:** {$s->disk_usage_snapshot}%\n\n"
            . "## Cosa Abbiamo Fatto (Completato & Verificato)\n{$s->done_summary}\n\n"
            . "## Cosa Resta da Fare (Prossimi Step)\n{$todo}\n\n"
            . "## Note Architetturali & Decisioni Tecniche\n{$notes}\n";
    }
}
