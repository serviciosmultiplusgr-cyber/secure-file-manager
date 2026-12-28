@extends('sfm.admin.layout')
@section('title', 'Usuarios y áreas')
@section('content')
<nav><a href="/admin/usuarios/nuevo" class="create">+ Nuevo usuario</a>
<a href="/admin/areas/nueva" class="create">+ Nueva área</a><a href="#areas">Ver áreas</a></nav>
<section>
<h2>Usuarios · {{ $users->total() }}</h2>
@if($selected)<p>Área seleccionada · {{ $selected }}</p>@endif
<form class="row" action="/admin">
    @if($area)<input type="hidden" name="area" value="{{ $area }}">@endif
    <input type="search" name="q" aria-label="Buscar usuario" placeholder="Buscar por nombre o correo" maxlength="100" value="{{ $q }}">
    <button>Buscar</button><a href="/admin">Limpiar</a>
</form>
@forelse($users as $user)
<article>
    <div><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></div>
    <div>{{ $user->role }}<small>{{ $user->area ?? ($managed->get($user->id)?->pluck('name')->implode(', ') ?: 'Sin área') }}</small></div>
    <span class="{{ $user->active ? 'on' : 'off' }}">{{ $user->active ? 'Activo' : 'Inactivo' }}</span>
    <a href="/admin/usuarios/{{ $user->id }}">Editar</a>
</article>
@empty<p>No se encontraron usuarios.</p>@endforelse
@include('sfm.admin.pages', ['list' => $users])
</section>
<section id="areas">
<h2>Áreas · {{ $areas->total() }}</h2>
@forelse($areas as $unit)
<article>
    <div><strong>{{ $unit->name }}</strong></div>
    <span class="{{ $unit->active ? 'on' : 'off' }}">{{ $unit->active ? 'Activa' : 'Inactiva' }}</span>
    <a href="/admin?area={{ $unit->id }}">Ver integrantes</a>
    <a href="/admin/areas/{{ $unit->id }}">Editar</a>
</article>
@empty<p>Crea tu primera área.</p>@endforelse
@include('sfm.admin.pages', ['list' => $areas])
</section>
@endsection
