@extends('sfm.admin.layout')
@section('title', $item ? 'Editar usuario' : 'Nuevo usuario')
@section('content')
@php($self = $item && $item->id == auth()->id())
<section>
<form class="editor" method="post" action="/admin/usuarios{{ $item ? '/'.$item->id : '' }}">
    @csrf
    @if($item) @method('PUT') @endif
    <label>Nombre<input required name="name" maxlength="100" value="{{ old('name', $item?->name) }}"></label>
    <label>Correo electrónico<input required type="email" name="email" maxlength="255" value="{{ old('email', $item?->email) }}"></label>
    @if($self)
        <p class="wide">Tu cuenta de administrador debe permanecer activa y conservar su rol.</p>
        <input type="hidden" name="role_id" value="4"><input type="hidden" name="active" value="1">
    @else
        <label>Rol<select name="role_id">
            @foreach($roles as $role)<option value="{{ $role->id }}" @selected(old('role_id', $item?->role_id) == $role->id)>{{ $role->name }}</option>@endforeach
        </select></label>
        <label>Estado<select name="active"><option value="1">Activo</option>
            <option value="0" @selected(old('active', $item?->active ?? 1) == 0)>Inactivo</option></select></label>
        <fieldset class="wide"><legend>Áreas activas</legend>
            <p>Usuario y jefe · una. Gerente · una o varias. Administrador · ninguna.</p>
            <div class="row">
            @forelse($areas as $unit)
                <label><input type="checkbox" name="areas[]" value="{{ $unit->id }}" @checked(in_array($unit->id, (array) old('areas', session()->hasOldInput('role_id') ? [] : $selected)))> {{ $unit->name }}</label>
            @empty<p>Primero crea o activa un área.</p>@endforelse
            </div>
        </fieldset>
    @endif
    <div class="wide"><h2>{{ $item ? 'Restablecer contraseña' : 'Contraseña inicial' }}</h2>
    @if($item)<p>Deja ambos campos vacíos para conservarla. Cambiarla cerrará las sesiones de esta cuenta.</p>@endif
    <small>Al menos 14 caracteres y máximo 72 bytes. Evita espacios al inicio y al final.</small></div>
    <label>Nueva contraseña<input type="password" name="password" autocomplete="new-password" minlength="14" @required(!$item)></label>
    <label>Confirmar contraseña<input type="password" name="password_confirmation" autocomplete="new-password" @required(!$item)></label>
    <div class="row wide"><button>Guardar usuario</button><a href="/admin">Cancelar</a></div>
</form>
</section>
@endsection
