<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Services;

use App\Domain\Gateway\Models\Domain;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

final class ProjectDocAuditor
{
    public static function resolveProjectPath(Domain $domain): string
    {
        $fp = trim((string)$domain->folder_path);
        if ($fp !== '') {
            if (is_dir($fp)) return $fp;
            if (is_dir('/var/www/' . ltrim($fp, '/'))) return '/var/www/' . ltrim($fp, '/');
            if (is_dir('/var/www/html/' . ltrim($fp, '/'))) return '/var/www/html/' . ltrim($fp, '/');
        }
        return base_path();
    }

    public static function auditFullContext(Domain $domain): array
    {
        $fullPath = self::resolveProjectPath($domain);

        // 1. Leggi tutti i file *.md nella root del progetto
        $rootMarkdowns = [];
        foreach (glob($fullPath . '/*.md') ?: [] as $mdFile) {
            if (is_file($mdFile) && is_readable($mdFile)) {
                $bName = basename($mdFile);
                $raw = (string)file_get_contents($mdFile);
                $rootMarkdowns[$bName] = mb_substr(trim($raw), 0, 2500);
            }
        }

        // 2. Leggi tutte le chiavi del file .env mascherando i segreti
        $envVars = [];
        $envFile = is_file($fullPath . '/.env') ? $fullPath . '/.env' : null;
        if ($envFile && is_readable($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
                [$k, $v] = explode('=', $line, 2);
                $k = trim($k);
                $v = trim($v, "\"' \r\n");
                $isSecret = (bool)preg_match('/(PASSWORD|SECRET|KEY|TOKEN|PASS|PRIVATE|CREDENTIAL)/i', $k);
                $envVars[$k] = $isSecret ? ($v !== '' ? '***CONFIGURATO***' : '(vuoto)') : ($v !== '' ? $v : '(vuoto)');
            }
        }

        // 3. Stack & Dipendenze (composer.json / package.json)
        $composer = is_file($fullPath . '/composer.json') ? (json_decode((string)file_get_contents($fullPath . '/composer.json'), true) ?? []) : [];
        $package = is_file($fullPath . '/package.json') ? (json_decode((string)file_get_contents($fullPath . '/package.json'), true) ?? []) : [];

        // 4. Tabelle dalle migrazioni
        $tables = [];
        foreach (glob($fullPath . '/database/migrations/*.php') ?: [] as $mf) {
            $mTxt = (string)@file_get_contents($mf);
            if (preg_match_all("/Schema::create\(['\"]([a-zA-Z0-9_]+)['\"]/", $mTxt, $m)) {
                foreach ($m[1] as $tbl) $tables[] = $tbl;
            }
        }
        $tables = array_values(array_unique($tables));

        // 5. Rotte & Git
        $routeFiles = array_map('basename', glob($fullPath . '/routes/*.php') ?: []);
        $gitRemote = trim((string)@shell_exec('cd ' . escapeshellarg($fullPath) . ' && git remote get-url origin 2>/dev/null')) ?: 'Non configurato';
        $gitLastCommit = trim((string)@shell_exec('cd ' . escapeshellarg($fullPath) . ' && git log -n 1 --pretty=format:"%h - %s (%ad)" --date=short 2>/dev/null')) ?: 'N/D';

        return [
            'name' => $domain->name,
            'slug' => $domain->slug,
            'url' => $domain->redirect_url ?: 'N/D',
            'full_path' => $fullPath,
            'root_markdowns' => $rootMarkdowns,
            'env_vars' => $envVars,
            'php_require' => $composer['require'] ?? [],
            'npm_deps' => array_merge($package['dependencies'] ?? [], $package['devDependencies'] ?? []),
            'tables' => $tables,
            'route_files' => $routeFiles,
            'git_remote' => $gitRemote,
            'git_last_commit' => $gitLastCommit,
        ];
    }

