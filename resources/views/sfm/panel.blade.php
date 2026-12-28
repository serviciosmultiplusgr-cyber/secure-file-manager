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
    <form method="post" action="/logout">
        @csrf
        <button type="submit">Cerrar sesión</button>
    </form>
    <footer>Si tu rol o área son incorrectos, comunícate con el administrador.</footer>
@endsection
