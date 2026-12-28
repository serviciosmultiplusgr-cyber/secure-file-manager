<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title') · Secure File Manager</title>
    <link rel="stylesheet" href="/sfm.css">
</head>
<body>
<main>
    <aside>
        <div class="brand">
            <svg width="33" height="36" viewBox="0 0 36 40" aria-hidden="true">
                <path fill="#64e8c4" d="M18 0 35 7v11Q35 31 18 40 1 31 1 18V7Z"/>
                <path fill="#10384a" d="M8 13h8l3 3h9v11H8Z"/>
            </svg>
            Secure File Manager
        </div>
        <svg class="art" viewBox="0 0 410 270" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="folder" x1="0" y1="0" x2="1" y2="1">
                    <stop stop-color="#74ecd1"/><stop offset="1" stop-color="#11979e"/>
                </linearGradient>
                <linearGradient id="sheet" x1="0" y1="0" x2="0" y2="1">
                    <stop stop-color="white"/><stop offset="1" stop-color="#77becb"/>
                </linearGradient>
            </defs>
            <g stroke="#78c3d7" opacity=".26">
                <ellipse cx="206" cy="146" rx="196" ry="79" transform="rotate(-20 206 146)"/>
                <circle cx="206" cy="142" r="120" stroke-dasharray="4 6"/>
                <path d="M36 132h340M204 9v250" stroke-dasharray="3 6"/>
            </g>
            <g fill="#6ee6c9"><circle cx="56" cy="231" r="4"/><circle cx="365" cy="62" r="4"/><circle cx="104" cy="72" r="3"/></g>
            <g transform="rotate(-7 210 148)">
                <path fill="#128c96" stroke="#7ae1d3" d="M90 91q0-12 12-12h70l23 22h99q12 0 12 12v103q0 12-12 12H102q-12 0-12-12Z"/>
                <rect x="125" y="69" width="144" height="138" rx="8" fill="#62acbf" transform="rotate(-6 125 69)"/>
                <rect x="145" y="45" width="136" height="148" rx="9" fill="url(#sheet)" transform="rotate(10 145 45)"/>
                <path d="m165 75 58 10m-61 4 85 15m-87-1 64 11" stroke="#70aaba" stroke-width="5" stroke-linecap="round"/>
                <path d="M90 215 72 134q-3-13 10-13h187q12 0 15 13l22 81q2 13-12 13H105q-12 0-15-13Z" fill="url(#folder)" stroke="#acf8e5"/>
            </g>
            <path d="m285 140 45 17v30q0 33-45 55-45-22-45-55v-30Z" fill="#0c4054" stroke="#89f3db" stroke-width="3"/>
            <path d="m265 188 14 14 27-31" stroke="#76f6d1" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <div class="copy"><h2>Tu espacio de trabajo</h2>
        <p>El acceso a los documentos depende de tu rol y de las áreas asignadas.</p></div>
    </aside>
    <section>@yield('content')</section>
</main>
</body>
</html>
