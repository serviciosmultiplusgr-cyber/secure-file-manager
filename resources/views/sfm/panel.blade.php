@extends('sfm.layout')
@section('title', 'Mi cuenta')
@section('content')
    <div class="tag">Sesión activa</div>
    <h1>{{ $name }}</h1>
    <p>{{ $email }}</p>
    <dl>
        <dt>Rol</dt><dd>{{ $role }}</dd>
        <dt>Alcance actual</dt><dd>{{ $scope }}</dd>
    </dl>
    <form method="get" action="/archivos"><button type="submit">Mis archivos</button></form><br>
    @if(\App\Policies\AuditPolicy::allowed(auth()->user()))
    <a class="account-history" href="/historial">Historial de acciones</a>
    @endif
    @if(\App\Http\Middleware\Administrator::allowed(auth()->user()))
        <a class="account-history" href="/admin">Administrar usuarios y áreas</a>
    @endif
    <form method="post" action="/logout">
        @csrf
        <button type="submit">Cerrar sesión</button>
    </form>
    <footer>Si tu rol o área son incorrectos, comunícate con el administrador.</footer>
@endsection
