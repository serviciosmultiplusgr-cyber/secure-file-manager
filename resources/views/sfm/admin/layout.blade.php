<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Secure File Manager</title>
    <link rel="stylesheet" href="/documentos.css">
</head>
<body class="admin">
<header><nav>
    <strong>Secure File Manager</strong>
    <a href="/panel">Mi cuenta</a><a href="/archivos">Archivos</a><a href="/historial">Historial</a>
    <form action="/logout" method="post">@csrf<button>Salir</button></form>
</nav></header>
<main>
    <p class="eyebrow"><a href="/admin">Administración</a> · {{ auth()->user()->name }}</p>
    <h1>@yield('title')</h1>
    @if(session('ok'))<p role="status">{{ session('ok') }}</p>@endif
    @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    @yield('content')
</main>
</body></html>
