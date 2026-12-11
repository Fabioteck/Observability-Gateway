# ROADMAP EVOLUTIVA — OBSERVABILITY GATEWAY

Ultimo aggiornamento: 17 Novembre 2026
Target Hardware: Raspberry Pi 4 (Ubuntu 24.04, Apache 2.4, PHP 8.4, Laravel, PostgreSQL 16, Redis)

---

## [COMPLETATA] FASE 1 — Spie Servizi Complete & Stato Bare-Metal
- **Riaggancio Spie Mancanti in Dashboard**:
  - Aggiungere `MySQL / MariaDB` e `Nostr Relay` (`nostr-rs-relay`) alle spie di stato live nella dashboard principale.
  - Logica semaforica dinamica: **Rosso (`OFFLINE`)** quando spenti, **Verde (`ONLINE`)** appena avviati.
  - Possibilita di distinguere servizi *critici* da servizi *opzionali* (spenti volutamente).

## [COMPLETATA] FASE 2 — Albero Topologico Interattivo ("Nervous System Map")
- **Nodo Root Centrale (`Observability Gateway`)**:
  - Parte dalla root del Gateway (stato globale CPU, RAM, Disco, domini attivi) e dirama automaticamente i **Nodi Dominio** configurati nel DB.
  - Ogni nuovo dominio aggiunto in `Gestione Domini` entra automaticamente nell'albero.
- **Semaforo di Salute sui Nodi**:
  - **Verde**: dominio attivo, zero errori critici recenti.
  - **Giallo**: warning nei log, disco > 85% o certificato SSL in scadenza.
  - **Rosso**: errori critici (`500` / `Fatal`) o servizio irraggiungibile.
- **Interazione Atomica**:
  - **Click singolo sul nodo**: anteprima rapida (cartelle principali, traffico odierno, ultimo errore) senza ricaricare.
  - **Doppio click / CTA**: apre la **Scheda 3 Pilastri** (`/domains/{id}`).

## [COMPLETATA] FASE 3 — Scheda Dettaglio Dominio (3 Pilastri) Ottimizzata & Interattiva
- **Design System**: Allineamento completo al tema dark Tailwind della dashboard principale.
- **Pilastro 1 — Topologia & Struttura Progetto (Graphify)**:
  - Grafo strutturale interattivo delle cartelle/file del sito e dei domini alias che condividono la stessa `folder_path`.
- **Pilastro 2 — Web Analytics Multi-Periodo (3 Grafici Dedicati)**:
  - **Grafico Giornaliero**: andamento orario ultime 24 ore (visite totali + visitatori unici).
  - **Grafico Settimanale**: andamento giornaliero ultimi 7 giorni.
  - **Grafico Mensile**: andamento ultimi 30 giorni.
- **Pilastro 3 — Log & Errori Interattivi a Semaforo**:
  - Classificazione automatica: **Verde** (`INFO / NOTICE`), **Giallo** (`WARNING / ALERT`), **Rosso** (`CRITICAL / FATAL / 500`).
  - **Interazione**: click sulla riga per aprire dettaglio completo + stack trace formattato.
  - **Ricerca & Filtri**: filtro per gravita (Tutti / Rosso / Giallo / Verde), ricerca testuale (es. `SQLSTATE`, `404`) e filtro temporale.
  - **Paginazione**: 15 righe per pagina per navigare indietro nel tempo (ore, giorni, settimane) senza pesare sul Raspberry Pi 4.

## [COMPLETATA] FASE 4 — Sistema di Allarmi Intelligenti (Lightweight Pi 4)
1. **Picco Errori 500 / Fatal**: alert immediato se un dominio supera la soglia di errori critici in 10 minuti.
2. **Scadenza Certificati SSL (Let's Encrypt)**: controllo giornaliero sui VirtualHost `*-le-ssl.conf` (Giallo < 14 giorni, Rosso < 5 giorni).
3. **Soglia Disco Root / SD**: alert preventivo se lo spazio occupato supera l'85% (Giallo) o il 92% (Rosso) (attualmente ~75%).
4. **Picco Ban Fail2Ban**: segnalazione attiva se una jail (`sshd`, `apache-auth`, ecc.) supera la soglia ban/ora.
