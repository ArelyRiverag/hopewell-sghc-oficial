@extends('pacientes.layout')

@section('title', 'Alta de consultorio')

@section('content')
    <p><a href="{{ route('sedes.show', $ficha->id_sede) }}">Volver a la sede</a></p>
    <p>{{ $ficha->codigo }} · {{ $ficha->nombre }}</p>

    <form method="POST" action="{{ route('sedes.consultorios.store', $ficha->id_sede) }}">
        @csrf
        <label for="numero_consultorio">Número o clave del consultorio</label>
        <input id="numero_consultorio" name="numero_consultorio" maxlength="20"
               value="{{ is_scalar(old('numero_consultorio')) ? old('numero_consultorio') : '' }}" required>

        <label for="piso">Piso o nivel (opcional)</label>
        <input id="piso" name="piso" maxlength="20" value="{{ is_scalar(old('piso')) ? old('piso') : '' }}">

        <label for="descripcion">Descripción (opcional)</label>
        <textarea id="descripcion" name="descripcion" rows="3" maxlength="500">{{ is_scalar(old('descripcion')) ? old('descripcion') : '' }}</textarea>

        <button>Registrar consultorio</button>
    </form>
@endsection
