<!DOCTYPE html>
<html lang="{{ $language ?? 'it' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'Project Dossier' }}</title>
    <style>
        @page {
            margin: 20mm 15mm 20mm 15mm;
            @bottom-right {
                content: "Pag. " counter(page) " / " counter(pages);
                font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
                font-size: 8pt;
                color: #64748b;
            }
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.5;
            color: #1e293b;
            background-color: #ffffff;
            margin: 0;
            padding: 0;
        }
        h1, h2, h3, h4 {
            color: #0f172a;
            margin-top: 0;
        }
        h1 {
            font-size: 18pt;
            font-weight: bold;
            margin-bottom: 2px;
        }
        h2 {
            font-size: 13pt;
            font-weight: bold;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 4px;
            margin-top: 22px;
            margin-bottom: 10px;
            color: #1e293b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        h3 {
            font-size: 11pt;
            font-weight: bold;
            margin-top: 14px;
            margin-bottom: 6px;
            color: #334155;
        }
        p {
            margin: 0 0 10px 0;
        }
        ul, ol {
            margin: 0 0 10px 0;
            padding-left: 20px;
        }
        li {
            margin-bottom: 4px;
        }
        code, pre {
            font-family: Courier, monospace;
            font-size: 9pt;
            background-color: #f1f5f9;
            padding: 2px 4px;
            border-radius: 3px;
        }
        pre {
            padding: 10px;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th, td {
            padding: 8px 10px;
            vertical-align: top;
            text-align: left;
            font-size: 9.5pt;
        }
        .header-table {
            border-bottom: 2px solid #cbd5e1;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .subtitle {
            font-size: 10pt;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .badge {
            display: inline-block;
            background-color: #2563eb;
            color: #ffffff;
            font-size: 8pt;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 4px;
            text-transform: uppercase;
            text-align: right;
        }
        .meta-info {
            font-size: 8.5pt;
            color: #475569;
            text-align: right;
        }
        .summary-box {
            background-color: #f8fafc;
            border-left: 4px solid #2563eb;
            border-top: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
            padding: 14px 16px;
            margin-bottom: 25px;
            border-radius: 0 4px 4px 0;
        }
        .summary-title {
            font-weight: bold;
            font-size: 10.5pt;
            color: #1e293b;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .footer-table {
            border-top: 1px solid #cbd5e1;
            padding-top: 12px;
            margin-top: 30px;
            font-size: 8.5pt;
            color: #475569;
        }
        .disclaimer {
            font-size: 7.5pt;
            color: #94a3b8;
            margin-top: 8px;
            line-height: 1.3;
        }
        .section-block {
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

    @php
        $lang = $language ?? 'it';
        $subtitles = [
            'it' => 'Dossier Tecnico & Architetturale',
            'en' => 'Technical & Architectural Dossier',
            'es' => 'Dossier Técnico y Arquitectónico'
        ];
        $summaryTitles = [
            'it' => 'Sintesi Esecutiva',
            'en' => 'Executive Summary',
            'es' => 'Resumen Ejecutivo'
        ];
        $disclaimers = [
            'it' => 'Documento riservato e confidenziale. Proprietà intellettuale protetta ai sensi del GDPR e delle normative sul diritto d\'autore. Ogni duplicazione o diffusione non autorizzata è vietata.',
            'en' => 'Confidential and proprietary document. Intellectual property protected under GDPR and copyright laws. Any unauthorized duplication or distribution is strictly prohibited.',
            'es' => 'Documento confidencial y propietario. Propiedad intelectual protegida bajo el RGPD y las leyes de derechos de autor. Queda prohibida cualquier duplicación o difusión no autorizada.'
        ];
        $authorData = is_array($author ?? null) ? $author : [
            'name' => 'Fabio Frigeri',
            'role' => 'Senior Full-Stack Developer & System Architect',
            'phone' => '+39 347 0000000',
            'whatsapp' => '+39 347 0000000',
            'email' => 'fabio@example.com',
            'website' => 'https://observability.local',
            'linkedin' => '',
            'github' => ''
        ];
    @endphp

    <!-- HEADER TABLE -->
    <table class="header-table" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td width="70%" style="vertical-align: middle;">
                <table cellpadding="0" cellspacing="0">
                    <tr>
                        @if(!empty($logoBase64))
                        <td style="padding-right: 15px; vertical-align: middle;">
                            <img src="{{ $logoBase64 }}" alt="Logo" style="max-height: 55px; width: auto; display: block;">
                        </td>
                        @endif
                        <td style="vertical-align: middle;">
                            <h1>{{ $title ?? ($domain->name ?? 'Project Dossier') }}</h1>
                            <div class="subtitle">{{ $subtitles[$lang] ?? $subtitles['it'] }}</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td width="30%" class="meta-info" style="vertical-align: middle;">
                <div><span class="badge">{{ strtoupper($lang) }}</span></div>
                <div style="margin-top: 5px;"><strong>Data:</strong> {{ $generatedAt ?? date('d/m/Y') }}</div>
                @if(isset($domain) && is_object($domain) && !empty($domain->url))
                <div style="margin-top: 2px; color: #2563eb; font-size: 8pt;">{{ $domain->url }}</div>
                @endif
            </td>
        </tr>
    </table>

    <!-- EXECUTIVE SUMMARY -->
    @if(!empty($summaryPitch))
    <div class="summary-box">
        <div class="summary-title">{{ $summaryTitles[$lang] ?? $summaryTitles['it'] }}</div>
        <div>{!! nl2br(e($summaryPitch)) !!}</div>
    </div>
    @endif

    @if(!empty($missionText))
    <div style="background: #f0fdf4; border-left: 4px solid #10b981; padding: 12px 15px; margin-bottom: 18px; border-radius: 4px;">
        <div style="font-size: 9pt; font-weight: bold; color: #065f46; text-transform: uppercase; margin-bottom: 5px;">Visione, Identità &amp; Missione del Progetto</div>
        <div style="font-size: 9.5pt; color: #1e293b; line-height: 1.5;">{!! nl2br(e($missionText)) !!}</div>
    </div>
    @endif

    @if(!empty($diagramBase64))
    <div style="text-align: center; margin: 16px 0 20px 0; padding: 10px; border: 1px solid #e2e8f0; border-radius: 6px; background: #f8fafc;">
        <div style="font-size: 8.5pt; font-weight: bold; color: #475569; text-transform: uppercase; margin-bottom: 8px;">Mappa Architetturale &amp; Flusso Dati</div>
        <img src="{{ $diagramBase64 }}" alt="Architecture Diagram" style="max-width: 100%; height: auto;">
    </div>
    @endif

    <!-- TECHNICAL BODY / SECTIONS -->
    @if(!empty($sections) && is_array($sections))
        @foreach($sections as $section)
        <div class="section-block">
            @if(!empty($section['title']))
            <h2>{{ $section['title'] }}</h2>
            @endif
            @if(!empty($section['content']))
            <div>{!! $section['content'] !!}</div>
            @endif
        </div>
        @endforeach
    @endif

    <!-- INSTITUTIONAL FOOTER -->
    <table class="footer-table" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td width="50%" style="vertical-align: top;">
                <div><strong>{{ $authorData['name'] ?? 'Fabio Frigeri' }}</strong></div>
                <div style="color: #64748b; font-size: 8pt;">{{ $authorData['role'] ?? 'Senior Full-Stack & System Architect' }}</div>
                <div style="margin-top: 4px;">
                    @if(!empty($authorData['phone'])) Tel: {{ $authorData['phone'] }} @endif
                    @if(!empty($authorData['whatsapp'])) | WA: {{ $authorData['whatsapp'] }} @endif
                </div>
            </td>
            <td width="50%" style="vertical-align: top; text-align: right;">
                @if(!empty($authorData['email']))<div>Email: {{ $authorData['email'] }}</div>@endif
                @if(!empty($authorData['website']))<div>Web: {{ $authorData['website'] }}</div>@endif
                @if(!empty($authorData['linkedin']))<div>LinkedIn: {{ $authorData['linkedin'] }}</div>@endif
                @if(!empty($authorData['github']))<div>GitHub: {{ $authorData['github'] }}</div>@endif
            </td>
        </tr>
        <tr>
            <td colspan="2" style="padding-top: 8px;">
                <div class="disclaimer">
                    {{ $disclaimers[$lang] ?? $disclaimers['it'] }}
                </div>
            </td>
        </tr>
    </table>

</body>
</html>