    public static function syncProgettoMd(Domain $domain, bool $forceOverwrite = false): array
    {
        $ctx = self::auditFullContext($domain);
        $targetFile = $ctx['full_path'] . '/PROGETTO.md';

        if (is_file($targetFile) && !$forceOverwrite) {
            return [
                'status' => 'existing',
                'path' => $targetFile,
                'content' => (string)file_get_contents($targetFile),
            ];
        }

        $mdFilesList = empty($ctx['root_markdowns']) ? 'Nessun .md nella root' : implode(', ', array_keys($ctx['root_markdowns']));
        $tablesList = empty($ctx['tables']) ? 'Nessuna tabella rilevata' : implode(', ', $ctx['tables']);
        $phpDeps = empty($ctx['php_require']) ? 'N/D' : implode(', ', array_keys($ctx['php_require']));
        $npmDeps = empty($ctx['npm_deps']) ? 'N/D' : implode(', ', array_keys($ctx['npm_deps']));

        $envLines = [];
        foreach ($ctx['env_vars'] as $k => $v) {
            $envLines[] = "- `{$k}` = `{$v}`";
        }
        $envSection = empty($envLines) ? "- Nessun file `.env` rilevato." : implode("\n", $envLines);

        $rootMdContext = '';
        foreach ($ctx['root_markdowns'] as $fn => $body) {
            if ($fn === 'PROGETTO.md') continue;
            $rootMdContext .= "\n### File {$fn}:\n{$body}\n";
        }

        $aiSummary = null;
        $ollamaUrl = rtrim((string)config('services.ollama.url', 'http://192.168.178.186:11434'), '/');
        try {
            $prompt = "Sei un Principal Software Architect. Sulla base SOLO di questi fatti reali del progetto '{$ctx['name']}' (URL: {$ctx['url']}, Tabelle: {$tablesList}, Dipendenze PHP: {$phpDeps}, File MD nella root: {$mdFilesList}) e del contesto dei markdown esistenti:\n{$rootMdContext}\nScrivi in italiano due brevi paragrafi seri e precisi (zero invenzioni):\n1) Panoramica Commerciale & Obiettivi del Progetto\n2) Architettura Tecnica & Flusso Dati.";
            $resp = Http::connectTimeout(3)->timeout(18)->post($ollamaUrl . '/api/generate', [
                'model' => config('services.ollama.model', 'qwen2.5-coder:3b'),
                'prompt' => $prompt,
                'stream' => false,
            ]);
            if ($resp->successful() && !empty($resp->json('response'))) {
                $aiSummary = trim((string)$resp->json('response'));
            }
        } catch (\Throwable) {
        }

        if (!$aiSummary) {
            $aiSummary = "### 1. Panoramica Commerciale & Obiettivi\nIl progetto **{$ctx['name']}** (`{$ctx['url']}`) è una piattaforma digitale gestita nell'ecosistema Observability Gateway, progettata per garantire affidabilità operativa, tracciamento analitico e qualità del servizio.\n\n### 2. Architettura Tecnica & Flusso Dati\nApplicazione ospitata in `{$ctx['full_path']}`, basata su stack **{$phpDeps}** e frontend **{$npmDeps}**, con persistenza dati strutturata e monitoraggio continuo.";
        }

        $content = "# PROGETTO: {$ctx['name']}\n\n"
            . "- **Slug Gateway:** `/t/{$ctx['slug']}`\n"
            . "- **URL Pubblico:** {$ctx['url']}\n"
            . "- **Percorso Server:** `{$ctx['full_path']}`\n"
            . "- **Repository Git:** `{$ctx['git_remote']}` (Ultimo commit: `{$ctx['git_last_commit']}`)\n"
            . "- **Documenti Root Rilevati:** {$mdFilesList}\n\n"
            . "## Sintesi Esecutiva & Tecnica\n{$aiSummary}\n\n"
            . "## Stack & Dipendenze Reali\n"
            . "- **Composer (PHP):** {$phpDeps}\n"
            . "- **NPM / Frontend:** {$npmDeps}\n"
            . "- **File Rotte:** " . (empty($ctx['route_files']) ? 'N/D' : implode(', ', $ctx['route_files'])) . "\n\n"
            . "## Schema Database (Tabelle Rilevate dalle Migrazioni)\n"
            . "- {$tablesList}\n\n"
            . "## Variabili d'Ambiente (.env Censite)\n{$envSection}\n";

        @file_put_contents($targetFile, $content);

        return [
            'status' => 'generated',
            'path' => $targetFile,
            'content' => $content,
        ];
    }

