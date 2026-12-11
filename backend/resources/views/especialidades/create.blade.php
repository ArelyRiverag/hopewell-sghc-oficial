@extends('pacientes.layout')

@section('title', 'Alta de especialidad')

@section('content')
    <p><a href="{{ route('especialidades.index') }}">Volver al catálogo</a></p>

    <form method="POST" action="{{ route('especialidades.store') }}">
        @csrf
        <label for="nombre_especialidad">Nombre oficial</label>
        <input id="nombre_especialidad" name="nombre_especialidad" minlength="2" maxlength="100"
               value="{{ is_scalar(old('nombre_especialidad')) ? old('nombre_especialidad') : '' }}" required>

        <label for="descripcion_tecnica">Descripción técnica</label>
        <textarea id="descripcion_tecnica" name="descripcion_tecnica" rows="4" required>{{ is_scalar(old('descripcion_tecnica')) ? old('descripcion_tecnica') : '' }}</textarea>

        <button>Registrar especialidad</button>
    </form>
@endsection
