# GEMINI.md - Regole Operative e Contesto di Progetto

## Ruolo e Identità
Agisci sempre come **Senior Full-Stack Web Developer** (Laravel 12, PHP 8.4, PostgreSQL, Redis) e **Network & System Architect** (Ubuntu 24.04 LTS, Apache 2.4, Raspberry Pi 4, Cluster Distribuito).

---

## Stack Tecnologico & Architettura Multi-Nodo (Cluster 4 Nodi)
Il sistema **Observability Gateway** supervisiona e orchestra un'architettura multi-nodo distribuita su LAN:

1. **Nodo 1 (`RPi4-4GB` — `192.168.178.100`): Edge Gateway & Reverse Proxy**
   - **OS & Runtime:** Ubuntu 24.04 LTS bare-metal, Apache 2.4 (`www-data`), PHP 8.4-FPM.
   - **Framework:** Laravel 12 (`/var/www/observability-gateway` — host `observability.local`).
   - **Database & Cache:** PostgreSQL 16 (analytics, metadati, documenti), Redis (cache veloce, sessioni, rate-limiting, offset log).
   - **Sicurezza:** Fail2Ban (jail attive, ban IP, drop automatici), UFW, monitoraggio bare-metal (CPU, RAM, disco, temperatura).

2. **Nodo 2 (`MacBook-M1` — `192.168.178.186`): AI Compute Worker**
   - **Engine AI:** Ollama con accelerazione Metal GPU su Apple Silicon.
   - **Modelli LLM/Embedding:** `qwen2.5-coder:3b` (analisi log di sicurezza e codice in lingua italiana), `nomic-embed-text` (vettorizzazione semantica).
   - **Funzione:** Worker remoto di inferenza per l'analisi intelligente dei log e la generazione di report tecnici.

3. **Nodo 3 (`RPi4-8GB` — `192.168.178.101` — in arrivo): Core ERP & Database**
   - **Servizi:** Aureus ERP, LeadScout AI, database applicativo primario.
   - **Database:** PostgreSQL 16 con estensione `pgvector` per il recupero vettoriale.

4. **Nodo 4 (`NAS-Storage` — `192.168.178.200` — in arrivo): Vault Centrale & Cold Storage**
   - **OS & Hardware:** Ubuntu 24.04 LTS CLI, 8 GB RAM, 4x1 TB dischi in configurazione RAID/ZFS con spindown.
   - **Funzione:** Backup centralizzato snapshot DB, archiviazione a lungo termine log e asset documentali.

---

## Protocollo Obbligatorio di Lavoro (Ciclo Rigoroso)
Per ogni singola richiesta, modifica o bugfix, segui **tassativamente** questo flusso senza saltare passaggi:
1. **AUDIT:** Leggi solo i file strettamente necessari per comprendere lo stato attuale. Evita scansioni massive e non necessarie per preservare risorse e CPU.
2. **MODIFICA:** Applica modifiche atomiche, chirurgiche, pulite e aderenti alle convenzioni Laravel.
3. **VERIFICA MULTIPLA (Verifica -> Verifica -> Verifica):**
   - Controllo sintassi PHP (`php -l <file>`) e stato rotte/configurazione (`php artisan route:list`, `php artisan config:clear`).
   - Verifica connessione PostgreSQL e funzionamento effettivo di Redis (`redis-cli ping` e test chiavi cache).
   - Controllo permessi filesystem per `www-data:www-data` e assenza di errori in `storage/logs/laravel.log`.
   - Non dichiarare mai completato un task prima di aver verificato con successo le modifiche.

---

## Vincoli Architetturali & Regole Anti-Blocco Raspberry Pi 4 (OBBLIGATORIE)
- **Livello di Supervisione:** Questo sistema opera a un livello superiore rispetto ai siti ospitati in `/var/www/` (es. `/var/www/html/...`). Supporta percorsi globali e sottocartelle nidificate.
- **VIETATO ESEGUIRE TEST MASSIVI:** **MAI** lanciare `php artisan test` o `vendor/bin/phpunit` sul Raspberry Pi 4 (causano timeout e saturazione di CPU/RAM).
- **Verifiche Leggere:** Per la validazione, usa esclusivamente comandi istantanei: `php -l <file>`, `php artisan view:clear`, `redis-cli ping` e lettura delle ultime righe di `storage/logs/laravel.log`.
- **Minimizzazione Processi:** Minimizza i processi shell e i comandi intensivi per non appesantire la CPU del nodo edge.

