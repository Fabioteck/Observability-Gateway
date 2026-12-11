# ARCHITETTURA.md - Observability Gateway & Cluster Multi-Nodo

## 1. Topologia del Cluster Multi-Nodo (4 Nodi)
L'**Observability Gateway** supervisiona e coordina l'infrastruttura di rete locale distribuita su un cluster eterogeneo a 4 nodi specializzati:

```dot
// Diagramma Topologico del Cluster (compilabile con: dot -Tpng cluster_arch.dot -o cluster_arch.png)
digraph ObservabilityCluster {
    rankdir=TB;
    compound=true;
    newrank=true;
    node [shape=box, style="rounded,filled", fillcolor="#1e293b", fontcolor="#f8fafc", fontname="Sans"];
    edge [color="#64748b", fontname="Sans", fontsize=10];

    subgraph cluster_lan {
        label = "LAN Privata Distribuita (192.168.178.0/24)";
        style = "dashed";
        color = "#475569";
        fontcolor = "#94a3b8";

        // NODO 1: EDGE GATEWAY
        subgraph cluster_node1 {
            label = "NODO 1: Edge Gateway & Reverse Proxy\nRPi4-4GB (192.168.178.100)";
            style = "filled";
            color = "#0f172a";
            fillcolor = "#0f172a";
            fontcolor = "#38bdf8";

            Apache [label="Apache 2.4 Reverse Proxy\n(observability.local & VHosts)", fillcolor="#0284c7"];
            Gateway [label="Observability Gateway Core\n(Laravel 12 / PHP 8.4-FPM)", fillcolor="#059669"];
            Postgres [label="PostgreSQL 16\n(Metadati, Domini, Analytics, Documenti)", shape=cylinder, fillcolor="#1e3a8a"];
            Redis [label="Redis In-Memory\n(Cache, Offset Log, Sessioni, Locks)", shape=cylinder, fillcolor="#b91c1c"];
            Fail2ban [label="Fail2Ban & UFW\n(Protezione IP & Jail di Sicurezza)", fillcolor="#475569"];
            BareMetal1 [label="Telemetria Bare-Metal\n(CPU, RAM, Disco, Temp)", fillcolor="#334155"];
        }

        // NODO 2: AI COMPUTE WORKER
        subgraph cluster_node2 {
            label = "NODO 2: AI Compute Worker\nMacBook-M1 (192.168.178.186)";
            style = "filled";
            color = "#18181b";
            fillcolor = "#18181b";
            fontcolor = "#a855f7";

            Ollama [label="Ollama Engine (Metal GPU)", fillcolor="#7e22ce"];
            LLM [label="qwen2.5-coder:3b\n(Log Analysis & Security Reports)", fillcolor="#9333ea"];
            Embed [label="nomic-embed-text\n(Semantic Embeddings)", fillcolor="#6b21a8"];
        }

        // NODO 3: CORE ERP & DB
        subgraph cluster_node3 {
            label = "NODO 3: Core ERP & Database (In Arrivo)\nRPi4-8GB (192.168.178.101)";
            style = "filled";
            color = "#14532d";
            fillcolor = "#052e16";
            fontcolor = "#4ade80";

            Aureus [label="Aureus ERP", fillcolor="#15803d"];
            LeadScout [label="LeadScout AI", fillcolor="#166534"];
            PgVector [label="PostgreSQL 16 + pgvector", shape=cylinder, fillcolor="#14532d"];
        }

        // NODO 4: VAULT & COLD STORAGE
        subgraph cluster_node4 {
            label = "NODO 4: Vault & Cold Storage (In Arrivo)\nNAS-Storage (192.168.178.200)";
            style = "filled";
            color = "#7c2d12";
            fillcolor = "#431407";
            fontcolor = "#fb923c";

            ZFS [label="ZFS / RAID 4x1 TB\n(Spindown Intelligente)", shape=cylinder, fillcolor="#c2410c"];
            BackupEngine [label="Backup Vault & DB Snapshots", fillcolor="#9a3412"];
        }
    }

    // Interconnessioni
    Client [label="Client / Browser\n(Rete Locale)", fillcolor="#3b82f6"];
    Client -> Apache [label="HTTP/HTTPS"];
    Apache -> Gateway [label="FastCGI / Reverse Proxy"];

    Gateway -> Postgres [label="Persistenza SQL"];
    Gateway -> Redis [label="Cache & Log Offsets"];
    Gateway -> Fail2ban [label="Ispezione Jail"];
    Gateway -> BareMetal1 [label="Metriche Live"];

    Gateway -> Ollama [label="HTTP REST (Port 11434)\nLog Incrementali"];
    Ollama -> LLM [label="Inferenza"];
    Ollama -> Embed [label="Vettorizzazione"];

    Gateway -> Aureus [label="API / Monitoraggio", style="dotted"];
    Gateway -> PgVector [label="Query Vettoriali", style="dotted"];
    Gateway -> BackupEngine [label="Push Snapshot / Log Cold", style="dotted"];
}
```

