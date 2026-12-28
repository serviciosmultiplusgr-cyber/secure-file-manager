@extends('sfm.admin.layout')
@section('title', $item ? 'Editar área' : 'Nueva área')
@section('content')
<section>
<form class="editor" method="post" action="/admin/areas{{ $item ? '/'.$item->id : '' }}">
    @csrf
    @if($item) @method('PUT') @endif
    <label>Nombre del área<input required name="name" maxlength="100" value="{{ old('name', $item?->name) }}"></label>
    <label>Estado<select name="active"><option value="1">Activa</option>
    <option value="0" @selected(old('active', $item?->active ?? 1) == 0)>Inactiva</option></select></label>
    <p class="wide">Antes de desactivar el área, reasigna a sus integrantes activos. Sus documentos conservarán el área de origen.</p>
    <div class="row wide"><button>Guardar área</button><a href="/admin#areas">Cancelar</a></div>
</form>
</section>
@endsection
