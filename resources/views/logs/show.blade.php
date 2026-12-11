<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $meta['title'] }} — Observability Gateway</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #111827; color: #f3f4f6; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; line-height: 1.5; }
        .container { max-width: 1360px; margin: 0 auto; padding: 28px 20px; }
        .header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px; border-bottom: 1px solid #1f2937; padding-bottom: 20px; margin-bottom: 24px; }
        .title { font-size: 26px; font-weight: 800; color: #60a5fa; }
        .subtitle { font-size: 12px; color: #9ca3af; font-family: monospace; margin-top: 4px; }
        .nav-btns { display: flex; flex-wrap: wrap; gap: 8px; }
        .btn { display: inline-block; padding: 8px 14px; border-radius: 8px; font-size: 12px; font-weight: 600; text-decoration: none; border: 1px solid #374151; background: #1f2937; color: #e5e7eb; cursor: pointer; }
        .btn:hover { background: #374151; }
        .btn-active-red { background: rgba(127, 29, 29, 0.7); border-color: #ef4444; color: #fecaca; }
        .btn-active-amber { background: rgba(120, 53, 15, 0.7); border-color: #f59e0b; color: #fde68a; }
        .btn-active-emerald { background: rgba(6, 78, 59, 0.7); border-color: #10b981; color: #a7f3d0; }
        .btn-blue { background: #2563eb; border-color: #3b82f6; color: #fff; }
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .card { background: #1f2937; border: 1px solid #374151; border-radius: 12px; padding: 18px; }
        .kpi-label { font-size: 11px; text-transform: uppercase; color: #9ca3af; font-weight: 700; }
        .kpi-val { font-size: 28px; font-weight: 800; margin-top: 4px; }
        .toolbar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; }
        .input { background: #111827; border: 1px solid #374151; color: #f3f4f6; padding: 8px 12px; border-radius: 8px; font-size: 12px; outline: none; min-width: 200px; }
        .table-wrap { overflow-x: auto; border-radius: 8px; border: 1px solid #374151; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 12px; }
        thead { background: #111827; color: #9ca3af; text-transform: uppercase; font-size: 11px; }
        th, td { padding: 11px 12px; border-bottom: 1px solid #374151; }
        tbody tr { cursor: pointer; }
        tbody tr:hover { background: rgba(55, 65, 81, 0.55); }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 10px; font-weight: 800; }
        .b-red { background: rgba(127, 29, 29, 0.75); color: #fca5a5; border: 1px solid #b91c1c; }
        .b-yellow { background: rgba(120, 53, 15, 0.75); color: #fcd34d; border: 1px solid #b45309; }
        .b-green { background: rgba(6, 78, 59, 0.75); color: #6ee7b7; border: 1px solid #047857; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
        .msg-cell { max-width: 500px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #d1d5db; }
        .pager { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-top: 16px; padding-top: 14px; border-top: 1px solid #374151; font-size: 12px; color: #9ca3af; }
        .btn:disabled { opacity: 0.4; cursor: not-allowed; }
        .modal-bg { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.78); z-index: 50; align-items: center; justify-content: center; padding: 16px; }
        .modal-bg.open { display: flex; }
        .modal-box { background: #1f2937; border: 1px solid #4b5563; border-radius: 12px; max-width: 820px; width: 100%; padding: 22px; }
        pre { background: #030712; color: #e5e7eb; padding: 14px; border-radius: 8px; border: 1px solid #374151; font-size: 12px; white-space: pre-wrap; word-break: break-all; max-height: 380px; overflow-y: auto; }
    </style>
</head>
<body>
    <div class="container">
        <header class="header">
            <div>
                <h1 class="title">{{ $meta['title'] }}</h1>
                <p class="subtitle">Sorgente: {{ $meta['path'] }}</p>
            </div>
            <div class="nav-btns">
                <a href="{{ route('dashboard.index') }}" class="btn">&larr; Dashboard</a>
                <a href="{{ route('logs.show', 'apache') }}" class="btn {{ $type === 'apache' ? 'btn-active-red' : '' }}">Apache</a>
                <a href="{{ route('logs.show', 'laravel') }}" class="btn {{ $type === 'laravel' ? 'btn-active-amber' : '' }}">Laravel</a>
                <a href="{{ route('logs.show', 'fail2ban') }}" class="btn {{ $type === 'fail2ban' ? 'btn-active-emerald' : '' }}">Fail2Ban</a>
            </div>
        </header>
        <section class="kpi-grid">
            <div class="card"><div class="kpi-label">Eventi Analizzati</div><div class="kpi-val" style="color:#fff">{{ $summary['total'] }}</div></div>
            <div class="card"><div class="kpi-label">Critici / Ban (Rosso)</div><div class="kpi-val" style="color:#f87171">{{ $summary['critical'] }}</div></div>
            <div class="card"><div class="kpi-label">Alert / Tentativi (Giallo)</div><div class="kpi-val" style="color:#fbbf24">{{ $summary['alert'] }}</div></div>
            <div class="card"><div class="kpi-label">Informativi (Verde)</div><div class="kpi-val" style="color:#34d399">{{ $summary['info'] }}</div></div>
        </section>

        <section class="card">
            <div class="toolbar">
                <div style="display:flex;flex-wrap:wrap;gap:8px">
                    <button type="button" onclick="setSev('all')" class="btn btn-blue">Tutti</button>
                    <button type="button" onclick="setSev('red')" class="btn" style="color:#fca5a5">Rosso (Critici)</button>
                    <button type="button" onclick="setSev('yellow')" class="btn" style="color:#fcd34d">Giallo (Alert)</button>
                    <button type="button" onclick="setSev('green')" class="btn" style="color:#6ee7b7">Verde (Info)</button>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:8px">
                    <input id="qInput" class="input" oninput="applyFilters()" placeholder="Cerca IP, tipologia attacco, errore...">
                    <input id="dInput" class="input" style="min-width:140px" oninput="applyFilters()" placeholder="Ora / Data...">
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width:95px">Stato</th>
                            <th style="width:175px">Ora / Data</th>
                            <th style="width:205px">Tipologia Attacco / Problema</th>
                            <th style="width:135px">IP Sorgente</th>
                            <th>Dettaglio (clicca riga)</th>
                        </tr>
                    </thead>
                    <tbody id="tblBody"></tbody>
                </table>
            </div>

            <div class="pager">
                <span id="pgInfo">0 eventi</span>
                <div style="display:flex;gap:8px;align-items:center">
                    <button id="btnPrev" class="btn" onclick="movePg(-1)">&larr; Prec</button>
                    <span id="pgInd" class="btn mono">1/1</span>
                    <button id="btnNext" class="btn" onclick="movePg(1)">Succ &rarr;</button>
                </div>
            </div>
        </section>
    </div>

    <div id="detailModal" class="modal-bg" onclick="if(event.target===this)this.classList.remove('open')">
        <div class="modal-box">
            <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #374151;padding-bottom:12px;margin-bottom:14px">
                <div><strong id="mCat" style="color:#60a5fa;font-size:14px"></strong> <span id="mInfo" class="mono" style="color:#9ca3af;font-size:12px;margin-left:8px"></span></div>
                <button class="btn" onclick="document.getElementById('detailModal').classList.remove('open')">&times; Chiudi</button>
            </div>
            <pre id="mBody" class="mono"></pre>
        </div>
    </div>

    <script>
        const rows = @json($entries);
        let sev = 'all', filtered = [...rows], page = 1;
        function setSev(s) { sev = s; applyFilters(); }
        function applyFilters() {
            const q = (document.getElementById('qInput').value || '').toLowerCase();
            const d = (document.getElementById('dInput').value || '').toLowerCase();
            filtered = rows.filter(r => (sev === 'all' || r.severity === sev) && (!q || r.msg.toLowerCase().includes(q) || r.category.toLowerCase().includes(q) || r.ip.toLowerCase().includes(q)) && (!d || r.ts.toLowerCase().includes(d)));
            page = 1; render();
        }
        function movePg(delta) { const tp = Math.max(1, Math.ceil(filtered.length / 20)); page = Math.min(tp, Math.max(1, page + delta)); render(); }
        function inspectRow(idx) {
            const r = filtered[idx]; if (!r) return;
            document.getElementById('mCat').textContent = r.category + ' [' + r.level + ']';
            document.getElementById('mInfo').textContent = r.ts + ' • IP: ' + r.ip;
            document.getElementById('mBody').textContent = r.msg;
            document.getElementById('detailModal').classList.add('open');
        }
        function render() {
            const tb = document.getElementById('tblBody'), tot = filtered.length, tp = Math.max(1, Math.ceil(tot / 20)), st = (page - 1) * 20, slice = filtered.slice(st, st + 20);
            document.getElementById('pgInfo').textContent = tot ? `Mostrati ${st + 1}-${Math.min(st + 20, tot)} di ${tot} eventi` : 'Nessun evento';
            document.getElementById('pgInd').textContent = `Pag ${page}/${tp}`;
            document.getElementById('btnPrev').disabled = page <= 1; document.getElementById('btnNext').disabled = page >= tp;
            if (!slice.length) { tb.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:24px;color:#6b7280">Nessun log trovato.</td></tr>'; return; }
            const cls = { red: 'b-red', yellow: 'b-yellow', green: 'b-green' };
            const lbl = { red: 'CRITICO', yellow: 'ALERT', green: 'INFO' };
            tb.innerHTML = slice.map((r, i) => `<tr onclick="inspectRow(${st + i})"><td><span class="badge ${cls[r.severity]}">${lbl[r.severity]}</span></td><td class="mono" style="color:#9ca3af;white-space:nowrap">${r.ts}</td><td style="font-weight:700;color:#f3f4f6">${r.category}</td><td class="mono" style="color:#93c5fd">${r.ip}</td><td class="mono msg-cell">${r.msg.replace(/</g, '&lt;')}</td></tr>`).join('');
        }
        render();
    </script>
</body>
</html>
