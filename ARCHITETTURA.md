# GEMINI.md — Observability Gateway (Context & Rules for AI Agents)

## 1. Ruolo del Progetto & Stack Tecnologico
- **Applicazione:** Observability Gateway (Control Plane centrale dell'ecosistema multi-nodo).
- **Percorso:** `/var/www/observability-gateway` | **Repo:** `https://github.com`
- **Stack:** Ubuntu Server 24.04 CLI, Apache 2.4, PHP 8.4, Laravel 11, PostgreSQL 16 (`pgvector`), Redis, Fail2Ban, Tailwind CSS, DomPDF (`barryvdh/laravel-dompdf`), Graphviz (`dot`).

## 2. Topologia Cluster (4 Nodi Fisici)
1. **`RPi4-4GB` (`192.168.178.100`) — Edge Gateway & Reverse Proxy (ATTIVO 24/7):**
   - Ospita i 12 siti web in `/var/www/html/*`, filtra i bot, gestisce redirect/stati operativi e orchestra l'ecosistema.
2. **`MacBook-M1` (`192.168.178.186`) — AI Compute Worker (ATTIVO ON-DEMAND):**
   - Esegue Ollama con accelerazione GPU Metal (`qwen2.5-coder:3b`, `nomic-embed-text`).
3. **`RPi4-8GB` (`192.168.178.101`) — Core ERP & Vector DB (IN ARRIVO):**
   - Ospiterà **Aureus ERP**, **LeadScout AI** (prospezione ristoranti Rovigo/Polesine) e **PostgreSQL 16 + pgvector**.
4. **`NAS-Storage` (`192.168.178.200`) — Vault Centrale & Cold Storage (IN ARRIVO):**
   - Server Intel Ubuntu 24.04 CLI, 8 GB RAM, 4x1 TB dischi (RAID/ZFS + spindown) per backup notturni, repository Git bare e archivio PDF.

## 3. Regole Operative Obbligatorie per AI Agents (Gemini CLI / Claude Code)
- **NO Shell / NO Ricerche Globali:** Non eseguire `Shell`, `SearchText` o `FindFiles` salvo esplicita richiesta; leggi e modifica solo i file target indicati nel prompt per evitare rate limit TPM.
- **UI Full-Width & Dark Theme:** Tutte le viste usano container `max-w-full` (ottimizzati per schermi 2000px+), tema dark (`bg-gray-900` / `bg-gray-800`) e modali custom (vietati `alert()`/`confirm()` nativi del browser).
- **Dati Autore Ufficiali (`config('services.author')`):**
  - Nome: **Fabio Frigeri** (`Full-Stack Web Developer | Back-End Specialist | Web3 Architect`)
  - Tel: `+39 351 6808319` | WhatsApp: `+39 344 0111074` | Email: `frigeriwki@gmail.com`

## 4. Funzionalità Implementate (11 Dicembre 2026)
- **Dashboard 4 Fasce:** Metriche bare-metal con selettore tab nodi + barra LED servizi, Analytics Globali (Umani vs Bot), AI Security & Log Analyst (Qwen M1), Neural Network Topology (Graphify), Riepilogo Domini full-width e Log Grezzi con pulizia 1-click e modale dark.
- **Bot vs Umani (`BotDetector` + `is_bot` su `gateway_clicks`):** Separazione traffico umano reale e percentuale Italia/Estero pulita dai crawler (`php artisan gateway:classify-bots`).
- **Site Control Plane (`/domains`):** Cambio stato 1-click (`active`, `maintenance` con HTTP 503 SEO-safe, `offline`), pagine standardizzate (`domains.status_page`), mini-statistiche e **Auto-Git ogni 12 ore** (`gateway:auto-git`) + Push manuale.
- **Scheda 3 Pilastri (`/domains/{id}`):** Radiografia Graphviz a 3 livelli (codebase, `.env`, tabelle reali DB), Analytics umane, Log dedicati e **Generatore Dossier PDF Trilingue (`IT`/`EN`/`ES`) + `GEMINI.md`/`CLAUDE.md`** (`ProjectDocumentationEngine`) con auto-discovery logo, catalogo `project_documents`, Mail Dispatcher con firma GDPR e ruolo ospite `viewer` (Read-Only).

## 5. Roadmap Immediata per la Prossima Sessione
1. **Allineamento Domini & Sentinel SSL:** Verificare corrispondenza nomi/cartelle/URL dei 12 domini nel DB e aggiungere job giornaliero `gateway:check-ssl` per monitorare scadenza certificati HTTPS.
2. **Telemetria Multi-Nodo Completa (4 Nodi):** Creare mini-agente ultraleggero su `RPi4-8GB` e `NAS-Storage` + job `gateway:collect-cluster-metrics` per popolare tutti e 4 i tab bare-metal e il 4° hub su Graphify.
3. **Provisioning Hardware & Aureus ERP:** Setup ZFS/RAID + `rsync` automatico sul NAS (`192.168.178.200`) e installazione stack + **Aureus ERP + LeadScout AI** sulla `RPi4-8GB` (`192.168.178.101`).
