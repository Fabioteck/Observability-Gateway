# GEMINI.md — Observability Gateway (Context & Rules for AI Agents)

## 1. Ruolo del Progetto & Stack Tecnologico
- **Applicazione:** Observability Gateway (Control Plane centrale dell'ecosistema).
- **Percorso:** `/var/www/observability-gateway` | **Repo:** `https://github.com`
- **Stack:** Ubuntu Server 24.04 CLI, Apache 2.4, PHP 8.4, Laravel 11, PostgreSQL 16 (`pgvector`), Redis, Fail2Ban (`apache-404-custom`, `sshd`), Tailwind CSS, DomPDF (`barryvdh/laravel-dompdf`), Graphviz (`dot`).

## 2. Topologia Cluster & Nodi
1. **`RPi4-4GB` (`192.168.178.100`) — Edge Gateway & Reverse Proxy (ATTIVO 24/7):**
   - Ospita i 13 domini/progetti in `/var/www/html/*`, filtra i bot, gestisce redirect/stati operativi e orchestra l'ecosistema.
2. **`MacBook-M1` (`192.168.178.186`) — AI Compute Worker (ATTIVO ON-DEMAND):**
   - Esegue Ollama con accelerazione GPU Metal (`qwen2.5-coder:3b`, `nomic-embed-text`).
3. **`RPi4-8GB` (`192.168.178.101`) & `NAS-Storage` (`192.168.178.200`) — IN PAUSA / FUTURE EXPANSION:**
   - Attualmente spenti e non prioritari; non eseguire task di provisioning remoto su questi nodi salvo richiesta esplicita.

## 3. Regole Operative Obbligatorie per AI Agents (Gemini CLI / Claude Code)
- **Flusso Lavoro Obbligatorio (`Audit -> Modifica -> Verifica`):** Prima di modificare qualsiasi file o configurazione, eseguire sempre un audit mirato delle righe esatte, applicare la patch con backup e verificare sintassi/risultato.
- **NO Ricerche Globali:** Leggi e modifica solo i file target indicati nel prompt.
- **UI Full-Width & Dark Theme:** Viste `max-w-full`, tema dark (`bg-gray-900` / `bg-gray-800`), modali custom (vietati `alert()`/`confirm()` nativi del browser).
- **Dati Autore Ufficiali (`config('services.author')`):**
  - Nome: **Fabio Frigeri** (`Full-Stack Web Developer | Back-End Specialist | Web3 Architect`)
  - Tel: `+39 351 6808319` | WhatsApp: `+39 344 0111074` | Email: `frigeriwki@gmail.com`

## 4. Funzionalità Implementate & Verificate (Aggiornato: 11 Dicembre 2026)
- **Hardening Sicurezza & Ruoli (`EnsureAdminRole`):**
  - Rotte mutative (`POST /security/ban-ip` con selezione whitelist jail `apache-404-custom` / `sshd`, `POST /domains/{domain}/inspect-log`, `logs/purge`, `ai-analyst/run`, `git-push`) blindate sotto `EnsureAdminRole` (ospite `viewer` 100% Read-Only).
- **Sentinel SSL (`php artisan gateway:check-ssl`):**
  - Controllo giornaliero (`06:30`) sui 10 certificati Let's Encrypt in `/etc/apache2/sites-enabled/*-le-ssl.conf`, salvataggio report su Redis (`gateway:ssl_report`) con soglie semaforiche (`< 14gg` Giallo, `< 5gg` Rosso).
- **Allineamento Domini & VirtualHost Apache:**
  - `ombre-venete.it` -> `/var/www/html/ombre-venete` (`html/ombre-venete`).
  - `periflow.it` & `periflow-saas.it` -> `/var/www/html/periflow-saas/public` (`html/periflow-saas`).
  - `cognitivecaching.{it,com,eu}` -> `/var/www/html/cognitive-caching/public` (`html/cognitive-caching`).
  - `cascirocco.bio` -> ambiente test TIB su `html/tib/backend`.
- **Manutenzione Disco & Soglie Semaforiche (`php artisan gateway:prune-storage`):**
  - Pulizia settimanale (`Domenica 03:30`) di record bot >30gg e log ruotati.
  - Soglie barra disco dashboard: **0–80% Verde**, **80–90% Giallo**, **≥ 90% Rosso** (allarme intelligente `gateway:check-alerts` attivo solo da `>= 90%`).
- **Bot vs Umani & Graphify Reale (`php artisan gateway:classify-bots`):**
  - Classificazione basata su `browser`, `os`, path sospetti e comportamento scanner (`Umani: 20.427` | `Bot/Scanner: 9.791` al 11/12/2026).
  - Mappa **Graphify (`/dashboard/architecture-graph`)** alimentata esclusivamente da visite umane reali (`is_bot = false`) con layout a **2 archi concentrici sfalsati** per eliminare sovrapposizioni tra i 13 nodi dominio.
- **Dashboard 4 Fasce & Scheda 3 Pilastri (`/domains/{id}`):**
  - AI Log Analyst incrementale via offset Redis + Ollama Qwen M1 (`192.168.178.186:11434`), Auto-Git ogni 12 ore (`gateway:auto-git`), Radiografia Graphviz a 3 livelli e Dossier PDF trilingue (`IT`/`EN`/`ES`).

## 5. Prossimi Sviluppi Suggeriti (Su Nodo Attivo RPi4-4GB)
1. **Integrazione Badge SSL in UI:** Mostrare nella scheda domini / dashboard i giorni rimanenti dei certificati da `gateway:ssl_report` (Redis).
2. **Gestione Ban Fail2Ban Live in Dashboard:** Elenco IP attualmente bannati nelle jail `apache-404-custom` e `sshd` con pulsante di sblocco (`unbanip`) 1-click protetto da `EnsureAdminRole`.
3. **Notifiche Push Alert Critici:** Invio immediato su Telegram / `ntfy` quando `gateway:check-alerts` rileva criticità (Disco ≥ 90%, SSL < 5gg, picco 500).
## Aggiornamenti Architetturali (Dicembre 2026)
- **Geo-Analytics & IP Intelligence (`/analytics/geo`)**: Risoluzione GeoIP batch con cache Redis 30gg (`GeoIpResolver`), filtro automatico anti-datacenter/cloud (`hosting` + ISP cloud classificati come `is_bot = true`), separazione netta tra `Italia` (visitatori pubblici reali) e `LAN Locale` (`192.168.*`), classifica Paesi/Stati e registro IP con Ban 1-click su Fail2Ban.
- **Scheda Dettaglio Dominio (`/domains/{id}`)**: Pulsante `Apri Sito Live` con sonda HTTP, pannello inline `Configura GitHub` (`domains.save-git`) + `Git Push` 1-click, grafico a torta SVG GeoIP (`geo_breakdown`) e grafici a colonne doppie affiancate (`Umani Reali` vs `Bot/Scraper`) per Oggi (24h), Settimana (7g) e Mese (30g).
- **ProjectDocAuditor & Doppio Dossier (`PROGETTO.md` + PDF/MD)**: Audit deterministico che legge tutti i file `*.md` nella root del progetto, censisce tutte le variabili `.env` (mascherando i segreti), legge migrazioni/rotte e genera/aggiorna `PROGETTO.md` (senza sovrascrivere file esistenti) + Manuale Tecnico Sviluppatori (`PDF` + `docs/TECHNICAL_MANUAL.md`) e Dossier Commerciali trilingue con Ollama M1 (`192.168.178.186:11434`).
- **Diario Sessioni & DevLog (`/work-sessions` + `docs/sessioni/*.md`)**: Tabella `work_sessions` con snapshot KPI comparativi (`metrics_payload` `jsonb`) e salvataggio automatico di file Markdown progressivi in italiano dentro `docs/sessioni/`.
- **Graphify 4-Hub (`1360x760`)**: Topologia espansa con `RPi4-4GB`, `MacBook-M1`, `RPi4-8GB` e `NAS-Storage` (`192.168.178.200`).
