<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Historial de acciones · Secure File Manager</title>
    <link rel="stylesheet" href="/documentos.css">
</head>
<body class="audit">
<header><nav>
    <strong>Secure File Manager</strong>
    <a href="/panel">Mi cuenta</a><a href="/archivos">Mis archivos</a>
    <form method="post" action="/logout">@csrf<button>Salir</button></form>
</nav></header>
<main>
    <p class="eyebrow">Auditoría · Solo lectura</p>
    <h1>Historial de acciones</h1>
    <p>Hora de Guatemala · Los indicadores reflejan los filtros seleccionados.</p>
    @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    <section aria-label="Filtros">
        <form method="get" action="/historial" class="filters">
            <label>Buscar<input type="search" name="q" maxlength="160" placeholder="Usuario, archivo o ID de petición" value="{{ $filters['q'] ?? '' }}"></label>
            <label>Acción<select name="action"><option value="">Todas las acciones</option>
            @foreach($actions as $key => $value)
                <option value="{{ $key }}" @selected(($filters['action'] ?? '') === $key)>{{ $value }}</option>
            @endforeach
            </select></label>
            <label>Desde<input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
            <label>Hasta<input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
            <button>Filtrar</button><a href="/historial">Limpiar</a>
        </form>
    </section>
    <div class="metrics">
    @foreach($counts as $name => $number)
        <div>{{ $name }}<strong>{{ number_format($number) }}</strong></div>
    @endforeach
    </div>
    <section>
        <h2>Actividad registrada</h2>
        @forelse($events as $event)
        <article>
            <div>
                <span class="badge {{ str_starts_with($event->action, 'denied_') || $event->action === 'login_failed' ? 'warning' : '' }}">{{ $event->label }}</span>
                <small>{{ $event->local_time }}</small>
            </div>
            <div>
                <strong>{{ $event->user_snapshot }}</strong>
                <small>{{ $event->role_snapshot ?? 'Sin rol registrado' }} · {{ $event->area_snapshot ?? 'Sin área' }}</small>
                @if($event->admin_subject)<small>Registro afectado · {{ $event->admin_subject }}</small>@endif
                @if($event->file_snapshot)<small>Archivo · {{ $event->file_snapshot }}</small>@endif
            </div>
            <details>
                <summary>Detalles</summary>
                <dl>
                    <dt>IP de origen</dt><dd>{{ $event->ip_address }}</dd>
                    <dt>ID de petición</dt><dd>{{ $event->request_id }}</dd>
                    @if($event->document_id)<dt>ID de documento</dt><dd>{{ $event->document_id }}</dd>@endif
                </dl>
            </details>
        </article>
        @empty
        <p>No hay eventos en esta página. <a href="/historial">Restablecer filtros</a></p>
        @endforelse
        <nav aria-label="Paginación">
            @if($events->previousPageUrl())<a href="{{ $events->previousPageUrl() }}">Anterior</a>@endif
            <span>Página {{ $events->currentPage() }} de {{ $events->lastPage() }}</span>
            @if($events->nextPageUrl())<a href="{{ $events->nextPageUrl() }}">Siguiente</a>@endif
        </nav>
    </section>
</main>
</body></html>
