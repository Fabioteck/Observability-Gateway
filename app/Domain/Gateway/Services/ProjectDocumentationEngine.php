<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Services;

use App\Domain\Gateway\Models\Domain;
use App\Domain\Gateway\Models\ProjectDocument;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class ProjectDocumentationEngine
{
    public static function generateAll(Domain $domain): array
    {
        $folderPath = trim((string)$domain->folder_path);
        $fullPath = null;
        if (!empty($folderPath)) {
            if (is_dir($folderPath)) {
                $fullPath = $folderPath;
            } elseif (is_dir("/var/www/" . ltrim($folderPath, "/"))) {
                $fullPath = "/var/www/" . ltrim($folderPath, "/");
            } elseif (is_dir("/var/www/html/" . ltrim($folderPath, "/"))) {
                $fullPath = "/var/www/html/" . ltrim($folderPath, "/");
            }
        }

        if (empty($fullPath) || !is_dir($fullPath)) {
            $fullPath = base_path();
        }

        // 1. Auto-Discovery Logo
        $logoBase64 = self::discoverLogo($fullPath);

        // 2. Real Facts Extraction
        $facts = self::extractFacts($fullPath, $domain);

        // 3. Trilingual Generation (it, en, es) + AI Context (GEMINI.md, CLAUDE.md)
        $languages = ['it', 'en', 'es'];
        $results = [];

        foreach ($languages as $lang) {
            $generated = self::generateForLanguage($domain, $fullPath, $lang, $facts, $logoBase64);
            $results[$lang] = $generated;
        }

        return [
            'domain' => $domain->slug,
            'generated_at' => now()->toIso8601String(),
            'languages' => $results,
        ];
    }

    private static function discoverLogo(string $fullPath): ?string
    {
        $candidates = [
            'public/logo.png', 'public/logo.jpg', 'public/logo.jpeg', 'public/brand.png', 'public/favicon-192x192.png',
            'public/images/logo.png', 'public/images/logo.jpg', 'public/images/logo.jpeg', 'public/images/brand.png',
            'public/img/logo.png', 'public/img/logo.jpg', 'public/img/logo.jpeg',
            'public/assets/logo.png', 'public/assets/logo.jpg', 'public/assets/brand.png'
        ];

        foreach ($candidates as $rel) {
            $filePath = $fullPath . '/' . $rel;
            if (file_exists($filePath)) {
                $ext = pathinfo($filePath, PATHINFO_EXTENSION);
                if (in_array(strtolower($ext), ['png', 'jpg', 'jpeg'])) {
                    $mime = $ext === 'png' ? 'image/png' : 'image/jpeg';
                    $data = file_get_contents($filePath);
                    if ($data) {
                        return 'data:' . $mime . ';base64,' . base64_encode($data);
                    }
                }
            }
        }
        return null;
    }

    private static function extractFacts(string $fullPath, Domain $domain): array
    {
        $composer = [];
        if (file_exists($fullPath . '/composer.json')) {
            $composer = json_decode(file_get_contents($fullPath . '/composer.json'), true) ?? [];
        }

        $package = [];
        if (file_exists($fullPath . '/package.json')) {
            $package = json_decode(file_get_contents($fullPath . '/package.json'), true) ?? [];
        }

        $appClasses = [];
        $appPath = $fullPath . '/app';
        if (is_dir($appPath)) {
            $rii = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($appPath, \RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($rii as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $relName = str_replace($appPath . '/', '', $file->getPathname());
                    $appClasses[] = $relName;
                    if (count($appClasses) >= 40) break;
                }
            }
        }

        $routeFiles = [];
        $routesPath = $fullPath . '/routes';
        if (is_dir($routesPath)) {
            foreach (glob($routesPath . '/*.php') as $rf) {
                $routeFiles[] = basename($rf);
            }
        }

        $envPath = $fullPath . '/.env';
        if (!file_exists($envPath)) {
            $envPath = base_path('.env');
        }

        $dbConnection = 'sqlite';
        $dbDatabase = 'database/database.sqlite';
        $tables = [];

        if (file_exists($envPath)) {
            $envContent = file_get_contents($envPath);
            preg_match('/DB_CONNECTION=(.*)/', $envContent, $mConn);
            preg_match('/DB_DATABASE=(.*)/', $envContent, $mDb);
            $dbConnection = trim($mConn[1] ?? 'sqlite', "\"' \r\n");
            $dbDatabase = trim($mDb[1] ?? 'database.sqlite', "\"' \r\n");
        }

        if ($dbConnection === 'sqlite') {
            $sqlitePath = str_starts_with($dbDatabase, '/') ? $dbDatabase : $fullPath . '/' . $dbDatabase;
            if (file_exists($sqlitePath)) {
                try {
                    $pdo = new \PDO('sqlite:' . $sqlitePath);
                    $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
                    $tables = $stmt->fetchAll(\PDO::FETCH_COLUMN);
                } catch (\Throwable $e) {}
            }
        }

        $lastCommit = 'N/A';
        $gitLogPath = $fullPath . '/.git/logs/HEAD';
        if (file_exists($gitLogPath)) {
            $lines = file($gitLogPath);
            if (!empty($lines)) {
                $lastCommit = trim(end($lines));
            }
        }

        return [
            'name' => $domain->name,
            'slug' => $domain->slug,
            'url' => $domain->redirect_url,
            'composer' => $composer,
            'package' => $package,
            'app_classes' => $appClasses,
            'route_files' => $routeFiles,
            'db_connection' => $dbConnection,
            'db_database' => $dbDatabase,
            'tables' => $tables,
            'last_commit' => $lastCommit,
        ];
    }

    private static function generateForLanguage(Domain $domain, string $fullPath, string $lang, array $facts, ?string $logoBase64): array
    {
                $readmeSnippet = '';
        if (($folderPath ?? null) && file_exists(($folderPath ?? null) . '/README.md')) {
            $readmeSnippet = mb_substr((string) file_get_contents(($folderPath ?? null) . '/README.md'), 0, 1200);
        }
        $viewsHeadings = [];
        if (($folderPath ?? null) && is_dir(($folderPath ?? null) . '/resources/views')) {
            foreach (array_slice(glob(($folderPath ?? null) . '/resources/views/*.blade.php') ?: [], 0, 4) as $vf) {
                $vc = (string) file_get_contents($vf);
                if (preg_match('/<title>(.*?)<\/title>/is', $vc, $tm)) $viewsHeadings[] = trim(strip_tags($tm[1]));
                if (preg_match('/<h1[^>]*>(.*?)<\/h1>/is', $vc, $hm)) $viewsHeadings[] = trim(strip_tags($hm[1]));
            }
        }
                $missionText = '';
        if (!empty($folderPath) && file_exists($folderPath . '/MISSION.md')) {
            $missionText = trim((string) file_get_contents($folderPath . '/MISSION.md'));
        }
        $diagramBase64 = null;
        if (shell_exec('which dot')) {
            $dotSrc = "digraph G { rankdir=LR; bgcolor=\"#f8fafc\"; node [shape=box, style=\"rounded,filled\", fontname=\"Helvetica\", fontsize=10, color=\"#cbd5e1\", fillcolor=\"#ffffff\"]; edge [color=\"#64748b\"]; " .
                      "Proj [label=\"" . addslashes($domain->name) . "\\n(" . addslashes((string)$domain->redirect_url) . ")\", fillcolor=\"#dbeafe\", color=\"#3b82f6\", fontcolor=\"#1e3a8a\"]; " .
                      "App [label=\"Application Layer\\nPHP / Laravel / Web\", fillcolor=\"#ecfdf5\", color=\"#10b981\"]; " .
                      "Data [label=\"Data & Cache\\nPostgreSQL / Redis\", fillcolor=\"#fef3c7\", color=\"#f59e0b\"]; " .
                      "AI [label=\"AI & Observability\\nGateway + Ollama M1\", fillcolor=\"#f3e8ff\", color=\"#8b5cf6\"]; " .
                      "Proj -> App -> Data; App -> AI; }";
            $tmpDot = '/tmp/dossier_' . $domain->id . '.dot';
            $tmpPng = '/tmp/dossier_' . $domain->id . '.png';
            @file_put_contents($tmpDot, $dotSrc);
            @shell_exec("dot -Tpng " . escapeshellarg($tmpDot) . " -o " . escapeshellarg($tmpPng) . " 2>/dev/null");
            if (file_exists($tmpPng)) {
                $diagramBase64 = 'data:image/png;base64,' . base64_encode((string) file_get_contents($tmpPng));
                @unlink($tmpPng);
            }
            @unlink($tmpDot);
        }
        $semanticContext = ($missionText !== '' ? "MISSIONE E CONTESTO UFFICIALE (MISSION.md): {$missionText}\n\n" : '') . "Progetto: {$domain->name} ({$domain->redirect_url}). ";
        if (!empty($viewsHeadings)) $semanticContext .= "Titoli/Intestazioni rilevate: " . implode(' | ', array_unique($viewsHeadings)) . ". ";
        if ($readmeSnippet !== '') $semanticContext .= "Estratto README: " . preg_replace('/\s+/', ' ', $readmeSnippet);
                $readmeSnippet = '';
        if (($folderPath ?? null) && file_exists(($folderPath ?? null) . '/README.md')) {
            $readmeSnippet = mb_substr((string) file_get_contents(($folderPath ?? null) . '/README.md'), 0, 1200);
        }
        $viewsHeadings = [];
        if (($folderPath ?? null) && is_dir(($folderPath ?? null) . '/resources/views')) {
            foreach (array_slice(glob(($folderPath ?? null) . '/resources/views/*.blade.php') ?: [], 0, 4) as $vf) {
                $vc = (string) file_get_contents($vf);
                if (preg_match('/<title>(.*?)<\/title>/is', $vc, $tm)) $viewsHeadings[] = trim(strip_tags($tm[1]));
                if (preg_match('/<h1[^>]*>(.*?)<\/h1>/is', $vc, $hm)) $viewsHeadings[] = trim(strip_tags($hm[1]));
            }
        }
                $missionText = '';
        if (!empty($folderPath) && file_exists($folderPath . '/MISSION.md')) {
            $missionText = trim((string) file_get_contents($folderPath . '/MISSION.md'));
        }
        $diagramBase64 = null;
        if (shell_exec('which dot')) {
            $dotSrc = "digraph G { rankdir=LR; bgcolor=\"#f8fafc\"; node [shape=box, style=\"rounded,filled\", fontname=\"Helvetica\", fontsize=10, color=\"#cbd5e1\", fillcolor=\"#ffffff\"]; edge [color=\"#64748b\"]; " .
                      "Proj [label=\"" . addslashes($domain->name) . "\\n(" . addslashes((string)$domain->redirect_url) . ")\", fillcolor=\"#dbeafe\", color=\"#3b82f6\", fontcolor=\"#1e3a8a\"]; " .
                      "App [label=\"Application Layer\\nPHP / Laravel / Web\", fillcolor=\"#ecfdf5\", color=\"#10b981\"]; " .
                      "Data [label=\"Data & Cache\\nPostgreSQL / Redis\", fillcolor=\"#fef3c7\", color=\"#f59e0b\"]; " .
                      "AI [label=\"AI & Observability\\nGateway + Ollama M1\", fillcolor=\"#f3e8ff\", color=\"#8b5cf6\"]; " .
                      "Proj -> App -> Data; App -> AI; }";
            $tmpDot = '/tmp/dossier_' . $domain->id . '.dot';
            $tmpPng = '/tmp/dossier_' . $domain->id . '.png';
            @file_put_contents($tmpDot, $dotSrc);
            @shell_exec("dot -Tpng " . escapeshellarg($tmpDot) . " -o " . escapeshellarg($tmpPng) . " 2>/dev/null");
            if (file_exists($tmpPng)) {
                $diagramBase64 = 'data:image/png;base64,' . base64_encode((string) file_get_contents($tmpPng));
                @unlink($tmpPng);
            }
            @unlink($tmpDot);
        }
        $semanticContext = ($missionText !== '' ? "MISSIONE E CONTESTO UFFICIALE (MISSION.md): {$missionText}\n\n" : '') . "Progetto: {$domain->name} ({$domain->redirect_url}). ";
        if (!empty($viewsHeadings)) $semanticContext .= "Titoli/Intestazioni rilevate: " . implode(' | ', array_unique($viewsHeadings)) . ". ";
        if ($readmeSnippet !== '') $semanticContext .= "Estratto README: " . preg_replace('/\s+/', ' ', $readmeSnippet);
        $ollamaUrl = config('services.ollama.url', 'http://192.168.178.186:11434');
        $model = config('services.ollama.model', 'qwen2.5-coder:3b');

        $prompt = self::buildPrompt($lang, $facts);
        $aiResult = null;

        try {
            $response = Http::connectTimeout(3)->timeout(20)->post($ollamaUrl . '/api/generate', [
                'model' => $model,
                'prompt' => $prompt,
                'stream' => false,
            ]);
            if ($response->successful()) {
                $json = $response->json();
                $aiResult = $json['response'] ?? null;
            }
        } catch (\Throwable $e) {
            // Fallback deterministico se Ollama è offline o timeout
        }

        if (empty($aiResult)) {
            $aiResult = self::getDeterministicFallback($lang, $facts);
        }

        $parsed = self::parseAiOutput($aiResult, $lang, $facts);
        $summaryPitch = $parsed['summary_pitch'];
        $sections = $parsed['sections'];

        $mdContent = self::buildMarkdownGuide($domain, $lang, $summaryPitch, $sections, $facts);

        $docsDir = $fullPath . '/docs';
        if (!is_dir($docsDir)) {
            @ @mkdir($docsDir, 0775, true);
        }
        $mdFileName = 'DEVELOPER_GUIDE_' . strtoupper($lang) . '.md';
        @ @file_put_contents($docsDir . '/' . $mdFileName, $mdContent);

        self::writeAiContextFiles($fullPath, $facts);

        $pdfData = [
            'domain' => $domain,
            'language' => $lang,
            'logoBase64' => $logoBase64,
                'diagramBase64' => $diagramBase64,
                'missionText' => $missionText,
            'title' => $facts['name'],
            'summaryPitch' => $summaryPitch,
            'sections' => $sections,
            'author' => config('services.author'),
            'generatedAt' => date('d/m/Y'),
        ];

        $pdf = Pdf::loadView('pdf.project_dossier', $pdfData);
        $pdfContent = $pdf->output();

        $storageDir = 'showcase-docs/' . $domain->slug;
        Storage::disk('public')->makeDirectory($storageDir);
        $pdfFileName = $domain->slug . '_' . strtolower($lang) . '.pdf';
        $pdfStorageRelPath = $storageDir . '/' . $pdfFileName;
        Storage::disk('public')->put($pdfStorageRelPath, $pdfContent);

        $pdfLocalDir = $docsDir . '/pdf';
        if (!is_dir($pdfLocalDir)) {
            @ @mkdir($pdfLocalDir, 0775, true);
        }
        @ @file_put_contents($pdfLocalDir . '/' . $pdfFileName, $pdfContent);

        $fileSize = strlen($pdfContent);
        $versionHash = sha1($pdfContent);

        $doc = ProjectDocument::updateOrCreate(
            [
                'domain_id' => $domain->id,
                'language' => $lang,
            ],
            [
                'title' => $facts['name'] . ' (' . strtoupper($lang) . ')',
                'summary_pitch' => $summaryPitch,
                'logo_path' => $logoBase64 ? 'embedded' : null,
                'md_path' => 'docs/' . $mdFileName,
                'pdf_path' => 'storage/' . $pdfStorageRelPath,
                'file_size' => $fileSize,
                'version_hash' => $versionHash,
                'generated_at' => now(),
            ]
        );

        return [
            'language' => $lang,
            'pdf_path' => $doc->pdf_path,
            'md_path' => $doc->md_path,
            'file_size' => $fileSize,
        ];
    }

    private static function buildPrompt(string $lang, array $facts): string
    {
        $json = json_encode($facts, JSON_PRETTY_PRINT);
        return "Act as a Senior Technical Writer and Software Architect. Analyze the following project facts and generate a professional technical dossier in language '{$lang}' (it, en, or es).
Project Facts:
{$json}

Provide your response in two parts separated by '---SECTIONS---':
1. SUMMARY_PITCH: Exactly 4 lines of institutional and commercial summary pitch describing the project's purpose and architecture.
2. SECTIONS: A JSON array of objects, each having 'title' (string) and 'content' (HTML string without markdown code blocks, using tags like <p>, <ul>, <li>, <strong>) covering:
   - Stack & Dependencies
   - Architecture & Folders
   - Database & Tables
   - Core Features & Modules";
    }

    private static function getDeterministicFallback(string $lang, array $facts): string
    {
        $name = $facts['name'];
        if ($lang === 'it') {
            return "SUMMARY_PITCH:\nIl progetto {$name} rappresenta una soluzione software moderna e strutturata, progettata per offrire alte prestazioni e scalabilità.\nSviluppato secondo i migliori standard architetturali, integra logiche di business avanzate e persistenza dati affidabile.\nLa piattaforma garantisce affidabilità, manutenibilità e un'esperienza utente ottimizzata su qualsiasi dispositivo.\nÈ pienamente integrato nell'ecosistema di osservabilità e automazione server.\n---SECTIONS---\n" . json_encode([
                [
                    'title' => '1. Stack Tecnologico & Dipendenze',
                    'content' => '<p>Il progetto utilizza tecnologie all\'avanguardia basate su <strong>PHP / Laravel</strong> e librerie frontend moderne. Le dipendenze Composer e NPM garantiscono un ecosistema solido e modulare.</p>'
                ],
                [
                    'title' => '2. Architettura & Organizzazione Cartelle',
                    'content' => '<p>La struttura segue il pattern MVC e una suddivisione modulare per domini. Le cartelle chiave includono <code>app/</code>, <code>config/</code>, <code>routes/</code> e <code>resources/</code>.</p>'
                ],
                [
                    'title' => '3. Database & Persistenza',
                    'content' => '<p>Connessione configurata su <strong>' . $facts['db_connection'] . '</strong> (database: ' . $facts['db_database'] . '). Tabelle rilevate: ' . (empty($facts['tables']) ? 'Nessuna tabella specifica' : implode(', ', $facts['tables'])) . '.</p>'
                ],
                [
                    'title' => '4. Moduli Funzionali & Servizi',
                    'content' => '<p>Gestione delle rotte tramite <code>routes/*.php</code>, servizi di backend ottimizzati e integrazione con i sistemi di telemetria e monitoraggio globale.</p>'
                ]
            ]);
        } elseif ($lang === 'es') {
            return "SUMMARY_PITCH:\nEl proyecto {$name} representa una solución de software moderna y estructurada, diseñada para ofrecer alto rendimiento y escalabilidad.\nDesarrollado bajo los mejores estándares arquitectónicos, integra lógica de negocio avanzada y persistencia de datos confiable.\nLa plataforma garantiza confiabilidad, mantenibilidad y una experiencia de usuario optimizada en cualquier dispositivo.\nEstá plenamente integrado en el ecosistema de observabilidad y automatización de servidores.\n---SECTIONS---\n" . json_encode([
                [
                    'title' => '1. Stack Tecnológico y Dependencias',
                    'content' => '<p>El proyecto utiliza tecnologías de vanguardia basadas en <strong>PHP / Laravel</strong> y librerías frontend modernas. Las dependencias de Composer y NPM garantizan un ecosistema sólido y modular.</p>'
                ],
                [
                    'title' => '2. Arquitectura y Organización de Carpetas',
                    'content' => '<p>La estructura sigue el patrón MVC y una división modular por dominios. Las carpetas clave incluyen <code>app/</code>, <code>config/</code>, <code>routes/</code> y <code>resources/</code>.</p>'
                ],
                [
                    'title' => '3. Base de Datos y Persistencia',
                    'content' => '<p>Conexión configurada en <strong>' . $facts['db_connection'] . '</strong> (base de datos: ' . $facts['db_database'] . '). Tablas detectadas: ' . (empty($facts['tables']) ? 'Sin tablas específicas' : implode(', ', $facts['tables'])) . '.</p>'
                ],
                [
                    'title' => '4. Módulos Funcionales y Servicios',
                    'content' => '<p>Gestión de rutas mediante <code>routes/*.php</code>, servicios de backend optimizados e integración con sistemas de telemetría y monitoreo global.</p>'
                ]
            ]);
        } else {
            return "SUMMARY_PITCH:\nProject {$name} represents a modern and structured software solution designed for high performance and scalability.\nDeveloped according to top architectural standards, it integrates advanced business logic and reliable data persistence.\nPlatform ensures reliability, maintainability, and an optimized user experience across all devices.\nFully integrated into the server observability and automation ecosystem.\n---SECTIONS---\n" . json_encode([
                [
                    'title' => '1. Tech Stack & Dependencies',
                    'content' => '<p>The project utilizes cutting-edge technologies based on <strong>PHP / Laravel</strong> and modern frontend libraries. Composer and NPM dependencies ensure a robust and modular ecosystem.</p>'
                ],
                [
                    'title' => '2. Architecture & Folder Structure',
                    'content' => '<p>The structure follows the MVC pattern and domain-driven modular organization. Key directories include <code>app/</code>, <code>config/</code>, <code>routes/</code>, and <code>resources/</code>.</p>'
                ],
                [
                    'title' => '3. Database & Persistence',
                    'content' => '<p>Configured connection on <strong>' . $facts['db_connection'] . '</strong> (database: ' . $facts['db_database'] . '). Detected tables: ' . (empty($facts['tables']) ? 'No specific tables' : implode(', ', $facts['tables'])) . '.</p>'
                ],
                [
                    'title' => '4. Core Features & Services',
                    'content' => '<p>Route management via <code>routes/*.php</code>, optimized backend services, and seamless integration with telemetry and global monitoring systems.</p>'
                ]
            ]);
        }
    }

    private static function parseAiOutput(string $output, string $lang, array $facts): array
    {
        $parts = explode('---SECTIONS---', $output);
        $summaryPitch = trim(str_replace(['SUMMARY_PITCH:', "\r"], '', $parts[0] ?? ''));
        $jsonStr = trim($parts[1] ?? '');

        if (preg_match('/\[\s*\{.*\}\s*\]/s', $jsonStr, $m)) {
            $jsonStr = $m[0];
        }

        $sections = json_decode($jsonStr, true);
        if (!is_array($sections) || empty($sections)) {
            $fallback = self::getDeterministicFallback($lang, $facts);
            $fallbackParts = explode('---SECTIONS---', $fallback);
            $sections = json_decode(trim($fallbackParts[1] ?? '[]'), true);
        }

        return [
            'summary_pitch' => $summaryPitch,
            'sections' => $sections,
        ];
    }

    private static function buildMarkdownGuide(Domain $domain, string $lang, string $summaryPitch, array $sections, array $facts): string
    {
        $md = "# DEVELOPER GUIDE: {$facts['name']} (" . strtoupper($lang) . ")\n\n";
        $md .= "## Executive Summary\n{$summaryPitch}\n\n";
        foreach ($sections as $sec) {
            $title = $sec['title'] ?? 'Section';
            $contentHtml = $sec['content'] ?? '';
            $cleanText = strip_tags(str_replace(['</p>', '<br>', '<br/>'], ["\n\n", "\n", "\n"], $contentHtml));
            $md .= "## {$title}\n{$cleanText}\n\n";
        }
        $md .= "---\nGenerated by Observability Gateway & Project Documentation Engine.\n";
        return $md;
    }

    private static function writeAiContextFiles(string $fullPath, array $facts): void
    {
        $geminiContent = "# GEMINI.md - Context for " . $facts['name'] . "\n\n";
        $geminiContent .= "- **Stack:** " . ($facts['db_connection'] ?? 'PHP/Laravel') . "\n";
        $geminiContent .= "- **Database:** " . ($facts['db_database'] ?? 'sqlite') . "\n";
        $geminiContent .= "- **Routes:** " . implode(', ', $facts['route_files']) . "\n";
        if (!file_exists($fullPath . '/GEMINI.md')) {
            @ @file_put_contents($fullPath . '/GEMINI.md', $geminiContent);
        }

        $claudeContent = "# CLAUDE.md - Guidelines for " . $facts['name'] . "\n\n";
        $claudeContent .= "This project is managed via Observability Gateway.\n";
        if (!file_exists($fullPath . '/CLAUDE.md')) {
            @ @file_put_contents($fullPath . '/CLAUDE.md', $claudeContent);
        }
    }
}