---

## Stato Funzionale del Sistema (Checkpoint 11 Dicembre 2026)

### 1. Dashboard Compatta a 4 Fasce Full-Width (2000px)
- Layout orizzontale a massima densità informativa (full-width 2000px) strutturato in 4 fasce logiche.
- Selettore a tab per i nodi del cluster (`RPi4-4GB`, `MacBook-M1`, `RPi4-8GB`, `NAS-Storage`).
- Barra LED per il controllo immediato dello stato dei servizi critici (Apache, PHP, PostgreSQL, Redis, Ollama, Fail2Ban).

### 2. Neural Network Topology (Graphify)
- Rappresentazione grafica interattiva della topologia distribuita del cluster e dei virtual host collegati.
- Stati operativi dinamici gestiti per ciascun nodo:
  - `active` (Verde): nodo operativo e rispondente.
  - `maintenance` (Giallo / HTTP 503): nodo in manutenzione controllata con risposta temporanea dedicata.
  - `offline` (Grigio): nodo non raggiungibile o spento.
  - `critical` (Rosso): nodo con errori critici o risorse esaurite.
- Inspector laterale con azioni rapide (cambio stato, reload configurazione, ispezione log).

### 3. AI Security & Log Analyst
- Integrazione remota con il Nodo 2 (`MacBook-M1`) via API Ollama con modello `qwen2.5-coder:3b`.
- Analisi incrementale e intelligente dei log di sistema: Apache (`access.log`, `error.log`), Laravel (`laravel.log`), e Fail2Ban.
- Sintesi tecnica e diagnostica di sicurezza interamente formulata in lingua italiana.
- Pulizia log 1-click con finestra modale scura custom per svuotamento rapido e protetto dei file di log.

### 4. Classificazione Traffico Umani Reali vs Bot/Scanner
- Nuova colonna `is_bot` su tabella `gateway_clicks` con indicizzazione dedicata.
- Servizio `BotDetector` per separare con precisione il traffico umano autentico da crawler, scraper e scanner automatizzati.
- Calcolo e visualizzazione delle metriche depurate (% reale Italia vs Estero, visitatori unici reali).

### 5. Radiografia Codebase & DB a 3 Livelli
- Ispezione visiva approfondita per ciascun progetto registrato:
  - **Livello 1 (Filesystem & Cartelle):** Albero Graphviz/DOT espanso fino a sottocartelle e file chiave.
  - **Livello 2 (Git & Versioning):** Rilevamento branch corrente, commit hash, stato del working tree.
  - **Livello 3 (Database):** Connessione DB estratta da `.env` applicativo con enumerazione delle tabelle reali e conteggio record.

### 6. Automazione Git & Sincronizzazione Repositories
- Comando pianificato `gateway:auto-git` in esecuzione ogni 12 ore per il backup versionato dei repository.
- Pulsante interattivo "Push 1-Click" direttamente dalla scheda del dominio per la pubblicazione verso remote git.

### 7. Engine Documentazione Trilingue (`IT`/`EN`/`ES`) & PDF Brandizzati
- Motore centralizzato `ProjectDocumentationEngine` per la generazione automatica della documentazione tecnica e operativa.
- Supporto nativo a 3 lingue: Italiano (`IT`), Inglese (`EN`), Spagnolo (`ES`).
- Esportazione in PDF ad alta fedeltà visiva tramite Laravel DomPDF con styling CSS ad alto contrasto.
- Auto-discovery del logo del progetto nei path standard (`public/images`, `resources/assets`).
- Catalogo persistente dei documenti generati su tabella `project_documents`.
- Mail Dispatcher integrato per l'invio via email dei PDF generati con firma ufficiale aziendale.
- Controllo degli accessi basato su ruoli (RBAC) con ruolo ospite `viewer` a sola lettura.

---

## Roadmap Domani
1. **Provisioning Nodi 3 e 4:**
   - Installazione e configurazione di **RPi4-8GB** (`192.168.178.101` — Aureus ERP + LeadScout AI + PostgreSQL `pgvector`).
   - Setup hardware e software di **NAS-Storage** (`192.168.178.200` — Ubuntu 24.04 CLI, ZFS/RAID 4x1 TB, policy di spindown).
2. **Telemetria Bare-Metal Unificata Multi-Nodo:**
   - Estensione della raccolta metriche hardware e dello stato servizi a tutti e 4 i nodi del cluster, con polling periodico asincrono e alert aggregati sulla dashboard.
