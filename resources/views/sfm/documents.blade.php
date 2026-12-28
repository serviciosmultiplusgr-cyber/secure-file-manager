<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mis archivos · Secure File Manager</title>
<link rel="stylesheet" href="/documentos.css">
</head>
<body>
<header><nav><strong>Secure File Manager</strong><a href="/panel">Mi cuenta</a>
@if(\App\Policies\AuditPolicy::allowed(auth()->user()))
    <a href="/historial">Historial de acciones</a>
    @endif
    <form method="post" action="/logout">@csrf<button>Salir</button></form></nav></header>
<main>
<p class="eyebrow">{{ auth()->user()->name }}</p>
<h1>Mis archivos</h1>
@if(session('ok'))<p role="status">{{ session('ok') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<section>
<h2>Cargar archivo</h2>
<p>PDF, JPG, PNG o TXT · Máximo 20 MiB por archivo</p>
@if($global || $areas)
<form method="post" action="/archivos" enctype="multipart/form-data" class="row">
@csrf
<input aria-label="Archivo" name="file" type="file" required accept=".jpg,.jpeg,.png,.txt,.pdf">
@if($global)<span>Sin área asignada</span>
@else
<select name="area_id" aria-label="Área de destino" required>
@if(count($areas)>1)<option value="">Selecciona un área</option>@endif
@foreach($areas as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
</select>
@endif
<button>Cargar</button></form>
@else<p>Solicita un área activa al administrador para poder cargar archivos.</p>@endif
</section>
<section>
<form class="row" action="/archivos">
<input type="search" name="q" value="{{ $q }}" placeholder="Buscar por nombre" aria-label="Nombre del archivo" maxlength="160">
<button>Buscar</button>@if($q!=='')<a href="/archivos">Limpiar</a>@endif
</form>
<p>Resultados · {{ $docs->total() }}</p>
@forelse($docs as $d)
<article>
<div><strong>{{ $d->original_name }}</strong>
<small>{{ $d->owner }} · {{ $d->area ?? 'Sin área' }} · {{ number_format($d->size/1024,1) }} KiB · {{ $d->created_at }} UTC</small></div>
<a href="/archivos/{{ $d->id }}/descargar">Descargar</a>
@if($d->can_delete)
<details><summary>Eliminar</summary>
<form method="post" action="/archivos/{{ $d->id }}">@csrf @method('DELETE')
<p>¿Retirar este archivo para todos?</p><button class="danger">Confirmar eliminación</button></form></details>
@endif
</article>
@empty<p>No hay archivos para mostrar.</p>@endforelse
<nav>
@if($docs->previousPageUrl())<a href="{{ $docs->previousPageUrl() }}">Anterior</a>@endif
<span>Página {{ $docs->currentPage() }} de {{ $docs->lastPage() }}</span>
@if($docs->nextPageUrl())<a href="{{ $docs->nextPageUrl() }}">Siguiente</a>@endif
</nav></section>
</main></body></html>