    public static function generateTechnicalManual(Domain $domain): array
    {
        $sync = self::syncProgettoMd($domain, false);
        $ctx = self::auditFullContext($domain);
        $fullPath = $ctx['full_path'];

        $docsDir = $fullPath . '/docs';
        if (!is_dir($docsDir)) @mkdir($docsDir, 0775, true);
        $mdRelPath = 'docs/TECHNICAL_MANUAL.md';
        @file_put_contents($fullPath . '/' . $mdRelPath, $sync['content']);

        // Cerca logo
        $logoBase64 = null;
        foreach (['public/logo.png', 'public/logo.jpg', 'public/images/logo.png', 'public/img/logo.png', 'public/assets/logo.png'] as $rel) {
            $lp = $fullPath . '/' . $rel;
            if (is_file($lp)) {
                $mime = str_ends_with(strtolower($lp), '.png') ? 'image/png' : 'image/jpeg';
                $logoBase64 = 'data:' . $mime . ';base64,' . base64_encode((string)file_get_contents($lp));
                break;
            }
        }

        $envHtml = '<ul style="font-family:monospace;font-size:10px;">';
        foreach ($ctx['env_vars'] as $k => $v) {
            $envHtml .= '<li><strong>' . htmlspecialchars($k) . '</strong> = ' . htmlspecialchars($v) . '</li>';
        }
        $envHtml .= '</ul>';
        if (empty($ctx['env_vars'])) $envHtml = '<p>Nessun file .env presente nella cartella progetto.</p>';

        $rootMdHtml = '';
        foreach ($ctx['root_markdowns'] as $fn => $body) {
            $rootMdHtml .= '<p><strong>' . htmlspecialchars($fn) . ':</strong> ' . nl2br(htmlspecialchars(mb_substr($body, 0, 700))) . '</p>';
        }
        if ($rootMdHtml === '') $rootMdHtml = '<p>Nessun file Markdown rilevato nella root.</p>';

        $sections = [
            ['title' => '1. Architettura, Repository & Percorsi Server', 'content' => '<p><strong>Percorso:</strong> <code>' . htmlspecialchars($fullPath) . '</code><br><strong>URL:</strong> ' . htmlspecialchars($ctx['url']) . '<br><strong>Git Origin:</strong> <code>' . htmlspecialchars($ctx['git_remote']) . '</code><br><strong>Ultimo Commit:</strong> <code>' . htmlspecialchars($ctx['git_last_commit']) . '</code></p>'],
            ['title' => '2. Stack Tecnologico, Dipendenze & Rotte', 'content' => '<p><strong>Composer (PHP):</strong> ' . htmlspecialchars(implode(', ', array_keys($ctx['php_require'])) ?: 'N/D') . '<br><strong>NPM / Frontend:</strong> ' . htmlspecialchars(implode(', ', array_keys($ctx['npm_deps'])) ?: 'N/D') . '<br><strong>File Rotte:</strong> ' . htmlspecialchars(implode(', ', $ctx['route_files']) ?: 'N/D') . '</p>'],
            ['title' => '3. Schema Database (Tabelle Migrazioni)', 'content' => '<p>' . htmlspecialchars(implode(', ', $ctx['tables']) ?: 'Nessuna tabella rilevata dalle migrazioni.') . '</p>'],
            ['title' => '4. Variabili d\'Ambiente (.env Censite)', 'content' => $envHtml],
            ['title' => '5. Contesto Documentale Root (*.md)', 'content' => $rootMdHtml],
        ];

        $pdf = Pdf::loadView('pdf.project_dossier', [
            'domain' => $domain,
            'language' => 'it',
            'logoBase64' => $logoBase64,
            'diagramBase64' => null,
            'missionText' => null,
            'title' => 'MANUALE TECNICO SVILUPPATORI: ' . $ctx['name'],
            'summaryPitch' => 'Specifiche tecniche, variabili d\'ambiente (.env), schema database e architettura reale del progetto ' . $ctx['name'] . '.',
            'sections' => $sections,
            'author' => config('services.author', 'Observability Gateway'),
            'generatedAt' => date('d/m/Y H:i'),
        ]);

        $pdfContent = $pdf->output();
        $storageDir = 'showcase-docs/' . $domain->slug;
        Storage::disk('public')->makeDirectory($storageDir);
        $pdfRel = $storageDir . '/' . $domain->slug . '_technical.pdf';
        Storage::disk('public')->put($pdfRel, $pdfContent);

        return [
            'md_path' => $mdRelPath,
            'pdf_url' => asset('storage/' . $pdfRel),
            'pdf_storage_path' => 'storage/' . $pdfRel,
            'progetto_md' => $sync['content'],
        ];
    }
}
