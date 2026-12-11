# CLAUDE.md - Observability Gateway Guidelines & System State

## Overview & Architecture
**Observability Gateway** is a centralized control and observability plane managing and routing traffic across web applications and services. The system operates on a distributed 4-node cluster on a local network.

### Multi-Node Cluster Architecture (4 Nodes)
1. **Node 1 (`RPi4-4GB` — `192.168.178.100`): Edge Gateway & Reverse Proxy**
   - **OS & Runtime:** Ubuntu 24.04 LTS bare-metal, Apache 2.4 (`www-data`), PHP 8.4-FPM.
   - **Framework:** Laravel 12 (`/var/www/observability-gateway` — host `observability.local`).
   - **Database & Cache:** PostgreSQL 16 (analytics, domains, audit, documents), Redis (fast lookup, sessions, log tracking offsets).
   - **Security:** Fail2Ban (jail monitoring, IP bans), UFW firewall, bare-metal hardware telemetry (CPU, RAM, disk, temperature).

2. **Node 2 (`MacBook-M1` — `192.168.178.186`): AI Compute Worker**
   - **AI Engine:** Ollama with Apple Silicon Metal GPU acceleration.
   - **Models:** `qwen2.5-coder:3b` (security log analysis and Italian diagnostic reports), `nomic-embed-text` (semantic vector embeddings).
   - **Function:** Remote high-throughput inference worker for security audit, anomaly detection, and automated log parsing.

3. **Node 3 (`RPi4-8GB` — `192.168.178.101` — Incoming): Core ERP & Database**
   - **Workloads:** Aureus ERP, LeadScout AI, core business applications.
   - **Database:** PostgreSQL 16 with `pgvector` extension for AI vector search.

4. **Node 4 (`NAS-Storage` — `192.168.178.200` — Incoming): Central Vault & Cold Storage**
   - **OS & Specs:** Ubuntu 24.04 LTS CLI, 8 GB RAM, 4x1 TB drives in RAID/ZFS with automated disk spindown.
   - **Function:** Encrypted database snapshots, cold log archives, document asset vault.

---

## Hardware Constraints & Raspberry Pi 4 Safe Guidelines (CRITICAL)
- **STRICTLY FORBIDDEN:** Do **NOT** run `php artisan test` or `vendor/bin/phpunit` directly on the Raspberry Pi 4 host. Heavy test suites cause CPU lockups, memory exhaustion, and system unresponsiveness.
- **Fast Syntax & Integrity Checks:** Use instant and lightweight checks:
  - `php -l <file>` for syntax validation.
  - `php artisan view:clear` / `php artisan route:list` for route & view sanity.
  - `redis-cli ping` to verify cache availability.
  - Tail `storage/logs/laravel.log` to inspect runtime errors.
- **File Permissions:** Ensure web-accessible paths and SQLite/storage directories maintain `www-data:www-data` ownership.

---

## Implemented Features & Current State (December 11, 2026)

### 1. 4-Tier Full-Width Dashboard (2000px)
- Ultra-dense compact dashboard layout spanning full width (2000px) across four logical tiers.
- Integrated cluster node switcher tabs (`RPi4-4GB`, `MacBook-M1`, `RPi4-8GB`, `NAS-Storage`).
- Real-time LED service status indicator bar (Apache, PHP, PostgreSQL, Redis, Ollama, Fail2Ban).

### 2. Neural Network Topology (Graphify)
- Interactive network topology visualization representing distributed nodes and mapped VirtualHosts.
- Dynamic operational node states:
  - `active` (Green): Healthy, online, and routing traffic.
  - `maintenance` (Yellow / HTTP 503): Controlled maintenance mode returning proper 503 status.
  - `offline` (Gray): Unreachable or decommissioned node.
  - `critical` (Red): Severe errors or hardware resource exhaustion.
- Slide-over inspector panel with quick actions (state toggling, config reloads, log inspection).

### 3. AI Security & Log Analyst
- Distributed AI workflow querying `qwen2.5-coder:3b` hosted on the M1 worker (`192.168.178.186`).
- Incremental parsing and analysis of Apache access/error logs, Laravel runtime logs, and Fail2Ban security alerts.
- Diagnostic and security summaries rendered in Italian.
- 1-Click Log Truncate / Clean action protected with a custom dark confirmation modal.

### 4. Real Human vs Bot/Crawler Traffic Classification
- Dedicated `is_bot` boolean column on `gateway_clicks` table with targeted index.
- `BotDetector` engine separating organic human visitors from automated crawlers, web scanners, and monitoring probes.
- Clean analytics calculation (accurate unique visitor counts, verified Italy vs Foreign country percentages).

### 5. 3-Level Codebase & DB Deep Inspection (Radiography)
- Structural and relational inspection for each monitored site:
  - **Level 1 (Filesystem):** Interactive Graphviz DOT tree expanding subfolders and key assets.
  - **Level 2 (Git):** Active branch detection, commit hash tracking, and working tree status.
  - **Level 3 (Database):** Live `.env` connection inspection, table enumeration, and row counts.

### 6. Automated Git Synchronization
- Scheduled Artisan command `gateway:auto-git` executing every 12 hours for automated versioning and commit backups.
- Interactive 1-Click Git Push action in the domain inspector for immediate remote synchronization.

### 7. Trilingual Documentation Engine (`IT`/`EN`/`ES`) & Branded PDF Generation
- `ProjectDocumentationEngine` providing automated technical and operational documentation generation.
- Full trilingual support: Italian (`IT`), English (`EN`), and Spanish (`ES`).
- Branded PDF rendering via Laravel DomPDF with polished high-contrast dark/tech aesthetics.
- Automatic project logo discovery in standard assets folders (`public/images`, `resources/assets`).
- Persistent catalog storage in `project_documents` database table.
- Integrated Mail Dispatcher sending generated documentation with an official branded email signature.
- Role-based access control (RBAC) introducing a read-only `viewer` guest role.

---

## Upcoming Roadmap
1. **Node 3 & Node 4 Provisioning:**
   - Deploy **RPi4-8GB** (`192.168.178.101`) for Aureus ERP + LeadScout AI + PostgreSQL `pgvector`.
   - Setup **NAS-Storage** (`192.168.178.200`) on Ubuntu 24.04 CLI with ZFS/RAID storage pools and disk spindown.
2. **Unified Cluster-Wide Telemetry:**
   - Extend real-time bare-metal telemetry and daemon status monitoring across all four nodes into the centralized dashboard.
