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
        svg { width: 100%; height: 100%; max-height: 740px; }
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
            <svg id="ecoSvg" viewBox="0 0 1360 760" preserveAspectRatio="xMidYMid meet"></svg>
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

                const h1x = 680, h1y = 255;
        const h2x = 200, h2y = 530;
        const h3x = 620, h3y = 530;
        const h4x = 1100, h4y = 530;

        [
            [h1x, h1y, h2x, h2y, "#6366f1", "2.5", "0.7"],
            [h1x, h1y, h3x, h3y, "#6366f1", "2.5", "0.7"],
            [h1x, h1y, h4x, h4y, "#6366f1", "2", "0.55"],
            [h2x, h2y, h3x, h3y, "#818cf8", "1.8", "0.45"],
            [h3x, h3y, h4x, h4y, "#818cf8", "1.8", "0.45"]
        ].forEach(([x1, y1, x2, y2, col, sw, op]) => {
            svg.appendChild(el("line", { x1, y1, x2, y2, stroke: col, "stroke-width": sw, class: "dash-line", "stroke-opacity": op }));
        });

        function renderLeafGroup(parentX, parentY, leafs, colorObj, hubTitle, spacing = 128) {
            const startX = parentX - ((leafs.length - 1) * spacing) / 2;
            leafs.forEach((lf, idx) => {
                const lx = startX + (idx * spacing);
                const ly = parentY + 115;
                svg.appendChild(el("line", { x1: parentX, y1: parentY + 32, x2: lx, y2: ly - 22, stroke: colorObj.stroke, "stroke-width": "1.5", "stroke-opacity": "0.6" }));
                const lg = el("g", { class: "node-grp" });
                lg.appendChild(el("rect", { x: lx - 58, y: ly - 22, width: 116, height: 44, rx: 7, fill: "#0f172a", stroke: colorObj.stroke, "stroke-width": "1.5" }));
                const t1 = el("text", { x: lx, y: ly - 4, "text-anchor": "middle", fill: "#f3f4f6", "font-size": "10", "font-weight": "700" });
                t1.textContent = lf.name.length > 17 ? lf.name.slice(0, 16) + "…" : lf.name;
                lg.appendChild(t1);
                const t2 = el("text", { x: lx, y: ly + 11, "text-anchor": "middle", fill: colorObj.badge, "font-size": "9", "font-family": "monospace" });
                t2.textContent = lf.sub || colorObj.text;
                lg.appendChild(t2);
                lg.addEventListener("click", () => {
                    document.getElementById("inspector").innerHTML = `<div style="font-weight:800;color:#60a5fa;font-size:14px">${lf.name}</div><div style="color:${colorObj.badge};font-weight:700;font-size:11px;margin-top:2px">Stato: ${colorObj.text}</div><p style="color:#9ca3af;margin-top:6px;font-size:11px">${lf.role}</p><div style="margin-top:10px;padding-top:8px;border-top:1px solid #374151;font-size:11px"><span style="color:#9ca3af">Parent Hub:</span> <strong>${hubTitle}</strong></div>`;
                });
                svg.appendChild(lg);
            });
        }

        const mbOnline = (externalNodes.macbook_m1 || "standby") === "online";
        const mbColor = mbOnline ? { stroke: "#10b981", fill: "#064e3b", badge: "#34d399", text: "ONLINE" } : { stroke: "#64748b", fill: "#1f2937", badge: "#9ca3af", text: "STANDBY" };
        renderLeafGroup(h2x, h2y, [
            { name: "qwen2.5-coder:3b", role: "LLM Code & Log Analyst (Ollama)", sub: mbOnline ? "READY" : "OFF" },
            { name: "nomic-embed-text", role: "Vector Embedding Engine", sub: mbOnline ? "READY" : "OFF" }
        ], mbColor, "MacBook-M1 (AI Compute)", 135);

        const rpOnline = (externalNodes.rpi4_8gb || "standby") === "online";
        const rpColor = rpOnline ? { stroke: "#10b981", fill: "#064e3b", badge: "#34d399", text: "ONLINE" } : { stroke: "#64748b", fill: "#1f2937", badge: "#9ca3af", text: "STANDBY" };
        renderLeafGroup(h3x, h3y, [
            { name: "Aureus ERP", role: "Enterprise Management System", sub: rpOnline ? "ACTIVE" : "STANDBY" },
            { name: "LeadScout AI", role: "Prospezione Ristoranti & CRM", sub: rpOnline ? "ACTIVE" : "STANDBY" },
            { name: "PostgreSQL+pgvec", role: "Vector DB & Storage", sub: rpOnline ? "ACTIVE" : "STANDBY" }
        ], rpColor, "RPi4-8GB (Core ERP & DB)", 132);

        const nasOnline = (externalNodes.nas_storage || "standby") === "online";
        const nasColor = nasOnline ? { stroke: "#10b981", fill: "#064e3b", badge: "#34d399", text: "ONLINE" } : { stroke: "#64748b", fill: "#1f2937", badge: "#9ca3af", text: "STANDBY" };
        renderLeafGroup(h4x, h4y, [
            { name: "ZFS / RAID Vault", role: "Storage 4x1TB Ridondato", sub: nasOnline ? "MOUNTED" : "STANDBY" },
            { name: "Git Bare Repos", role: "Mirror Repository Ecosistema", sub: nasOnline ? "READY" : "STANDBY" },
            { name: "Archivio Dossier", role: "Backup Notturni & PDF", sub: nasOnline ? "READY" : "STANDBY" }
        ], nasColor, "NAS-Storage (Vault 192.168.178.200)", 132);

        function drawSubHub(hx, hy, title, subtitle, colorObj, desc) {
            const g = el("g", { class: "node-grp" });
            g.appendChild(el("rect", { x: hx - 95, y: hy - 32, width: 190, height: 64, rx: 12, fill: colorObj.fill, stroke: colorObj.stroke, "stroke-width": "2.5" }));
            const t1 = el("text", { x: hx, y: hy - 10, "text-anchor": "middle", fill: "#ffffff", "font-size": "12", "font-weight": "800" });
            t1.textContent = title; g.appendChild(t1);
            const t2 = el("text", { x: hx, y: hy + 7, "text-anchor": "middle", fill: colorObj.badge, "font-size": "10", "font-family": "monospace", "font-weight": "700" });
            t2.textContent = `STATUS: ${colorObj.text}`; g.appendChild(t2);
            const t3 = el("text", { x: hx, y: hy + 22, "text-anchor": "middle", fill: "#94a3b8", "font-size": "9" });
            t3.textContent = subtitle; g.appendChild(t3);
            g.addEventListener("click", () => {
                document.querySelectorAll(".dom-btn").forEach(b => b.classList.remove("active"));
                document.getElementById("inspector").innerHTML = `<div style="font-weight:800;color:#60a5fa;font-size:14px">${title}</div><div style="color:${colorObj.badge};font-weight:700;font-size:11px;margin-top:2px">Stato: ${colorObj.text}</div><p style="color:#9ca3af;margin-top:6px;font-size:11px">${desc}</p>`;
            });
            svg.appendChild(g);
        }

        drawSubHub(h2x, h2y, "MacBook-M1 (AI)", "Ollama AI Compute Worker", mbColor, "Nodo inferenza LLM e analisi log (Ollama 192.168.178.186).");
        drawSubHub(h3x, h3y, "RPi4-8GB (ERP)", "Core ERP & Vector DB", rpColor, "Nodo secondario per Aureus ERP, LeadScout AI e PostgreSQL (192.168.178.101).");
        drawSubHub(h4x, h4y, "NAS-Storage (Vault)", "Cold Storage & Git Bare", nasColor, "Server storage 11TB ZFS/RAID per backup e repo Git bare (192.168.178.200).");

        const h1G = el("g", { class: "node-grp" });
        h1G.appendChild(el("rect", { x: h1x - 120, y: h1y - 36, width: 240, height: 72, rx: 14, fill: "#1d4ed8", stroke: "#93c5fd", "stroke-width": "3" }));
        const h1t1 = el("text", { x: h1x, y: h1y - 12, "text-anchor": "middle", fill: "#ffffff", "font-size": "13", "font-weight": "800" });
        h1t1.textContent = "RPi4-4GB (Gateway & Edge)"; h1G.appendChild(h1t1);
        const h1t2 = el("text", { x: h1x, y: h1y + 6, "text-anchor": "middle", fill: "#dbeafe", "font-size": "10", "font-family": "monospace" });
        h1t2.textContent = `${domains.length} Domini • ${totalClicks} Visite Umane`; h1G.appendChild(h1t2);
        const h1t3 = el("text", { x: h1x, y: h1y + 22, "text-anchor": "middle", fill: "#93c5fd", "font-size": "10", "font-family": "monospace" });
        h1t3.textContent = `CPU ${hostStats.cpu}% • RAM ${hostStats.ram}% • Disk ${hostStats.disk}%`; h1G.appendChild(h1t3);
        function selectHub1() {
            document.querySelectorAll(".dom-btn").forEach(b => b.classList.remove("active"));
            document.getElementById("inspector").innerHTML = `<div style="font-weight:800;color:#60a5fa;font-size:14px">RPi4-4GB (Gateway & Edge)</div><p style="color:#9ca3af;margin-top:4px;font-size:11px">Nucleo centrale di routing, fail2ban e telemetria.</p><div style="margin-top:10px;padding-top:8px;border-top:1px solid #374151;font-size:11px;line-height:1.8"><div style="display:flex;justify-content:space-between"><span>Domini:</span><strong>${domains.length}</strong></div><div style="display:flex;justify-content:space-between"><span>Visite umane:</span><strong style="color:#34d399">${totalClicks}</strong></div><div style="display:flex;justify-content:space-between"><span>Oggi:</span><strong style="color:#60a5fa">${todayTotalClicks}</strong></div><div style="display:flex;justify-content:space-between"><span>CPU/RAM/Disk:</span><strong>${hostStats.cpu}%/${hostStats.ram}%/${hostStats.disk}%</strong></div></div>`;
        }
        h1G.addEventListener("click", selectHub1);
        svg.appendChild(h1G);

        domains.forEach((d, idx) => {
            const totalD = Math.max(1, domains.length);
            const angle = -Math.PI * 0.96 + (Math.PI * 0.92 * idx / (totalD - 1 || 1));
            const isOuter = (idx % 2 === 0);
            const rx = isOuter ? 570 : 420;
            const ry = isOuter ? 205 : 115;
            const nx = h1x + rx * Math.cos(angle);
            const ny = h1y - 18 + ry * Math.sin(angle);
            const c = statusColors(d.status);
            svg.appendChild(el("line", { x1: h1x, y1: h1y - 20, x2: nx, y2: ny, stroke: c.stroke, "stroke-width": d.clicks > 0 ? "2" : "1.2", "stroke-opacity": "0.6" }));
            const g = el("g", { class: "node-grp" });
            g.appendChild(el("rect", { x: nx - 78, y: ny - 19, width: 156, height: 38, rx: 8, fill: c.fill, stroke: c.stroke, "stroke-width": "1.8" }));
            const t1 = el("text", { x: nx, y: ny - 3, "text-anchor": "middle", fill: "#f9fafb", "font-size": "10.5", "font-weight": "700" });
            t1.textContent = d.name.length > 18 ? d.name.slice(0, 17) + "…" : d.name; g.appendChild(t1);
            const t2 = el("text", { x: nx, y: ny + 11, "text-anchor": "middle", fill: "#93c5fd", "font-size": "8.5", "font-family": "monospace" });
            t2.textContent = `/t/${d.slug} • ${d.clicks}`; g.appendChild(t2);
            g.addEventListener("click", () => selectDomainById(d.id));
            g.addEventListener("dblclick", () => { window.top.location.href = d.show_url; });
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
