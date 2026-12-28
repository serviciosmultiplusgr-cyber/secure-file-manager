@extends('sfm.layout')
@section('title', 'Iniciar sesión')
@section('content')
    <div class="tag">Acceso al sistema</div>
    <h1>Inicia sesión</h1>
    <p>Ingresa con el correo de tu cuenta.</p>
    @if (isset($message) || $errors->any())
        <p class="error" role="alert">{{ $message ?? $errors->first() }}</p>
    @elseif (session('success'))
        <p class="success" role="status">{{ session('success') }}</p>
    @endif
    <form action="/login" method="post">
        @csrf
        <label for="email">Correo electrónico</label>
        <input id="email" type="email" name="email" autocomplete="username" value="{{ old('email') }}"
               placeholder="nombre@empresa.com" maxlength="255" required>
        <label for="password">Contraseña</label>
        <input id="password" type="password" name="password" autocomplete="current-password" placeholder="Tu contraseña" required>
        <button type="submit">Ingresar <span aria-hidden="true">→</span></button>
    </form>
    <footer>Si necesitas acceso, contacta al administrador de tu área.</footer>
@endsection