---

## 2. Moduli e Funzionalità Implementate (Checkpoint 11 Dicembre 2026)

### 2.1 Dashboard Compatta a 4 Fasce Full-Width (2000px)
- **Fascia 1 — Header & Nodi Cluster:** Selettore interattivo a tab per navigare tra i 4 nodi (`RPi4-4GB`, `MacBook-M1`, `RPi4-8GB`, `NAS-Storage`), con telemetria bare-metal aggregata (CPU, RAM, Disco, Temperatura).
- **Fascia 2 — Barra LED Servizi:** Matrice di stato in tempo reale con feedback cromatico per Apache, PHP 8.4, PostgreSQL, Redis, Ollama AI Worker e Fail2Ban.
- **Fascia 3 — Topologia & Sicurezza:** Visualizzazione dinamica Graphify della rete con stati operativi dei nodi e report diagnostico AI.
- **Fascia 4 — Lista Domini & Radiografia:** Schede per ciascun virtual host con azioni rapide, metriche traffico, branch Git e stato del database.

### 2.2 Neural Network Topology (Graphify)
- Rappresentazione neurale a grafo interconnesso di nodi hardware, virtual host e servizi.
- **Stati Operativi Gestiti:**
  - `active` (Verde): Routing attivo e traffico consentito.
  - `maintenance` (Giallo): Intercetta le richieste e restituisce una pagina informativa HTTP 503 con retry.
  - `offline` (Grigio): Servizio temporaneamente spento o nodo de-provisioning.
  - `critical` (Rosso): Risorse sature, heartbeat fallito o blocco di sicurezza.
- Inspector laterale interattivo per modifica rapida dello stato e apertura log contestuali.

### 2.3 AI Security & Log Analyst (Distribuzione Ollama su Mac M1)
- L'Edge Gateway raccoglie incrementalmente i delta dei log Apache (`access.log`, `error.log`), Laravel (`storage/logs/laravel.log`) e gli eventi Fail2Ban.
- Invio del payload testuale via HTTP all'API Ollama del MacBook M1 (`http://192.168.178.186:11434/api/generate`) sul modello specializzato `qwen2.5-coder:3b`.
- Generazione automatica di un'analisi tecnica in lingua italiana suddivisa in:
  - Anomalie e tentativi di scansione/attacco.
  - Errori critici o warning ricorrenti nel codice PHP/Laravel.
  - Suggerimenti operativi e azioni di hardening raccomandate.
- **Pulizia Log 1-Click:** Azione rapida di svuotamento/troncamento dei log con finestra modale scura custom a doppia conferma per prevenire cancellazioni accidentali.

### 2.4 Classificazione Traffico Umani Reali vs Bot/Scanner
- Tabella `gateway_clicks` arricchita con la colonna booleana `is_bot` (con indice su `[domain_id, is_bot, created_at]`).
- Classe di servizio `BotDetector` integrata nel ciclo di parsing log e click tracking:
  - Rilevamento pattern User-Agent noti (crawler motori di ricerca, vulnerability scanner, cURL, python-requests, bot AI).
  - Separazione netta delle statistiche tra visite umane autentiche e rumore automatizzato.
  - Correzione statistica della percentuale di traffico Italia vs Estero e conteggio reale dei visitatori unici.

