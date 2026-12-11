<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Architettura Ecosistema - Rete Neurale</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; scrollbar-width: thin; scrollbar-color: #1f2937 #030712; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #030712; }
        ::-webkit-scrollbar-thumb { background: #1f2937; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #374151; }
        body { background: #030712; color: #f3f4f6; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; height: 100vh; display: flex; flex-direction: column; overflow: hidden; }
        .topbar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 16px; background: #090d16; border-bottom: 1px solid #1f2937; font-size: 12px; }
        .legend { display: flex; align-items: center; gap: 14px; }
        .dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: 5px; }
        .main { flex: 1; display: flex; overflow: hidden; }
        .canvas-wrap { flex: 1; background: radial-gradient(circle at center, #111827 0%, #030712 85%); display: flex; align-items: center; justify-content: center; }
        svg { width: 100%; height: 100%; max-height: 640px; }
        .node-grp { cursor: pointer; transition: transform 0.2s ease; }
        .node-grp:hover { filter: brightness(1.2); }
        .sidebar { width: 320px; background: #0b0f19; border-left: 1px solid #374151; padding: 16px; display: flex; flex-direction: column; justify-content: space-between; overflow-y: auto; }
        .s-title { font-size: 11px; font-weight: 800; color: #818cf8; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 10px; }
        .box { background: #090d16; border: 1px solid #374151; border-radius: 10px; padding: 12px; font-size: 12px; }
        .dom-list { margin-top: 8px; display: flex; flex-direction: column; gap: 6px; max-height: 240px; overflow-y: auto; }
        .dom-btn { display: flex; justify-content: space-between; align-items: center; width: 100%; background: #090d16; border: 1px solid #374151; color: #e5e7eb; padding: 7px 10px; border-radius: 8px; font-size: 12px; cursor: pointer; text-align: left; }
        .dom-btn:hover, .dom-btn.active { background: #374151; border-color: #60a5fa; }
        .cta { display: block; width: 100%; text-align: center; margin-top: 12px; padding: 9px; background: #4f46e5; color: #fff; font-weight: 700; border-radius: 8px; text-decoration: none; font-size: 12px; }
        .cta:hover { background: #4338ca; }
        .err-box { margin-top: 8px; padding: 7px 8px; background: #1f1216; border: 1px solid #7f1d1d; border-radius: 6px; color: #fca5a5; font-family: monospace; font-size: 10px; word-break: break-word; }
        .dash-line { stroke-dasharray: 6 4; animation: dashMove 20s linear infinite; }
        @keyframes dashMove { from { stroke-dashoffset: 100; } to { stroke-dashoffset: 0; } }
    </style>
</head>
<body>
    <div class="topbar">
        <div class="legend">
            <strong style="color:#60a5fa;text-transform:uppercase">Neural Network Topology</strong>
            <span><i class="dot" style="background:#10b981"></i>Online / Attivo</span>
            <span><i class="dot" style="background:#f59e0b"></i>Warning</span>
            <span><i class="dot" style="background:#ef4444"></i>Critico</span>
            <span><i class="dot" style="background:#64748b"></i>Standby / Off</span>
        </div>
        <span style="color:#9ca3af">Click Hub/Dominio = Dettaglio • Doppio Click Dominio = Scheda 3 Pilastri</span>
    </div>
    <div class="main">
        <div class="canvas-wrap">
            <svg id="ecoSvg" viewBox="0 0 1000 650" preserveAspectRatio="xMidYMid meet"></svg>
        </div>
        <aside class="sidebar">
            <div>
                <div class="s-title">Dettaglio Nodo Selezionato</div>
                <div id="inspector" class="box"></div>
                <div class="s-title" style="margin-top:14px">Domini Web ({{ count($nodesData) }})</div>
                <div class="dom-list">
                    @foreach($nodesData as $nd)
                        @php
                            $dotColor = match($nd['status']) {
                                'critical' => '#ef4444',
                                'warning' => '#f59e0b',
                                'active', 'healthy' => '#10b981',
                                default => '#6b7280',
                            };
                        @endphp
                        <button type="button" id="btn-dom-{{ $nd['id'] }}" class="dom-btn" onclick="selectDomainById({{ $nd['id'] }})">
                            <span style="display:flex;align-items:center;overflow:hidden">
                                <i class="dot" style="flex-shrink:0;background:{{ $dotColor }}"></i>
                                <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $nd['name'] }}</span>
                            </span>
                            <span style="font-family:monospace;color:#60a5fa;margin-left:8px">{{ $nd['clicks'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
            <div style="font-size:11px;color:#6b7280;padding-top:10px;border-top:1px solid #374151">Rete Neurale Multi-Nodo • Raspberry Pi 4</div>
        </aside>
    </div>
    <script>
        const domains = @json($nodesData);
        const totalClicks = {{ (int)$totalClicks }};
        const todayTotalClicks = {{ (int)$todayTotalClicks }};
        const hostStats = @json($hostStats);
        const externalNodes = @json($externalNodes);
        const csrfToken = '{{ csrf_token() }}';
        const svg = document.getElementById('ecoSvg');
        const SVG_NS = 'http://www.w3.org/2000/svg';

        function el(tag, attrs = {}) {
            const e = document.createElementNS(SVG_NS, tag);
            for (const [k, v] of Object.entries(attrs)) e.setAttribute(k, v);
            return e;
        }

        function statusColors(st) {
            if (st === 'critical') return { stroke: '#ef4444', fill: '#450a0a', badge: '#f87171', label: 'CRITICO (Errori 500/Fatal)' };
            if (st === 'warning') return { stroke: '#f59e0b', fill: '#451a03', badge: '#fbbf24', label: 'WARNING (Log/SSL)' };
            if (st === 'active' || st === 'healthy') return { stroke: '#10b981', fill: '#064e3b', badge: '#34d399', label: 'ATTIVO / SALUTE OK' };
            return { stroke: '#64748B', fill: '#1f2937', badge: '#9ca3af', label: 'DISATTIVATO' };
        }

        // --- 3 MAIN HUBS ---
        // Hub 1: RPi4-4GB (Gateway & Edge) at Top Center
        const h1x = 500, h1y = 150;
        // Hub 2: MacBook-M1 (AI Compute) at Bottom-Left
        const h2x = 280, h2y = 480;
        // Hub 3: RPi4-8GB (Core ERP & DB) at Bottom-Right
        const h3x = 720, h3y = 480;

        // --- TRIANGULATION BACKBONE (Dorsal Lines) ---
        const backbone1 = el('line', { x1: h1x, y1: h1y, x2: h2x, y2: h2y, stroke: '#6366f1', 'stroke-width': '2.5', class: 'dash-line', 'stroke-opacity': '0.7' });
        const backbone2 = el('line', { x1: h1x, y1: h1y, x2: h3x, y2: h3y, stroke: '#6366f1', 'stroke-width': '2.5', class: 'dash-line', 'stroke-opacity': '0.7' });
        const backbone3 = el('line', { x1: h2x, y1: h2y, x2: h3x, y2: h3y, stroke: '#818cf8', 'stroke-width': '2', class: 'dash-line', 'stroke-opacity': '0.5' });
        svg.appendChild(backbone1);
        svg.appendChild(backbone2);
        svg.appendChild(backbone3);

        // --- HUB 2 LEAF NODES (MacBook-M1 AI) ---
        const mbStatus = externalNodes.macbook_m1 || 'standby';
        const mbOnline = mbStatus === 'online';
        const mbColor = mbOnline ? { stroke: '#10b981', fill: '#064e3b', badge: '#34d399', text: 'ONLINE' } : { stroke: '#64748b', fill: '#1f2937', badge: '#9ca3af', text: 'STANDBY' };

        // Leaf nodes for Hub 2
        const m1Leafs = [
            { name: 'qwen2.5-coder:3b', role: 'LLM Code Assistant (Ollama)' },
            { name: 'nomic-embed-text', role: 'Vector Embedding Engine' }
        ];
        m1Leafs.forEach((lf, idx) => {
            const lx = h2x - 110 + (idx * 110);
            const ly = h2y + 105;
            svg.appendChild(el('line', { x1: h2x, y1: h2y + 32, x2: lx, y2: ly - 22, stroke: mbColor.stroke, 'stroke-width': '1.5', 'stroke-opacity': '0.6' }));
            const lg = el('g', { class: 'node-grp' });
            lg.appendChild(el('rect', { x: lx - 52, y: ly - 22, width: 104, height: 44, rx: 6, fill: '#0f172a', stroke: mbColor.stroke, 'stroke-width': '1.5' }));
            const lgt1 = el('text', { x: lx, y: ly - 4, 'text-anchor': 'middle', fill: '#f3f4f6', 'font-size': '10', 'font-weight': '700' });
            lgt1.textContent = lf.name.length > 15 ? lf.name.slice(0, 14) + '…' : lf.name;
            lg.appendChild(lgt1);
            const lgt2 = el('text', { x: lx, y: ly + 11, 'text-anchor': 'middle', fill: mbColor.badge, 'font-size': '9', 'font-family': 'monospace' });
            lgt2.textContent = mbOnline ? 'READY' : 'OFF';
            lg.appendChild(lgt2);
            lg.addEventListener('click', () => {
                document.getElementById('inspector').innerHTML = `<div style="font-weight:800;color:#60a5fa;font-size:14px">${lf.name}</div><div style="color:${mbColor.badge};font-weight:700;font-size:11px;margin-top:2px">Stato: ${mbColor.text}</div><p style="color:#9ca3af;margin-top:6px;font-size:11px">${lf.role}</p><div style="margin-top:10px;padding-top:8px;border-top:1px solid #374151;font-size:11px"><span style="color:#9ca3af">Parent Hub:</span> <strong>MacBook-M1 (AI Compute)</strong></div>`;
            });
            svg.appendChild(lg);
        });

        // --- HUB 3 LEAF NODES (RPi4-8GB ERP) ---
        const rpStatus = externalNodes.rpi4_8gb || 'standby';
        const rpOnline = rpStatus === 'online';
        const rpColor = rpOnline ? { stroke: '#10b981', fill: '#064e3b', badge: '#34d399', text: 'ONLINE' } : { stroke: '#64748b', fill: '#1f2937', badge: '#9ca3af', text: 'STANDBY' };

        const rpLeafs = [
            { name: 'Aureus ERP', role: 'Enterprise Management System' },
            { name: 'LeadScout AI', role: 'Lead Generation & CRM Bot' },
            { name: 'PostgreSQL + pgvector', role: 'Vector DB & Storage' }
        ];
        rpLeafs.forEach((lf, idx) => {
            const lx = h3x - 120 + (idx * 120);
            const ly = h3y + 105;
            svg.appendChild(el('line', { x1: h3x, y1: h3y + 32, x2: lx, y2: ly - 22, stroke: rpColor.stroke, 'stroke-width': '1.5', 'stroke-opacity': '0.6' }));
            const lg = el('g', { class: 'node-grp' });
            lg.appendChild(el('rect', { x: lx - 56, y: ly - 22, width: 112, height: 44, rx: 6, fill: '#0f172a', stroke: rpColor.stroke, 'stroke-width': '1.5' }));
            const lgt1 = el('text', { x: lx, y: ly - 4, 'text-anchor': 'middle', fill: '#f3f4f6', 'font-size': '10', 'font-weight': '700' });
            lgt1.textContent = lf.name.length > 16 ? lf.name.slice(0, 15) + '…' : lf.name;
            lg.appendChild(lgt1);
            const lgt2 = el('text', { x: lx, y: ly + 11, 'text-anchor': 'middle', fill: rpColor.badge, 'font-size': '9', 'font-family': 'monospace' });
            lgt2.textContent = rpOnline ? 'ACTIVE' : 'STANDBY';
            lg.appendChild(lgt2);
            lg.addEventListener('click', () => {
                document.getElementById('inspector').innerHTML = `<div style="font-weight:800;color:#60a5fa;font-size:14px">${lf.name}</div><div style="color:${rpColor.badge};font-weight:700;font-size:11px;margin-top:2px">Stato: ${rpColor.text}</div><p style="color:#9ca3af;margin-top:6px;font-size:11px">${lf.role}</p><div style="margin-top:10px;padding-top:8px;border-top:1px solid #374151;font-size:11px"><span style="color:#9ca3af">Parent Hub:</span> <strong>RPi4-8GB (Core ERP & DB)</strong></div>`;
            });
            svg.appendChild(lg);
        });

        // --- RENDER HUB 2 (MacBook-M1) ---
        const h2G = el('g', { class: 'node-grp' });
        h2G.appendChild(el('rect', { x: h2x - 90, y: h2y - 32, width: 180, height: 64, rx: 12, fill: mbColor.fill, stroke: mbColor.stroke, 'stroke-width': '2.5' }));
        const h2t1 = el('text', { x: h2x, y: h2y - 10, 'text-anchor': 'middle', fill: '#ffffff', 'font-size': '12', 'font-weight': '800' });
        h2t1.textContent = 'MacBook-M1 (AI)';
        h2G.appendChild(h2t1);
        const h2t2 = el('text', { x: h2x, y: h2y + 7, 'text-anchor': 'middle', fill: mbColor.badge, 'font-size': '10', 'font-family': 'monospace', 'font-weight': '700' });
        h2t2.textContent = `STATUS: ${mbColor.text}`;
        h2G.appendChild(h2t2);
        const h2t3 = el('text', { x: h2x, y: h2y + 22, 'text-anchor': 'middle', fill: '#94a3b8', 'font-size': '9' });
        h2t3.textContent = 'Ollama AI Compute Cluster';
        h2G.appendChild(h2t3);
        h2G.addEventListener('click', selectHub2);
        svg.appendChild(h2G);

        function selectHub2() {
            document.querySelectorAll('.dom-btn').forEach(b => b.classList.remove('active'));
            document.getElementById('inspector').innerHTML = `<div style="font-weight:800;color:#60a5fa;font-size:14px">MacBook-M1 (AI Compute)</div><div style="color:${mbColor.badge};font-weight:700;font-size:11px;margin-top:2px">Stato: ${mbColor.text}</div><p style="color:#9ca3af;margin-top:6px;font-size:11px">Nodo esterno dedicato all'inferenza LLM e generazione vettoriale (Ollama).</p><div style="margin-top:10px;padding-top:8px;border-top:1px solid #374151;font-size:11px;line-height:1.7"><div style="display:flex;justify-content:space-between"><span style="color:#9ca3af">Modelli attivi:</span><strong>qwen2.5-coder, nomic-embed</strong></div><div style="display:flex;justify-content:space-between"><span style="color:#9ca3af">Protocollo:</span><strong style="font-family:monospace">HTTP / JSON API</strong></div></div>`;
        }

        // --- RENDER HUB 3 (RPi4-8GB) ---
        const h3G = el('g', { class: 'node-grp' });
        h3G.appendChild(el('rect', { x: h3x - 90, y: h3y - 32, width: 180, height: 64, rx: 12, fill: rpColor.fill, stroke: rpColor.stroke, 'stroke-width': '2.5' }));
        const h3t1 = el('text', { x: h3x, y: h3y - 10, 'text-anchor': 'middle', fill: '#ffffff', 'font-size': '12', 'font-weight': '800' });
        h3t1.textContent = 'RPi4-8GB (ERP)';
        h3G.appendChild(h3t1);
        const h3t2 = el('text', { x: h3x, y: h3y + 7, 'text-anchor': 'middle', fill: rpColor.badge, 'font-size': '10', 'font-family': 'monospace', 'font-weight': '700' });
        h3t2.textContent = `STATUS: ${rpColor.text}`;
        h3G.appendChild(h3t2);
        const h3t3 = el('text', { x: h3x, y: h3y + 22, 'text-anchor': 'middle', fill: '#94a3b8', 'font-size': '9' });
        h3t3.textContent = 'Core ERP & PostgreSQL DB';
        h3G.appendChild(h3t3);
        h3G.addEventListener('click', selectHub3);
        svg.appendChild(h3G);

        function selectHub3() {
            document.querySelectorAll('.dom-btn').forEach(b => b.classList.remove('active'));
            document.getElementById('inspector').innerHTML = `<div style="font-weight:800;color:#60a5fa;font-size:14px">RPi4-8GB (Core ERP & DB)</div><div style="color:${rpColor.badge};font-weight:700;font-size:11px;margin-top:2px">Stato: ${rpColor.text}</div><p style="color:#9ca3af;margin-top:6px;font-size:11px">Nodo server secondario per la gestione gestionale Aureus ERP e database persistente.</p><div style="margin-top:10px;padding-top:8px;border-top:1px solid #374151;font-size:11px;line-height:1.7"><div style="display:flex;justify-content:space-between"><span style="color:#9ca3af">Servizi:</span><strong>Aureus, LeadScout, Postgres</strong></div><div style="display:flex;justify-content:space-between"><span style="color:#9ca3af">Rete:</span><strong style="font-family:monospace">LAN / mDNS</strong></div></div>`;
        }

        // --- RENDER HUB 1 (RPi4-4GB Gateway & Edge) & DOMAINS ---
        const h1G = el('g', { class: 'node-grp' });
        h1G.appendChild(el('rect', { x: h1x - 110, y: h1y - 36, width: 220, height: 72, rx: 14, fill: '#1d4ed8', stroke: '#93c5fd', 'stroke-width': '3' }));
        const h1t1 = el('text', { x: h1x, y: h1y - 12, 'text-anchor': 'middle', fill: '#ffffff', 'font-size': '13', 'font-weight': '800' });
        h1t1.textContent = 'RPi4-4GB (Gateway & Edge)';
        h1G.appendChild(h1t1);
        const h1t2 = el('text', { x: h1x, y: h1y + 6, 'text-anchor': 'middle', fill: '#dbeafe', 'font-size': '10', 'font-family': 'monospace' });
        h1t2.textContent = `${domains.length} Domini • ${totalClicks} Visite`;
        h1G.appendChild(h1t2);
        const h1t3 = el('text', { x: h1x, y: h1y + 22, 'text-anchor': 'middle', fill: '#93c5fd', 'font-size': '10', 'font-family': 'monospace' });
        h1t3.textContent = `CPU ${hostStats.cpu}% • RAM ${hostStats.ram}% • Disk ${hostStats.disk}%`;
        h1G.appendChild(h1t3);
        h1G.addEventListener('click', selectHub1);
        svg.appendChild(h1G);

        function selectHub1() {
            document.querySelectorAll('.dom-btn').forEach(b => b.classList.remove('active'));
            document.getElementById('inspector').innerHTML = `<div style="font-weight:800;color:#60a5fa;font-size:14px">RPi4-4GB (Gateway & Edge)</div><p style="color:#9ca3af;margin-top:4px;font-size:11px">Nucleo centrale di routing, fail2ban, telemetria e sincronizzazione Apache.</p><div style="margin-top:10px;padding-top:8px;border-top:1px solid #374151;font-size:11px;line-height:1.8"><div style="display:flex;justify-content:space-between"><span style="color:#9ca3af">Domini collegati:</span><strong>${domains.length}</strong></div><div style="display:flex;justify-content:space-between"><span style="color:#9ca3af">Visite totali:</span><strong style="color:#34d399">${totalClicks}</strong></div><div style="display:flex;justify-content:space-between"><span style="color:#9ca3af">Visite oggi:</span><strong style="color:#60a5fa">${todayTotalClicks}</strong></div><div style="display:flex;justify-content:space-between"><span style="color:#9ca3af">CPU / RAM / Disco:</span><strong style="font-family:monospace">${hostStats.cpu}% / ${hostStats.ram}% / ${hostStats.disk}%</strong></div></div>`;
        }

        // Render Domains in an upper/outer arc spreading from Hub 1
        const domRadiusX = 380;
        const domRadiusY = 110;
        domains.forEach((d, idx) => {
            // Spread domains across angle from -Math.PI to 0 (top semicircle above Hub 1)
            const totalD = Math.max(1, domains.length);
            const angle = -Math.PI + (Math.PI * idx / (totalD - 1 || 1));
            const nx = h1x + domRadiusX * Math.cos(angle);
            const ny = h1y - 30 + domRadiusY * Math.sin(angle);
            const c = statusColors(d.status);

            // Line from Hub 1 to domain
            svg.appendChild(el('line', { x1: h1x, y1: h1y - 20, x2: nx, y2: ny, stroke: c.stroke, 'stroke-width': d.clicks > 0 ? '2' : '1.2', 'stroke-opacity': '0.7' }));

            const g = el('g', { class: 'node-grp' });
            g.appendChild(el('rect', { x: nx - 85, y: ny - 22, width: 170, height: 44, rx: 8, fill: c.fill, stroke: c.stroke, 'stroke-width': '1.8' }));

            const t1 = el('text', { x: nx, y: ny - 5, 'text-anchor': 'middle', fill: '#f9fafb', 'font-size': '11', 'font-weight': '700' });
            t1.textContent = d.name.length > 18 ? d.name.slice(0, 17) + '…' : d.name;
            g.appendChild(t1);

            const t2 = el('text', { x: nx, y: ny + 11, 'text-anchor': 'middle', fill: '#93c5fd', 'font-size': '9', 'font-family': 'monospace' });
            t2.textContent = `/t/${d.slug} • ${d.clicks}`;
            g.appendChild(t2);

            g.addEventListener('click', () => selectDomainById(d.id));
            g.addEventListener('dblclick', () => { window.top.location.href = d.show_url; });
            svg.appendChild(g);
        });

        function selectDomainById(id) {
            const d = domains.find(x => x.id === id);
            if (!d) return;
            document.querySelectorAll('.dom-btn').forEach(b => b.classList.remove('active'));
            const btn = document.getElementById('btn-dom-' + id);
            if (btn) btn.classList.add('active');
            const c = statusColors(d.status);
            const errHtml = d.last_error ? `<div class="err-box"><strong>Ultimo log:</strong><br>${d.last_error}</div>` : `<div style="margin-top:8px;font-size:11px;color:#34d399">Nessun errore recente nei log Apache.</div>`;

            const actionButtons = `
                <div style="margin-top:10px;padding-top:8px;border-top:1px solid #374151;font-size:11px">
                    <div style="font-size:10px;color:#9ca3af;font-weight:700;text-transform:uppercase;margin-bottom:6px">Stato Operativo &amp; Azioni</div>
                    <div style="display:flex;gap:4px;margin-bottom:6px">
                        <form action="${d.update_status_url}" method="POST" style="flex:1">
                            <input type="hidden" name="_token" value="${csrfToken}">
                            <input type="hidden" name="operational_status" value="active">
                            <button type="submit" style="width:100%;padding:4px 2px;background:${d.operational_status==='active'?'#064e3b':'#1f2937'};border:1px solid ${d.operational_status==='active'?'#10b981':'#374151'};color:${d.operational_status==='active'?'#34d399':'#9ca3af'};border-radius:4px;font-size:10px;cursor:pointer;font-weight:700">Attivo</button>
                        </form>
                        <form action="${d.update_status_url}" method="POST" style="flex:1">
                            <input type="hidden" name="_token" value="${csrfToken}">
                            <input type="hidden" name="operational_status" value="maintenance">
                            <button type="submit" style="width:100%;padding:4px 2px;background:${d.operational_status==='maintenance'?'#451a03':'#1f2937'};border:1px solid ${d.operational_status==='maintenance'?'#f59e0b':'#374151'};color:${d.operational_status==='maintenance'?'#fbbf24':'#9ca3af'};border-radius:4px;font-size:10px;cursor:pointer;font-weight:700">Manutenzione</button>
                        </form>
                        <form action="${d.update_status_url}" method="POST" style="flex:1">
                            <input type="hidden" name="_token" value="${csrfToken}">
                            <input type="hidden" name="operational_status" value="offline">
                            <button type="submit" style="width:100%;padding:4px 2px;background:${d.operational_status==='offline'?'#450a0a':'#1f2937'};border:1px solid ${d.operational_status==='offline'?'#ef4444':'#374151'};color:${d.operational_status==='offline'?'#f87171':'#9ca3af'};border-radius:4px;font-size:10px;cursor:pointer;font-weight:700">Offline</button>
                        </form>
                    </div>
                    <form action="${d.git_push_url}" method="POST">
                        <input type="hidden" name="_token" value="${csrfToken}">
                        <button type="submit" style="width:100%;padding:6px;background:#312e81;border:1px solid #6366f1;color:#e0e7ff;border-radius:6px;font-size:11px;font-weight:700;cursor:pointer">Push Git Ora &rarr;</button>
                    </form>
                </div>
            `;

            document.getElementById('inspector').innerHTML = `<div style="font-weight:800;color:#fff;font-size:14px">${d.name}</div><div style="margin-top:4px;color:${c.badge};font-weight:700;font-size:11px">${c.label}</div><div style="margin-top:10px;padding-top:8px;border-top:1px solid #374151;font-size:11px;line-height:1.7"><div><span style="color:#9ca3af">Slug:</span> <span style="font-family:monospace;color:#a5b4fc">/t/${d.slug}</span></div><div><span style="color:#9ca3af">Cartella:</span> <span style="font-family:monospace">${d.folder}</span></div><div><span style="color:#9ca3af">Traffico oggi / tot:</span> <strong style="color:#34d399">${d.today_clicks}</strong> / <strong>${d.clicks}</strong></div></div>${errHtml}${actionButtons}<a href="${d.show_url}" target="_top" class="cta" style="margin-top:8px">Apri Scheda 3 Pilastri &rarr;</a>`;
        }

        selectHub1();
    </script>
</body>
</html>