### 2.5 Radiografia Codebase & DB a 3 Livelli
Ogni applicazione monitorata dispone di un modulo diagnostico strutturale:
- **Livello 1 (Filesystem):** Rendering ad albero Graphviz DOT navigabile con profondità fino a sottocartelle applicative e file di configurazione chiave.
- **Livello 2 (Git Versioning):** Interrogazione istantanea del branch Git attivo, ultimo commit SHA, autore e stato del working tree (`clean`/`dirty`).
- **Livello 3 (Database):** Parsing runtime delle variabili d'ambiente (`DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`) dal file `.env` dell'applicazione, ispezione dello schema PostgreSQL/SQLite/MySQL, enumerazione delle tabelle esistenti e conteggio dei record reali.

### 2.6 Automazione Git & Push 1-Click
- Comando Artisan schedulato `gateway:auto-git`:
  - Esecuzione bisettimanale (ogni 12 ore via cron su `RPi4-4GB`).
  - Rilevamento automatico delle modifiche sui repository locali registrati, commit con timestamp formattato e messa in sicurezza dei sorgenti.
- Pulsante interattivo "Push 1-Click" direttamente accessibile dall'inspector di ciascun dominio per inviare i commit al repository remoto configurato.

### 2.7 Engine Documentazione Trilingue (`IT`/`EN`/`ES`) & PDF Brandizzati
- **`ProjectDocumentationEngine`:** Motore per la composizione automatica della documentazione tecnica, architetturale e funzionale del progetto.
- Supporto completo a tre lingue selezionabili: Italiano (`IT`), Inglese (`EN`), Spagnolo (`ES`).
- **Esportazione PDF con DomPDF:** Rendering tipografico professionale con supporto a tabelle, diagrammi, indici e copertina brandizzata ad alto contrasto.
- **Auto-Discovery Logo:** Scansione dei percorsi grafici convenzionali dell'applicazione target (`public/images/logo.*`, `public/assets/logo.*`) per inclusione automatica nel frontespizio del documento.
- **Catalogo Persistente `project_documents`:** Tabella dedicata su PostgreSQL 16 con tracciamento metadati, hash SHA-256 del documento, lingua, versione e path del file generato.
- **Mail Dispatcher con Firma Aziendale:** Servizio di invio mail per la trasmissione dei documenti PDF generati ai destinatari, corredato da firma ufficiale conforme all'identità visiva del sistema.
- **Ruolo Ospite `viewer` (RBAC):** Definizione del ruolo a sola lettura per clienti o auditor, garantendo accesso alla consultazione e al download dei documenti senza privilegi di modifica o controllo nodi.

---

## 3. Pipeline Dati, Caching & Persistenza
- **PostgreSQL 16 (Dati Primari):** Persistenza tabellare per domini, metriche storiche, record di click/visite analitiche (`gateway_clicks`), documenti generati (`project_documents`) e ruoli utente.
- **Redis (Prestazioni & Offset):**
  - Cache di configurazione attiva dei domini (`gateway:domains_list`).
  - Cache dei report di audit strutturale (`domain:audit:{id}`).
  - Offset a livello di byte e inode per la sincronizzazione incrementale dei file di log Apache (`gateway:sync:apache_offset`).
  - Contatori veloci e strutture HyperLogLog per le metriche giornaliere.
- **SQLite (Fallback Locale):** Supporto database leggero isolato per installazioni di test o nodi satellite periferici.

---

## 4. Roadmap Evolutiva (Domani)
1. **Accensione e Provisioning Nodo 3 (`RPi4-8GB` — `192.168.178.101`):**
   - Configurazione runtime per Aureus ERP e LeadScout AI.
   - Installazione di PostgreSQL 16 con estensione `pgvector` per il motore semantico condiviso.
2. **Setup Nodo 4 (`NAS-Storage` — `192.168.178.200`):**
   - Installazione Ubuntu 24.04 LTS CLI headless su storage server con 8 GB RAM.
   - Configurazione pool di archiviazione ZFS/RAID con 4x1 TB dischi e policy automatica di spindown energetico.
3. **Telemetria Bare-Metal Unificata Cluster:**
   - Estensione della raccolta metriche (CPU, RAM, Dischi, Temperature e Socket Servizi) a tutti e 4 i nodi del cluster tramite agent asincrono unificato.
